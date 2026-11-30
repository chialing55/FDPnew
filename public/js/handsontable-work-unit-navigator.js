(function () {
  function componentFor(containerId, trigger = null) {
    const element = document.getElementById(containerId)?.closest('[wire\\:id]')
      || trigger?.closest?.('[wire\\:id]');
    if (!element || !window.Livewire) return null;
    return window.Livewire.find(element.getAttribute('wire:id'));
  }

  async function navigate(containerId, target, options = {}) {
    const component = options.component || componentFor(containerId, options.trigger);
    const method = options.method || 'selectPlot';
    if (!component || typeof component.call !== 'function') return false;

    const navigated = await window.HandsontableUnsavedGuard.run(containerId, async () => {
      await component.call(method, target);
    }, {
      message: options.message || '目前工作單位有尚未儲存的修改，請先按儲存再切換。',
    });

    if (!navigated && options.trigger && options.currentValue !== undefined) {
      options.trigger.value = `${options.currentValue}`;
    }
    return navigated;
  }

  window.WorkUnitNavigator = { navigate };
})();
