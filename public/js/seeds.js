// console.log(type);
//重新選擇工作項目
const seedsConfig = window.seedsConfig || {};
const seedsRoutes = window.seedsRoutes || {};
const urlbase = seedsRoutes.base || '/admin/fushan/seeds';
const sectionBase = seedsRoutes.sectionBase || urlbase;
const saveDataBase = seedsRoutes.saveDataBase || `${urlbase}/data`;
const saveData1Base = seedsRoutes.saveData1Base || `${urlbase}/data1`;
const deleteDataBase = seedsRoutes.deleteDataBase || `${urlbase}/data`;
const finishUrl = seedsRoutes.finish || `${urlbase}/finish`;
const currentUser = seedsConfig.user || '';
const isAdmin = Boolean(seedsConfig.isAdmin);
const defaultSeedsSortMode = seedsConfig.defaultSort === 'trap' ? 'trap' : 'input';
const isUnknownAllView = seedsConfig.viewMode === 'unknown-all';
const seedsAllowInsert = seedsConfig.allowInsert !== false;
const seedsSessionAdapter = seedsConfig.sessionAdapter || (isUnknownAllView ? 'seeds-unknown-formal' : 'seeds-entry');

let fdata = [];
let seedsEmptyTable = [];
let realemptytable = [];
let seedsCsplist = [];
let currentCensus = null;
const seedsPageSize = Number(seedsConfig.pageSize || 29);
let ppsall = seedsPageSize;
const seedIdentifierOptions = ['黃小俊', '張楊家豪'];
let seedsSortMode = defaultSeedsSortMode;
let seedsInsertedHighlightIds = [];

const seedsPage = {
  context: {
    entry: 1,
    user: currentUser,
    plotType: 'fsseeds',
  },
  state: {
    pps: ppsall,
    realemptytable,
  },
  noteTone(message, explicitTone = '') {
    if (explicitTone === 'partial') {
      return 'warning';
    }
    if (['success', 'warning', 'error', 'info'].includes(explicitTone)) {
      return explicitTone;
    }
    return '';
  },
  applyNoteTone(target, message, explicitTone = '') {
    if (!target || !target.length) {
      return;
    }

    const tone = this.noteTone(message, explicitTone);
    target.removeClass('app-feedback-note--success app-feedback-note--warning app-feedback-note--error app-feedback-note--info');

    if (tone === 'success') {
      target.addClass('app-feedback-note--success');
    } else if (tone) {
      target.addClass(`app-feedback-note--${tone}`);
    }
  },
  // 不在名錄的種類仍可儲存：資料輸入在表格上方提醒（送審時須附物種照片），
  // 正式資料修改與 UNKNOWN 沒有送審流程，改跳出提醒。
  showUnlistedSpecies(gridId, species = []) {
    const list = Array.isArray(species) ? species.filter(Boolean) : [];
    if (seedsSessionAdapter !== 'seeds-entry') {
      if (list.length) {
        alert(`以下種類不在物種名單內，已儲存但沒有 sp 連結（identified 為 N），研究成果會略過；請拍照，並至「名錄管理」新增種類：\n${list.join('、')}`);
      }
      return;
    }

    const anchor = $(`#${gridId}-feedback-top`);
    let target = $(`#${gridId}-feedback-species`);
    if (!target.length && anchor.length) {
      target = $(`<span id="${gridId}-feedback-species" class="app-feedback-note app-feedback-note--error seeds-unlisted-species-note" data-entry-feedback="species"></span>`);
      anchor.after(target);
    }
    target.text(list.length ? `以下種類不在物種名單內，送審時須上傳物種照片：${list.join('、')}` : '');
  },
  clearNotes() {
    const notes = $('[data-entry-feedback="save"], [data-entry-feedback="completion"]');
    notes.html('');
    notes.removeClass('app-feedback-note--success app-feedback-note--warning app-feedback-note--error app-feedback-note--info');
  },
  setNote(selector, message, tone = '') {
    const target = $(selector);
    target.html(message || '');
    this.applyNoteTone(target, message, tone);
  },
  syncState(nextState = {}) {
    this.state = {
      ...this.state,
      ...nextState,
    };
  },
};

window.seedsPage = seedsPage;

// 修改調查日期資料視窗：由 Livewire SeedsShowentry 以 seeds-date-dialog 事件開關。
window.addEventListener('seeds-date-dialog', (event) => {
  const dialog = document.getElementById('seeds-date-dialog');
  if (!dialog) return;
  if (event.detail?.open) {
    if (!dialog.open) dialog.showModal();
  } else if (dialog.open) {
    dialog.close();
  }
});

