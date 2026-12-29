(function () {
    const instances = new Map();
    const behaviors = new Map();

    function columnSettings(definitions) {
        return definitions.map((definition) => {
            const column = { ...definition };
            delete column.header;
            delete column.width;
            delete column.hidden;
            return column;
        });
    }

    function mount(payload) {
        const container = document.getElementById(payload.containerId);
        if (!container || typeof Handsontable === 'undefined') return;

        const previous = instances.get(payload.containerId);
        const previousPage = payload.pagination?.resetPage ? 1 : (previous?.pagination?.page() || 1);
        if (previous) previous.hot.destroy();

        const definitions = payload.columns || [];
        const records = (payload.records || []).map((record) => ({ ...record }));
        const paginationConfig = payload.pagination || {};
        const pagination = paginationConfig.enabled
            ? window.HandsontablePaginationDraft.create({
                rows: records,
                page: previousPage,
                pageSize: paginationConfig.pageSize || 49,
                recordKey: paginationConfig.recordKey || 'id',
            })
            : null;
        const initialRows = pagination
            ? pagination.setPage(previousPage, paginationConfig.pageSize || 49)
            : records;
        const layout = window.HandsontableEntryLayout.expandedSettings(initialRows.length);
        container.classList.add('handsontable-expanded-grid');
        const hiddenColumns = definitions.reduce((indexes, definition, index) => {
            if (definition.hidden) indexes.push(index);
            return indexes;
        }, []);
        const columnWidths = definitions.map((definition) => definition.width || 80);
        const tableWidth = window.HandsontableEntryLayout.tableWidth(columnWidths, hiddenColumns);
        container.style.width = `${tableWidth}px`;
        const session = window.HandsontableEntrySession.create(payload.containerId, {
            rows: records,
            initialDirty: payload.initialDirty,
            errors: payload.initialErrors,
        });
        const behavior = behaviors.get(payload.behavior || '');
        const behaviorState = {};

        const feedbackTop = document.getElementById(payload.containerId + '-feedback-top');
        const feedback = document.getElementById(payload.containerId + '-feedback');
        const gridWrap = container.closest('.data-entry-grid-wrap');
        const saveButtons = gridWrap
            ? Array.from(gridWrap.querySelectorAll(`[data-data-entry-save="${payload.containerId}"]`))
            : [];
        const showFeedback = (message, status = 'error') => {
            [feedbackTop, feedback].forEach((element) => {
                if (!element) return;
                element.textContent = message || '';
                element.classList.remove(
                    'app-feedback-note--success',
                    'app-feedback-note--warning',
                    'app-feedback-note--error',
                    'app-feedback-note--info'
                );
                const modifier = status === 'partial' ? 'warning' : status;
                if (['success', 'warning', 'error', 'info'].includes(modifier)) {
                    element.classList.add(`app-feedback-note--${modifier}`);
                }
            });
        };

        const hot = new Handsontable(container, {
            data: initialRows,
            columns: columnSettings(definitions),
            colHeaders: definitions.map((definition) => definition.header || ''),
            colWidths: columnWidths,
            hiddenColumns: {
                columns: hiddenColumns,
                indicators: false,
            },
            rowHeaders: true,
            rowHeaderWidth: window.HandsontableEntryLayout.rowHeaderWidth,
            rowHeights: layout.rowHeights,
            autoRowSize: layout.autoRowSize,
            renderAllRows: layout.renderAllRows,
            viewportRowRenderingOffset: layout.viewportRowRenderingOffset,
            manualColumnResize: true,
            stretchH: 'none',
            width: tableWidth,
            height: layout.height,
            currentRowClassName: 'currentRow',
            licenseKey: 'non-commercial-and-evaluation',
            cells(row, col) {
                const definition = definitions[col] || {};
                const field = definition.data;
                const hasError = pagination
                    ? pagination.hasError(session, row, field)
                    : session.hasError(row, field);
                const classes = [];
                const noteClass = window.HandsontableEntryLayout.noteCellClass(definition);
                if (noteClass) classes.push(noteClass);
                const editedRow = pagination ? pagination.absoluteRow(row) : row;
                const editedClass = session.editedCellClass(editedRow, field);
                if (editedClass) classes.push(editedClass);
                if (hasError) classes.push('data-entry-error-cell');

                const properties = behavior?.cells?.({
                    record: this.instance.getSourceDataAtRow(row),
                    field, definition, payload,
                }) || {};
                if (properties.className) classes.push(properties.className);

                return { ...properties, ...(classes.length ? { className: classes.join(' ') } : {}) };
            },
            afterChange(changes, source) {
                if (!changes || source === 'loadData') return;

                session.markChanges(changes, source, {
                    resolveRow: (row) => pagination ? pagination.absoluteRow(row) : row,
                });

                behavior?.afterChange?.({ changes, source, hot, definitions, state: behaviorState });
            },
            afterRenderer(td, row, col, prop) {
                session.applyCellClasses(td, {
                    row: pagination ? pagination.absoluteRow(row) : row,
                    field: prop,
                    showSaved: false,
                });
            },
        });
        window.HandsontableEntryLayout.bindDropdowns(hot);
        session.bind(hot);
        if (pagination) pagination.bind(hot);

        const renderGridRows = (rows) => {
            hot.loadData(rows);
            const pageLayout = window.HandsontableEntryLayout.expandedSettings(rows.length);
            hot.updateSettings({
                height: pageLayout.height,
                rowHeights: pageLayout.rowHeights,
                renderAllRows: pageLayout.renderAllRows,
                viewportRowRenderingOffset: pageLayout.viewportRowRenderingOffset,
            });
        };

        const paginationNavigation = pagination?.bindNavigation({
            id: payload.containerId,
            hideWhenSinglePage: Boolean(paginationConfig.hideWhenSinglePage),
            label: ({ page, pageCount, start, end }) => (
                `第 ${page} / ${pageCount} 頁（調查順序第 ${start}–${end} 筆）`
            ),
            render(rows) {
                renderGridRows(rows);
            },
        });

        if (paginationNavigation) paginationNavigation.render(previousPage, { force: true });

        if (payload.initialMessage) {
            showFeedback(payload.initialMessage, payload.initialStatus || (payload.initialResultOk ? 'success' : 'error'));
        }

        const componentElement = container.closest('[wire\\:id]');
        const component = componentElement
            ? Livewire.find(componentElement.getAttribute('wire:id'))
            : null;
        const setSaving = (value) => {
            session.setSaving(value);
            (payload.saveGuardGridIds || []).forEach((id) => instances.get(id)?.hot.updateSettings({ readOnly: value }));
        };

        let save = null;
        if (saveButtons.length > 0) {
            save = async (options = {}) => {
                if (!component) {
                    showFeedback('找不到輸入元件：輸入內容仍保留，請重新整理後再試。', 'error');
                    return false;
                }

                if (session.isSaving()) return false;
                for (const id of payload.saveGuardGridIds || []) {
                    if (instances.get(id)?.isSaving() || !window.HandsontableUnsavedGuard.allow(id)) {
                        showFeedback('請先完成主表儲存，再儲存新增植株；新增內容仍保留。', 'warning');
                        return false;
                    }
                }
                if (!options.force && !session.isDirty()) {
                    showFeedback('沒有資料異動。', 'info');
                    return false;
                }

                const saveState = {
                    buttons: saveButtons,
                    setSaving,
                    feedback: showFeedback,
                };
                session.setErrors([]);
                hot.render();
                window.DataEntrySaveState.begin(saveState);

                try {
                    const rows = pagination
                        ? pagination.rows()
                        : hot.getSourceData().map((row) => ({ ...row }));
                    await component.call(options.method || payload.saveMethod || 'saveRows', rows, ...(options.args || []));
                    return true;
                } catch (error) {
                    window.DataEntrySaveState.fail(
                        saveState,
                        error,
                        '儲存失敗：輸入內容仍保留在畫面上，請稍後再試。'
                    );
                    window.DataEntrySaveState.finish(saveState);
                    finishWaiting(false);
                    return false;
                }
            };
            saveButtons.forEach((button) => { button.onclick = () => save(); });
        }

        // 等待儲存結果的呼叫者；需要使用者再確認（awaitingConfirm）時繼續等待。
        let settleSave = null;
        const finishWaiting = (ok) => {
            const settle = settleSave;
            settleSave = null;
            settle?.(ok);
        };

        const comparable = (value) => (value === null || value === undefined ? '' : String(value).trim());
        const state = {
            hot,
            saveAndWait(options) {
                return new Promise((resolve) => {
                    settleSave = resolve;
                    Promise.resolve(save?.(options)).then((sent) => { if (!sent) finishWaiting(false); });
                });
            },
            cancelSave: () => finishWaiting(false),
            /** 與最後一次載入或儲存的資料相比，實際不同的格子。 */
            changes() {
                const baseline = session.baselineRows();
                const rows = pagination ? pagination.rows() : hot.getSourceData();
                return rows.flatMap((record, row) => definitions
                    .filter(({ data, readOnly }) => data && !readOnly && comparable(baseline[row]?.[data]) !== comparable(record[data]))
                    .map(({ data, header }) => ({
                        label: `${behavior?.describeRecord?.(record) || `第 ${row + 1} 列`} ${String(header || data).replace(/<[^>]*>/g, '')}`,
                        before: comparable(baseline[row]?.[data]),
                        after: comparable(record[data]),
                    })));
            },
            /** 放棄修改，回復為最後一次載入或儲存的資料。 */
            discard() {
                window.HandsontableEntrySession.applyServerRows({
                    session, pagination, hot, rows: session.baselineRows(),
                    page: pagination?.page(), pageSize: pagination?.pageSize(), render: renderGridRows,
                });
                showFeedback('', 'info');
            },
            save: (options) => save?.(options),
            isDirty: () => session.isDirty(),
            isSaving: () => session.isSaving(),
            component,
            pagination,
            paginationNavigation,
            handleSaveResult(result) {
                const saveState = {
                    buttons: saveButtons,
                    setSaving,
                    feedback: showFeedback,
                };

                // 整批驗證模式：只有全部成功時才以後端資料覆蓋 draft；
                // 驗證失敗時保留尚未儲存的使用者輸入。
                session.setErrors(result.errors || []);
                if (result.ok && Array.isArray(result.rows)) {
                    window.HandsontableEntrySession.applyServerRows({
                        session, pagination, hot, rows: result.rows,
                        page: pagination?.page(),
                        pageSize: pagination?.pageSize(),
                        render: renderGridRows,
                    });
                }

                window.DataEntrySaveState.message(
                    saveState,
                    result.message || '',
                    result.status || (result.ok ? 'success' : 'error')
                );

                if (session.errors().length > 0) {
                    if (pagination) {
                        pagination.focusFirstError(
                            session,
                            definitions,
                            (page) => paginationNavigation.render(page, { force: true })
                        );
                    } else {
                        session.focusFirstError(definitions);
                    }
                }
                hot.render();
                window.DataEntrySaveState.finish(saveState);
                if (result.ok || !result.awaitingConfirm) finishWaiting(Boolean(result.ok));
            },
        };

        instances.set(payload.containerId, state);
    }

    async function navigate(containerId, plotIndex) {
        return window.WorkUnitNavigator.navigate(containerId, Number(plotIndex), {
            component: instances.get(containerId)?.component,
        });
    }

    /**
     * 資料修改頁離開目前資料前呼叫：沒有實際修改時直接放行；有修改時由使用者選擇
     * 儲存、不儲存或取消。回傳是否可以繼續；儲存失敗時留在原處。
     */
    async function confirmLeave(containerId, { proceed, allowDiscard } = {}) {
        const state = instances.get(containerId);
        const session = window.HandsontableEntrySession.get(containerId);
        if (!state || !session?.isCurrent()) return true;
        if (state.isSaving()) return false;
        if (!state.isDirty()) return true;
        const changes = state.changes();
        const choice = changes.length === 0 ? 'discard' : await window.HandsontableUnsavedGuard.choose({ changes, proceed, allowDiscard });
        if (choice === 'save') return state.saveAndWait();
        if (choice === 'discard') state.discard();

        return choice === 'discard';
    }

    function registerBehavior(name, behavior) {
        if (!name || !behavior) return;
        behaviors.set(name, behavior);
    }

    window.DataEntryGrid = {
        mount, navigate, confirmLeave, registerBehavior,
        cancelSave: (id) => instances.get(id)?.cancelSave(),
        save: (id, options) => instances.get(id)?.save(options),
        render: (id) => {
            const hot = instances.get(id)?.hot;
            if (hot && !hot.isDestroyed) hot.render();
        },
    };

    document.addEventListener('livewire:init', () => {
        Livewire.on('data-entry-grid-data', (payload) => {
            window.requestAnimationFrame(() => mount(payload));
        });
        Livewire.on('data-entry-save-result', (payload) => {
            window.requestAnimationFrame(() => {
                instances.get(payload.containerId)?.handleSaveResult(payload);
            });
        });
        Livewire.on('seedling-experiment-entry-grid-data', (payload) => {
            window.requestAnimationFrame(() => mount(payload));
        });
        Livewire.on('seedling-experiment-entry-save-result', (payload) => {
            window.requestAnimationFrame(() => {
                instances.get(payload.containerId)?.handleSaveResult(payload);
            });
        });
    });
})();
