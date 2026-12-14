/* 福山小苗輸入：沿用既有儲存端點，共用表格版型、草稿與分頁。 */
(function () {
    const config = window.seedlingConfig;
    const routes = window.seedlingRoutes;
    const grids = new Map();
    const specialId = 'seedling-entry-special';
    let trap = '';
    let maxid = 0;
    let species = [];
    let navigating = false;
    let special = null;
    const fields = ['Tag', 'Trap', 'Plot', 'csp', '原長度', '原葉片數', '狀態', 'other'];
    const text = (value) => {
        const element = document.createElement('div');
        element.innerHTML = String(value || '').replace(/<br\s*\/?\s*>/gi, '\n');
        return element.textContent;
    };
    function feedback(id, message, tone = '') {
        const element = document.getElementById(id);
        if (element) { element.textContent = text(message); element.dataset.status = tone;
            ['success', 'warning', 'info', 'error'].forEach((status) => element.classList.toggle(`app-feedback-note--${status}`, status === tone)); }
    }
    function allowAll() {
        grids.forEach((grid) => grid.hot.getActiveEditor()?.finishEditing());
        if (navigating || [...grids.values()].some((grid) => grid.session.isSaving()) || special?.session.isSaving()) {
            feedback('seedling-entry-feedback', '資料處理中，請稍候。', 'info');
            return false;
        }
        return [...grids.values()].every((grid) => window.HandsontableUnsavedGuard.allow(grid.id))
            && (!special || window.HandsontableUnsavedGuard.allow(specialId));
    }
    async function request(url, data, method = 'POST') {
        const response = await fetch(url, {
            method, credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            ...(method === 'GET' ? {} : { body: JSON.stringify({ entry: config.entry, user: config.user, ...data }) }),
        });
        const payload = await response.json();
        if (!response.ok || payload.result === 'error') {
            const error = new Error(payload.message || payload.datasavenote || `操作失敗（HTTP ${response.status}）`);
            error.payload = payload;
            throw error;
        }
        return payload;
    }
    const blankRecruit = () => ({ date: '', trap, plot: '', tag: '', csp: '', ht: '', cotno: '', leafno: '', recruit: 'R', sprout: 'FALSE', x: '', y: '', note: '', tofix: false });
    const blankRoll = () => ({ date: '', trap: '', plot: '', tag: '', note: '' });
    const active = (row) => ['date', 'plot', 'tag', 'csp', 'ht', 'cotno', 'leafno', 'x', 'y', 'note'].some((field) => String(row[field] ?? '').trim() !== '');
    const activeRoll = (row) => active(row) || String(row.trap ?? '').trim() !== '';
    function definitions(type) {
        const date = { data: 'date', type: 'date', dateFormat: 'YYYY-MM-DD', correctFormat: false, allowInvalid: true };
        const number = (data) => ({ data, type: 'numeric', allowInvalid: true });
        const choice = (data, source) => ({ data, type: 'dropdown', source, allowInvalid: true });
        const csp = { data: 'csp', type: 'autocomplete', source: species, strict: false, visibleRows: 10 };
        if (type === 'cov') return [date, { data: 'trap', readOnly: true }, { data: 'plot', readOnly: true }, number('cov'), choice('canopy', ['U', 'I', 'G']), { data: 'note' }];
        if (type === 'roll') return [date, { data: 'trap' }, { data: 'plot' }, { data: 'tag' }, { data: 'note' }, { data: 'delete', readOnly: true }];
        const common = [date, { data: 'trap' }, { data: 'plot' }, { data: 'tag' }, csp, number('ht'), number('cotno'), number('leafno')];
        if (type === 'data') common.push(choice('status', ['A', 'G', 'D', 'N']));
        common.push(type === 'data' ? { data: 'recruit' } : choice('recruit', ['R', 'O', 'T']), type === 'data' ? { data: 'sprout' } : choice('sprout', ['FALSE', 'TRUE']), number('x'), number('y'), { data: 'note' });
        common.push(type === 'data' ? { data: 'alternotetable', readOnly: true } : { data: 'tofix', type: 'checkbox', checkedTemplate: true, uncheckedTemplate: false });
        return common;
    }
    function replace(grid, rows, clean = true, page) {
        if (!grid) return;
        const savedCells = clean ? grid.session.savedCellsForRows(rows, { fields: grid.columns.filter((column) => !['alternotetable', 'delete'].includes(column.data)).map((column) => column.data) }) : [];
        const normalized = rows.map((row) => ({ ...row, date: row.date === '0000-00-00' ? '' : row.date }));
        if (grid.pagination) {
            grid.pagination.replace(normalized, { sync: false });
            grid.pagination.setPage(page || grid.pagination.page(), undefined, { sync: false });
            grid.navigation.render(grid.pagination.page(), { force: true, sync: false });
        } else grid.hot.loadData(normalized);
        grid.session.replaceDraft(normalized, { clean });
        if (clean) grid.session.setSavedCells(savedCells);
        grid.hot.render();
        const total = document.getElementById(`${grid.id}-total`);
        if (total) total.textContent = `共有 ${normalized.length} 筆資料。`;
        if (grid.type === 'data') {
            document.getElementById('seedling-entry-main').hidden = !normalized.length;
            document.getElementById('seedling-entry-empty').hidden = Boolean(normalized.length);
        }
    }
    function focus(grid, errors) {
        grid.session.setErrors(errors);
        grid.hot.render();
        if (grid.pagination) grid.pagination.focusFirstError(grid.session, grid.columns, (page) => grid.navigation.render(page, { force: true }));
        else grid.session.focusFirstError(grid.columns);
    }
    function build(type, rows) {
        const id = `fushan-seedling-entry${config.entry}-${type}-${trap}-grid`;
        const element = document.getElementById(id);
        if (!element) return;
        element.classList.add('handsontable-expanded-grid');
        const columns = definitions(type);
        const widths = {
            cov: [120, 50, 50, 80, 120, 200],
            data: [120, 40, 40, 100, 120, 50, 50, 50, 50, 50, 65, 35, 35, 160, 180],
            recruit: [120, 40, 40, 100, 120, 50, 50, 50, 50, 100, 35, 35, 160, 60],
            roll: [120, 50, 50, 100, 200, 50],
        }[type];
        window.HandsontableEntryLayout.sizePanel(element, window.HandsontableEntryLayout.tableWidth(widths));
        const grid = { id, type, columns, session: window.HandsontableEntrySession.create(id, { rows }) };
        if (type === 'data') grid.pagination = window.HandsontablePaginationDraft.create({ rows, pageSize: 20 });
        const initialRows = grid.pagination ? grid.pagination.setPage(1) : rows;
        grid.hot = new Handsontable(element, {
            data: initialRows, columns, colWidths: widths,
            colHeaders: columns.map((column) => ({ date: 'Date', trap: 'Trap', plot: 'Plot', tag: 'Tag', csp: '種類', cov: '覆蓋度', canopy: '樣區上方光度', ht: '長度', cotno: '子葉', leafno: '真葉', status: '狀態', recruit: '新增', sprout: '萌蘗', note: 'Note', alternotetable: '特殊修改', tofix: '漏資料', delete: '' }[column.data] ?? column.data)),
            rowHeaders: (row) => (grid.pagination?.absoluteRow(row) ?? row) + 1,
            rowHeaderWidth: window.HandsontableEntryLayout.rowHeaderWidth,
            width: window.HandsontableEntryLayout.tableWidth(widths),
            ...window.HandsontableEntryLayout.expandedSettings(initialRows.length),
            minSpareRows: type === 'roll' ? 1 : 0,
            ...(type === 'roll' ? { dataSchema: blankRoll } : type === 'recruit' ? { dataSchema: blankRecruit } : {}),
            stretchH: 'none', contextMenu: type === 'recruit' ? ['row_above', 'row_below', 'remove_row'] : false, licenseKey: 'non-commercial-and-evaluation',
            cells(row, col) {
                const field = columns[col]?.data;
                const record = this.instance.getSourceDataAtRow(row) || {};
                const absoluteRow = grid.pagination?.absoluteRow(row) ?? row;
                const classes = [window.HandsontableEntryLayout.noteCellClass(field), grid.session.editedCellClass(absoluteRow, field), grid.session.savedCellClass(record.id, field)];
                if (field === 'tofix') classes.push('htCenter');
                if (type === 'data' && field === 'alternotetable') classes.push('data-entry-special-cell');
                if (grid.session.hasError(absoluteRow, field)) classes.push('data-entry-error-cell');
                // 每次重繪都明確還原欄位權限，避免處理中 readOnly 留在 cell metadata。
                const properties = { className: classes.filter(Boolean).join(' '), readOnly: Boolean(columns[col]?.readOnly) };
                if (type === 'data') {
                    if (['trap', 'plot', 'tag', 'csp', 'recruit', 'sprout'].includes(field)) properties.readOnly = record.source_id != null;
                    if (['x', 'y'].includes(field)) properties.readOnly = String(record.sprout) === 'TRUE';
                }
                if (type === 'data' && field === 'status' && record.source_id == null) properties.readOnly = true;
                if (grid.session.isSaving()) properties.readOnly = true;
                if ((type === 'data' && field === 'alternotetable') || (type === 'roll' && field === 'delete')) {
                    properties.renderer = function (hot, td, rowIndex, columnIndex, prop, value, cellProperties) {
                        Handsontable.renderers.TextRenderer(hot, td, rowIndex, columnIndex, prop, '', cellProperties);
                        Handsontable.dom.empty(td);
                        const removable = type === 'roll' || (record.source_id == null && !record.alternote);
                        if (type === 'roll' && !record.id) return td;
                        const button = removable
                            ? window.HandsontableEntryLayout.createDeleteButton(() => remove(type, record), {
                                label: `刪除 ${record.tag} ${type === 'roll' ? '撿到環' : '新增小苗'}資料`,
                                disabled: grid.session.isSaving(),
                            })
                            : window.HandsontableSpecialModification.createButton(() => openSpecial(record), {
                                title: '特殊修改（會先儲存主表）', disabled: grid.session.isSaving(),
                            });
                        td.append(button);
                        if (!removable && record.alternote) td.append(document.createTextNode(String(record.alternote)));
                        return td;
                    };
                }
                return properties;
            },
            afterCreateRow(index, amount, source) {
                if (source === 'loadData' || type !== 'recruit') return;
                grid.session.markDirty();
            },
            afterRemoveRow() { grid.session.markDirty(); },
            afterChange(changes, source) {
                grid.session.markChanges(changes, source, { resolveRow: (row) => grid.pagination?.absoluteRow(row) ?? row });
            },
        });
        window.HandsontableEntryLayout.bindDropdowns(grid.hot);
        grid.session.bind(grid.hot);
        if (grid.pagination) {
            grid.pagination.bind(grid.hot);
            grid.navigation = grid.pagination.bindNavigation({ id, render(visible) {
                grid.hot.updateSettings(window.HandsontableEntryLayout.expandedSettings(visible.length));
                grid.hot.loadData(visible);
            } });
            grid.navigation.render(1, { force: true, sync: false });
        }
        document.querySelectorAll('[data-data-entry-save]').forEach((button) => {
            if (button.dataset.dataEntrySave === id) button.onclick = () => save(type);
        });
        grids.set(type, grid);
        replace(grid, rows);
    }
    function saveState(grid) {
        return {
            buttons: document.querySelectorAll(`[data-data-entry-save="${grid.id}"]`),
            setSaving: (value) => { grid.session.setSaving(value); grid.hot.updateSettings({ readOnly: value }); },
            feedback: (message, tone) => ['feedback', 'feedback-top'].forEach((suffix) => feedback(`${grid.id}-${suffix}`, message, tone)),
        };
    }
    async function save(type) {
        const grid = grids.get(type);
        if (!grid || [...grids.values()].some((item) => item.session.isSaving()) || special?.session.isSaving() || navigating) return false;
        if (type === 'recruit') grids.get('data').hot.getActiveEditor()?.finishEditing();
        if (type === 'recruit' && !window.HandsontableUnsavedGuard.allow(grids.get('data').id, { message: '請先儲存主表，再儲存新增苗。' })) return false;
        grid.hot.getActiveEditor()?.finishEditing();
        let rows = grid.pagination ? grid.pagination.rows() : grid.session.rows();
        if (type === 'data' && rows.length === 0) return true;
        const submittedRows = rows;
        if (type === 'roll') rows = rows.filter((row) => row.id || activeRoll(row)).map(({ date, trap, plot, tag, note, id }) => ({ date, trap, plot, tag, note, ...(id ? { id } : {}) }));
        const errors = [];
        rows.forEach((row, index) => {
            const value = String(row.date || '');
            if (!value) return;
            const parsed = new Date(`${value}T00:00:00Z`);
            if (!/^\d{4}-\d{2}-\d{2}$/.test(value) || Number.isNaN(parsed.getTime()) || parsed.toISOString().slice(0, 10) !== value) errors.push({ row: index, field: 'date', message: '請填寫有效的 YYYY-MM-DD 日期。' });
        });
        if (type === 'recruit' || type === 'roll') rows.forEach((row, index) => {
            if (!(type === 'roll' ? activeRoll(row) : active(row))) return;
            for (const field of ['date', 'trap', 'plot', 'tag']) if (!String(row[field] ?? '').trim()) errors.push({ row: index, field, message: `${field} 不可空白` });
        });
        rows.forEach((row, index) => {
            grid.columns.forEach((definition, column) => {
                const value = row[definition.data];
                const label = grid.hot.getColHeader(column);
                if (definition.type === 'dropdown' && value !== '' && value !== null && value !== undefined
                    && !definition.source.includes(String(value))) {
                    errors.push({ row: index, field: definition.data, message: `${label} 請使用選單中的值。` });
                }
                if (definition.type === 'numeric') {
                    Handsontable.validators.getValidator('numeric').call({ allowEmpty: true }, value, (valid) => {
                        if (!valid) errors.push({ row: index, field: definition.data, message: `${label} 請輸入數字。` });
                    });
                }
            });
        });
        if (errors.length) {
            if (type === 'roll') errors.forEach((error) => { error.row = submittedRows.indexOf(submittedRows.filter((row) => row.id || activeRoll(row))[error.row]); });
            focus(grid, errors); saveState(grid).feedback(errors[0].message, 'error'); return false;
        }
        const state = saveState(grid);
        window.DataEntrySaveState.begin(state);
        try {
            const url = type === 'roll' ? `${routes.slrollBase}/${config.entry}/${encodeURIComponent(trap)}` : routes[{ cov: 'saveCov', data: 'saveData', recruit: 'saveRecruit' }[type]];
            const result = await request(url, { data: rows, ...(type === 'roll' ? { all_traps: true } : {}), thispage: grid.pagination?.page() || 1, pps: grids.get('data').pagination.pageSize() });
            const noteKey = { cov: 'covsavenote', data: 'datasavenote', recruit: 'recruitsavenote', roll: 'slrollsavenote' }[type];
            const failed = result[`${noteKey}_type`] === 'error' || result.errors?.length > 0;
            if (type === 'recruit') {
                if (!result.recruit?.length || String(result.recruit[0].trap) === trap) replace(grids.get('data'), result.recruit || [], true, result.thispage);
                const remaining = Array.from({ length: Math.max(20, rows.length) }, (_, index) => ({ ...blankRecruit(), ...(result.nonsavelist?.[index] || {}) }));
                replace(grid, remaining, !failed);
            } else if (!failed) {
                replace(grid, type === 'cov' ? result.covs : type === 'data' ? result.data : [...result.data, ...Array.from({ length: 5 }, blankRoll)]);
            } else if (type === 'roll' && result.errors?.length) {
                // 前段可能已新增，僅保留未儲存的尾段，避免重試重複新增。
                const merged = result.data.map((row) => ({ ...row }));
                const positions = new Map();
                rows.slice(result.errors[0].row).forEach((row, offset) => {
                    const originalIndex = result.errors[0].row + offset;
                    const existingIndex = row.id ? merged.findIndex((saved) => String(saved.id) === String(row.id)) : -1;
                    const index = existingIndex >= 0 ? existingIndex : merged.length;
                    merged[index] = row;
                    positions.set(originalIndex, index);
                });
                replace(grid, [...merged, ...Array.from({ length: 5 }, blankRoll)], false);
                result.errors = result.errors.map((error) => ({ ...error, row: positions.get(error.row) }));
            }
            if (failed) {
                grid.session.markDirty(); focus(grid, result.errors || []);
            }
            window.DataEntrySaveState.message(state, result[noteKey] || '資料已儲存', failed ? 'error' : (result.warnings?.length ? 'warning' : 'success'));
            return !failed;
        } catch (error) {
            grid.session.markDirty();
            focus(grid, error.payload?.errors || []);
            window.DataEntrySaveState.fail(state, error);
            return false;
        } finally { window.DataEntrySaveState.finish(state); }
    }
    async function remove(type, record) {
        const grid = grids.get(type);
        if (!allowAll() || !confirm(`確定刪除 ${record.tag} ${type === 'roll' ? '撿到環' : '新增小苗'}資料？`)) return;
        const state = saveState(grid);
        window.DataEntrySaveState.begin(state);
        try {
            const url = type === 'roll'
                ? `${routes.slrollBase}/${encodeURIComponent(record.tag)}/${record.id}/${config.entry}/${encodeURIComponent(trap)}`
                : `${routes.dataDeleteBase}/${encodeURIComponent(record.tag)}/${config.entry}/${grid.pagination.page()}`;
            const result = await request(url, type === 'roll' ? { all_traps: true } : {}, 'DELETE');
            replace(grid, type === 'roll' ? [...result.data, ...Array.from({ length: 5 }, blankRoll)] : result.recruit);
            window.DataEntrySaveState.message(state, result[type === 'roll' ? 'slrollsavenote' : 'datasavenote'], 'success');
        } catch (error) { window.DataEntrySaveState.fail(state, error); }
        finally { window.DataEntrySaveState.finish(state); }
    }
    async function openSpecial(record) {
        if (navigating || special?.session.isSaving()) return;
        if (!await save('data')) return;
        navigating = true;
        try {
            const result = await request(`${routes.alternoteBase}/${encodeURIComponent(record.tag)}/${config.entry}/${grids.get('data').pagination.page()}`, {}, 'GET');
            special?.session.destroy();
            special = { tag: record.tag, id: result.alterdata.id, session: window.HandsontableEntrySession.create(specialId) };
            document.getElementById('seedling-entry-special-target').textContent = record.tag;
            document.getElementById('seedling-entry-special-rows').replaceChildren();
            Object.entries(result.alterdata).forEach(([field, value]) => { if (field !== 'id' && value !== '' && value !== null) addSpecialRow(field, value); });
            if (!document.getElementById('seedling-entry-special-rows').children.length) addSpecialRow();
            special.session.markClean();
            document.querySelector('[data-seedling-special-delete]').hidden = result.havedata !== 'yes' && !Object.entries(result.alterdata).some(([field, value]) => field !== 'id' && value !== '' && value !== null);
            feedback('seedling-entry-special-feedback', '');
            window.HandsontableSpecialModification.open(specialId);
        } catch (error) { feedback('seedling-entry-feedback', error.message, 'error'); }
        finally { navigating = false; }
    }
    function addSpecialRow(field = '', value = '') {
        if (special?.session.isSaving()) return;
        const row = document.createElement('div'); row.className = 'data-entry-special-fields__row';
        const select = document.createElement('select'); select.setAttribute('aria-label', '修改欄位');
        const placeholder = document.createElement('option'); placeholder.value = ''; placeholder.textContent = '選擇欄位'; select.append(placeholder);
        [...new Set([...fields, ...(field ? [field] : [])])].forEach((key) => {
            const option = document.createElement('option'); option.value = key; option.textContent = key === 'csp' ? '種類' : key; select.append(option);
        });
        select.value = field;
        const input = document.createElement('input'); input.type = 'text'; input.value = value; input.setAttribute('aria-label', '修改值');
        const removeButton = document.createElement('button'); removeButton.type = 'button'; removeButton.textContent = 'X'; removeButton.className = 'data-entry-special-fields__remove'; removeButton.setAttribute('aria-label', '移除此項');
        removeButton.onclick = () => { if (!special.session.isSaving()) { row.remove(); refreshSpecialRows(); special.session.markDirty(); } };
        select.onchange = input.oninput = () => special.session.markDirty();
        row.append(select, input, removeButton);
        document.getElementById('seedling-entry-special-rows').append(row);
        special.session.markDirty();
        refreshSpecialRows();
    }
    function refreshSpecialRows() {
        const rows = document.getElementById('seedling-entry-special-rows').children;
        Array.from(rows).forEach((row) => row.querySelector('button').classList.toggle('is-placeholder', rows.length === 1));
    }
    async function saveSpecial(deleting = false) {
        if (!special || special.session.isSaving()) return;
        if (deleting && !confirm('確定刪除此筆特殊修改？')) return;
        const data = { id: special.id };
        const selected = new Set();
        if (!deleting) for (const row of document.getElementById('seedling-entry-special-rows').children) {
            const key = row.querySelector('select').value;
            if (!key) {
                if (!row.querySelector('input').value.trim()) continue;
                feedback('seedling-entry-special-feedback', '請選擇要修改的欄位。', 'error'); return;
            }
            if (selected.has(key)) { feedback('seedling-entry-special-feedback', '同一欄位請只填一項。', 'error'); return; }
            selected.add(key); data[key] = row.querySelector('input').value;
        }
        const state = {
            buttons: document.querySelectorAll('[data-seedling-special-save], [data-seedling-special-delete]'),
            setSaving(value) { special.session.setSaving(value); document.querySelectorAll('#seedling-entry-special-rows input, #seedling-entry-special-rows select').forEach((input) => { input.disabled = value; }); },
            feedback: (message, tone) => feedback('seedling-entry-special-feedback', message, tone),
        };
        window.DataEntrySaveState.begin(state);
        try {
            const page = grids.get('data').pagination.page();
            const result = await request(deleting ? `${routes.alterDeleteBase}/${encodeURIComponent(special.tag)}/${config.entry}/${page}` : routes.alternoteSave, { data: [data], thispage: page }, deleting ? 'DELETE' : 'POST');
            replace(grids.get('data'), result.data);
            special.session.setSaving(false);
            special.session.markClean();
            document.getElementById('seedling-entry-special-rows').replaceChildren();
            Object.entries(deleting ? {} : data).forEach(([field, value]) => { if (field !== 'id' && value !== '') addSpecialRow(field, value); });
            if (!document.getElementById('seedling-entry-special-rows').children.length) addSpecialRow();
            document.querySelector('[data-seedling-special-delete]').hidden = deleting || !Object.entries(data).some(([field, value]) => field !== 'id' && value !== '');
            special.session.markClean();
            window.DataEntrySaveState.message(state, result.datasavenote, 'success');
        } catch (error) { window.DataEntrySaveState.fail(state, error); }
        finally { window.DataEntrySaveState.finish(state); }
    }
    window.SeedlingEntry = {
        async navigate(target, trigger) {
            if (!target || String(target) === String(trap) || !allowAll()) { if (trigger) trigger.value = trap; return; }
            const root = document.getElementById('seedling-trap-selector').closest('[wire\\:id]');
            navigating = true;
            try {
                await window.WorkUnitNavigator.navigate(grids.get('data')?.id || 'seedling-entry', target, { component: window.Livewire.find(root.getAttribute('wire:id')), method: 'searchtrap', trigger, currentValue: trap });
            } catch (error) { feedback('seedling-entry-feedback', '載入失敗，請重新選擇樣站。', 'error'); if (trigger) trigger.value = trap; }
            finally { navigating = false; }
        },
        pageSize(select) {
            const grid = grids.get('data');
            grid.hot.getActiveEditor()?.finishEditing();
            if (grid.session.isSaving() || !window.HandsontableUnsavedGuard.allow(grid.id)) { select.value = grid.pagination.pageSize(); return; }
            grid.pagination.setPage(1, Number(select.value));
            grid.navigation.render(1, { force: true, sync: false });
        },
        toggle(type) {
            if (navigating || grids.get(type).session.isSaving()) return;
            const panel = document.getElementById(`seedling-entry-${type}`);
            if (!panel.hidden && !window.HandsontableUnsavedGuard.allow(grids.get(type).id)) return;
            panel.hidden = !panel.hidden;
            if (!panel.hidden) grids.get(type).hot.refreshDimensions();
        },
        clearRecruit() {
            const grid = grids.get('recruit');
            if (navigating || grid.session.isSaving() || !confirm('確定清空新增苗表單？尚未儲存的內容會清除。')) return;
            replace(grid, Array.from({ length: 20 }, blankRecruit));
        },
        addSpecialRow, saveSpecial: () => saveSpecial(), deleteSpecial: () => saveSpecial(true),
        async finish(button) {
            if (!allowAll() || !confirm('確定本次小苗資料已輸入完成？')) return;
            button.disabled = true;
            navigating = true;
            const errors = document.getElementById('seedling-entry-finish-errors');
            errors?.replaceChildren();
            if (errors) errors.hidden = true;
            try {
                const result = await request(`${routes.finishBase}/${config.entry}`, {});
                feedback('seedling-entry-finish-feedback', result.finishnote, result.finishnote_type);
                (result.errors || []).forEach((error) => {
                    const item = document.createElement('li');
                    item.textContent = error.message;
                    errors?.append(item);
                });
                if (errors) errors.hidden = !errors.childElementCount;
            } catch (error) { feedback('seedling-entry-finish-feedback', error.message, 'error'); }
            finally { button.disabled = false; navigating = false; }
        },
    };
    window.addEventListener('seedling-entry-data', (event) => {
        const data = event.detail;
        requestAnimationFrame(() => {
            grids.forEach((grid) => { grid.session.destroy(); grid.hot.destroy(); }); grids.clear();
            special?.session.destroy(); special = null;
            trap = String(data.covs[0]?.trap ?? data.record[0]?.trap ?? '');
            // 選單曾由使用者選取後，僅更新 option 的 selected 屬性未必會同步目前值。
            const selector = document.getElementById('seedling-trap-selector');
            if (selector) selector.value = trap;
            maxid = Number(data.maxid); species = data.csplist || [];
            build('cov', data.covs);
            build('data', data.record[0]?.tag === '無' ? [] : data.record);
            build('recruit', Array.from({ length: 20 }, blankRecruit));
            build('roll', [...data.slroll, ...Array.from({ length: 5 }, blankRoll)]);
            const dialog = document.getElementById(specialId);
            dialog.oncancel = (event) => { event.preventDefault(); window.HandsontableSpecialModification.close(specialId); };
            if (!dialog.dataset.seedlingCloseGuard) dialog.addEventListener('data-entry-special:before-close', (event) => { if (special?.session.isSaving() || (special && !window.HandsontableUnsavedGuard.allow(specialId))) event.preventDefault(); });
            dialog.dataset.seedlingCloseGuard = 'true';
        });
    });
    document.addEventListener('click', (event) => {
        const link = event.target.closest('.listlink');
        if (link?.getAttribute('type')) { event.preventDefault(); if (allowAll()) location.href = `${routes.base}/${link.getAttribute('type')}`; }
    });
    if (typeof window.handleHoverEvents === 'function') {
        window.handleHoverEvents('.list4', '.list4inner');
        window.handleHoverEvents('.list3', '.list3inner');
    }
})();
