(function () {
  function elements(config) {
    return Array.from(config.buttons || []).filter(Boolean);
  }

  function begin(config) {
    elements(config).forEach((button) => { button.disabled = true; });
    config.setSaving?.(true);
    config.feedback?.(config.savingMessage || '資料檢查與儲存中……', 'info');
  }

  function message(config, text, status = '') {
    config.feedback?.(text || '', status);
  }

  function validationDetail(errors) {
    if (!errors) return '';
    const values = Array.isArray(errors) ? errors : Object.values(errors);
    return values
      .flat(3)
      .map((item) => typeof item === 'object' ? item?.message : item)
      .filter(Boolean)
      .map(String)
      .join(' ');
  }

  function failureMessage(error, fallback = '') {
    const payload = error?.payload || error?.response || error?.xhr?.responseJSON || {};
    const summary = payload.message || error?.error || error?.message || fallback || '';
    const detail = validationDetail(payload.errors);
    if (summary && detail && !summary.includes(detail)) return `${summary} ${detail}`;
    if (summary || detail) return summary || detail;

    const status = error?.xhr?.status;
    if (status) return `儲存失敗（HTTP ${status}），請重新操作；若仍失敗請通知管理員。`;
    return '儲存失敗，未收到錯誤原因；請重新操作，若仍失敗請通知管理員。';
  }

  function fail(config, error, fallback = '') {
    message(config, failureMessage(error, fallback), 'error');
  }

  function finish(config) {
    elements(config).forEach((button) => { button.disabled = false; });
    config.setSaving?.(false);
  }

  window.DataEntrySaveState = { begin, message, fail, finish, failureMessage };
})();
