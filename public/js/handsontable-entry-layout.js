(function () {
  const rowHeight = 35;
  const rowHeaderWidth = 34;
  const outerBorderWidth = 1;
  const noteCellClassName = 'handsontable-note-cell';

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
