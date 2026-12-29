/** 南仁山樹木健康資料修改：問題格標示、未儲存防護與連動修改確認。 */
(function () {
    if (!window.DataEntryGrid) return;

    const gridId = 'njs-mortality-edit-grid';
    let flags = {};

    function component() {
        const root = document.querySelector('[data-njs-mortality-edit]');
        return root ? window.Livewire.find(root.getAttribute('wire:id')) : null;
    }

    const allowed = (proceed, allowDiscard = true) => window.DataEntryGrid.confirmLeave(gridId, { proceed, allowDiscard });

    window.DataEntryGrid.registerBehavior('njs-mortality-edit', {
        describeRecord: (record) => `${record.survey_year} 年分枝 ${record.branch_no}`,
        cells({ record, field, definition, payload }) {
            const classes = [];
            if (definition.readOnly) classes.push('data-entry-readonly-cell');
            if ((flags[record?.id] || []).includes(field)) classes.push('data-entry-flag-cell');
            const index = payload.records.findIndex((row) => row.id === record?.id);
            if (index > 0 && payload.records[index - 1].branch_no !== record.branch_no) classes.push('data-entry-group-start-cell');
            return { className: classes.join(' ') };
        },
    });

    window.NjsMortalityEdit = {
        async call(method, ...args) {
            if (await allowed('前往')) component()?.call(method, ...args);
        },
        async select(element, current) {
            const target = Number(element.value);
            if (await allowed('前往')) component()?.call('selectTree', target);
            else element.value = String(current);
        },
        async toggle(element, itemId) {
            const completed = element.checked;
            if (await allowed(completed ? '勾選完成' : '取消完成', false)) component()?.call('toggleItem', itemId, completed);
            else element.checked = !completed;
        },
    };

    document.addEventListener('livewire:init', () => {
        window.Livewire.on('njs-mortality-edit-flags', (payload) => {
            flags = payload.flags || {};
            window.requestAnimationFrame(() => window.DataEntryGrid.render(gridId));
        });
        window.Livewire.on('njs-mortality-edit-confirm', ({ cascades }) => {
            // 等儲存結果處理完、解除儲存中狀態後再詢問。
            setTimeout(() => {
                const shown = cascades.slice(0, 15).join('\n');
                const more = cascades.length > 15 ? `\n……共 ${cascades.length} 格` : '';
                if (window.confirm(`存活狀態會連動修改下列資料，確定儲存？\n\n${shown}${more}`)) {
                    window.DataEntryGrid.save(gridId, { force: true, args: [true] });
                } else {
                    window.DataEntryGrid.cancelSave(gridId);
                }
            }, 100);
        });
    });
})();
