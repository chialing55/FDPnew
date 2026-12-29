/** 南仁山樹木健康資料修改：問題格標示、未儲存防護與連動修改確認。 */
(function () {
    if (!window.DataEntryGrid) return;

    const gridId = 'njs-mortality-edit-grid';
    let flags = {};

    function component() {
        const root = document.querySelector('[data-njs-mortality-edit]');
        return root ? window.Livewire.find(root.getAttribute('wire:id')) : null;
    }

    function allowed() {
        const session = window.HandsontableEntrySession.get(gridId);
        if (!session?.isCurrent()) return true;
        if (session.isSaving()) return false;
        return window.HandsontableUnsavedGuard.allow(gridId, { message: '目前有尚未儲存的修改，請先按儲存。' });
    }

    window.DataEntryGrid.registerBehavior('njs-mortality-edit', {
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
        call(method, ...args) {
            if (allowed()) component()?.call(method, ...args);
        },
        select(element, current) {
            if (allowed()) component()?.call('selectTree', Number(element.value));
            else element.value = String(current);
        },
        toggle(element, itemId) {
            if (allowed()) component()?.call('toggleItem', itemId, element.checked);
            else element.checked = !element.checked;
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
                }
            }, 100);
        });
    });
})();
