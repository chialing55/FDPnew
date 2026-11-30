(function () {
  const defaultMessage = '目前有尚未儲存的修改，請先按儲存再切換。';

  function feedbackElements(id) {
    const container = document.getElementById(id);
    const wrap = container?.closest('[data-entry-grid], .data-entry-grid-wrap, .seedstable, .workspace-entry-table-panel');
    const elements = [
      document.getElementById(`${id}-feedback-top`),
      document.getElementById(`${id}-feedback`),
      ...(wrap ? Array.from(wrap.querySelectorAll('[data-entry-feedback], .seedssavenote, .datasavenote, .app-feedback-note')) : []),
    ].filter(Boolean);

    return [...new Set(elements)];
  }

  function show(id, message = defaultMessage) {
    const elements = feedbackElements(id);
    elements.forEach((element) => {
      element.textContent = message;
      element.classList.remove(
        'app-feedback-note--success',
        'app-feedback-note--error',
        'app-feedback-note--info'
      );
      element.classList.add('app-feedback-note--warning');
    });

    return false;
  }

  function allow(id, options = {}) {
    const session = window.HandsontableEntrySession?.get(id);
    if (!session?.isDirty()) return true;
    return show(id, options.message || defaultMessage);
  }

  async function run(id, action, options = {}) {
    if (!allow(id, options)) return false;
    await action();
    return true;
  }

  window.HandsontableUnsavedGuard = { allow, run, show, defaultMessage };
})();
