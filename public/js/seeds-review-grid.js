(function () {
  function normalizeRow(row) {
    return {
      id: row.id || '',
      trap: row.trap || '',
      csp: row.csp || '',
      code: row.code || '',
      count: row.count ?? '',
      seeds: row.seeds ?? '',
      viability: row.viability ?? '',
      fragments: row.fragments ?? '',
      sex: row.sex || '',
      identifier: row.identifier || '',
      note: row.note || '',
      checknote: row.checknote || '',
      admin_deleted: Boolean(Number(row.admin_deleted)) || row.admin_deleted === true,
      admin_modified: Boolean(Number(row.admin_modified)) || row.admin_modified === true,
      row_uuid: row.row_uuid || '',
      review_count: Number(row.review_count || 0),
      request_sample_photo: false,
    };
  }

  function messageText(payload) {
    if (!payload?.errors) return payload?.message || '儲存失敗。';
    const details = Object.values(payload.errors).flat(2).filter(Boolean);
    return [payload.message, ...details].filter(Boolean).join(' ');
  }

  function showFeedback(elements, message, tone) {
    elements.filter(Boolean).forEach((element) => {
      element.hidden = false;
      element.textContent = message;
      element.className = `app-feedback-note app-feedback-note--${tone}`;
    });
  }

  function positionKey(id) {
    return `seeds-review-grid-position:${window.location.pathname}:${id}`;
  }

  function rememberPosition(id, hot, container, pagination) {
    const holder = container.querySelector('.wtHolder');
    const selected = hot.getSelectedLast?.();
    sessionStorage.setItem(positionKey(id), JSON.stringify({
      windowY: window.scrollY,
      tableTop: holder?.scrollTop || 0,
      tableLeft: holder?.scrollLeft || 0,
      page: pagination?.page?.() || 1,
      row: selected?.[0] ?? null,
      col: selected?.[1] ?? null,
    }));
  }

  function restorePosition(id, hot, container, navigation) {
    const key = positionKey(id);
    const raw = sessionStorage.getItem(key);
    if (!raw) return;
    sessionStorage.removeItem(key);
    try {
      const position = JSON.parse(raw);
      navigation?.render(Number(position.page || 1), { force: true, sync: false });
      window.requestAnimationFrame(() => {
        const holder = container.querySelector('.wtHolder');
        if (holder) {
          holder.scrollTop = Number(position.tableTop || 0);
          holder.scrollLeft = Number(position.tableLeft || 0);
        }
        if (Number.isInteger(position.row) && Number.isInteger(position.col)) {
          hot.selectCell(position.row, position.col, position.row, position.col, false, false);
        }
        window.scrollTo({ top: Number(position.windowY || 0), behavior: 'auto' });
      });
    } catch (error) {
      sessionStorage.removeItem(key);
    }
  }

  window.SeedsReviewGrid = {
    mount(id, config) {
      const container = document.getElementById(id);
      const gridWrap = container?.closest('[data-entry-grid]');
      const saveButtons = gridWrap
        ? Array.from(gridWrap.querySelectorAll(`[data-data-entry-save="${id}"]`))
        : [];
      const feedback = [
        document.getElementById(`${id}-feedback-top`),
        document.getElementById(`${id}-feedback`),
      ];
      const reviewDialog = document.getElementById(`${id}-new-review-dialog`);
      const reviewRowText = document.getElementById(`${id}-new-review-row`);
      const requestSample = document.getElementById(`${id}-request-sample`);
      const markDelete = document.getElementById(`${id}-mark-delete`);
      const deleteFields = document.getElementById(`${id}-delete-fields`);
      const deleteReason = document.getElementById(`${id}-delete-reason`);
      const deleteInputError = document.getElementById(`${id}-delete-input-error`);
      const reviewError = document.getElementById(`${id}-new-review-error`);
      const syncDeleteFields = () => {
        deleteFields.hidden = !markDelete.checked;
        // 刪除的資料不需再補樣本照片。
        requestSample.disabled = markDelete.checked;
        if (markDelete.checked) requestSample.checked = false;
        reviewError.hidden = true;
      };
      markDelete?.addEventListener('change', syncDeleteFields);
      const applyReview = document.getElementById(`${id}-apply-review`);
      let reviewRowIndex = null;
      if (!container || saveButtons.length === 0 || feedback.every(element => !element) || typeof Handsontable === 'undefined') return;
      if (container.__seedReviewHot) container.__seedReviewHot.destroy();
      container.classList.add('handsontable-expanded-grid');

      const definitions = [
        { data: 'trap', type: 'text' },
        { data: 'csp', type: 'autocomplete', source: config.species || [], strict: false, allowInvalid: true },
        { data: 'code', type: 'dropdown', source: ['1', '2', '3', '4', '5', '6'] },
        { data: 'count', type: 'numeric' },
        { data: 'seeds', type: 'numeric' },
        { data: 'viability', type: 'numeric' },
        { data: 'fragments', type: 'numeric' },
        { data: 'sex', type: 'dropdown', source: ['', 'F', 'M', 'MF'], strict: true },
        { data: 'identifier', type: 'text' },
        { data: 'note', type: 'text' },
        { data: 'checknote', type: 'text', readOnly: true },
        { data: 'review_count', readOnly: true, renderer(instance, td, row, col, prop, value) {
          Handsontable.dom.empty(td);
          const source = instance.getSourceDataAtRow(row) || {};
          if (!source.id) return td;
          if (source.admin_deleted) {
            const deleted = document.createElement('span');
            deleted.className = 'seeds-review-delete-status';
            deleted.textContent = '已標記刪除';
            td.appendChild(deleted);
          }
          if (Number(value) > 0) {
            const existing = document.createElement('button');
            existing.type = 'button';
            existing.className = 'seeds-review-cell-action seeds-review-existing-action';
            existing.dataset.action = 'existing-review';
            existing.textContent = `內容 ${value}`;
            td.appendChild(existing);
          }
          // 已刪除的資料須先由審核內容復原，才能新增審核。
          if (source.admin_deleted) return td;
          const add = document.createElement('button');
          add.type = 'button';
          add.className = 'seeds-review-cell-action';
          add.dataset.action = 'new-review';
          add.textContent = '新增審核';
          td.appendChild(add);
          return td;
        } },
      ];
      const normalizedRows = (config.rows || []).map(normalizeRow);
      const pageSize = 29;
      const pagination = window.HandsontablePaginationDraft.create({
        rows: normalizedRows,
        page: 1,
        pageSize,
        keepRow(row) {
          if (String(row?.id ?? '').trim() !== '') return true;
          return ['trap', 'csp', 'code', 'count', 'seeds', 'viability', 'fragments', 'sex', 'note']
            .some(field => String(row?.[field] ?? '').trim() !== '');
        },
      });
      const initialRows = pagination.setPage(1, pageSize, { sync: false });
      const session = window.HandsontableEntrySession.create(id, {
        rows: normalizedRows,
      });
      const columnWidths = [62, 130, 58, 70, 70, 70, 70, 64, 100, 180, 105, 120];
      const layout = window.HandsontableEntryLayout.expandedSettings(initialRows.length, pageSize);
      const tableWidth = window.HandsontableEntryLayout.tableWidth(columnWidths);
      container.style.width = `${tableWidth}px`;

      const hot = new Handsontable(container, {
        data: initialRows,
        licenseKey: 'non-commercial-and-evaluation',
        rowHeaders: true,
        colHeaders: ['Trap', '種類', 'Code', '數量', '種子數', '活性', '碎片', '性別', '鑑定者', '備註', '檢查', '審核'],
        columns: definitions,
        hiddenColumns: {
          columns: (config.rows || []).some(row => String(row.checknote || '').trim() !== '') ? [] : [10],
          indicators: false,
        },
        colWidths: columnWidths,
        width: tableWidth,
        rowHeaderWidth: window.HandsontableEntryLayout.rowHeaderWidth,
        rowHeights: layout.rowHeights,
        autoRowSize: layout.autoRowSize,
        minRows: pageSize,
        manualColumnResize: true,
        contextMenu: ['row_above', 'row_below'],
        stretchH: 'none',
        height: layout.height,
        renderAllRows: layout.renderAllRows,
        viewportRowRenderingOffset: layout.viewportRowRenderingOffset,
        cells(row, col, prop) {
          // 此處的 this 為儲存格設定，表格實例在 this.instance。
          const source = this.instance?.getSourceDataAtRow(row) || {};
          const properties = {
            readOnly: Boolean(source.admin_deleted) || Boolean(definitions[col]?.readOnly),
          };
          const classes = [];
          const noteClass = window.HandsontableEntryLayout.noteCellClass(definitions[col] || prop);
          if (noteClass) classes.push(noteClass);
          const editedClass = session.editedCellClass(pagination.absoluteRow(row), prop);
          if (editedClass) classes.push(editedClass);
          if (source.admin_deleted) classes.push('seeds-hot-deleted');
          else if (source.admin_modified) classes.push('seeds-hot-modified');
          if (pagination.hasError(session, row, prop)) {
            classes.push('data-entry-error-cell');
          }
          if (classes.length) properties.className = classes.join(' ');
          return properties;
        },
        afterChange(changes, source) {
          session.markChanges(changes, source, {
            resolveRow: row => pagination.absoluteRow(row),
          });
        },
        afterRenderer(td, row) {
          const source = this.getSourceDataAtRow(row) || {};
          td.classList.toggle('seeds-hot-deleted', Boolean(source.admin_deleted));
          td.classList.toggle('seeds-hot-modified', !source.admin_deleted && Boolean(source.admin_modified));
        },
        afterOnCellMouseDown(event, coords) {
          if (coords.row < 0 || coords.col !== 11) return;
          const row = this.getSourceDataAtRow(coords.row) || {};
          const action = event.target?.dataset?.action;
          if (action === 'existing-review' && row.row_uuid && row.review_count) {
            const detailList = document.getElementById(`${id}-review-details`);
            document.querySelectorAll(`[id^="${id}-review-"]`).forEach(element => { element.hidden = true; });
            const detail = document.getElementById(`${id}-review-${row.row_uuid}`);
            if (!detail) return;
            if (detailList) detailList.hidden = false;
            detail.hidden = false;
            (detailList || detail).scrollIntoView({ behavior: 'smooth', block: 'start' });
          }
          if (action === 'new-review' && reviewDialog) {
            reviewRowIndex = coords.row;
            reviewRowText.textContent = `Trap ${row.trap}｜${row.csp}｜Code ${row.code}`;
            requestSample.checked = Boolean(row.request_sample_photo);
            markDelete.checked = false;
            deleteReason.value = '';
            deleteInputError.checked = false;
            syncDeleteFields();
            reviewDialog.showModal();
          }
        },
      });
      session.bind(hot);
      pagination.bind(hot);
      container.__seedReviewHot = hot;
      const renderRows = (rows) => {
        hot.loadData(rows);
        const pageLayout = window.HandsontableEntryLayout.expandedSettings(rows.length, pageSize);
        hot.updateSettings({
          height: pageLayout.height,
          rowHeights: pageLayout.rowHeights,
          renderAllRows: pageLayout.renderAllRows,
          viewportRowRenderingOffset: pageLayout.viewportRowRenderingOffset,
        });
      };
      const navigation = pagination.bindNavigation({
        id,
        guardMessage: '目前頁面有尚未儲存的修改，請先按儲存再換頁。',
        hideWhenSinglePage: true,
        label: ({ page, pageCount }) => `第 ${page} ／ ${pageCount} 頁`,
        render: renderRows,
      });
      navigation.render(1, { force: true, sync: false });
      restorePosition(id, hot, container, navigation);

      applyReview?.addEventListener('click', async function () {
        if (reviewRowIndex === null) return;
        const row = hot.getSourceDataAtRow(reviewRowIndex) || {};
        if (!row.id) return;
        if (markDelete.checked && deleteReason.value.trim() === '') {
          reviewError.textContent = '請填寫刪除原因。';
          reviewError.hidden = false;
          deleteReason.focus();
          return;
        }
        if (!window.HandsontableUnsavedGuard.allow(id, {
          message: '目前審核表格有尚未儲存的修改，請先按儲存再新增審核。',
        })) return;
        rememberPosition(id, hot, container, pagination);
        applyReview.disabled = true;
        try {
          const response = await fetch(config.reviewUrlTemplate.replace('__ROW_ID__', row.id), {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': config.csrf,
            },
            body: JSON.stringify({
              requires_sample_photo: requestSample.checked,
              delete_record: markDelete.checked,
              reason: markDelete.checked ? deleteReason.value.trim() : null,
              input_error: markDelete.checked && deleteInputError.checked,
            }),
          });
          const payload = await response.json();
          if (!response.ok) throw payload;
          session.discard();
          reviewDialog.close();
          showFeedback(feedback, payload.message || '人工審核已新增。', 'success');
          window.setTimeout(() => window.location.reload(), 400);
        } catch (error) {
          sessionStorage.removeItem(positionKey(id));
          reviewError.textContent = messageText(error);
          reviewError.hidden = false;
          showFeedback(feedback, messageText(error), 'error');
        } finally {
          applyReview.disabled = false;
        }
      });

      const saveGrid = async function () {
        rememberPosition(id, hot, container, pagination);
        saveButtons.forEach(button => { button.disabled = true; });
        session.setSaving(true);
        showFeedback(feedback, '正在進行基本資料檢查與儲存…', 'info');
        try {
          const response = await fetch(config.saveUrl, {
            method: 'PUT',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': config.csrf,
            },
            body: JSON.stringify({ rows: pagination.rows() }),
          });
          const payload = await response.json();
          if (!response.ok) throw payload;
          const savedRows = (payload.rows || []).map(normalizeRow);
          window.HandsontableEntrySession.applyServerRows({
            session,
            pagination,
            hot,
            rows: savedRows,
            page: pagination.page(),
            pageSize,
            render: renderRows,
          });
          navigation.render(pagination.page(), { force: true, sync: false });
          showFeedback(feedback, payload.message || '資料已儲存。', 'success');
          window.setTimeout(() => window.location.reload(), 500);
        } catch (error) {
          sessionStorage.removeItem(positionKey(id));
          hot.getPlugin('hiddenColumns')?.showColumn(10);
          const normalizedErrors = window.HandsontableEntrySession.normalizeErrors(error?.errors)
            .map((item) => ({ ...item, row: Number(item.row) }));
          session.setErrors(normalizedErrors);
          pagination.focusFirstError(session, definitions, page => {
            navigation.render(page, { force: true });
          });
          hot.render();
          showFeedback(feedback, messageText(error), 'error');
        } finally {
          session.setSaving(false);
          saveButtons.forEach(button => { button.disabled = false; });
        }
      };
      saveButtons.forEach(button => button.addEventListener('click', saveGrid));
    },
  };
})();
