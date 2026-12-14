(function () {
  const rowHeight = 35;
  const rowHeaderWidth = 34;
  const outerBorderWidth = 1;
  const noteCellClassName = 'handsontable-note-cell';
  const dropdownInstances = new WeakSet();

  window.HandsontableEntryLayout = {
    rowHeight,
    rowHeaderWidth,
    noteCellClassName,
    noteCellClass(definitionOrField) {
      const definition = typeof definitionOrField === 'object' && definitionOrField !== null
        ? definitionOrField
        : { data: definitionOrField };
      return definition.isNote === true || definition.data === 'note'
        ? noteCellClassName
        : '';
    },
    tableWidth(columnWidths, hiddenColumnIndexes = []) {
      return columnWidths.reduce(
        (total, width, index) => total + (hiddenColumnIndexes.includes(index) ? 0 : Number(width)),
        rowHeaderWidth + outerBorderWidth,
      );
    },
    createDeleteButton(onClick, options = {}) {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'data-entry-delete-button';
      const icon = document.createElement('i');
      icon.className = 'fa-solid fa-xmark';
      icon.setAttribute('aria-hidden', 'true');
      button.append(icon);
      const label = options.label || '刪除此筆資料';
      button.setAttribute('aria-label', label);
      button.title = label;
      button.disabled = Boolean(options.disabled);
      button.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        if (!button.disabled) onClick(event);
      });
      return button;
    },
    bindDropdowns(hot) {
      if (dropdownInstances.has(hot)) return;
      dropdownInstances.add(hot);
      hot.rootElement.classList.add('handsontable-dropdown-overflow');
      let adjusted = [];
      let destroyed = false;
      const restore = () => {
        adjusted.forEach(({ element, overflow, minHeight }) => {
          element.style.overflow = overflow;
          element.style.minHeight = minHeight;
        });
        adjusted = [];
      };
      const restoreWhenClosed = () => {
        if (!destroyed && !hot.getActiveEditor()?.isOpened()) restore();
      };
      hot.addHook('afterGetCellMeta', (row, col, meta) => {
        if (meta.type === 'autocomplete' || meta.type === 'dropdown') {
          meta.preventOverflow = 'horizontal';
        }
      });
      hot.addHook('afterBeginEditing', (row, col) => {
        const meta = hot.getCellMeta(row, col);
        if (!['autocomplete', 'dropdown'].includes(meta.type)) return;
        restore();
        const cell = hot.getCell(row, col);
        const menuHeight = (Number(meta.visibleRows) || 10) * rowHeight + 20;
        for (let element = hot.rootElement.parentElement;
          element && element !== hot.rootDocument.body;
          element = element.parentElement) {
          const style = getComputedStyle(element);
          if (!/(auto|scroll|hidden|clip)/.test(`${style.overflowX} ${style.overflowY}`)) continue;
          adjusted.push({ element, overflow: element.style.overflow, minHeight: element.style.minHeight });
          if (hot.rootElement.getBoundingClientRect().width <= element.clientWidth) {
            element.style.overflow = 'visible';
          } else {
            // 保留窄螢幕水平捲動，並讓末列下方也有完整選單空間。
            const bottom = cell.getBoundingClientRect().bottom - element.getBoundingClientRect().top + element.scrollTop;
            element.style.minHeight = `${Math.max(element.clientHeight, bottom + menuHeight)}px`;
          }
        }
      });
      // 箭頭點擊依序觸發 beginEditing、selectionEnd，選單開啟時不能收回空間。
      hot.addHook('afterSelectionEnd', restoreWhenClosed);
      hot.addHook('afterDeselect', restore);
      const restoreAfterEditing = () => requestAnimationFrame(restoreWhenClosed);
      hot.addHook('afterChange', restoreAfterEditing);
      hot.addHook('afterDocumentKeyDown', restoreAfterEditing);
      hot.addHook('afterDestroy', () => { destroyed = true; restore(); });
    },
    sizePanel(container, tableWidth) {
      const panel = container?.closest('.workspace-grid-panel--table-sized');
      if (!panel) return;
      const style = getComputedStyle(panel);
      const inset = ['paddingLeft', 'paddingRight', 'borderLeftWidth', 'borderRightWidth']
        .reduce((sum, property) => sum + (parseFloat(style[property]) || 0), 0);
      panel.style.setProperty('--data-entry-panel-width', `${Number(tableWidth) + inset}px`);
    },
    expandedSettings(rowCount, minimumRows = 0) {
      const displayedRowCount = Math.max(Number(rowCount || 0), Number(minimumRows || 0));

      return {
        displayedRowCount,
        rowHeights: rowHeight,
        autoRowSize: false,
        renderAllRows: true,
        viewportRowRenderingOffset: displayedRowCount,
        // 完整輸入表不建立垂直 viewport，讓表格高度由實際列數決定。
        // 這可避免 Handsontable 為不存在的垂直捲軸保留表頭寬度。
        height: 'auto',
      };
    },
  };
})();
