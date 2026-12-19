(function () {
  function request(options) {
    const useJson = options.json !== false;
    const requestOptions = {
      ...(options.requestOptions || {}),
      ...(useJson ? {
        contentType: 'application/json; charset=UTF-8',
        processData: false,
        dataType: 'json',
      } : {}),
    };
    return new Promise((resolve, reject) => {
      makeAjaxRequest(
        options.url,
        useJson ? JSON.stringify(options.data || {}) : (options.data || {}),
        options.type || 'post',
        resolve,
        reject,
        requestOptions,
      );
    });
  }

  async function save(options) {
    const state = {
      buttons: options.buttons || [],
      savingMessage: options.savingMessage || '正在檢查並儲存資料…',
      setSaving(value) { window.SeedsDataGrid?.setSaving(options.gridId, value); },
      feedback: options.feedback,
    };

    window.SeedsDataGrid?.setErrors(options.gridId, []);
    window.DataEntrySaveState.begin(state);
    try {
      const result = await options.submit();

      // 種子雨的 partial 代表資料已保存；先套用後端完整資料，
      // 再將研究檢查結果定位到 checknote。
      await options.applyResult(result);
      const errorGridId = options.resolveErrorGridId?.(result) || options.gridId;
      window.SeedsDataGrid?.setErrors(errorGridId, result.errors || []);
      window.DataEntrySaveState.message(state, result.message || '', result.status || '');
      window.seedsPage?.showUnlistedSpecies?.(options.gridId, result.unlisted_species || []);
      return result;
    } catch (error) {
      const payload = error?.payload || error?.response || {};
      window.SeedsDataGrid?.setErrors(options.gridId, payload.errors || []);
      window.DataEntrySaveState.fail(state, error);
      return null;
    } finally {
      window.DataEntrySaveState.finish(state);
    }
  }

  window.SeedsSaveAdapter = { request, save };
})();
