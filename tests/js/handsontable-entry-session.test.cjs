const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function environment(storage = new Map()) {
    const window = { addEventListener() {}, sessionStorage: {
        getItem: (key) => storage.get(key) || null,
        setItem: (key, value) => storage.set(key, value),
        removeItem: (key) => storage.delete(key),
    } };
    const context = { window, document: { getElementById: () => null } };
    vm.createContext(context);
    vm.runInContext(fs.readFileSync('public/js/handsontable-entry-session.js', 'utf8'), context);
    return { api: window.HandsontableEntrySession, context, storage };
}

test('filtered edits retain the complete draft and markers across rebinding; reverting clears marker', () => {
    const { api } = environment();
    const rows = [{ id: 1, note: 'first' }, { id: 2, note: 'second' }];
    const session = api.create('records', { rows, readRows: () => rows });
    session.bind({ getSourceData: () => [rows[1]], render() {} });
    rows[1].note = 'changed';
    session.markChanges([[0, 'note', 'second', 'changed']], 'edit', { resolveRow: () => 1 });
    assert.equal(session.rows().length, 2);
    assert.equal(session.isEdited(1, 'note'), true);
    let selected;
    session.bind({ render() {}, countRows: () => 1, selectCell: (...cell) => { selected = cell; } });
    session.setErrors([{ row: 1, field: 'note', message: 'invalid' }]);
    session.focusFirstError([{ data: 'id' }, { data: 'note' }], { resolveRow: () => 0 });
    assert.deepEqual(selected, [0, 1]);
    rows[1].note = 'second';
    session.markChanges([[0, 'note', 'changed', 'second']], 'edit', { resolveRow: () => 1 });
    assert.equal(session.isEdited(1, 'note'), false);
    session.setDirty(false);
    assert.equal(session.isDirty(), false);
});

test('reload restores failed-save draft, errors and new rows; successful save removes stored draft', () => {
    const env = environment();
    const baseline = [{ id: 1, note: 'old' }];
    const rows = [{ id: 1, note: 'old' }];
    const first = env.api.create('records', { rows, readRows: () => rows, storageKey: 'user:plant:records' });
    rows[0].note = 'unsaved'; rows.push({ _new_record: true, census: 60, tag: 'A' });
    first.markDirty(); first.setErrors([{ row: 1, field: 'date', message: 'required' }]);
    const next = environment(env.storage).api.create('records', { rows: baseline, storageKey: 'user:plant:records' });
    assert.equal(next.restoredRows()[0].note, 'unsaved');
    assert.equal(next.restoredRows()[1].census, 60);
    assert.equal(next.hasError(1, 'date'), true);
    next.markClean(next.restoredRows());
    assert.equal(env.storage.size, 0);
});

test('changed server baseline blocks stale draft restoration and retains it for download', () => {
    const env = environment();
    const rows = [{ id: 1, note: 'old' }];
    const first = env.api.create('records', { rows, readRows: () => rows, storageKey: 'draft' });
    rows[0].note = 'local'; first.markDirty();
    const stored = env.storage.get('draft');
    const next = environment(env.storage).api.create('records', { rows: [{ id: 1, note: 'server' }], storageKey: 'draft' });
    assert.equal(next.hasDraftConflict(), true);
    assert.equal(next.restoredRows(), null);
    next.setDirty(false);
    assert.equal(env.storage.get('draft'), stored);
});

test('seedling adapter retains read-only identity fields and locks edits during save', () => {
    const env = environment();
    const source = fs.readFileSync('public/js/seedling.js', 'utf8');
    const start = source.indexOf('function seedlingUpdateTable(');
    const end = source.indexOf('\nfunction deleteSeedlingUpdateRows', start);
    const data = new Map();
    const container = { 0: {}, data(key, value) { if (arguments.length > 1) { data.set(key, value); return this; } return data.get(key); },
        removeData(key) { data.delete(key); }, empty() {}, css() {}, html() {}, toggleClass() {}, addClass() {},
        closest() { return { data: () => data.get('saving') }; }, trigger() {} };
    env.context.buildSeedlingUpdateColumns = () => [];
    env.context.seedlingUpdateRowDeleted = (row) => Boolean(row.deleted_at);
    env.context.requestAnimationFrame = () => {};
    env.context.window.HandsontableEntryLayout = { tableWidth: () => 600, expandedSettings: () => ({}), noteCellClass: () => '', bindDropdowns() {} };
    env.context.Handsontable = function (_, settings) { Object.assign(this, { settings, render() {}, destroy() {}, getSourceData: () => settings.data }); };
    vm.runInContext(source.slice(start, end), env.context);
    const rows = [{ record_id: 1, census: 60, tag: 'A', note: 'old' }, { _new_record: true, census: 59, tag: 'A' }];
    const session = env.api.create('records', { rows, readRows: () => rows });
    data.set('entry-session', session); data.set('canonical-rows', rows);
    const hot = env.context.seedlingUpdateTable(container, rows, [], true, 'records');
    const columns = hot.settings.columns;
    const col = (field) => columns.findIndex((item) => item.data === field);
    assert.equal(hot.settings.cells(0, col('census')).readOnly, true);
    assert.equal(hot.settings.cells(1, col('census')).readOnly, false);
    assert.equal(hot.settings.cells(1, col('year')).readOnly, true);
    rows[0].note = 'changed';
    hot.settings.afterChange.call(hot, [[0, 'note', 'old', 'changed']], 'edit');
    const filtered = env.context.seedlingUpdateTable(container, [rows[0]], [], true, 'records');
    assert.match(filtered.settings.cells(0, col('note')).className, /handsontable-edited-cell/);
    session.setErrors([{ row: 0, field: 'note', message: 'invalid' }]);
    assert.match(filtered.settings.cells(0, col('note')).className, /htInvalid/);
    data.set('saving', true);
    assert.equal(filtered.settings.beforeChange(), false);
    assert.equal(filtered.settings.beforeCreateRow(), false);
});


test('existing paginated sessions do not implicitly replace their full draft with the visible page', () => {
    const { api } = environment();
    const session = api.create('existing-grid', { rows: [{ id: 1 }, { id: 2 }] });
    session.bind({ render() {}, getSourceData() { throw new Error('Unexpected partial-page synchronization'); } });
    session.markChanges([[0, 'note', '', 'new']], 'edit');
    session.markDirty();
    session.setErrors([{ row: 1, field: 'note', message: 'invalid' }]);
    assert.equal(session.isDirty(), true);
    assert.equal(session.hasError(1, 'note'), true);
});
