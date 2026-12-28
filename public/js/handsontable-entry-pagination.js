(function () {
  function copyRows(rows) {
    return (Array.isArray(rows) ? rows : []).map((row) => ({ ...(row || {}) }));
  }

  function create(options = {}) {
    let draft = copyRows(options.rows);
    let pageSize = Number(options.pageSize || 20);
    let page = Number(options.page || 1);
    let hot = null;
    let renderedStart = (page - 1) * pageSize;
    let renderedLength = 0;
    const keepRow = typeof options.keepRow === 'function' ? options.keepRow : null;
    const recordKeyField = options.recordKey || 'id';

    const adapter = {
      bind(instance) {
        hot = instance;
        return this;
      },
      sync() {
        if (!hot) return draft;
        const sourceRows = copyRows(hot.getSourceData());
        const visibleRows = keepRow ? sourceRows.filter((row, index) => keepRow(row, index)) : sourceRows;
        draft.splice(renderedStart, renderedLength, ...visibleRows);
        renderedLength = visibleRows.length;
        return draft;
      },
      replace(rows, replaceOptions = {}) {
        if (replaceOptions.sync !== false) this.sync();
        draft = copyRows(rows);
        return draft;
      },
      rows() {
        this.sync();
        return copyRows(draft);
      },
      setPage(nextPage, nextPageSize = pageSize, setOptions = {}) {
        if (setOptions.sync !== false) this.sync();
        pageSize = Number(nextPageSize || pageSize);
        const pageCount = Math.max(1, Math.ceil(draft.length / pageSize));
        page = Math.min(Math.max(1, Number(nextPage || 1)), pageCount);
        renderedStart = (page - 1) * pageSize;
        const rows = copyRows(draft.slice(renderedStart, renderedStart + pageSize));
        renderedLength = rows.length;
        return rows;
      },
      pageForRow(row) { return Math.floor(Number(row || 0) / pageSize) + 1; },
      relativeRow(row) { return Number(row || 0) - renderedStart; },
      absoluteRow(row) { return renderedStart + Number(row || 0); },
      page() { return page; },
      pageSize() { return pageSize; },
      start() { return renderedStart; },
      hasError(session, row, field) {
        const absoluteRow = this.absoluteRow(row);
        const recordKey = String(draft[absoluteRow]?.[recordKeyField] ?? '');
        return session.errors().some((error) => (
          (error.recordKey !== undefined && String(error.recordKey) !== ''
            ? String(error.recordKey) === recordKey
            : Number(error.row) === absoluteRow)
          && (!error.field || error.field === field)
        ));
      },
      focusFirstError(session, definitions, renderPage) {
        const error = session.firstError();
        if (!error || !hot) return false;
        const keyedRow = error.recordKey !== undefined && String(error.recordKey) !== ''
          ? draft.findIndex((row) => String(row?.[recordKeyField] ?? '') === String(error.recordKey))
          : -1;
        const absoluteRow = keyedRow >= 0 ? keyedRow : Number(error.row);
        const targetPage = this.pageForRow(absoluteRow);
        if (targetPage !== page && typeof renderPage === 'function') renderPage(targetPage);
        const row = this.relativeRow(absoluteRow);
        const column = (definitions || []).findIndex((definition) => definition.data === error.field);
        if (row < 0 || row >= hot.countRows()) return false;
        hot.selectCell(row, column >= 0 ? column : 0);
        return true;
      },
      bindNavigation(navigationOptions = {}) {
        const id = navigationOptions.id;
        // 主要分頁之外，另支援表格下方的 `-bottom` 分頁（存在時同步更新）。
        const controls = ['', '-bottom'].map((suffix) => {
          const previousButton = document.getElementById(`${id}-previous${suffix}`);
          return {
            pageElement: document.getElementById(`${id}-page${suffix}`),
            previousButton,
            nextButton: document.getElementById(`${id}-next${suffix}`),
            navigationElement: previousButton?.closest('[data-handsontable-pagination-navigation]') || null,
          };
        });

        const navigation = {
          render(requestedPage, renderOptions = {}) {
            if (!renderOptions.force && Number(requestedPage) !== page
              && !window.HandsontableUnsavedGuard.allow(id, {
                message: navigationOptions.guardMessage || '目前頁面有尚未儲存的修改，請先按儲存再換頁。',
              })) return false;

            const visibleRows = adapter.setPage(requestedPage, undefined, {
              sync: renderOptions.sync !== false,
            });
            const pageCount = Math.max(1, Math.ceil(draft.length / pageSize));
            const metadata = {
              page,
              pageCount,
              pageSize,
              start: visibleRows.length ? renderedStart + 1 : 0,
              end: renderedStart + visibleRows.length,
              total: draft.length,
            };

            navigationOptions.render?.(visibleRows, metadata);
            controls.forEach(({ pageElement, previousButton, nextButton, navigationElement }) => {
              if (pageElement) {
                pageElement.textContent = typeof navigationOptions.label === 'function'
                  ? navigationOptions.label(metadata)
                  : `第 ${page} / ${pageCount} 頁`;
              }
              if (previousButton) previousButton.disabled = page <= 1;
              if (nextButton) nextButton.disabled = page >= pageCount;
              if (navigationOptions.hideWhenSinglePage) {
                if (pageElement) pageElement.hidden = pageCount <= 1;
                if (navigationElement) navigationElement.hidden = pageCount <= 1;
              }
            });
            return true;
          },
        };

        controls.forEach(({ previousButton, nextButton }) => {
          if (previousButton) previousButton.onclick = () => navigation.render(page - 1);
          if (nextButton) nextButton.onclick = () => navigation.render(page + 1);
        });
        return navigation;
      },
    };

    return adapter;
  }

  window.HandsontablePaginationDraft = { create };
})();