function setSeedsEntrySection(name, visible) {
  $(`[data-entry-section="${name}"]`).prop('hidden', !visible);
}

function showSeedsGridView(name) {
  $('[data-seeds-grid-view]').prop('hidden', true);
  $(`[data-seeds-grid-view="${name}"]`).prop('hidden', false);
}

function normalizeSeedsSortValue(value) {
  return `${value ?? ''}`.trim();
}

function compareSeedsNumericText(a, b) {
  const textA = normalizeSeedsSortValue(a);
  const textB = normalizeSeedsSortValue(b);
  const numA = Number(textA);
  const numB = Number(textB);
  const isNumA = textA !== '' && Number.isFinite(numA);
  const isNumB = textB !== '' && Number.isFinite(numB);

  if (isNumA && isNumB && numA !== numB) {
    return numA - numB;
  }

  return textA.localeCompare(textB, 'zh-Hant');
}

function getSeedsDisplayData() {
  if (seedsSortMode !== 'trap') {
    return [...fdata];
  }

  return [...fdata].sort((left, right) => {
    if (isUnknownAllView) {
      const censusCompare = compareSeedsNumericText(left?.census, right?.census);
      if (censusCompare !== 0) {
        return censusCompare;
      }
    }

    const trapCompare = compareSeedsNumericText(left?.trap, right?.trap);
    if (trapCompare !== 0) {
      return trapCompare;
    }

    const cspCompare = compareSeedsNumericText(left?.csp, right?.csp);
    if (cspCompare !== 0) {
      return cspCompare;
    }

    return compareSeedsNumericText(left?.code, right?.code);
  });
}

function setSeedsInsertedHighlights(ids = []) {
  seedsInsertedHighlightIds = Array.isArray(ids)
    ? ids.map((id) => `${id}`).filter((id) => id !== '')
    : [];
}

function resolveSeedsTargetPage(displayData, insertedIds = [], fallbackPage = 1, pps = seedsPageSize) {
  const normalizedIds = Array.isArray(insertedIds)
    ? insertedIds.map((id) => `${id}`).filter((id) => id !== '')
    : [];

  if (!normalizedIds.length) {
    return fallbackPage;
  }

  const firstMatchIndex = displayData.findIndex((row) => normalizedIds.includes(`${row?.id ?? ''}`));
  if (firstMatchIndex === -1) {
    return fallbackPage;
  }

  return Math.floor(firstMatchIndex / pps) + 1;
}

function seedsInitialErrorPage(displayData, pps = seedsPageSize) {
  if (seedsSessionAdapter !== 'seeds-formal') return 1;
  const firstErrorIndex = displayData.findIndex((row) => String(row?.checknote ?? '').trim() !== '');
  return firstErrorIndex < 0 ? 1 : Math.floor(firstErrorIndex / pps) + 1;
}

function updateSeedsSortButtons() {
  $('[data-seeds-sort-select]').val(seedsSortMode);
}

function renderSeedsTable(page = 1) {
  const currentSite = seedsTableSite(seedsEmptyTable);
  const currentId = seedsMainGridId(currentSite);
  const currentDraft = window.SeedsDataGrid?.draft(currentId);
  if (currentDraft) fdata = currentDraft;
  const displayData = getSeedsDisplayData();
  const site = seedsTableSite(seedsEmptyTable);
  const container = $(`#${seedsMainGridId(site)}`);

  if (container.length && window.SeedsDataGrid?.has(container.attr('id'))) {
    fsseedstableupdate(displayData, page, seedsPageSize);
  } else {
    seedstable(displayData, page, seedsPageSize, seedsEmptyTable);
  }

  updateSeedsSortButtons();
}

function currentSeedsPage() {
  const gridId = seedsMainGridId();
  const current = Number(window.SeedsDataGrid?.page(gridId) || 1);
  return Number.isFinite(current) && current > 0 ? current : 1;
}

function clampSeedsPage(dataLength, requestedPage, pps = seedsPageSize) {
  const totalPages = Math.max(1, Math.ceil((dataLength || 0) / pps));
  const page = Number(requestedPage);
  if (!Number.isFinite(page) || page < 1) {
    return 1;
  }

  return Math.min(page, totalPages);
}

function seedsTableSite(emptytable = []) {
  if (isUnknownAllView) {
    return currentCensus || 'unknown';
  }

  return emptytable?.[0]?.census ?? '';
}

function seedsMainGridId(site = seedsTableSite(seedsEmptyTable)) {
  if (seedsSessionAdapter === 'seeds-unknown-formal') return 'seeds-unknown-grid';
  if (seedsSessionAdapter === 'seeds-formal') return `seeds-formal-${site}-grid`;
  return `seeds-entry-${site}-grid`;
}

