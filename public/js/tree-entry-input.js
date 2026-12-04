(function () {
    const recruitGrids = new Map();
    window.DataEntryGrid.registerBehavior('tree-entry', {
        cells({ record, field, definition, payload }) {
            const isNew = payload.newRecordStatus !== undefined && String(record?.status) === String(payload.newRecordStatus);
            if (definition.specialModification) {
                return {
                    readOnly: true,
                    renderer(instance, td, row) {
                        Handsontable.renderers.TextRenderer.apply(this, arguments);
                        td.textContent = '';
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'tree-entry-special-button';
                        button.innerHTML = isNew ? '<i class="fa-solid fa-xmark"></i>' : '<i class="fa-regular fa-note-sticky"></i>';
                        button.setAttribute('aria-label', isNew ? '刪除新增植株' : '特殊修改');
                        button.addEventListener('click', async (event) => {
                            event.preventDefault();
                            event.stopPropagation();
                            const recruitId = recruitGrids.get(payload.containerId);
                            if (recruitId && !window.HandsontableUnsavedGuard.allow(recruitId)) return;
                            if (isNew) {
                                if (!window.HandsontableUnsavedGuard.allow(payload.containerId)) return;
                                if (window.HandsontableEntrySession.get(payload.containerId)?.isSaving()
                                    || (recruitId && window.HandsontableEntrySession.get(recruitId)?.isSaving())) return;
                                const target = instance.getSourceDataAtRow(row);
                                if (!window.confirm(`確定刪除新增植株 ${target.stemid}？`)) return;
                                const root = button.closest('[wire\\:id]');
                                const component = root ? Livewire.find(root.getAttribute('wire:id')) : null;
                                if (!component) return;
                                button.disabled = true;
                                try {
                                    await component.call(payload.recruitDeleteMethod || 'deleteRecruit', target.stemid, target.version);
                                } catch (error) {
                                    window.HandsontableUnsavedGuard.show(payload.containerId, '刪除失敗，請稍後重試。');
                                } finally {
                                    button.disabled = false;
                                }
                                return;
                            }
                            window.DataEntryGrid.save(payload.containerId, {
                                force: true, method: 'saveBeforeSpecialModification',
                                args: [instance.getSourceDataAtRow(row).stemid],
                            });
                        });
                        td.appendChild(button);
                        return td;
                    },
                };
            }
            if (payload.newRecordStatus !== undefined && String(record?.status) === String(payload.newRecordStatus) && ['status', 'confirm'].includes(field)) {
                return field === 'status'
                    ? { readOnly: true, type: 'text', renderer: Handsontable.renderers.TextRenderer, validator: null }
                    : { readOnly: true, className: 'tree-entry-locked-cell', renderer(instance, td) { td.textContent = ''; return td; } };
            }
            if (payload.mainStemStatusOnly && field === 'status' && Number(record?.branch) > 0) {
                return { readOnly: true };
            }
            return {};
        },
    });

    window.TreeEntryInput = {
        async navigate(gridId, target, trigger = null, currentValue = undefined) {
            const recruitId = recruitGrids.get(gridId);
            if (recruitId && !window.HandsontableUnsavedGuard.allow(recruitId)) {
                if (trigger && currentValue !== undefined) trigger.value = `${currentValue ?? ''}`;
                return false;
            }
            const navigated = await window.WorkUnitNavigator.navigate(gridId, target, {
                method: 'selectWorkUnit', trigger, currentValue,
            });
            if (navigated && recruitId) {
                const panel = document.getElementById(`${recruitId}-panel`);
                if (panel) panel.style.display = 'none';
                document.querySelector(`[data-tree-recruit-toggle="${recruitId}"]`)?.setAttribute('aria-expanded', 'false');
            }
            return navigated;
        },
        async toggleRecruit(mainGridId, recruitGridId, trigger) {
            const panel = document.getElementById(`${recruitGridId}-panel`);
            if (!panel) return;
            if (panel.style.display !== 'none') {
                if (!window.HandsontableUnsavedGuard.allow(recruitGridId)) return;
                panel.style.display = 'none';
                trigger.setAttribute('aria-expanded', 'false');
                return;
            }
            if (!window.HandsontableUnsavedGuard.allow(mainGridId)) return;
            if (window.HandsontableEntrySession.get(mainGridId)?.isSaving()) return;
            const componentElement = trigger.closest('[wire\\:id]');
            const component = componentElement ? Livewire.find(componentElement.getAttribute('wire:id')) : null;
            if (!component) return;
            trigger.disabled = true;
            try {
                await component.call(trigger.dataset.treeRecruitOpenMethod || 'openRecruit');
                recruitGrids.set(mainGridId, recruitGridId);
            } catch (error) {
                window.HandsontableUnsavedGuard.show(mainGridId, '新增表無法開啟，請稍後重試或聯絡管理員。');
            } finally {
                trigger.disabled = false;
            }
        },
    };

    document.addEventListener('livewire:init', () => {
        Livewire.on('tree-entry-recruit-data', (payload) => {
            window.requestAnimationFrame(() => {
                const panel = document.getElementById(`${payload.containerId}-panel`);
                if (!panel) return;
                panel.style.display = '';
                document.querySelector(`[data-tree-recruit-toggle="${payload.containerId}"]`)?.setAttribute('aria-expanded', 'true');
                recruitGrids.set(payload.mainGridId, payload.containerId);
                window.DataEntryGrid.mount(payload);
            });
        });
    });
})();
