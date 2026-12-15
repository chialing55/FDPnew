const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function environment(workRows, storage = new Map()) {
    const container = () => ({ attr: () => 'work', data() { return this; } });
    const context = vm.createContext({
        window: { addEventListener() {}, sessionStorage: {
            getItem: (key) => storage.get(key) || null,
            setItem: (key, value) => storage.set(key, value),
            removeItem: (key) => storage.delete(key),
        } }, document: { getElementById: () => null },
        workRows, identityRows: [], masterRows: [],
        individualContainer: container(), identityContainer: container(), masterContainer: container(), workContainer: container(),
        seedlingPage: { context: { user: 'test' } }, from: 'alternote', tag: '3997.10',
        seedlingUpdateRowDeleted: (row) => Boolean(row.deleted_at),
    });
    vm.runInContext(fs.readFileSync('public/js/handsontable-entry-session.js', 'utf8'), context);
    const source = fs.readFileSync('public/js/seedling.js', 'utf8');
    const start = source.indexOf('    const individualRows = [...new Map(identityRows');
    const end = source.indexOf('    const refreshDirty =', start);
    vm.runInContext(source.slice(start, end), context);
    return { context, payload: () => JSON.parse(vm.runInContext('JSON.stringify(buildSavePayload().workRows)', context)) };
}

test('work notes preserve existing content and send only changed fields for the edited row', () => {
    const rows = [
        { work_id: 1, note: '原有備註', alternote: '', alternote_completed: false },
        { work_id: 2, note: '其他列', alternote: '修改', alternote_completed: false },
    ];
    const { payload } = environment(rows);
    assert.deepEqual(payload(), []);
    rows[0].note += '\n補充調查';
    assert.deepEqual(payload(), [{ work_id: 1, note: '原有備註\n補充調查' }]);
    rows[0].note = '原有備註';
    rows[1].alternote_completed = true;
    assert.deepEqual(payload(), [{ work_id: 2, alternote_completed: true }]);
    rows[0].note = '';
    assert.deepEqual(payload()[0], { work_id: 1, note: '' });
});

test('work note draft survives reload and deleted rows are excluded', () => {
    const storage = new Map();
    const original = [{ work_id: 1, note: '原文', alternote: '', alternote_completed: false }];
    const first = environment(structuredClone(original), storage);
    vm.runInContext('workRows[0].note = "原文補充"; groups.work.session.setDirty(true)', first.context);
    const restored = environment(structuredClone(original), storage);
    assert.deepEqual(restored.payload(), [{ work_id: 1, note: '原文補充' }]);
    vm.runInContext('workRows[0].deleted_at = "2026-12-15"', restored.context);
    assert.deepEqual(restored.payload(), []);
});


test('work corrections send all edited fields while census and identity stay protected', () => {
    const rows = [{ work_id: 1, census: 60, tag: '4229.1', mtag: '4229', date: '2026-02-04', ht: 20, note: '保留', alternote_completed: false }];
    const { payload } = environment(rows);
    Object.assign(rows[0], { census: 99, tag: '4229.2', year: 2026, month: 8, ind: 2, sprout: 'TRUE', x: 50, alternote: '修正分支' });
    assert.deepEqual(payload(), [{ work_id: 1, year: 2026, month: 8, tag: '4229.2', ind: 2, sprout: 'TRUE', x: 50, alternote: '修正分支' }]);
    assert.equal(rows[0].note, '保留');
});
