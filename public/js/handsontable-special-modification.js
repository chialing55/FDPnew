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

  // 研究 adapter 提供操作，公版統一圖示、標籤及唯讀儲存格呈現。
  function createButton(onClick, options = {}) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'data-entry-special-button';
    button.setAttribute('aria-label', '特殊修改');
    button.title = options.title || '特殊修改';
    const icon = document.createElement('i');
    icon.className = 'fa-regular fa-note-sticky';
    icon.setAttribute('aria-hidden', 'true');
    button.append(icon);
    button.disabled = Boolean(options.disabled);
    button.addEventListener('click', (event) => {
      event.preventDefault();
      event.stopPropagation();
      if (!button.disabled) onClick(event);
    });
    return button;
  }

  window.HandsontableSpecialModification = { open, close, createButton };
})();
