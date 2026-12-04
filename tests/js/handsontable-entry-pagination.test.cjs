const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

function setup(count, options = {}) {
    let visible = [];
    let allowed = true;
    let selection = null;
    const navigationElement = { hidden: false };
    const elements = {
        'grid-page': {},
        'grid-previous': { closest: () => navigationElement },
        'grid-next': {},
    };
    const context = {
        window: { HandsontableUnsavedGuard: { allow: () => allowed } },
        document: { getElementById: (id) => elements[id] },
    };
    vm.runInNewContext(fs.readFileSync(path.resolve(__dirname, '../../public/js/handsontable-entry-pagination.js'), 'utf8'), context);
    const rows = Array.from({ length: count }, (_, index) => ({ id: index + 1, stemid: 'T' + index + '.0', note: '' }));
    const adapter = context.window.HandsontablePaginationDraft.create({ rows, pageSize: 30, ...options });
    visible = adapter.setPage(1);
    adapter.bind({
        getSourceData: () => visible,
        countRows: () => visible.length,
        selectCell: (row, column) => { selection = [row, column]; },
    });
    const navigation = adapter.bindNavigation({
        id: 'grid', hideWhenSinglePage: true,
        render: (rows) => { visible = rows; },
    });
    navigation.render(1, { force: true });
    return { adapter, navigation, elements, navigationElement, visible: () => visible,
        setAllowed: (value) => { allowed = value; }, selection: () => selection };
}

test('shared pagination hides controls at 30 rows and splits 31/60/63 correctly', () => {
    for (const [count, lengths] of [[30, [30]], [31, [30, 1]], [60, [30, 30]], [63, [30, 30, 3]]]) {
        const grid = setup(count);
        assert.equal(grid.navigationElement.hidden, count <= 30);
        lengths.forEach((length, index) => {
            grid.navigation.render(index + 1);
            assert.equal(grid.visible().length, length);
        });
        assert.equal(grid.elements['grid-next'].disabled, true);
        assert.equal(grid.adapter.rows().length, count);
    }
});

test('shared guard blocks dirty page changes and complete draft retains other pages', () => {
    const grid = setup(63);
    grid.visible()[0].note = 'first page';
    grid.setAllowed(false);
    assert.equal(grid.navigation.render(2), false);
    assert.equal(grid.adapter.page(), 1);
    assert.equal(grid.visible()[0].note, 'first page');
    grid.setAllowed(true);
    grid.navigation.render(2);
    grid.visible()[0].note = 'second page';
    const rows = grid.adapter.rows();
    assert.equal(rows.length, 63);
    assert.equal(rows[0].note, 'first page');
    assert.equal(rows[30].note, 'second page');
});

test('recordKey stemid focuses and marks an error on another page', () => {
    const grid = setup(63, { recordKey: 'stemid' });
    const error = { row: 60, recordKey: 'T60.0', field: 'note' };
    const session = { firstError: () => error, errors: () => [error] };
    grid.setAllowed(false);
    assert.equal(grid.adapter.focusFirstError(session, [{ data: 'note' }], (page) => grid.navigation.render(page, { force: true })), true);
    assert.equal(grid.adapter.page(), 3);
    assert.deepEqual(grid.selection(), [0, 0]);
    assert.equal(grid.adapter.hasError(session, 0, 'note'), true);
    assert.equal(grid.adapter.hasError(session, 1, 'note'), false);
});

test('existing consumers continue to use id as default record key', () => {
    const grid = setup(31);
    const error = { row: 30, recordKey: 31, field: 'note' };
    const session = { firstError: () => error, errors: () => [error] };
    grid.adapter.focusFirstError(session, [{ data: 'note' }], (page) => grid.navigation.render(page, { force: true }));
    assert.equal(grid.adapter.page(), 2);
    assert.equal(grid.adapter.hasError(session, 0, 'note'), true);
});
