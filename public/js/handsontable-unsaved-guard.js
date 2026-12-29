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

  /**
   * 資料修改頁：有未儲存修改時跳出視窗，列出修改內容並由使用者選擇。
   * changes 為 [{ label, before, after }]；回傳 'save'、'discard' 或 'cancel'（含按 Esc）；
   * allowDiscard 為 false 時不提供「不儲存」。
   */
  function choose({ changes = [], proceed = '前往', allowDiscard = true } = {}) {
    if (document.querySelector('dialog.data-entry-unsaved-dialog')) return Promise.resolve('cancel');
    const element = (tag, text, className) => {
      const node = document.createElement(tag);
      if (text) node.textContent = text;
      if (className) node.className = className;
      return node;
    };
    const dialog = element('dialog', '', 'data-entry-unsaved-dialog');
    dialog.setAttribute('aria-label', '尚未儲存的修改');
    dialog.append(element('h2', '有尚未儲存的修改'), element('hr'));

    const limit = 10;
    const list = element('ul');
    const shown = (value) => (value === '' ? '空白' : value);
    changes.slice(0, limit).forEach(({ label, before, after }) => {
      const item = element('li', `${label}：`);
      item.append(element('del', shown(before)), ' → ', element('strong', shown(after)));
      list.append(item);
    });
    if (changes.length > limit) list.append(element('li', `……共 ${changes.length} 格`));
    dialog.append(list);

    const actions = element('div', '', 'data-entry-unsaved-dialog__actions');
    [['save', `儲存並${proceed}`], ['discard', `不儲存，直接${proceed}`], ['cancel', '取消']].filter(([value]) => value !== 'discard' || allowDiscard).forEach(([value, text]) => {
      const button = element('button', text);
      button.type = 'button';
      button.onclick = () => dialog.close(value);
      actions.append(button);
    });
    dialog.append(actions);
    document.body.append(dialog);

    return new Promise((resolve) => {
      dialog.addEventListener('close', () => {
        dialog.remove();
        resolve(dialog.returnValue || 'cancel');
      }, { once: true });
      dialog.showModal();
    });
  }

  window.HandsontableUnsavedGuard = { allow, run, show, choose, defaultMessage };
})();
