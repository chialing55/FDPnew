(function () {
  function dialog(id) {
    return document.getElementById(id);
  }

  function open(id, detail = {}) {
    const element = dialog(id);
    if (!element) return false;
    const event = new CustomEvent('data-entry-special:before-open', {
      bubbles: true,
      cancelable: true,
      detail,
    });
    if (!element.dispatchEvent(event)) return false;
    if (typeof element.showModal === 'function') element.showModal();
    else element.setAttribute('open', '');
    element.dispatchEvent(new CustomEvent('data-entry-special:open', { bubbles: true, detail }));
    return true;
  }

  function close(id, detail = {}) {
    const element = dialog(id);
    if (!element) return false;
    const event = new CustomEvent('data-entry-special:before-close', {
      bubbles: true,
      cancelable: true,
      detail,
    });
    if (!element.dispatchEvent(event)) return false;
    if (typeof element.close === 'function') element.close();
    else element.removeAttribute('open');
    element.dispatchEvent(new CustomEvent('data-entry-special:close', { bubbles: true, detail }));
    return true;
  }

  document.addEventListener('click', (event) => {
    const closer = event.target.closest('[data-data-entry-special-close]');
    if (closer) close(closer.dataset.dataEntrySpecialClose);
  });

  window.HandsontableSpecialModification = { open, close };
})();