function seedsBlankGridId(site = seedsTableSite(seedsEmptyTable)) {
  return `seeds-entry-new-${site}-grid`;
}

function seedsSaveButtons(gridId) {
  return $(`#${gridId}`).closest('[data-entry-grid]').find(`[data-data-entry-save="${gridId}"]`);
}

function updateSeedsRecordCount(gridId, count) {
  const element = document.getElementById(`${gridId}-total`);
  if (element) element.textContent = `共有 ${count} 筆資料。`;
}

function seedsPaginationId() {
  return seedsMainGridId();
}

$('.listlink').on('click', function () {
  let type = $(this).attr('type');
  if (typeof type != 'undefined') {
    if (type == 'websplist') {
      window.open('/splist', '_blank');
    } else {
      location.href = `${sectionBase}/${type}`;
    }

  }

})


function refreshSeedsDataViewerTable() {
  const $table = $("#sptable");
  if (!$table.length) {
    return;
  }

  if ($table.hasClass('tablesorter')) {
    $table.trigger('destroy');
  }

  $table.tablesorter();
}

refreshSeedsDataViewerTable();

// UNKNOWN 照片依 data-fancybox 群組開啟相簿。
Fancybox.bind('[data-fancybox]', {
  // Your custom options
});

// window.addEventListener('resptable', event => {

//   $("#sptable").trigger("updateAll");

// });



// 使用 //上方表單
handleHoverEvents('.list4', '.list4inner');
handleHoverEvents('.list3', '.list3inner');
handleHoverEvents('.list6', '.list6inner');

var plotType = 'fsseeds';
var thispage = 1;
var entry = 1;

$(document).on('click', 'button[name=creattable]', function () {
  const gridId = seedsMainGridId();
  if (SeedsDataGrid.has(gridId)
    && !SeedsDataGrid.allowNavigation(gridId, '目前表格有尚未儲存的修改，請先按儲存再開啟新空白頁。')) return;
  showSeedsGridView('blank');
  seedsPage.setNote('[data-entry-feedback="save"]', '');
});

$(document).on('click', 'button[name=show_seedstable]', function () {
  const gridId = seedsBlankGridId();
  if (SeedsDataGrid.has(gridId)
    && !SeedsDataGrid.allowNavigation(gridId, '目前新增資料有尚未儲存的修改，請先按儲存再切換。')) return;

  showSeedsGridView('records');
  renderSeedsTable(1);
});

$(document).on('change', '[data-seeds-sort-select]', function () {
  const requestedMode = $(this).val();
  if (!requestedMode || requestedMode === seedsSortMode) {
    updateSeedsSortButtons();
    return;
  }

  const gridId = seedsMainGridId();
  if (SeedsDataGrid.has(gridId)
    && !SeedsDataGrid.allowNavigation(gridId, '目前表格有尚未儲存的修改，請先按儲存再改變排序。')) {
    updateSeedsSortButtons();
    return;
  }

  seedsSortMode = requestedMode;
  renderSeedsTable(1);
});


document.addEventListener('livewire:init', () => {
  if (window.__boundSeedsDataEvent) return;
  window.__boundSeedsDataEvent = true;

  Livewire.on('data', ({ record, emptytable: eventEmptytable, census: eventCensus, csplist: eventCsplist }) => {
    const activeSite = seedsTableSite(seedsEmptyTable);
    const activeGridId = seedsMainGridId(activeSite);
    if (
      SeedsDataGrid.has(activeGridId)
      && !SeedsDataGrid.allowNavigation(activeGridId, '目前 census 有尚未儲存的修改，請先按儲存再切換。')
    ) return;

    setSeedsEntrySection('grid', true);
    setSeedsEntrySection('continue', false);
    setSeedsEntrySection('date-info', false);

    fdata = record;
    seedsEmptyTable = eventEmptytable;
    currentCensus = eventCensus;
    seedsCsplist = eventCsplist;

    realemptytable = deepCopy(eventEmptytable);
    seedsPage.syncState({
      pps: ppsall,
      realemptytable,
    });

    if (fdata.length > 0 || isUnknownAllView) {
      showSeedsGridView('records');

      renderSeedsTable(seedsInitialErrorPage(getSeedsDisplayData()));
      if (!isUnknownAllView && seedsAllowInsert) {
        emptyseedstable(seedsEmptyTable);
      }
    } else if (seedsAllowInsert) {
      showSeedsGridView('blank');

      renderSeedsTable(1);
      if (!isUnknownAllView) {
        emptyseedstable(seedsEmptyTable);
      }
    } else {
      showSeedsGridView('records');
      renderSeedsTable(seedsInitialErrorPage(getSeedsDisplayData()));
    }
  });
});

