const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

test('validation failure retains the seed draft and exposes row errors without applying a successful response', async () => {
    const rows = [{ trap: '104', csp: '香楠', count: 1 }, { trap: '106', csp: '香桂', count: 12 }];
    const errors = { 'data.0.csp': ['第 1 列的種類不得空白'] };
    const feedback = [];
    const saving = [];
    const marked = [];
    let applied = false;
    const button = { disabled: false };
    const window = { SeedsDataGrid: {
        setErrors: (id, value) => marked.push({ id, value }),
        setSaving: (id, value) => saving.push(value),
    } };
    const context = { window };
    vm.createContext(context);
    for (const file of ['public/js/data-entry-save-state.js', 'public/js/seeds/save-adapter.js']) {
        vm.runInContext(fs.readFileSync(file, 'utf8'), context);
    }
    const result = await window.SeedsSaveAdapter.save({
        gridId: 'seed-grid', buttons: [button],
        feedback: (message, status) => feedback.push({ message, status }),
        submit: async () => { const error = new Error('duplicate'); error.payload = { message: '輸入有誤', errors }; throw error; },
        applyResult: () => { applied = true; rows.splice(0); },
    });
    assert.equal(result, null);
    assert.equal(applied, false);
    assert.equal(rows.length, 2);
    assert.equal(rows[1].count, 12);
    assert.deepEqual(marked.at(-1), { id: 'seed-grid', value: errors });
    assert.deepEqual(saving, [true, false]);
    assert.equal(button.disabled, false);
    assert.match(feedback.at(-1).message, /種類不得空白/);
    assert.equal(feedback.at(-1).status, 'error');
});


test('saved duplicates apply the authoritative rows and show their checknote errors as partial', async () => {
    const calls = [];
    const data = [{ id: 1190, checknote: '重複。' }, { id: 1191, checknote: '重複。' }];
    const result = { ok: true, status: 'partial', message: '資料已儲存，但有 2 筆未通過檢查', data,
        errors: data.map((row, index) => ({ row: index, recordKey: String(row.id), field: 'checknote', message: row.checknote })) };
    const window = { SeedsDataGrid: { setErrors: (id, errors) => calls.push({ type: 'errors', errors }), setSaving() {} } };
    const context = { window }; vm.createContext(context);
    for (const file of ['public/js/data-entry-save-state.js', 'public/js/seeds/save-adapter.js']) {
        vm.runInContext(fs.readFileSync(file, 'utf8'), context);
    }
    const saved = await window.SeedsSaveAdapter.save({ gridId: 'seed-grid', buttons: [],
        feedback: (message, status) => calls.push({ type: 'feedback', message, status }),
        submit: async () => result,
        applyResult: (response) => calls.push({ type: 'applied', rows: response.data }),
    });
    assert.equal(saved, result);
    assert.equal(calls[2].type, 'applied');
    assert.equal(calls[3].type, 'errors');
    assert.equal(calls[3].errors[1].field, 'checknote');
    assert.equal(calls.at(-1).status, 'partial');
});
