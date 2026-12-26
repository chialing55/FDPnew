(function () {
  const grids = new Map();
  const adapters = {
    'seeds-entry': {},
    'seeds-formal': { showSavedCells: true },
    'seeds-unknown-formal': { showSavedCells: true },
  };

  function messageText(payload) {
    if (!payload?.errors) return payload?.message || '儲存失敗。';
    return [payload.message, ...Object.values(payload.errors).flat(2)].filter(Boolean).join(' ');
  }

  function normalizeNewRows(hot, index, amount, config) {
    const rows = hot.getSourceData();
    const sample = rows.find(row => row && String(row.census ?? '') !== '') || {};
    for (let offset = 0; offset < amount; offset += 1) {
      const row = rows[index + offset];
      if (!row) continue;
      Object.assign(row, {
        id: '', census: sample.census ?? config.census ?? '', trap: '', csp: '', code: '',
        count: '', seeds: '', viability: '', fragments: '', sex: '',
        identifier: sample.identifier || '黃小俊', note: '', checknote: '', d: '',
      });
    }
    hot.render();
  }

  function columns(config) {
    const result = [
      { data: 'id', readOnly: true },
      { data: 'census', readOnly: !config.showCensus },
      // 只接受 1–3 位數字；不合格標紅，後端檢查仍會寫入 checknote。
      { data: 'trap', type: 'text', validator: /^\s*\d{1,3}\s*$|^$/ },
      // 可輸入名錄外的種類；儲存後由 seedsPage.showUnlistedSpecies 提醒拍照。
      { data: 'csp', type: 'autocomplete', source: config.species || [], strict: false, allowInvalid: true, visibleRows: 10 },
      { data: 'code', type: 'dropdown', source: ['1', '2', '3', '4', '5', '6'], strict: true },
      { data: 'count', type: 'numeric' },
      { data: 'seeds', type: 'text' },
      { data: 'viability', type: 'text' },
      { data: 'fragments', type: 'numeric' },
      { data: 'sex', type: 'dropdown', source: ['', 'F', 'M', 'MF'], strict: true },
      { data: 'identifier', type: 'autocomplete', source: ['黃小俊', '張楊家豪'], strict: false, allowInvalid: true },
      { data: 'note', type: 'text' },
    ];
    if (config.includeStatus) {
      result.push({ data: 'checknote', readOnly: true });
      result.push({ data: 'd', readOnly: true, renderer: 'html' });
    }
    return result;
  }

  window.SeedsDataGrid = {
    mount(id, config) {
      const container = document.getElementById(id);
      if (!container || typeof Handsontable === 'undefined') return null;
      this.destroy(id);
      container.classList.add('seeds-data-hot');
      container.classList.add('handsontable-expanded-grid');
      const columnSettings = columns(config);
      const adapter = adapters[config.adapter] || adapters['seeds-entry'];
      const session = window.HandsontableEntrySession.create(id, {
        rows: config.rows || [],
      });
      const pagination = window.HandsontablePaginationDraft.create({
        rows: config.draftRows || config.rows || [],
        page: config.page || 1,
        pageSize: config.pageSize || Math.max((config.rows || []).length, 1),
        keepRow(row) {
          if (String(row?.id ?? '').trim() !== '') return true;
          return ['trap', 'csp', 'code', 'count', 'seeds', 'viability', 'fragments', 'sex', 'note']
            .some((field) => String(row?.[field] ?? '').trim() !== '');
        },
      });
      const initialRows = pagination.setPage(
        config.page || 1,
        config.pageSize || Math.max((config.rows || []).length, 1),
        { sync: false },
      );
      const columnWidths = (config.showCensus
        ? [45, 70, 65, 145, 60, 70, 75, 70, 90, 65, 110, 180, 210, 55]
        : [45, 55, 65, 145, 60, 70, 75, 70, 90, 65, 110, 180, 210, 55]
      ).slice(0, columnSettings.length);
      const hiddenColumnIndexes = config.showCensus ? [0] : [0, 1];
      const minimumRows = Number(config.minimumRows || config.pageSize || Math.max(initialRows.length, 1));
      const layout = window.HandsontableEntryLayout.expandedSettings(initialRows.length, minimumRows);
      const tableWidth = window.HandsontableEntryLayout.tableWidth(columnWidths, hiddenColumnIndexes);
      container.style.width = `${tableWidth}px`;
      const hot = new Handsontable(container, {
        data: initialRows,
        licenseKey: 'non-commercial-and-evaluation',
        rowHeaders: true,
        rowHeaderWidth: window.HandsontableEntryLayout.rowHeaderWidth,
        rowHeights: layout.rowHeights,
        autoRowSize: layout.autoRowSize,
        minRows: minimumRows,
        colHeaders: config.includeStatus
          ? ['id', 'census', 'Trap', '種類', '類別', '數量', '種子數', '活性', '碎片3數量', '性別', '鑑定者', '備註', '檢查', '刪除']
          : ['id', 'census', 'Trap', '種類', '類別', '數量', '種子數', '活性', '碎片3數量', '性別', '鑑定者', '備註'],
        columns: columnSettings,
        colWidths: columnWidths,
        width: tableWidth,
        hiddenColumns: { columns: hiddenColumnIndexes, indicators: false },
        manualColumnResize: true,
        contextMenu: config.readOnly || config.allowInsert === false ? false : ['row_above', 'row_below'],
        allowInsertRow: !config.readOnly && config.allowInsert !== false,
        readOnly: Boolean(config.readOnly),
        stretchH: 'none',
        height: layout.height,
        renderAllRows: layout.renderAllRows,
        viewportRowRenderingOffset: layout.viewportRowRenderingOffset,
        afterCreateRow(index, amount) { normalizeNewRows(this, index, amount, config); },
        afterChange(changes, source) {
          if (!changes || source === 'loadData') return;
          session.markChanges(changes, source, {
            resolveRow: (row) => pagination.absoluteRow(row),
          });
        },
        cells(row, col, prop) {
          const classes = [];
          const source = typeof this.getSourceDataAtRow === 'function' ? (this.getSourceDataAtRow(row) || {}) : {};
          const noteClass = window.HandsontableEntryLayout.noteCellClass(columnSettings[col] || prop);
          if (noteClass) classes.push(noteClass);
          if (config.highlightIds?.includes(String(source.id ?? ''))) classes.push('seeds-new-row-highlight');
          const editedClass = session.editedCellClass(pagination.absoluteRow(row), prop);
          if (editedClass) classes.push(editedClass);
          const savedClass = adapter.showSavedCells ? session.savedCellClass(source.id, prop) : '';
          if (savedClass) classes.push(savedClass);
          if (String(source.checknote ?? '').trim() !== '' && prop === 'checknote') {
            classes.push('text-red-500', 'data-entry-error-cell');
          }
          if (pagination.hasError(session, row, prop)) classes.push('data-entry-error-cell');
          return classes.length ? { className: classes.join(' ') } : {};
        },
        afterRenderer(td, row, col, prop) {
          const source = this.getSourceDataAtRow(row) || {};
          const hasPersistentCheckError = prop === 'checknote'
            && String(source.checknote ?? '').trim() !== '';
          td.classList.toggle('text-red-500', hasPersistentCheckError);
          td.classList.toggle(
            'data-entry-error-cell',
            hasPersistentCheckError || pagination.hasError(session, row, prop),
          );
          session.applyCellClasses(td, {
            row: pagination.absoluteRow(row),
            field: prop,
            recordKey: source.id,
            showSaved: adapter.showSavedCells,
          });
        },
      });
      window.HandsontableEntryLayout.bindDropdowns(hot);
      session.bind(hot);
      pagination.bind(hot);
      const renderRows = (rows) => {
        hot.loadData(rows);
        const pageLayout = window.HandsontableEntryLayout.expandedSettings(rows.length, minimumRows);
        hot.updateSettings({
          height: pageLayout.height,
          rowHeights: pageLayout.rowHeights,
          renderAllRows: pageLayout.renderAllRows,
          viewportRowRenderingOffset: pageLayout.viewportRowRenderingOffset,
        });
      };
      const navigation = config.paginationId ? pagination.bindNavigation({
        id: config.paginationId,
        guardMessage: '目前頁面有尚未儲存的修改，請先按儲存再換頁。',
        hideWhenSinglePage: true,
        label: ({ page, pageCount }) => `第 ${page} ／ ${pageCount} 頁`,
        render: renderRows,
      }) : null;
      if (navigation) navigation.render(config.page || 1, { force: true, sync: false });
      grids.set(id, { hot, config, adapter, session, pagination, navigation, renderRows, columns: columnSettings });
      return hot;
    },

    update(id, rows, options = {}) {
      const state = grids.get(id);
      if (!state) return null;
      const hasAuthoritativeDraft = Array.isArray(options.draftRows);
      state.config = { ...state.config, ...options };
      let visibleRows;
      if (hasAuthoritativeDraft) {
        const responseSavedCells = Array.isArray(options.savedCells) ? options.savedCells : [];
        const savedCells = state.adapter.showSavedCells && responseSavedCells.length === 0
          ? state.session.savedCellsForRows(options.draftRows, {
              keyField: 'id',
              fields: state.columns
                .map((column) => column.data)
                .filter((field) => !['id', 'checknote', 'd'].includes(field)),
            })
          : responseSavedCells;
        visibleRows = window.HandsontableEntrySession.applyServerRows({
          session: state.session,
          pagination: state.pagination,
          hot: state.hot,
          rows: options.draftRows,
          page: options.page,
          pageSize: options.pageSize,
          savedCells: state.adapter.showSavedCells ? savedCells : [],
          render: state.renderRows,
        });
      } else {
        state.pagination.sync();
        visibleRows = state.pagination.setPage(
          options.page || state.pagination.page(),
          options.pageSize || state.pagination.pageSize(),
        );
      }
      state.hot.updateSettings({
        cells(row, col, prop) {
          const source = typeof this.getSourceDataAtRow === 'function' ? (this.getSourceDataAtRow(row) || {}) : {};
          const classes = [];
          const noteClass = window.HandsontableEntryLayout.noteCellClass(state.columns[col] || prop);
          if (noteClass) classes.push(noteClass);
          if (state.config.highlightIds?.includes(String(source.id ?? ''))) classes.push('seeds-new-row-highlight');
          if (String(source.checknote ?? '').trim() !== '' && prop === 'checknote') {
            classes.push('text-red-500', 'data-entry-error-cell');
          }
          const editedClass = state.session.editedCellClass(state.pagination.absoluteRow(row), prop);
          if (editedClass) classes.push(editedClass);
          const savedClass = state.adapter.showSavedCells ? state.session.savedCellClass(source.id, prop) : '';
          if (savedClass) classes.push(savedClass);
          if (state.pagination.hasError(state.session, row, prop)) classes.push('data-entry-error-cell');
          return classes.length ? { className: classes.join(' ') } : {};
        },
      });
      if (state.navigation) {
        state.navigation.render(state.pagination.page(), { force: true, sync: false });
      } else {
        state.hot.loadData(visibleRows.length || Array.isArray(options.draftRows) ? visibleRows : (rows || []));
      }
      return state.hot;
    },

    get(id) { return grids.get(id)?.hot || null; },
    page(id) { return grids.get(id)?.pagination.page() || 1; },
    draft(id) { return grids.get(id)?.pagination.rows() || null; },
    markClean(id, rows) {
      const state = grids.get(id);
      if (!state) return;
      if (Array.isArray(rows)) {
        window.HandsontableEntrySession.applyServerRows({
          session: state.session,
          pagination: state.pagination,
          hot: state.hot,
          rows,
          render: () => {},
        });
      } else {
        state.session.markClean();
      }
      state.hot.render();
    },
    setErrors(id, errors) {
      const state = grids.get(id);
      if (!state) return [];
      const normalized = state.session.setErrors(errors);
      state.pagination.focusFirstError(state.session, state.columns, (page) => {
        if (state.navigation) {
          state.navigation.render(page, { force: true });
        } else if (typeof window.fsseedstableupdate === 'function') {
          window.fsseedstableupdate(state.pagination.rows(), page, state.pagination.pageSize());
        } else {
          state.hot.loadData(state.pagination.setPage(page));
        }
      });
      state.hot.render();
      return normalized;
    },
    allowNavigation(id, message) {
      return window.HandsontableUnsavedGuard.allow(id, { message });
    },
    setSaving(id, value) {
      grids.get(id)?.session.setSaving(value);
    },
    has(id) {
      const state = grids.get(id);
      if (!state) return false;
      if (!state.session.isCurrent()) {
        this.destroy(id);
        return false;
      }
      return true;
    },
    destroy(id) {
      const state = grids.get(id);
      if (state) state.hot.destroy();
      state?.session.destroy();
      grids.delete(id);
    },

    async save(id, url, payload) {
      const state = grids.get(id);
      if (!state) throw new Error('資料表尚未建立。');
      state.session.setSaving(true);
      const response = await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json', 'Accept': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
        },
        body: JSON.stringify({ ...payload, data: state.pagination.rows() }),
      });
      const result = await response.json();
      state.session.setSaving(false);
      if (!response.ok || result.ok !== true) {
        const error = new Error(messageText(result));
        error.payload = result;
        throw error;
      }
      return result;
    },
  };
})();
