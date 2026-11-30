(function () {
    if (!window.DataEntryGrid) return;

    window.DataEntryGrid.registerBehavior('seedling-experiment', {
        afterChange({ changes, hot, definitions, state }) {
            if (state.applyingStatus) return;

            const statusChanges = changes.filter((change) => change[1] === 'status');
            if (statusChanges.length === 0) return;

            const definedFields = new Set(definitions.map((definition) => definition.data));
            state.applyingStatus = true;

            statusChanges.forEach(([row, , , status]) => {
                const normalized = String(status || '').toUpperCase();
                if (normalized === 'D' || normalized === 'G') {
                    ['length', 'cotyledon_count', 'leaf_count']
                        .filter((field) => definedFields.has(field))
                        .forEach((field) => hot.setDataAtRowProp(row, field, -4, 'status-rule'));
                    return;
                }

                if (normalized !== 'A') return;

                ['length', 'leaf_count'].forEach((field) => {
                    if (Number(hot.getSourceDataAtRow(row)[field]) === -4) {
                        hot.setDataAtRowProp(row, field, '', 'status-rule');
                    }
                });

                if (
                    definedFields.has('cotyledon_count')
                    && Number(hot.getSourceDataAtRow(row).cotyledon_count) === -4
                ) {
                    hot.setDataAtRowProp(row, 'cotyledon_count', 0, 'status-rule');
                }
            });

            state.applyingStatus = false;
        },
    });
})();