document.addEventListener('livewire:initialized', () => {
  if (!window.Livewire || typeof window.Livewire.hook !== 'function' || window.__boundSeedsViewerTableHook) {
    return;
  }

  window.__boundSeedsViewerTableHook = true;
  window.Livewire.hook('message.processed', () => {
    requestAnimationFrame(() => {
      refreshSeedsDataViewerTable();
    });
  });
});



function handleSuccessAllTable(res, tableType, handsontable, options = {}) {
  if (!options.lifecycleManaged) {
    seedsPage.setNote('[data-entry-feedback="save"]', res.message || '', res.status || '');
  }
  if (tableType === 'addseedsdata') {
    // console.log(emptytable);
    emptytable2 = deepCopy(realemptytable);
    handsontable.updateData(emptytable2);
    const emptyGrid = handsontable?.rootElement?.id;
    if (emptyGrid) SeedsDataGrid.markClean(emptyGrid, emptytable2);

    totalpage = Math.ceil(res.data.length / seedsPageSize);

    showSeedsGridView('records');

    fdata = res.data;
    const mainGrid = seedsMainGridId();
    setSeedsInsertedHighlights(res.inserted_ids || []);
    const displayData = getSeedsDisplayData();
    const targetPage = seedsSortMode === 'trap'
      ? resolveSeedsTargetPage(displayData, res.inserted_ids, totalpage, seedsPageSize)
      : 1;
    fsseedstableupdate(displayData, targetPage, seedsPageSize, {
      authoritative: true,
      savedCells: res.saved_cells || [],
    });
    if (!options.lifecycleManaged) SeedsDataGrid.setErrors(mainGrid, res.errors || []);
  } else if (tableType == 'data') {
    fdata = res.data;
    const mainGrid = seedsMainGridId();
    setSeedsInsertedHighlights(res.inserted_ids || []);
    const displayData = getSeedsDisplayData();
    const hasInsertedRows = Array.isArray(res.inserted_ids) && res.inserted_ids.length > 0;
    const targetPage = (seedsSortMode === 'trap' && hasInsertedRows)
      ? resolveSeedsTargetPage(displayData, res.inserted_ids, currentSeedsPage(), seedsPageSize)
      : currentSeedsPage();
    fsseedstableupdate(displayData, targetPage, seedsPageSize, {
      authoritative: true,
      savedCells: res.saved_cells || [],
    });
    if (!options.lifecycleManaged) SeedsDataGrid.setErrors(mainGrid, res.errors || []);
  }
}

async function saveSeedsGrid(id, saveUrl, tableType, handsontable, button) {
  seedsPage.clearNotes();
  const saveButtons = seedsSaveButtons(id);
  await window.SeedsSaveAdapter.save({
    gridId: id,
    buttons: saveButtons,
    feedback(message, status) {
      seedsPage.setNote('[data-entry-feedback="save"]', message, status);
    },
    submit() { return SeedsDataGrid.save(id, saveUrl, {
      entry,
      user: currentUser,
      plotType,
      currentCensus: isUnknownAllView ? null : currentCensus,
      thispage: currentSeedsPage(),
      pps: ppsall,
    }); },
    applyResult(result) {
      handleSuccessAllTable(result, tableType, handsontable, { lifecycleManaged: true });
    },
    resolveErrorGridId() {
      const mainGrid = seedsMainGridId();
      return SeedsDataGrid.has(mainGrid) ? mainGrid : id;
    },
  });
}

function emptyseedstable(emptytable) {
  if (!Array.isArray(emptytable) || emptytable.length === 0) {
    return;
  }

  const site = seedsTableSite(emptytable);
  var container = $(`#${seedsBlankGridId(site)}`);
  var tableType = 'addseedsdata';
  // var emptytable=emptytable;
  var handsontable = SeedsDataGrid.mount(container.attr('id'), {
    rows: deepCopy(emptytable), species: seedsCsplist, census: site,
    showCensus: isUnknownAllView, includeStatus: false, readOnly: false, allowInsert: true,
    draftRows: deepCopy(emptytable), page: 1, pageSize: seedsPageSize,
    adapter: seedsSessionAdapter,
  });

  seedsSaveButtons(container.attr('id')).off('click.seedsNativeSave').on('click.seedsNativeSave', async function () {
    await saveSeedsGrid(container.attr('id'), `${saveData1Base}/record`, tableType, handsontable, this);
  });
}




