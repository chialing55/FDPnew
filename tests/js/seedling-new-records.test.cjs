const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function environment(filterBranch = false, shape = "records") {
    const source = fs.readFileSync('public/js/seedling.js', 'utf8');
    const events = new Map();
    const canonical = [
        { record_id: 1, tag: '4229', census: 37, note: '原主幹' },
        { record_id: 2, tag: '4229.1', census: 60, note: '原分支' },
    ];
    const data = new Map([['canonical-rows', canonical], ['census-periods', [{ census: 60, year: 2026, month: 2 }]]]);
    const container = {
        0: {}, data(key, value) { if (arguments.length === 1) return data.get(key); data.set(key, value); return this; },
        attr: () => 'records', empty() {}, css() {}, toggleClass() {}, addClass() {},
        closest() { return { data: () => false }; },
        trigger(name, args) { (events.get(name) || []).forEach((fn) => fn({}, ...args)); },
    };
    events.set('seedling-records-added', [(_, rows) => rows.forEach((row) => {
        if (!canonical.includes(row)) canonical.push(row);
    })]);
    function Handsontable(element, options) {
        this.options = options;
        // Installed Handsontable returns a copy here, not its backing row object.
        this.getSourceDataAtRow = (index) => ({ ...options.data[index] });
        this.setDataAtRowProp = (changes) => changes.forEach(([row, field, value]) => { options.data[row][field] = value; });
        this.render = () => {};
    }
    const context = vm.createContext({
        Handsontable, requestAnimationFrame() {}, buildSeedlingUpdateColumns: () => [],
        seedlingUpdateRowDeleted: (row) => Boolean(row.deleted_at),
        window: { HandsontableEntryLayout: { tableWidth: () => 100, expandedSettings: () => ({}), bindDropdowns() {}, noteCellClass: () => "" } },
    });
    const start = source.indexOf('function buildSeedlingUpdateColumns(');
    const end = source.indexOf('\nfunction deleteSeedlingUpdateRows', start);
    vm.runInContext(source.slice(start, end), context);
    const visible = filterBranch ? canonical.filter((row) => row.tag === '4229.1') : [...canonical];
    const hot = context.seedlingUpdateTable(container, visible, [], true, shape);
    const insert = (index) => {
        const row = { ...hot.options.dataSchema };
        visible.splice(index, 0, row);
        hot.options.afterCreateRow.call(hot, index, 1, 'ContextMenu.rowAbove');
        return row;
    };
    return { hot, canonical, visible, insert };
}

test('inserted record retains edited values in the complete save draft', () => {
    const { insert, canonical, hot } = environment();
    const row = insert(1);
    Object.assign(row, { census: 60, tag: '4229', date: '2026-02-04', ht: -2, cotno: -2, leafno: -2, recruit: 'S', status: 'A' });
    hot.options.afterChange.call(hot, [[1, 'census', null, 60]], 'edit');
    assert.equal(canonical[2], row);
    assert.equal(canonical[2].year, 2026);
    assert.equal(canonical[2].month, 2);
    assert.equal(canonical[2].date, '2026-02-04');
    assert.equal(canonical[2]._new_record, true);
    assert.equal(canonical[0].note, '原主幹');
});

test('filtered insertion and multiple inserted rows keep their own backing objects', () => {
    const { insert, canonical, visible, hot } = environment(true);
    const first = insert(0);
    const second = insert(1);
    first.tag = '4229'; first.date = '2026-02-04';
    second.tag = '4229.2'; second.date = '2026-02-05';
    assert.equal(canonical[2], first);
    assert.equal(canonical[3], second);
    assert.notEqual(first, second);
    const headers = hot.options.columns;
    assert.equal(hot.options.cells(0, headers.findIndex((column) => column.data === 'tag')).readOnly, false);
    assert.equal(visible[0], canonical[2]);
    const savedDraft = JSON.parse(JSON.stringify(canonical));
    assert.equal(savedDraft[2].date, '2026-02-04');
    assert.equal(savedDraft[3].date, '2026-02-05');
});


test('work table exposes every business field except census and keeps identifiers read-only', () => {
    const { hot } = environment(false, 'work');
    const editable = ['year', 'month', 'date', 'trap', 'plot', 'tag', 'mtag', 'csp', 'ht', 'cotno', 'leafno', 'ind', 'recruit', 'status', 'sprout', 'x', 'y', 'note', 'alternote', 'alternote_completed'];
    for (const field of [...editable, 'census', 'work_id', 'source', 'original_tag']) {
        const column = hot.options.columns.findIndex((item) => item.data === field);
        assert.notEqual(column, -1);
        assert.equal(hot.options.cells(0, column).readOnly, !editable.includes(field), field);
        if (editable.includes(field)) assert.equal(hot.options.hiddenColumns.columns.includes(column), false, field);
    }
    assert.equal(hot.options.contextMenu, false);
});
