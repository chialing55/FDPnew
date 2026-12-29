(function () {
  const sessions = new Map();

  function copyRows(rows) {
    return (Array.isArray(rows) ? rows : []).map((row) => ({ ...(row || {}) }));
  }

  function comparable(value) {
    return value === null || value === undefined ? '' : String(value);
  }

  function normalizeErrors(errors) {
    if (Array.isArray(errors)) {
      return errors.map((error) => ({ ...error })).filter((error) => Number.isFinite(Number(error.row)));
    }

    if (!errors || typeof errors !== 'object') return [];

    return Object.entries(errors).flatMap(([key, messages]) => {
      const match = key.match(/(?:rows|data)\.(\d+)(?:\.([A-Za-z0-9_]+))?/);
      if (!match) return [];
      const values = Array.isArray(messages) ? messages : [messages];
      return values.map((message) => ({
        row: Number(match[1]),
        field: match[2] || '',
        code: 'validation',
        message: String(message || ''),
      }));
    });
  }

  function create(id, options = {}) {
    const state = {
      id,
      draft: copyRows(options.rows),
      baseline: copyRows(options.rows),
      dirty: Boolean(options.initialDirty),
      saving: false,
      errors: normalizeErrors(options.errors),
      editedCells: new Set(),
      savedCells: new Set(),
      hot: null,
    };

    let stored = null;
    if (options.storageKey) {
      try { stored = JSON.parse(window.sessionStorage.getItem(options.storageKey)); } catch (_) { /* Storage may be unavailable. */ }
    }
    const conflict = Boolean(stored && JSON.stringify(stored.baseline) !== JSON.stringify(state.baseline));
    if (stored && !conflict && Array.isArray(stored.draft)) {
      state.draft = copyRows(stored.draft);
      state.dirty = true;
      state.errors = normalizeErrors(stored.errors);
      state.editedCells = new Set(stored.editedCells || []);
    }
    const persist = () => {
      if (!options.storageKey || conflict) return;
      try {
        if (!state.dirty) window.sessionStorage.removeItem(options.storageKey);
        else window.sessionStorage.setItem(options.storageKey, JSON.stringify({
          baseline: state.baseline, draft: state.draft, errors: state.errors,
          editedCells: [...state.editedCells],
        }));
      } catch (_) { options.onStorageError?.(); }
    };
    const session = {
      id,
      bind(hot) {
        state.hot = hot;
        return this;
      },
      sync() {
        if (typeof options.readRows === 'function') state.draft = copyRows(options.readRows());
        else if (state.hot) state.draft = copyRows(state.hot.getSourceData());
        else return state.draft;
        return state.draft;
      },
      replaceDraft(rows, replaceOptions = {}) {
        state.draft = copyRows(rows);
        if (replaceOptions.clean === true) {
          state.baseline = copyRows(rows);
          state.dirty = false;
          state.errors = [];
          state.editedCells.clear();
          state.savedCells.clear();
        }
        return state.draft;
      },
      baselineRows() { return copyRows(state.baseline); },
      rows() {
        this.sync();
        return copyRows(state.draft);
      },
      markChanges(changes, source, changeOptions = {}) {
        if (!changes || source === 'loadData') return false;
        let changed = false;
        changes.forEach(([row, field, oldValue, newValue]) => {
          if (oldValue === newValue) return;
          const resolvedRow = typeof changeOptions.resolveRow === 'function'
            ? changeOptions.resolveRow(row)
            : row;
          const originalValue = state.baseline[resolvedRow]?.[field];
          const key = `${resolvedRow}:${field}`;
          // The green marker means "changed from an already saved value".
          // Initial entry into an empty baseline remains unmarked until saved.
          if (comparable(originalValue).trim() !== ''
            && comparable(originalValue) !== comparable(newValue)) {
            state.editedCells.add(key);
          } else {
            state.editedCells.delete(key);
          }
          changed = true;
        });
        if (changed) {
          state.dirty = true;
          if (options.storageKey) this.sync();
          persist();
          // The edit render can finish before afterChange updates the tracking set.
          // Re-render here so every adapter gets the common edited-cell style now.
          state.hot?.render();
        }
        return changed;
      },
      isEdited(row, field) { return state.editedCells.has(`${row}:${field}`); },
      editedCellClass(row, field) {
        return this.isEdited(row, field) ? 'handsontable-edited-cell' : '';
      },
      setSavedCells(cells) {
        state.savedCells = new Set((Array.isArray(cells) ? cells : [])
          .filter((cell) => cell && cell.recordKey !== undefined && cell.field)
          .map((cell) => `${cell.recordKey}:${cell.field}`));
        return state.savedCells;
      },
      savedCellClass(recordKey, field) {
        return state.savedCells.has(`${recordKey}:${field}`) ? 'handsontable-saved-cell' : '';
      },
      applyCellClasses(td, cellOptions = {}) {
        if (!td?.classList) return;
        td.classList.toggle(
          'handsontable-edited-cell',
          Boolean(this.editedCellClass(cellOptions.row, cellOptions.field)),
        );
        td.classList.toggle(
          'handsontable-saved-cell',
          Boolean(cellOptions.showSaved
            && this.savedCellClass(cellOptions.recordKey, cellOptions.field)),
        );
      },
      savedCellsForRows(rows, diffOptions = {}) {
        const keyField = diffOptions.keyField || 'id';
        const fields = Array.isArray(diffOptions.fields) ? diffOptions.fields : [];
        const baselineByKey = new Map(state.baseline.map((row) => [String(row?.[keyField] ?? ''), row]));
        return (Array.isArray(rows) ? rows : []).flatMap((row) => {
          const recordKey = String(row?.[keyField] ?? '');
          const original = recordKey === '' ? null : baselineByKey.get(recordKey);
          if (!original) return [];
          return fields
            .filter((field) => comparable(original[field]) !== comparable(row?.[field]))
            .map((field) => ({ recordKey, field }));
        });
      },
      hasDraftConflict() { return conflict; },
      restoredRows() { return stored && !conflict ? copyRows(state.draft) : null; },
      setDirty(value) { state.dirty = Boolean(value); if (options.storageKey) this.sync(); persist(); },
      markDirty() { this.setDirty(true); },
      markClean(rows) {
        if (Array.isArray(rows)) {
          state.draft = copyRows(rows);
          state.baseline = copyRows(rows);
        } else {
          state.baseline = copyRows(state.draft);
        }
        state.dirty = false;
        state.errors = [];
        state.editedCells.clear();
        state.savedCells.clear();
        persist();
      },
      isDirty() { return state.dirty; },
      setSaving(value) { state.saving = Boolean(value); },
      isSaving() { return state.saving; },
      isCurrent() {
        const container = document.getElementById(id);
        return Boolean(
          container
          && container.isConnected
          && state.hot
          && state.hot.rootElement === container
        );
      },
      setErrors(errors) { state.errors = normalizeErrors(errors); if (options.storageKey) this.sync(); persist(); return state.errors; },
      errors() { return state.errors; },
      hasError(row, field) {
        return state.errors.some((error) => Number(error.row) === Number(row) && (!error.field || error.field === field));
      },
      firstError() { return state.errors[0] || null; },
      focusFirstError(definitions, options = {}) {
        const first = state.errors[0];
        if (!first || !state.hot) return false;
        const row = options.resolveRow ? options.resolveRow(Number(first.row)) : Number(first.row);
        const column = (definitions || []).findIndex((definition) => definition.data === first.field);
        if (row < 0 || row >= state.hot.countRows()) return false;
        state.hot.selectCell(row, column >= 0 ? column : 0);
        return true;
      },
      discard() {
        state.dirty = false;
        state.errors = [];
        state.editedCells.clear();
        state.savedCells.clear();
      },
      destroy() {
        if (sessions.get(id) === session) sessions.delete(id);
        state.hot = null;
      },
    };

    sessions.get(id)?.destroy();
    sessions.set(id, session);
    return session;
  }

  window.HandsontableEntrySession = {
    create,
    get(id) { return sessions.get(id) || null; },
    destroy(id) { sessions.get(id)?.destroy(); },
    normalizeErrors,
    applyServerRows(options = {}) {
      const rows = copyRows(options.rows);
      const session = options.session;
      const pagination = options.pagination;
      const hot = options.hot;

      if (!session || !hot || !Array.isArray(options.rows)) return null;

      let visibleRows = rows;
      if (pagination) {
        const page = options.page || pagination.page();
        const pageSize = options.pageSize || pagination.pageSize();
        pagination.replace(rows, { sync: false });
        visibleRows = pagination.setPage(page, pageSize, { sync: false });
      } else {
        session.replaceDraft(rows);
      }

      session.markClean(rows);
      session.setSavedCells(options.savedCells || []);
      if (typeof options.render === 'function') options.render(visibleRows);
      else hot.loadData(visibleRows);
      return visibleRows;
    },
    hasDirty() { return [...sessions.values()].some((session) => session.isDirty()); },
  };

  window.addEventListener('beforeunload', (event) => {
    if (!window.HandsontableEntrySession.hasDirty()) return;
    event.preventDefault();
    event.returnValue = '';
  });
})();