function seedstable(data, thispage, pps, emptytable) {
  if (!Array.isArray(emptytable) || emptytable.length === 0) {
    return;
  }

  // console.log(data);
  // const census=data[0]['census'];

  totalpage = Math.ceil(data.length / pps);
  var site = seedsTableSite(emptytable);
  var container = $(`#${seedsMainGridId(site)}`);

  var tableType = 'data';
  ppsall = pps;
  var handsontable = SeedsDataGrid.mount(container.attr('id'), {
    rows: data, species: seedsCsplist, census: site,
    showCensus: isUnknownAllView, includeStatus: true, readOnly: false,
    allowInsert: seedsAllowInsert && !isUnknownAllView,
    highlightIds: seedsInsertedHighlightIds,
    draftRows: data, page: thispage, pageSize: pps,
    paginationId: seedsPaginationId(),
    adapter: seedsSessionAdapter,
  });

  updateSeedsRecordCount(container.attr('id'), data.length);
  const saveButtons = seedsSaveButtons(container.attr('id'));
  saveButtons.off('.seedsGridSave');
  if (seedsSessionAdapter === 'seeds-entry') {
    saveButtons.on('click.seedsGridSave', async function () {
      await saveSeedsGrid(container.attr('id'), `${saveDataBase}/record`, tableType, handsontable, this);
    });
  } else {
    saveButtons.on('click.seedsGridSave', async function () {
      seedsPage.clearNotes();
      const saveUrl2 = `${saveDataBase}/fulldata`;
      var ajaxData = {
        data: SeedsDataGrid.draft(container.attr('id')) || handsontable.getSourceData(),
        entry: entry,
        user: currentUser,
        plotType: plotType,
        currentCensus: isUnknownAllView ? null : currentCensus,
        thispage: thispage,
      };
      await window.SeedsSaveAdapter.save({
        gridId: container.attr('id'), buttons: saveButtons,
        feedback(message, status) { seedsPage.setNote('[data-entry-feedback="save"]', message, status); },
        submit() { return window.SeedsSaveAdapter.request({ url: saveUrl2, data: ajaxData }); },
        applyResult(result) { handleSuccessAllTable(result, tableType, handsontable, { lifecycleManaged: true }); },
        resolveErrorGridId() {
          const mainGrid = seedsMainGridId();
          return SeedsDataGrid.has(mainGrid) ? mainGrid : container.attr('id');
        },
      });
    });
  }


}


function fsseedstableupdate(data, thispage, pps, options = {}) {


  var site = isUnknownAllView ? (currentCensus || 'unknown') : (data[0]?.census || seedsTableSite(seedsEmptyTable));
  const gridId = seedsMainGridId(site);
  fdata = data;
  updateSeedsRecordCount(gridId, data.length);
  SeedsDataGrid.update(gridId, data, {
    highlightIds: seedsInsertedHighlightIds,
    draftRows: data,
    page: thispage,
    pageSize: pps,
    savedCells: options.savedCells || [],
  });

}

async function deleteid(id, info, thispage, type, trigger = null) {
  const mainGrid = seedsMainGridId();
  if (!SeedsDataGrid.allowNavigation(mainGrid, '目前表格有尚未儲存的修改，請先按儲存再刪除資料。')) return;
  if (!confirm(`確定刪除 ${info} 種子雨資料？`)) return;

  seedsPage.clearNotes();
  const gridScope = $(`#${mainGrid}`).closest('[data-entry-grid]');
  const buttons = seedsSaveButtons(mainGrid).add(trigger || []);

  await window.SeedsSaveAdapter.save({
    gridId: mainGrid,
    buttons,
    savingMessage: '正在刪除資料…',
    feedback(message, status) {
      seedsPage.setNote('[data-entry-feedback="save"]', message, status);
    },
    submit() {
      return window.SeedsSaveAdapter.request({
        url: `${deleteDataBase}/${id}/${info}/${thispage}/${type}`,
        data: {},
        type: 'DELETE',
      });
    },
    applyResult(result) {
      setSeedsInsertedHighlights([]);
      fdata = result.data;
      const displayData = getSeedsDisplayData();
      const targetPage = clampSeedsPage(displayData.length, currentSeedsPage(), seedsPageSize);
      fsseedstableupdate(displayData, targetPage, seedsPageSize, { authoritative: true });
    },
  });
}




function finish() {
  if (!currentCensus) {
    seedsPage.setNote('[data-entry-feedback="completion"]', '無法確認目前 census。', 'error');
    return;
  }
  location.href = `${finishUrl}/${currentCensus}`;
}


if (isAdmin) {
  $(".editunkDesShow").show();
  $(".editDesShow").show();
}
