// Seedling page namespace: keep page-specific state/routes in one place so
// the Livewire view, this file, and create-handsontable.js do not rely on
// scattered globals.
const seedlingRoutes = window.seedlingRoutes || {};
const seedlingConfig = window.seedlingConfig || {};
const resolveSeedlingEntry = () => {
    if (seedlingConfig.entry !== undefined && seedlingConfig.entry !== null && seedlingConfig.entry !== "") {
        return `${seedlingConfig.entry}`;
    }

    if (typeof window !== "undefined") {
        const match = window.location.pathname.match(/\/entry(\d+)(?:\/|$)/);
        if (match?.[1]) {
            return match[1];
        }
    }

    return null;
};

const resolveSeedlingUser = () => {
    if (seedlingConfig.user !== undefined && seedlingConfig.user !== null) {
        return seedlingConfig.user;
    }

    return "";
};

function seedlingAjaxErrorDetail(err, fallback = "儲存失敗") {
    const response = err?.response || err?.xhr?.responseJSON || {};
    const directMessage =
        response?.datasavenote ||
        response?.message ||
        response?.error ||
        response?.seedssavenote ||
        response?.finishnote;

    if (directMessage) {
        return directMessage;
    }

    const responseText = err?.xhr?.responseText || "";
    if (responseText) {
        const text = $("<div>").html(responseText).text().replace(/\s+/g, " ").trim();
        if (text) {
            return text.length > 500 ? `${text.slice(0, 500)}...` : text;
        }
    }

    const responseJson = Object.keys(response).length ? JSON.stringify(response) : "";
    if (responseJson && responseJson !== "{}") {
        return "後端回傳錯誤但沒有訊息：" + responseJson;
    }

    if (err?.error && err.error !== "Save error") {
        return err.error;
    }

    if (err?.xhr?.status) {
        return `HTTP ${err.xhr.status} ${err?.error && err.error !== "Save error" ? err.error : fallback}`;
    }

    return fallback;
}

const seedlingPage = (window.seedlingPage = window.seedlingPage || {
    routes: {
        base: seedlingRoutes.base || "/admin/fushan/seedling",
        recordPdfBase:
            seedlingRoutes.recordPdfBase ||
            `${seedlingRoutes.base || "/admin/fushan/seedling"}/pdf/record`,
        saveCov:
            seedlingRoutes.saveCov ||
            `${seedlingRoutes.base || "/admin/fushan/seedling"}/cov`,
        saveData:
            seedlingRoutes.saveData ||
            `${seedlingRoutes.base || "/admin/fushan/seedling"}/data`,
        saveRecruit:
            seedlingRoutes.saveRecruit ||
            `${seedlingRoutes.base || "/admin/fushan/seedling"}/recruit`,
        alternoteSave:
            seedlingRoutes.alternoteSave ||
            `${seedlingRoutes.base || "/admin/fushan/seedling"}/alternote`,
        finishBase:
            seedlingRoutes.finishBase ||
            `${seedlingRoutes.base || "/admin/fushan/seedling"}/finish`,
        slrollBase:
            seedlingRoutes.slrollBase ||
            `${seedlingRoutes.base || "/admin/fushan/seedling"}/slroll`,
        dataDeleteBase:
            seedlingRoutes.dataDeleteBase ||
            `${seedlingRoutes.base || "/admin/fushan/seedling"}/data`,
        alternoteBase:
            seedlingRoutes.alternoteBase ||
            `${seedlingRoutes.base || "/admin/fushan/seedling"}/alternote`,
        alterDeleteBase:
            seedlingRoutes.alterDeleteBase ||
            `${seedlingRoutes.base || "/admin/fushan/seedling"}/alter`,
        updateData:
            seedlingRoutes.updateData ||
            `${seedlingRoutes.base || "/admin/fushan/seedling"}/update-data`,
        updateDataDelete:
            seedlingRoutes.updateDataDelete ||
            `${seedlingRoutes.base || "/admin/fushan/seedling"}/update-data/delete`,
    },
    context: {
        entry: resolveSeedlingEntry(),
        user: resolveSeedlingUser(),
        plotType: seedlingConfig.plotType || "fsseedling",
    },
    state: {
        thispage: 1,
        pps: 20,
        covs: [],
        record: [],
        emptytable: [],
        realemptytable: [],
        maxid: null,
        slroll: [],
        csplist: [],
    },
    route(name, ...segments) {
        const routeMap = {
            section: this.routes.base,
            recordPdf: this.routes.recordPdfBase,
            saveCov: this.routes.saveCov,
            saveData: this.routes.saveData,
            saveRecruit: this.routes.saveRecruit,
            alternoteSave: this.routes.alternoteSave,
            finish: this.routes.finishBase,
            slroll: this.routes.slrollBase,
            dataDelete: this.routes.dataDeleteBase,
            alternote: this.routes.alternoteBase,
            alterDelete: this.routes.alterDeleteBase,
            updateData: this.routes.updateData,
            updateDataDelete: this.routes.updateDataDelete,
        };
        const base = routeMap[name];

        if (!base) {
            return "";
        }

        const normalizedBase = `${base}`.replace(/\/+$/g, "");
        const normalizedSegments = segments
            .filter((segment) => segment !== null && segment !== undefined && segment !== "")
            .map((segment) => `${segment}`.replace(/^\/+|\/+$/g, ""));

        return [normalizedBase, ...normalizedSegments].join("/");
    },
    syncState(payload = {}) {
        this.state = {
            ...this.state,
            ...payload,
        };
    },
    noteTone(message) {
        const text = `${message || ""}`.trim();

        if (text === "") {
            return "";
        }

        const successKeywords = [
            "已儲存",
            "已刪除",
            "輸入完成",
            "完成",
        ];

        return successKeywords.some((keyword) => text.includes(keyword))
            ? "success"
            : "error";
    },
    resolveNoteTone(message, explicitTone = "") {
        if (explicitTone === "success" || explicitTone === "error") {
            return explicitTone;
        }

        return this.noteTone(message);
    },
    notePayload(response, fieldName) {
        return {
            message: response?.[fieldName] || "",
            tone: response?.[`${fieldName}_type`] || "",
        };
    },
    applyNoteTone(target, message, explicitTone = "") {
        if (!target || !target.length) {
            return;
        }

        const tone = this.resolveNoteTone(message, explicitTone);
        target.removeClass("app-feedback-note--success app-feedback-note--error");

        if (tone === "success") {
            target.addClass("app-feedback-note--success");
        } else if (tone === "error") {
            target.addClass("app-feedback-note--error");
        }
    },
    clearNotes() {
        const notes = $(".savenote");
        notes.html("");
        notes.removeClass("app-feedback-note--success app-feedback-note--error");
    },
    setNote(selector, message, tone = "") {
        const target = $(selector);
        target.html(message || "");
        this.applyNoteTone(target, message, tone);
    },
    currentSite() {
        return (
            this.state?.record?.[0]?.trap ||
            this.state?.covs?.[0]?.trap ||
            null
        );
    },
    scope(type, site = null) {
        const resolvedSite = site ?? this.currentSite();
        const selectors = {
            cov: `[data-seedling-cov-site="${resolvedSite}"]`,
            data: `[data-seedling-data-site="${resolvedSite}"]`,
            recruit: `[data-seedling-recruit-site="${resolvedSite}"]`,
            roll: `[data-seedling-roll-site="${resolvedSite}"]`,
            alternote: `[data-seedling-alternote-site="${resolvedSite}"]`,
        };

        if (!resolvedSite || !selectors[type]) {
            return $();
        }

        return $(selectors[type]).first();
    },
    scopedNoteSelector(type, site = null) {
        const scope = this.scope(type, site);
        const noteClassMap = {
            cov: ".covsavenote",
            data: ".datasavenote",
            recruit: ".recruitsavenote",
            roll: ".slrollsavenote",
            alternote: ".altersavenote",
            finish: ".finishnote",
        };

        if (type === "finish") {
            return $(noteClassMap[type]);
        }

        if (!scope.length || !noteClassMap[type]) {
            return $();
        }

        return scope.find(noteClassMap[type]);
    },
    setScopedNote(type, site, message, tone = "") {
        const target = this.scopedNoteSelector(type, site);
        if (target.length) {
            target.html(message || "");
            this.applyNoteTone(target, message, tone);
            return;
        }

        const fallbackClassMap = {
            cov: ".covsavenote",
            data: ".datasavenote",
            recruit: ".recruitsavenote",
            roll: ".slrollsavenote",
            alternote: ".altersavenote",
            finish: ".finishnote",
        };
        this.setNote(fallbackClassMap[type] || "", message, tone);
    },
    paginationElements(site = null) {
        const scope = this.scope("data", site);
        if (!scope.length) {
            return {
                scope: $(),
                pages: $(".pages").first(),
                totalnum: $(".totalnum").first(),
                pagenote: $(".pagenote").first(),
                prev: $(".prev").first(),
                next: $(".next").first(),
                pageSize: $("[data-seedling-page-size]").first(),
                pageSizeSelect: $("[data-seedling-page-size-select]").first(),
            };
        }

        return {
            scope,
            pages: scope.find("[data-seedling-pages]").first(),
            totalnum: scope.find("[data-seedling-totalnum]").first(),
            pagenote: scope.find("[data-seedling-pagenote]").first(),
            prev: scope.find("[data-seedling-prev]").first(),
            next: scope.find("[data-seedling-next]").first(),
            pageSize: scope.find("[data-seedling-page-size]").first(),
            pageSizeSelect: scope.find("[data-seedling-page-size-select]").first(),
        };
    },
    bindRollDeleteButtons() {
        $(".deleteroll")
            .off("click.seedling")
            .on("click.seedling", function () {
                const id = $(this).attr("deleteid");
                const tag = $(this).attr("tag");
                const entryValue = $(this).attr("entry");
                const trap = $(this).attr("trap");
                deleteroll(tag, id, entryValue, trap);
            });
    },
});

var plotType = seedlingPage.context.plotType;
var thispage = seedlingPage.state.thispage;

$(".listlink")
    .off("click.seedling")
    .on("click.seedling", function () {
        let type = $(this).attr("type");
        if (typeof type != "undefined") {
            location.href = seedlingPage.route("section", type);
        }
    });

// 使用
handleHoverEvents(".list4", ".list4inner");
handleHoverEvents(".list3", ".list3inner");

document.addEventListener("livewire:init", () => {
    if (window.__boundSeedlingEvents) return;
    window.__boundSeedlingEvents = true;

    // initTablesorter
    Livewire.on("initTablesorter", ({ tag }) => {
        // tag = event.detail.tag;
        window.tag = tag; // 如果你其他地方還要用 tag，就存成全域比較安全
        requestAnimationFrame(() => {
            $(`#progressTable${tag}`).tablesorter();
        });
    });

    // data
    Livewire.on(
        "data",
        ({ covs, record, emptytable, maxid, slroll, csplist }) => {
            // covs = event.detail.covs;
            // data = event.detail.record;
            // ...

            seedlingPage.syncState({
                covs,
                record,
                emptytable,
                realemptytable: deepCopy(emptytable),
                maxid,
                slroll,
                csplist,
                thispage: 1,
            });
            // $(".save2").unbind();
            $(".save2").off(); // 建議用 off()（jQuery 新寫法）

            fscovtable(covs);

            if (record?.[0]?.tag !== "無") {
                fsseedlingtable(record, 1, 20, maxid);
            }

            recruittable(record, emptytable, csplist);
            fsslrolltable(slroll, covs);
        },
    );
});

function handleSuccessAllTable(res, tableType, handsontable) {
    var noteProperty = `${tableType}savenote`;
    const notePayload = seedlingPage.notePayload(res, noteProperty);
    const site =
        res?.trap ||
        res?.data?.[0]?.trap ||
        res?.recruit?.[0]?.trap ||
        res?.covs?.[0]?.trap ||
        seedlingPage.currentSite();

    if (notePayload.message != "") {
        const noteTypeMap = {
            cov: "cov",
            data: "data",
            recruit: "recruit",
            roll: "roll",
            alternote: "alternote",
        };
        const mappedType = noteTypeMap[tableType];
        if (mappedType) {
            seedlingPage.setScopedNote(mappedType, site, notePayload.message, notePayload.tone);
        } else {
            seedlingPage.setNote(`.${noteProperty}`, notePayload.message, notePayload.tone);
        }
    }

    if (tableType === "data") {
        // handsontable.updateData(res.data);
    } else if (tableType === "recruit") {
        handsontable.updateData(res.nonsavelist);
        if (res.recruit.length != 0) {
            reloadSeedlingDataTable(
                res.recruit,
                res.thispage,
                seedlingPage.state.pps,
                res.maxid,
                true,
            );
        }
    } else if (tableType === "alternote") {
        const alternotePayload = seedlingPage.notePayload(res, "datasavenote");
        if (alternotePayload.message != "") {
            seedlingPage.setScopedNote("alternote", site, alternotePayload.message, alternotePayload.tone);
        }
        seedlingPage.setScopedNote("data", site, "");
        fsseedlingtableupdate(
            res.data,
            res.thispage,
            seedlingPage.state.pps,
            res.maxid,
        );
        $(".deletealternotebutton").show();
    } else if (tableType === "roll") {
        fsrolltableupdate(res.data, res.trap);
    }
}

function cellfunction(tableType, container, row, col, prop) {
    var cellProperties = {};
    if (tableType == "data") {
        var curData = container.handsontable("getData")[row][10]; //column 10 is
        const currentMaxid = seedlingPage.state.maxid ?? window.maxid ?? null;
        if (container.handsontable("getData")[row][16] > currentMaxid) {
            cellProperties.readOnly = false;
            if (col == 8 || col == 14) {
                cellProperties.readOnly = true;
            }
        }

        if (col == 11 || col == 12) {
            //column needs to be read
            if (curData === "TRUE") {
                cellProperties.readOnly = true;
            }
        }

        if (col == 13 || col == 14) {
            cellProperties.className = "fs08";
        }
        return cellProperties;
    }

    if (tableType == "seedlingUpdate") {
        const source = container.handsontable("getSourceDataAtRow", row) || {};
        if (source.source === "master" && prop === "tag") {
            cellProperties.readOnly = true;
            cellProperties.className = ` seedling-readonly-cell`.trim();
        }
    }

    return cellProperties;
}

function reloadSeedlingDataTable(data, thispage, pps, maxid, forceRebuild = false) {
    if (!Array.isArray(data) || data.length === 0) {
        return;
    }

    const site = `${data[0].trap}`;
    const panel = seedlingPage.scope("data", site);
    const container = $(`#datatable${site}`);
    const emptyNote = panel.find(".seedling-empty-note").first();
    const tableShell = panel.find(".seedling-data-table-shell").first();

    if (emptyNote.length) {
        emptyNote.hide();
    }

    if (tableShell.length) {
        tableShell.show();
    }

    if (!forceRebuild && container.length && container.data("handsontable")) {
        fsseedlingtableupdate(data, thispage, pps, maxid);
        return;
    }

    if (container.length && container.handsontable("getInstance")) {
        container.handsontable("destroy");
    }

    requestAnimationFrame(() => {
        fsseedlingtable(data, thispage, pps, maxid);
    });
}

function showSeedlingEmptyState(site) {
    const panel = seedlingPage.scope("data", site);
    const container = $(`#datatable${site}`);
    const emptyNote = panel.find(".seedling-empty-note").first();
    const tableShell = panel.find(".seedling-data-table-shell").first();
    const pagination = seedlingPage.paginationElements(site);

    if (container.length && container.handsontable("getInstance")) {
        container.handsontable("destroy");
    }

    if (tableShell.length) {
        tableShell.hide();
    }

    if (emptyNote.length) {
        emptyNote.show();
    }

    pagination.totalnum.html("");
    pagination.pagenote.hide().html("");
    pagination.prev.hide().removeAttr("thispage");
    pagination.next.hide().removeAttr("thispage");
    pagination.pageSize.hide();
    pagination.pages.hide();

    seedlingPage.syncState({
        record: [],
        thispage: 1,
    });
}

function toggleSeedlingRecruitPanel(site = null) {
    const resolvedSite = site ?? seedlingPage.currentSite();
    const panel = seedlingPage.scope("recruit", resolvedSite);

    if (!panel.length) {
        $(".recruittableout").toggle();
        return;
    }

    const willOpen = !panel.is(":visible");
    panel.toggle();

    if (!willOpen) {
        return;
    }

    seedlingPage.setScopedNote("recruit", resolvedSite, "");
}

function toggleSeedlingRollPanel(site = null) {
    const resolvedSite = site ?? seedlingPage.currentSite();
    const panel = seedlingPage.scope("roll", resolvedSite);

    if (!panel.length) {
        $(".slrolltableout").toggle();
        return;
    }

    const willOpen = !panel.is(":visible");
    panel.toggle();

    if (!willOpen) {
        return;
    }

    seedlingPage.setScopedNote("roll", resolvedSite, "");
}

window.toggleSeedlingRecruitPanel = toggleSeedlingRecruitPanel;
window.toggleSeedlingRollPanel = toggleSeedlingRollPanel;

function fscovtable(covs) {
    // console.log(covs);
    // console.log(cov);
    var site = `${covs[0].trap}`;

    var container = $(`#covtable${site}`);

    var saveButtonName = `covsave${site}`;
    var tableType = "cov";

    for (let i = 0; i < covs.length; i++) {
        if (covs[i]["date"] === "0000-00-00") {
            covs[i]["date"] = "";
        }
    }

    var columns = [
        { data: "date", dateFormat: "YYYY-MM-DD", type: "date" },
        { data: "trap", readOnly: true },
        { data: "plot", readOnly: true },
        { data: "cov", type: "numeric" },
        {
            data: "canopy",
            type: "dropdown",
            source: ["U", "I", "G"],
            allowInvalid: false,
        },
        { data: "note" },
        { data: "id" },
    ];

    var colWidths = [120, 50, 50, 80, 120, 200];
    var colHeaders = ["Date", "Trap", "Plot", "覆蓋度", "樣區上方光度", "Note"];

    var hiddenColumns = {
        columns: [6],
    };
    return createHandsontable(
        container,
        columns,
        covs,
        saveButtonName,
        seedlingPage.route("saveCov"),
        tableType,
        colWidths,
        hiddenColumns,
        colHeaders,
        thispage,
    );
}

function deleteid(tag, entry, thispage) {
    if (confirm("確定刪除 " + tag + " 新增小苗資料??")) {
        const site = seedlingPage.currentSite();
        const pagination = seedlingPage.paginationElements(site);
        const resolvedThispage =
            seedlingPage.state.thispage
            || pagination.prev.attr("thispage")
            || pagination.next.attr("thispage")
            || thispage
            || 1;
        seedlingPage.setScopedNote("data", site, "");

        var saveUrl = seedlingPage.route("dataDelete", tag, entry, resolvedThispage);
        var ajaxData = { _method: "DELETE" };
        var ajaxType = "post";

        function handleSuccess(res) {
            const notePayload = seedlingPage.notePayload(res, "datasavenote");
            if (notePayload.message != "") {
                seedlingPage.setScopedNote(
                    "data",
                    res?.recruit?.[0]?.trap || site,
                    notePayload.message,
                    notePayload.tone,
                );
            }

            if (!Array.isArray(res.recruit) || res.recruit.length === 0) {
                showSeedlingEmptyState(site);
                return;
            }

            fsseedlingtableupdate(
                res.recruit,
                res.thispage,
                seedlingPage.state.pps,
                res.maxid,
            );
        }
        makeAjaxRequest(
            saveUrl,
            ajaxData,
            ajaxType,
            handleSuccess,
            function () {},
        );
    }
}

//data為原始資料
//data1為切割後得資料

function fsseedlingtable(data, thispage, pps, maxid) {
    // datapage=pages(data, thispage);
    // console.log(datapage);
    var site = `${data[0].trap}`;
    const pagination = seedlingPage.paginationElements(site);
    pagination.totalnum.html(`共有 ${data.length} 筆資料。`);

    var container = $(`#datatable${site}`);
    $(`button[name=datasave${site}]`).off();
    var saveButtonName = `datasave${site}`;
    var tabletype = "data";
    seedlingPage.syncState({ pps, maxid, thispage, record: data });
    window.ppsall = pps;
    pps = pps;
    var data2 = processDataTable(data, thispage, pps, site, plotType);
    const speciesOptions = seedlingPage.state.csplist || window.csplist || [];

    var columns = [
        {
            data: "date",
            dateFormat: "YYYY-MM-DD",
            type: "date",
            allowInvalid: false,
        },
        { data: "trap", readOnly: true },
        { data: "plot", readOnly: true },
        { data: "tag", readOnly: true },
        {
            data: "csp",
            readOnly: true,
            type: "autocomplete",
            source: speciesOptions,
            strict: false,
            visibleRows: 10,
        },
        { data: "ht", type: "numeric", allowInvalid: false },
        { data: "cotno", type: "numeric", allowInvalid: false },
        { data: "leafno", type: "numeric", allowInvalid: false },
        {
            data: "status",
            type: "dropdown",
            source: ["A", "G", "D", "N", "S"],
            allowInvalid: false,
        },
        { data: "recruit", readOnly: true },
        { data: "sprout", readOnly: true },
        { data: "x", type: "numeric", allowInvalid: false },
        { data: "y", type: "numeric", allowInvalid: false },
        { data: "note" },
        { data: "alternotetable", readOnly: true, renderer: "html" },
        { data: "entry" },
        { data: "id" },
        { data: "user" },
    ];

    var colWidths = [
        120, 40, 40, 100, 120, 50, 50, 50, 40, 40, 60, 35, 35, 160, 160,
    ];
    var colHeaders = [
        "Date",
        "Trap",
        "Plot",
        "Tag",
        "種類",
        "長度",
        "子葉",
        "真葉",
        "狀態",
        "新舊",
        "萌櫱",
        "X",
        "Y",
        "Note",
        "特殊修改",
    ];

    var hiddenColumns = {
        columns: [15, 16, 17],
    };

    return createHandsontable(
        container,
        columns,
        data2,
        saveButtonName,
        seedlingPage.route("saveData"),
        tabletype,
        colWidths,
        hiddenColumns,
        colHeaders,
        thispage,
    );
}

function fsseedlingtableupdate(data, thispage, pps, maxid) {
    seedlingPage.setScopedNote("finish", null, "");
    if (!Array.isArray(data) || data.length === 0) {
        return;
    }

    var site = `${data[0].trap}`;
    seedlingPage.syncState({ thispage, pps, maxid, record: data });
    var container = $(`#datatable${site}`);

    if (!container.length || !container.data("handsontable")) {
        reloadSeedlingDataTable(data, thispage, pps, maxid, true);
        return;
    }

    var tableType = "data";
    dataTableUpdate(data, thispage, pps, plotType, tableType, site);
}

function recruittable(data, emptytable, csplist) {
    // console.log(entry);
    var site = data[0].trap;
    var thispage = 1;
    $(`button[name=recruitsave${site}]`).off();
    var container = $(`#recruittable${site}`);
    var saveButtonName = `recruitsave${site}`;
    var tabletype = "recruit";
    // var emptytable=emptytable;

    const plotValidator = (value, callback) => {
        if (value == 1 || value == 3 || value == 2 || value == "") {
            callback(true);
        } else {
            callback(false);
        }
    };

    var columns = [
        {
            data: "date",
            dateFormat: "YYYY-MM-DD",
            type: "date",
            allowInvalid: false,
        },
        { data: "trap", type: "numeric", allowInvalid: false },
        {
            data: "plot",
            type: "numeric",
            allowInvalid: false,
            validator: plotValidator,
        },
        { data: "tag" },
        {
            data: "csp",
            type: "autocomplete",
            source: csplist,
            strict: false,
            visibleRows: 10,
        },
        { data: "ht", type: "numeric", allowInvalid: false },
        { data: "cotno", type: "numeric", allowInvalid: false },
        { data: "leafno", type: "numeric", allowInvalid: false },

        {
            data: "recruit",
            type: "dropdown",
            source: ["R", "O", "T"],
            allowInvalid: false,
            visibleRows: 10,
        },
        {
            data: "sprout",
            type: "dropdown",
            source: ["FALSE", "TRUE"],
            allowInvalid: false,
            visibleRows: 10,
        },
        { data: "x", type: "numeric", allowInvalid: false },
        { data: "y", type: "numeric", allowInvalid: false },
        { data: "note" },
        {
            data: "tofix",
            type: "checkbox",
            checkedTemplate: "1",
            uncheckedTemplate: "",
        },
    ];

    var colWidths = [120, 40, 40, 80, 120, 50, 50, 50, 40, 90, 35, 35, 160, 50];
    var colHeaders = [
        "Date",
        "Trap",
        "Plot",
        "Tag",
        "種類",
        "長度",
        "子葉",
        "真葉",
        "新舊",
        "萌櫱",
        "X",
        "Y",
        "Note",
        "漏資料",
    ];

    var hiddenColumns = [];
    return createHandsontable(
        container,
        columns,
        emptytable,
        saveButtonName,
        seedlingPage.route("saveRecruit"),
        tabletype,
        colWidths,
        hiddenColumns,
        colHeaders,
        thispage,
    );
}

function deleteroll(tag, id, entry, trap) {
    if (confirm("確定刪除 " + tag + " 撿到環資料??")) {
        seedlingPage.setScopedNote("roll", trap, "");

        var saveUrl = seedlingPage.route("slroll", tag, id, entry, trap);
        var ajaxData = { _method: "DELETE" };
        var ajaxType = "post";

        function handleSuccess(res) {
            const notePayload = seedlingPage.notePayload(res, "slrollsavenote");
            if (notePayload.message != "") {
                seedlingPage.setScopedNote("roll", res.trap || trap, notePayload.message, notePayload.tone);
            }
            fsrolltableupdate(res.data, res.trap);
        }
        makeAjaxRequest(
            saveUrl,
            ajaxData,
            ajaxType,
            handleSuccess,
            function () {},
        );
    }
}

function fsrolltableupdate(data, trap) {
    var container = $(`#slrolltable${trap}`);
    var handsontable = container.data("handsontable");

    handsontable.updateData(buildSeedlingRollDisplayRows(data, trap));
    seedlingPage.bindRollDeleteButtons();
}

function fsslrolltable(slroll, covs) {
    var site = covs[0]["trap"];

    var container = $(`#slrolltable${site}`);

    var saveButtonName = `slrollsave${site}`;
    var tableType = "roll";
    var thispage = 1;

    var columns = [
        { data: "date", dateFormat: "YYYY-MM-DD", type: "date" },
        { data: "trap", type: "numeric", allowInvalid: false },
        { data: "plot", type: "numeric", allowInvalid: false },
        { data: "tag" },
        { data: "note" },
        { data: "delete", renderer: "html" },
        { data: "id" },
        { data: "year" },
        { data: "month" },
    ];

    var colWidths = [120, 50, 50, 80, 120, 50];
    var colHeaders = ["Date", "Trap", "Plot", "Tag", "Note", ""];

    var hiddenColumns = {
        columns: [6, 7, 8],
    };
    var handsontable = createHandsontable(
        container,
        columns,
        buildSeedlingRollDisplayRows(slroll, site),
        saveButtonName,
        seedlingPage.route("slroll", seedlingPage.context.entry, site),
        tableType,
        colWidths,
        hiddenColumns,
        colHeaders,
        thispage,
    );

    seedlingPage.bindRollDeleteButtons();

    return handsontable;
}

function openSeedlingAlternote(tag, entry, thispage) {
    const scope = getSeedlingAlternoteScope();
    const currentSite = seedlingPage.currentSite();
    const pagination = seedlingPage.paginationElements(currentSite);
    const resolvedThispage =
        seedlingPage.state.thispage
        || pagination.prev.attr("thispage")
        || pagination.next.attr("thispage")
        || thispage
        || scope.data("alternote-thispage")
        || 1;

    var saveUrl = `${seedlingPage.route("alternote", tag, entry, resolvedThispage)}?_=${Date.now()}`;
    handleAlternote(tag, entry, resolvedThispage, saveUrl);
}

function canOpenSeedlingAlternoteAfterDataSave(res) {
    const notePayload = seedlingPage.notePayload(res, "datasavenote");
    return notePayload.tone !== "error";
}

function saveSeedlingDataBeforeAlternote(tag, entry, thispage) {
    const currentSite = seedlingPage.currentSite();
    const resolvedEntry = seedlingPage.context.entry || entry;
    const pagination = seedlingPage.paginationElements(currentSite);
    const resolvedThispage =
        seedlingPage.state.thispage
        || pagination.prev.attr("thispage")
        || pagination.next.attr("thispage")
        || thispage
        || 1;
    const container = $(`#datatable${currentSite}`);
    const handsontable = container.data("handsontable");

    if (!handsontable) {
        openSeedlingAlternote(tag, resolvedEntry, resolvedThispage);
        return;
    }

    seedlingPage.setScopedNote("data", currentSite, "");

    const ajaxData = {
        data: handsontable.getSourceData(),
        entry: resolvedEntry,
        user: seedlingPage.context.user,
        plotType: seedlingPage.context.plotType,
        thispage: resolvedThispage,
    };

    makeAjaxRequest(
        seedlingPage.route("saveData"),
        ajaxData,
        "post",
        function (res) {
            handleSuccessAllTable(res, "data", handsontable);

            if (!canOpenSeedlingAlternoteAfterDataSave(res)) {
                return;
            }

            setTimeout(() => {
                openSeedlingAlternote(tag, resolvedEntry, resolvedThispage);
            }, 30);
        },
        function (err) {
            const detail = err?.xhr?.responseJSON?.datasavenote
                || err?.xhr?.responseJSON?.message
                || err?.xhr?.responseText
                || `${err?.status || ""} ${err?.error || "儲存失敗"}`;
            const tone = err?.xhr?.responseJSON?.datasavenote_type || "error";
            seedlingPage.setScopedNote("data", currentSite, detail, tone);
        },
    );
}

function alternote(tag, entry, thispage, envet) {
    saveSeedlingDataBeforeAlternote(tag, entry, thispage);
}

function deletealternote(tag, thispage) {
    const scope = getSeedlingAlternoteScope();
    const currentSite = seedlingPage.currentSite();
    const pagination = seedlingPage.paginationElements(currentSite);
    const resolvedTag = tag || scope.data("alternote-tag") || scope.find(".deletealternotebutton").attr("tag");
    const resolvedThispage =
        seedlingPage.state.thispage
        || pagination.prev.attr("thispage")
        || pagination.next.attr("thispage")
        || thispage
        || scope.data("alternote-thispage")
        || 1;

    var saveUrl = seedlingPage.route(
        "alterDelete",
        resolvedTag,
        seedlingPage.context.entry,
        resolvedThispage,
    );
    handleDeleteAlternote(resolvedTag, plotType, saveUrl);
}

const seedlingAlternoteFieldOptions = [
    ["Tag", "Tag"],
    ["Trap", "Trap"],
    ["Plot", "Plot"],
    ["csp", "種類"],
    ["原長度", "原長度"],
    ["原葉片數", "原葉片數"],
    ["狀態", "狀態"],
    ["other", "other"],
];

function getSeedlingAlternoteScope() {
    return window.seedlingPage?.scope
        ? window.seedlingPage.scope("alternote")
        : $(".seedling-alternote-panel").first();
}

function resetSeedlingAlternoteModal(scope = getSeedlingAlternoteScope()) {
    if (!scope || !scope.length) {
        return;
    }

    scope.find(".seedling-alternote-rows").empty();
    scope.find(".seedling-alternote-form").hide();
    scope.find("#alternotetable").hide().empty();
    scope.find(".alterstemid").html("");
    scope.find(".altertag").html("");
    scope.removeData("alternote-tag");
    scope.removeData("alternote-thispage");
    scope.removeData("alternote-id");
    scope.hide();
}

function closeSeedlingAlternoteModal(button) {
    const scope = button
        ? $(button).closest(".alternotetalbeouter")
        : getSeedlingAlternoteScope();
    resetSeedlingAlternoteModal(scope);
}

window.closeSeedlingAlternoteModal = closeSeedlingAlternoteModal;

function buildSeedlingAlternoteRow(field = "", value = "") {
    const optionsHtml = [
        `<option value="">選擇欄位</option>`,
        ...seedlingAlternoteFieldOptions.map(
            ([optionValue, label]) =>
                `<option value="${optionValue}" ${optionValue === field ? "selected" : ""}>${label}</option>`,
        ),
    ].join("");

    return `
        <div class="seedling-alternote-form-row">
            <select class="seedling-alternote-field">${optionsHtml}</select>
            <input type="text" class="seedling-alternote-value" value="${$("<div>").text(value ?? "").html()}" />
            <button type="button" class="seedling-alternote-remove">X</button>
        </div>
    `;
}

function bindSeedlingAlternoteForm(scope) {
    scope.find(".seedling-alternote-add")
        .off("click.seedling")
        .on("click.seedling", function () {
            scope.find(".seedling-alternote-rows").append(buildSeedlingAlternoteRow());
            bindSeedlingAlternoteForm(scope);
            refreshSeedlingAlternoteRemoveButtons(scope);
        });

    scope.find(".seedling-alternote-remove")
        .off("click.seedling")
        .on("click.seedling", function () {
            const rows = scope.find(".seedling-alternote-form-row");
            if (rows.length <= 1) {
                $(this).closest(".seedling-alternote-form-row").find("select").val("");
                $(this).closest(".seedling-alternote-form-row").find("input").val("");
                return;
            }
            $(this).closest(".seedling-alternote-form-row").remove();
            refreshSeedlingAlternoteRemoveButtons(scope);
        });
}

function refreshSeedlingAlternoteRemoveButtons(scope) {
    scope.find(".seedling-alternote-form-row").each(function (index) {
        $(this)
            .find(".seedling-alternote-remove")
            .toggleClass("is-hidden", index === 0);
    });
}

function renderSeedlingAlternoteForm(alterdata, tag, thispage) {
    const scope = getSeedlingAlternoteScope();
    const form = scope.find(".seedling-alternote-form");
    const rowsContainer = scope.find(".seedling-alternote-rows");
    const tableContainer = scope.find("#alternotetable");
    const normalizedData = alterdata || {};
    const id = normalizedData.id || "";

    scope.data("alternote-tag", tag);
    scope.data("alternote-thispage", thispage);
    scope.data("alternote-id", id);
    seedlingPage.syncState({ thispage });
    scope.find(".deletealternotebutton").attr({ tag: tag });

    tableContainer.hide().empty();
    form.show();
    rowsContainer.empty();

    const rows = Object.entries(normalizedData)
        .filter(([key, value]) => key !== "id" && value !== null && value !== undefined && value !== "")
        .map(([key, value]) => ({ field: key, value: `${value}` }));

    if (rows.length === 0) {
        rows.push({ field: "", value: "" });
    }

    rows.forEach((row) => {
        rowsContainer.append(buildSeedlingAlternoteRow(row.field, row.value));
    });

    bindSeedlingAlternoteForm(scope);
    refreshSeedlingAlternoteRemoveButtons(scope);

    scope.find("button[name=alternotesave]")
        .off("click.seedlingAlternote")
        .on("click.seedlingAlternote", function () {
            const payload = { id };

            scope.find(".seedling-alternote-form-row").each(function () {
                const field = $(this).find(".seedling-alternote-field").val();
                const value = $(this).find(".seedling-alternote-value").val();

                if (field && value !== "") {
                    payload[field] = value;
                }
            });

            const ajaxData = {
                data: [payload],
                entry: seedlingPage.context.entry,
                user: seedlingPage.context.user,
                plotType: seedlingPage.context.plotType,
                thispage,
            };

            makeAjaxRequest(
                seedlingPage.route("alternoteSave"),
                ajaxData,
                "post",
                function (res) {
                    if (res.datasavenote != "") {
                        seedlingPage.setScopedNote("alternote", seedlingPage.currentSite(), res.datasavenote);
                    }
                    seedlingPage.setScopedNote("data", seedlingPage.currentSite(), "");
                    fsseedlingtableupdate(
                        res.data,
                        res.thispage,
                        seedlingPage.state.pps,
                        res.maxid,
                    );
                    scope.find(".deletealternotebutton").show();
                },
                function () {},
            );
        });
}

function alternotetable(alterdata, tag, entry, thispage) {
    if (seedlingPage.context.plotType === "fsseedling") {
        renderSeedlingAlternoteForm(alterdata, tag, thispage);
        return null;
    }

    $("button[name=alternotesave]").off();
    $(".deletealternotebutton").attr({ tag: tag });
    var container = window.seedlingPage?.scope
        ? window.seedlingPage.scope("alternote").find("#alternotetable")
        : $("#alternotetable");

    if (container.handsontable("getInstance")) {
        container.handsontable("destroy");
    }

    var saveButtonName = "alternotesave";
    var tableType = "alternote";
    const speciesOptions = seedlingPage.state.csplist || window.csplist || [];

    var columns = [
        { data: "Trap", type: "numeric" },
        { data: "Plot", type: "numeric" },
        { data: "Tag" },
        {
            data: "csp",
            type: "autocomplete",
            source: speciesOptions,
            strict: false,
            visibleRows: 10,
            allowInvalid: false,
        },
        { data: "原長度" },
        { data: "原葉片數" },
        { data: "other" },
        { data: "狀態" },
        { data: "id" },
    ];

    var colWidths = [40, 40, 80, 120, 60, 60, 100];
    var colHeaders = [
        "Trap",
        "Plot",
        "Tag",
        "種類",
        "原長度",
        "原葉片數",
        "other",
        "狀態",
    ];

    var hiddenColumns = {
        columns: [7, 8],
    };
    const handsontable = createHandsontable(
        container,
        columns,
        alterdata,
        saveButtonName,
        seedlingPage.route("alternoteSave"),
        tableType,
        colWidths,
        hiddenColumns,
        colHeaders,
        thispage,
    );

    const refreshAlternoteTable = () => {
        const instance = container.data("handsontable");
        if (!instance) {
            return;
        }

        if (typeof instance.render === "function") {
            instance.render();
        }

        if (typeof instance.refreshDimensions === "function") {
            instance.refreshDimensions();
        }
    };

    requestAnimationFrame(() => {
        refreshAlternoteTable();
        setTimeout(refreshAlternoteTable, 40);
    });

    return handsontable;
}

function finish(entry) {
    var saveUrl = seedlingPage.route("finish", entry);
    var ajaxData = {};
    var ajaxType = "post";

    function handleSuccess(res) {
        if (res.finishnote != "") {
            seedlingPage.setScopedNote(
                "finish",
                null,
                res.finishnote,
                res.finishnote_type || "",
            );
        }
    }
    makeAjaxRequest(saveUrl, ajaxData, ajaxType, handleSuccess, function () {});
}

function seedlingUpdateRowDeleted(row, shape) {
    if (shape === "individual") return Boolean(row.individual_deleted_at);
    if (shape === "identity") return Boolean(row.stem_deleted_at || row.individual_deleted_at);
    return Boolean(row.deleted_at || row.record_deleted_at);
}

// 後端資料修改：特殊修改與個別 tag 共用同一組 Handsontable。
function buildSeedlingUpdateColumns(csplist) {
    return [
        { data: "census", type: "numeric", allowInvalid: false },
        { data: "year", type: "numeric", allowInvalid: false, readOnly: true },
        { data: "month", type: "numeric", allowInvalid: false, readOnly: true },
        { data: "date", dateFormat: "YYYY-MM-DD", type: "date", allowInvalid: false },
        { data: "trap", type: "numeric", allowInvalid: false },
        { data: "plot", type: "numeric", allowInvalid: false },
        { data: "tag" },
        { data: "mtag" },
        {
            data: "csp",
            type: "autocomplete",
            source: csplist || [],
            strict: false,
            visibleRows: 10,
        },
        { data: "ht", type: "numeric", allowInvalid: false },
        { data: "cotno", type: "numeric", allowInvalid: false },
        { data: "leafno", type: "numeric", allowInvalid: false },
        { data: "ind", type: "numeric", allowInvalid: false },
        { data: "recruit" },
        {
            data: "status",
            type: "dropdown",
            source: ["A", "G", "D", "N", ""],
            allowInvalid: false,
        },
        {
            data: "sprout",
            type: "dropdown",
            source: ["TRUE", "FALSE"],
            allowInvalid: false,
        },
        { data: "x", type: "numeric", allowInvalid: false },
        { data: "y", type: "numeric", allowInvalid: false },
        { data: "note" },
        { data: "alternote" },
        { data: "delete_action", renderer: "html", readOnly: true },
        { data: "source" },
        { data: "work_id" },
        { data: "record_id" },
        { data: "individual_id" },
        { data: "stem_id" },
        { data: "original_tag" },
        { data: "original_mtag" },
    ];
}

function seedlingUpdateTable(container, rows, csplist, fitToRows = false, tableShape = "work") {
    const existing = container.data("handsontable");
    if (existing && typeof existing.destroy === "function") {
        existing.destroy();
        container.removeData("handsontable");
    }
    container.empty();
    container.css({
        minHeight: "0",
        width: "100%",
    });

    const tableRows = Array.isArray(rows) ? rows : [];
    if (tableShape === "records" && tableRows.length === 0) {
        const blank = { _new_record: true };
        tableRows.push(blank);
        container.trigger("seedling-records-added", [[blank]]);
    }
    if (tableRows.length === 0 && tableShape !== "records") {
        container.html("<div class='tablenote'>沒有資料</div>");
        return null;
    }

    let columns = buildSeedlingUpdateColumns(csplist);
    let colHeaders = [
        "census",
        "year",
        "month",
        "date",
        "trap",
        "plot",
        "tag",
        "mtag",
        "種類",
        "長度",
        "子葉",
        "真葉",
        "ind",
        "新舊",
        "狀態",
        "萌櫱",
        "X",
        "Y",
        "Note",
        "特殊修改",
        "",
    ];
    let colWidths = [
        55, 50, 45, 120, 40, 40, 80, 80, 120, 45, 45, 45, 45, 40, 45, 100, 40, 40, 160, 160, 45,
    ];
    let hiddenColumns = { columns: [1, 2, 12, 21, 22, 23, 24, 25, 26, 27] };
    if (tableShape === "work") {
        columns.splice(20, 0, { data: "alternote_completed", type: "checkbox", checkedTemplate: true, uncheckedTemplate: false });
        colHeaders.splice(20, 0, "完成");
        colWidths.splice(20, 0, 50);
        hiddenColumns = { columns: [1, 2, 12, 22, 23, 24, 25, 26, 27, 28] };
    }

    if (tableShape === "individual") {
        columns = [
            { data: "mtag" },
            { data: "trap", type: "numeric", allowInvalid: false },
            { data: "plot", type: "numeric", allowInvalid: false },
            { data: "csp", type: "autocomplete", source: csplist || [], strict: false },
            { data: "x", type: "numeric", allowInvalid: false },
            { data: "y", type: "numeric", allowInvalid: false },
        ];
        colHeaders = ["mtag", "trap", "plot", "種類", "X", "Y"];
        colWidths = [80, 40, 40, 120, 40, 40];
        hiddenColumns = { columns: [] };
    } else if (tableShape === "identity") {
        columns = [
            { data: "tag" },
            { data: "mtag", readOnly: true },
            { data: "sprout", readOnly: true },
        ];
        columns.push({ data: "delete_action", renderer: "html", readOnly: true });
        colHeaders = ["tag", "mtag", "萌櫱", "刪除"];
        colWidths = [80, 80, 100, 60];
        hiddenColumns = { columns: [] };
    } else if (tableShape === "records") {
        columns = [
            { data: "census", type: "numeric", allowInvalid: false, readOnly: true },
            { data: "year", type: "numeric", allowInvalid: false, readOnly: true },
            { data: "month", type: "numeric", allowInvalid: false, readOnly: true },
            { data: "date", dateFormat: "YYYY-MM-DD", type: "date", allowInvalid: false },
            { data: "tag", readOnly: true },
            { data: "ht", type: "numeric", allowInvalid: false },
            { data: "cotno", type: "numeric", allowInvalid: false },
            { data: "leafno", type: "numeric", allowInvalid: false },
            { data: "recruit" },
            { data: "status", type: "dropdown", source: ["A", "G", "D", "N", ""], allowInvalid: false },
            { data: "note" },
            { data: "deletion_note", readOnly: true },
            { data: "delete_action", renderer: "html", readOnly: true },
            { data: "source" },
            { data: "work_id" },
            { data: "record_id" },
            { data: "individual_id" },
            { data: "stem_id" },
            { data: "original_tag" },
            { data: "original_mtag" },
        ];
        colHeaders = ["census", "year", "month", "date", "tag", "長度", "子葉", "真葉", "新舊", "狀態", "Note", "備註", ""];
        colWidths = [55, 50, 45, 120, 80, 45, 45, 45, 40, 45, 200, 180, 45];
        hiddenColumns = { columns: [11, 13, 14, 15, 16, 17, 18, 19] };
    }

    if (tableShape === "work") {
        columns.forEach((column) => {
            if (column.data !== "alternote_completed") column.readOnly = true;
        });
    }

    if (["work", "records", "identity"].includes(tableShape)) {
        tableRows.forEach((row) => {
            const eligible = !seedlingUpdateRowDeleted(row, tableShape) && (tableShape === "identity"
                ? ["TRUE", "1"].includes(String(row.sprout).toUpperCase()) : (tableShape === "work" ? row.recruit : row.status) === "N");
            row.delete_action = eligible
                ? `<button type="button" class="seedling-update-row-delete data-entry-delete-button" data-delete-table="${tableShape}" aria-label="刪除此筆資料"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>` : "";
        });
    }

    const visibleHiddenColumns = Array.isArray(hiddenColumns?.columns) ? hiddenColumns.columns : [];
    const tableWidth = window.HandsontableEntryLayout.tableWidth(colWidths, visibleHiddenColumns);
    const rowHeight = 35;
    const fullTableHeight = 44 + (tableRows.length * rowHeight);
    const tableHeight = fitToRows
        ? Math.max(90, fullTableHeight)
        : Math.max(90, Math.min(360, fullTableHeight));
    container.toggleClass("seedling-update-fit-table", fitToRows);
    container.css({
        height: fitToRows ? "auto" : tableHeight + "px",
        minWidth: tableWidth + "px",
        width: tableWidth + "px",
        overflow: "visible",
    });

    container.addClass("handsontable-expanded-grid");
    const entrySession = container.data("entry-session");
    const canonicalIndex = (index) => (container.data("canonical-rows") || tableRows).indexOf(tableRows[index]);
    const handsontable = new Handsontable(container[0], {
        data: tableRows, columns, colHeaders, colWidths, hiddenColumns,
        dataSchema: tableShape === "records" ? Object.assign(Object.fromEntries(columns.map((column) => [column.data, null])), { _new_record: true }) : undefined,
        contextMenu: tableShape === "records" ? ["row_above", "row_below"] : false,
        beforeChange() {
            if (container.closest(".workspace-content-body").data("seedling-saving")) return false;
        },
        beforeCreateRow() {
            if (container.closest(".workspace-content-body").data("seedling-saving")) return false;
        },
        afterCreateRow(index, amount, source) {
            if (tableShape !== "records" || source === "loadData") return;
            // getSourceDataAtRow() returns a copy; retain the rows edited by Handsontable.
            const added = tableRows.slice(index, index + amount);
            added.forEach((row) => { row._new_record = true; });
            container.trigger("seedling-records-added", [added]);
        },
        width: tableWidth,
        ...window.HandsontableEntryLayout.expandedSettings(tableRows.length),
        autoColumnSize: false, stretchH: "none", minSpareRows: 0,
        rowHeaders: true,
        rowHeaderWidth: window.HandsontableEntryLayout.rowHeaderWidth,
        manualColumnResize: true,
        currentRowClassName: "currentRow",
        licenseKey: "non-commercial-and-evaluation",
        cells(row, col) {
            const field = columns[col]?.data;
            return {
                readOnly: seedlingUpdateRowDeleted(tableRows[row] || {}, tableShape) || (
                    tableShape === "records" && ["census", "tag"].includes(field)
                        ? !tableRows[row]?._new_record : Boolean(columns[col]?.readOnly)
                ),
                ...(tableShape === "records" && tableRows[row]?._new_record && ["census", "tag"].includes(field)
                    ? { type: "dropdown", source: field === "census"
                        ? (container.data("census-periods") || []).map((period) => String(period.census))
                        : (container.data("allowed-tags") || []), strict: true, allowInvalid: false } : {}),
                className: [
                    seedlingUpdateRowDeleted(tableRows[row] || {}, tableShape) ? "seedling-update-deleted-cell" : "",
                    window.HandsontableEntryLayout.noteCellClass(field),
                    tableShape === "identity" && field === "sprout" && ["FALSE", "0"].includes(String(tableRows[row]?.sprout).toUpperCase()) ? "seedling-update-sprout-false" : "",
                    field === "alternote_completed" ? "htCenter htMiddle seedling-update-completed-cell" : "",
                    entrySession?.editedCellClass(canonicalIndex(row), field) || "",
                    entrySession?.hasError(canonicalIndex(row), field) ? "htInvalid" : "",
                ].filter(Boolean).join(" "),
            };
        },
        afterChange(changes, source) {
            if (!changes || source === "loadData") return;
            if (tableShape === "records" && source !== "censusSync") {
                changes.filter(([row, field]) => field === "census" && tableRows[row]?._new_record).forEach(([row, , , value]) => {
                    const period = (container.data("census-periods") || []).find((period) => String(period.census) === String(value));
                    this.setDataAtRowProp([[row, "year", period?.year ?? null], [row, "month", period?.month ?? null]], "censusSync");
                });
            }
            if (tableShape === "work" && source !== "completionSync") {
                changes.filter(([, field]) => field === "alternote_completed").forEach(([row, , , value]) => {
                    const tag = tableRows[row].original_tag;
                    const updates = tableRows.flatMap((other, index) => index !== row && !seedlingUpdateRowDeleted(other, "work") && other.original_tag === tag && other.alternote_completed !== value
                        ? [[index, "alternote_completed", value]] : []);
                    if (updates.length) this.setDataAtRowProp(updates, "completionSync");
                });
            }
            entrySession?.markChanges(changes, source, { resolveRow: canonicalIndex });
            container.trigger("seedling-draft-changed");
            this.render();
        },
    });
    entrySession?.bind(handsontable);
    window.HandsontableEntryLayout.bindDropdowns(handsontable);
    container.data("handsontable", handsontable);

    const refreshTable = () => {
        if (!handsontable) return;
        if (typeof handsontable.updateSettings === "function") {
            const settings = {
                width: tableWidth,
                colWidths,
                rowHeaderWidth: window.HandsontableEntryLayout.rowHeaderWidth,
                autoColumnSize: false,
                stretchH: "none",
                minSpareRows: 0,
                renderAllRows: fitToRows,
                viewportRowRenderingOffset: fitToRows ? tableRows.length : undefined,
            };
            if (fitToRows) {
                settings.height = "auto";
            } else {
                settings.height = tableHeight;
            }
            handsontable.updateSettings(settings);
        }
        if (typeof handsontable.refreshDimensions === "function") {
            handsontable.refreshDimensions();
        }
        if (typeof handsontable.render === "function") {
            handsontable.render();
        }
    };

    requestAnimationFrame(() => {
        refreshTable();
        setTimeout(refreshTable, 80);
    });

    return handsontable;
}

function deleteSeedlingUpdateRows(tableType, payload, tag, from, saveState) {
    const hasRows = tableType === 'all'
        ? ['workRows', 'identityRows', 'masterRows'].some((key) => Array.isArray(payload?.[key]) && payload[key].length > 0)
        : Array.isArray(payload) && payload.length > 0;

    if (!hasRows) {
        seedlingPage.setNote('.seedlingupdatesavenote', '沒有可刪除資料。', 'error');
        return;
    }

    const message = tableType === 'all'
        ? '確定要刪除此苗全部資料？將同步軟刪除個體、全部枝幹、歷次調查及 record1 工作資料，不處理 record2。'
        : tableType === 'identity'
            ? `確定刪除分支 ${payload[0]?.tag || ''}？將同步軟刪除此分支所有期次調查紀錄及 record1 工作資料。`
            : '確定要軟刪除此筆資料？';
    if (!window.confirm(message)) {
        return;
    }

    const requestPayload = {
        tableType,
        tag,
        from,
        user: seedlingPage.context.user,
    };

    if (tableType === 'all') {
        Object.assign(requestPayload, payload);
    } else {
        requestPayload.rows = payload;
    }

    seedlingPage.clearNotes();
    window.DataEntrySaveState.begin(saveState);
    makeAjaxRequest(
        seedlingPage.route('updateDataDelete'),
        requestPayload,
        'POST',
        function (res) {
            window.DataEntrySaveState.finish(saveState);
            seedlingPage.setNote('.seedlingupdatesavenote', res.datasavenote || '已刪除此筆資料', res.datasavenote_type || 'success');
            if (res.result === 'ok' && window.Livewire) {
                Livewire.dispatch('seedlingUpdateSaved', {
                    data: { tag: res.tag || tag, from, note: res.datasavenote || "已刪除此筆資料", noteType: res.datasavenote_type || "success" },
                });
            }
        },
        function (err) {
            window.DataEntrySaveState.finish(saveState);
            window.DataEntrySaveState.fail(saveState, err, '刪除失敗');
        },
    );
}


function renderSeedlingWorkTable(container, rows, allRows) {
    if (!container.length) return;
    container.empty();
    if (!rows.length) {
        container.append($("<p>").text("沒有資料"));
        return;
    }
    const fields = [
        ["census", "census"], ["date", "date"], ["trap", "trap"], ["plot", "plot"],
        ["tag", "tag"], ["mtag", "mtag"], ["csp", "種類"], ["ht", "長度"],
        ["cotno", "子葉"], ["leafno", "真葉"], ["recruit", "新舊"], ["status", "狀態"],
        ["sprout", "萌櫱"], ["x", "X"], ["y", "Y"], ["note", "Note"], ["alternote", "特殊修改"],
    ];
    const table = $("<table>").addClass("seedling-update-work-table");
    const header = $("<tr>");
    fields.forEach(([, label]) => header.append($("<th>").attr("scope", "col").text(label)));
    header.append($("<th>").attr("scope", "col").text("完成"), $("<th>").attr("scope", "col").text("刪除"));
    table.append($("<thead>").append(header));
    const body = $("<tbody>");
    rows.forEach((row) => {
        const deleted = seedlingUpdateRowDeleted(row, "work");
        const tr = $("<tr>").toggleClass("seedling-update-work-deleted", deleted);
        fields.forEach(([field]) => {
            let text = row[field] ?? "";
            if (field === "alternote" && typeof text === "string") {
                try {
                    const content = JSON.parse(text);
                    if (content && typeof content === "object") {
                        text = Object.entries(content).map(([key, value]) => `${key}：${typeof value === "object" ? JSON.stringify(value) : value}`).join("\n");
                    }
                } catch (_) { /* 非 JSON 的既有備註以原文呈現。 */ }
            }
            const cell = $("<td>").toggleClass("seedling-update-work-note", ["note", "alternote"].includes(field));
            if (field === "note" && !deleted) {
                const session = container.data("entry-session");
                const index = allRows.indexOf(row);
                const modified = () => Boolean(session?.isEdited(index, "note"));
                const input = $("<textarea>").attr({ rows: 2, "aria-label": `${row.tag} 調查備註` })
                    .val(String(text)).prop("disabled", Boolean(container.closest(".workspace-content-body").data("seedling-saving")))
                    .on("input", function () {
                        const previous = row.note;
                        row.note = this.value;
                        session?.markChanges([[index, "note", previous, this.value]], "edit");
                        cell.toggleClass("handsontable-edited-cell", modified());
                        container.trigger("seedling-draft-changed");
                    });
                const error = session?.errors().find((error) => error.row === index && (!error.field || error.field === "note"));
                cell.toggleClass("handsontable-edited-cell", modified());
                if (error) input.attr({ "aria-invalid": "true", title: error.message });
                cell.append(input);
            } else {
                cell.text(String(text));
            }
            tr.append(cell);
        });
        const completionCell = $("<td>");
        if (String(row.alternote ?? "").trim() !== "") {
            const checkbox = $("<input>").attr({ type: "checkbox", "aria-label": `${row.tag} 特殊修改完成` })
                .prop("checked", Boolean(row.alternote_completed)).prop("disabled", deleted || Boolean(container.closest(".workspace-content-body").data("seedling-saving")))
                .on("change", function () {
                    allRows.filter((other) => !seedlingUpdateRowDeleted(other, "work") && other.original_tag === row.original_tag)
                        .forEach((other) => { other.alternote_completed = this.checked; });
                    container.trigger("seedling-draft-changed");
                    renderSeedlingWorkTable(container, rows, allRows);
                });
            completionCell.append(checkbox);
        }
        tr.append(completionCell);
        const action = $("<td>");
        if (!deleted && row.recruit === "N") {
            action.append($("<button>").attr({ type: "button", "aria-label": `刪除 ${row.tag} 工作資料` })
                .addClass("seedling-update-work-delete data-entry-delete-button").text("×").data("work-row", row));
        }
        tr.append(action);
        body.append(tr);
    });
    table.append(body);
    container.append(table);
}

function renderSeedlingUpdateTables(tag, workRows, identityRows, masterRows, csplist, from, censusPeriods = []) {
    const workContainer = $("#seedlingUpdateWorkTable");
    const identityContainer = jQuery("#seedlingUpdateIdentityTable");
    const masterContainer = jQuery("#seedlingUpdateMasterTable");

    if (!identityContainer.length || !masterContainer.length) {
        return false;
    }

    masterContainer.data("census-periods", censusPeriods);
    masterContainer.data("allowed-tags", identityRows.filter((row) => !seedlingUpdateRowDeleted(row, "identity")).map((row) => String(row.tag)));

    masterContainer.off("seedling-records-added").on("seedling-records-added", function (event, rows) {
        rows.forEach((row) => { if (!masterRows.includes(row)) masterRows.push(row); });
    });
    const individualContainer = $("#seedlingUpdateIndividualTable");
    const individualRows = [...new Map(identityRows.filter((row) => row.individual_id)
        .map((row) => [row.individual_id, { ...row }])).values()];
    const editFields = {
        individual: ["mtag", "trap", "plot", "csp", "x", "y"],
        identity: ["tag"],
        records: ["date", "ht", "cotno", "leafno", "recruit", "status", "note"],
        work: ["alternote_completed", "note"],
    };
    const signature = (row, fields) => JSON.stringify(fields.map((field) => String(row[field] ?? "")));
    const groups = {
        individual: { rows: individualRows, container: individualContainer, key: "individual_id" },
        identity: { rows: identityRows, container: identityContainer, key: "stem_id" },
        records: { rows: masterRows, container: masterContainer, key: "record_id" },
        work: { rows: workRows, container: workContainer, key: "work_id" },
    };
    let draftConflict = false;
    Object.entries(groups).forEach(([shape, group]) => {
        group.baseline = new Map(group.rows.map((row) => [String(row[group.key] ?? row.id ?? ""), signature(row, editFields[shape])]));
        group.session = window.HandsontableEntrySession.create(group.container.attr("id") || "seedlingUpdateWorkTable", {
            rows: group.rows, readRows: () => group.rows,
            storageKey: `seedling-update:${seedlingPage.context.user}:${from}:${tag}:${shape}`,
            onStorageError: () => seedlingPage.setNote(".seedlingupdatesavenote", "瀏覽器無法保存草稿，請保留本頁並完成儲存。", "warning"),
        });
        const restored = group.session.restoredRows();
        if (restored) group.rows.splice(0, group.rows.length, ...restored);
        draftConflict ||= group.session.hasDraftConflict();
        group.container.data("entry-session", group.session).data("canonical-rows", group.rows);
    });
    const changed = (rows, shape) => rows.filter((row) => !seedlingUpdateRowDeleted(row, shape)
        && (row._new_record || groups[shape].baseline.get(String(row[groups[shape].key] ?? row.id ?? "")) !== signature(row, editFields[shape])));
    const buildSavePayload = () => ({
        tag, from, user: seedlingPage.context.user,
        individualRows: changed(individualRows, "individual"),
        workRows: from === "alternote" ? changed(workRows, "work")
            .map((row) => {
                const values = { work_id: row.work_id };
                const baseline = groups.work.baseline.get(String(row.work_id ?? row.id ?? ""));
                const original = baseline ? JSON.parse(baseline) : [];
                if (`${row.alternote ?? ""}`.trim() !== "" && String(row.alternote_completed ?? "") !== original[0]) {
                    values.alternote_completed = Boolean(row.alternote_completed);
                }
                if (String(row.note ?? "") !== original[1]) values.note = row.note ?? "";
                return values;
            }).filter((row) => Object.keys(row).length > 1) : [],
        identityRows: changed(identityRows, "identity"),
        masterRows: changed(masterRows, "records").filter((row) => !row._new_record ||
            ["census", "year", "month", "tag", ...editFields.records].some((field) => String(row[field] ?? "").trim() !== "")),
    });
    const hasChanges = (payload) => [payload.individualRows, payload.workRows, payload.identityRows, payload.masterRows]
        .some((rows) => rows.length > 0);
    const refreshDirty = () => {
        const payload = buildSavePayload();
        const names = { individual: "individualRows", identity: "identityRows", records: "masterRows", work: "workRows" };
        Object.entries(groups).forEach(([shape, group]) => group.session.setDirty(payload[names[shape]].length > 0));
    };
    Object.values(groups).forEach((group) => group.container.off("seedling-draft-changed").on("seedling-draft-changed", refreshDirty));
    masterContainer.on("seedling-records-added", refreshDirty);
    let saving = false;
    const allowNavigation = () => {
        if (draftConflict || saving) {
            window.HandsontableUnsavedGuard.show("seedlingUpdateMasterTable", draftConflict
                ? "請先確認並處理舊草稿。" : "資料正在儲存，請稍候。");
            return false;
        }
        refreshDirty();
        const allowed = Object.values(groups).every((group) => window.HandsontableUnsavedGuard.allow(group.session.id));
        return allowed || window.HandsontableUnsavedGuard.show("seedlingUpdateMasterTable");
    };
    let leaving = false;
    const confirmNavigation = () => {
        if (leaving) return true;
        if (saving || draftConflict) return allowNavigation();
        refreshDirty();
        if (!hasChanges(buildSavePayload())) return true;
        if (!window.confirm("有未儲存資料，確定要放棄修改並離開嗎？")) return false;
        leaving = true;
        Object.values(groups).forEach((group) => group.session.markClean());
        return true;
    };
    const page = individualContainer.closest(".workspace-content-body")[0];
    $(page).data("seedling-saving", draftConflict);
    if (window.__seedlingUpdateNavigationGuard) {
        ["click", "change", "submit"].forEach((event) => document.removeEventListener(event, window.__seedlingUpdateNavigationGuard, true));
    }
    const navigationGuard = (event) => {
        if (!page?.isConnected) return;
        const control = event.target.closest("button, select, form, a");
        if (!control) return;
        let navigation = false;
        if (event.type === "click") {
            const action = control.getAttribute("wire:click") || "";
            const formAction = control.form?.getAttribute("wire:submit.prevent") || "";
            navigation = /^(searchTag|nextUnfinished)/.test(action)
                || (control.type === "submit" && ["alternote", "indTag"].includes(formAction))
                || (control.tagName === "A" && control.href && control.target !== "_blank" && !control.getAttribute("href").startsWith("#"));
        } else if (event.type === "submit") {
            navigation = ["alternote", "indTag"].includes(control.getAttribute("wire:submit.prevent"));
        } else if (event.type === "change") {
            navigation = control.name === "goto" && page.contains(control);
        }
        if (navigation && !confirmNavigation()) {
            event.preventDefault();
            event.stopImmediatePropagation();
            if (control.name === "goto") {
                const options = Array.from(control.options);
                control.value = options.find((option) => option.textContent === tag)?.value ?? control.value;
            }
        }
    };
    if (window.__seedlingUpdateBeforeUnload) window.removeEventListener("beforeunload", window.__seedlingUpdateBeforeUnload);
    const beforeUnload = (event) => {
        if (page?.isConnected && !leaving && (saving || hasChanges(buildSavePayload()))) {
            event.preventDefault();
            event.returnValue = "";
        }
    };
    window.__seedlingUpdateBeforeUnload = beforeUnload;
    window.addEventListener("beforeunload", beforeUnload);
    window.__seedlingUpdateNavigationGuard = navigationGuard;
    ["click", "change", "submit"].forEach((event) => document.addEventListener(event, navigationGuard, true));
    const filter = $("#seedlingUpdateBranchFilter");
    let showDeleted = false;
    const visible = (rows, shape) => rows.filter((row) => showDeleted || !seedlingUpdateRowDeleted(row, shape));
    const redraw = () => {
        const branch = filter.val() || "";
        seedlingUpdateTable(individualContainer, visible(individualRows, "individual"), csplist, true, "individual");
        renderSeedlingWorkTable(workContainer, visible(workRows, "work"), workRows);
        seedlingUpdateTable(identityContainer, visible(identityRows, "identity").filter((row) => !branch || `${row.tag}` === branch), csplist, true, "identity");
        seedlingUpdateTable(masterContainer, visible(masterRows, "records").filter((row) => row._new_record || !branch || `${row.tag}` === branch), csplist, true, "records");
    };
    filter.empty().append(new Option("所有分支", ""));
    [...new Set([...identityRows, ...masterRows].map((row) => `${row.tag ?? ""}`).filter(Boolean))]
        .sort((a, b) => a.localeCompare(b, undefined, { numeric: true }))
        .forEach((branch) => filter.append(new Option(branch, branch)));
    filter.off("change.seedlingUpdateBranch").on("change.seedlingUpdateBranch", redraw);
    const deletedButton = $("button[name=seedlingUpdateShowDeleted]");
    deletedButton.text("顯示已刪除資料").attr("aria-pressed", "false")
        .off("click.seedlingUpdateDeleted").on("click.seedlingUpdateDeleted", function () {
            showDeleted = !showDeleted;
            $(this).text(showDeleted ? "隱藏已刪除資料" : "顯示已刪除資料").attr("aria-pressed", String(showDeleted));
            redraw();
        });
    redraw();
    refreshDirty();
    if (draftConflict) {
        $(page).data("seedling-saving", true);
        seedlingPage.setNote(".seedlingupdatesavenote", "正式資料已變更，舊草稿未套用。請先下載草稿確認，再捨棄舊草稿。", "warning");
        const controls = $("<span>").attr("data-seedling-draft-conflict", "");
        $("[data-seedling-draft-conflict]").remove();
        controls.append($("<button>").attr("type", "button").text("下載舊草稿").on("click", () => {
            const data = Object.fromEntries(Object.keys(groups).map((shape) => [shape, sessionStorage.getItem(`seedling-update:${seedlingPage.context.user}:${from}:${tag}:${shape}`)]));
            const url = URL.createObjectURL(new Blob([JSON.stringify(data, null, 2)], { type: "application/json" }));
            const link = document.createElement("a"); link.href = url; link.download = `seedling-${tag}-draft.json`; link.click(); URL.revokeObjectURL(url);
        }));
        controls.append($("<button>").attr("type", "button").text("捨棄舊草稿並重新載入").on("click", () => {
            if (!window.confirm("確定捨棄未儲存的舊草稿？")) return;
            Object.keys(groups).forEach((shape) => sessionStorage.removeItem(`seedling-update:${seedlingPage.context.user}:${from}:${tag}:${shape}`));
            Object.values(groups).forEach((group) => group.session.discard());
            window.location.reload();
        }));
        individualContainer.before(controls);
    }

    const saveButton = $("button[name=seedlingUpdateSave]");
    const setSaving = (value) => {
        saving = value;
        Object.values(groups).forEach((group) => group.session.setSaving(value));
        $(page).data("seedling-saving", value || draftConflict);
        saveButton.prop("disabled", value || draftConflict);
        if (value) workContainer.find('input[type="checkbox"], textarea').prop("disabled", true);
        else renderSeedlingWorkTable(workContainer, visible(workRows, "work"), workRows);
    };
    const saveState = { buttons: saveButton.toArray(), setSaving,
        feedback: (message, status) => seedlingPage.setNote(".seedlingupdatesavenote", message, status) };
    const locateErrors = (response, payload) => {
        Object.values(groups).forEach((group) => group.session.setErrors([]));
        const names = { individualRows: "individual", identityRows: "identity", masterRows: "records", workRows: "work" };
        Object.entries(response.errors || {}).forEach(([path, messages]) => {
            const match = path.match(/^(individualRows|identityRows|masterRows|workRows|recordKeys)\.(\d+)(?:\.(\w+))?/);
            if (!match) return;
            const group = groups[match[1] === "recordKeys" ? "records" : names[match[1]]];
            const submitted = match[1] === "recordKeys" ? { record_id: match[2] } : payload[match[1]][Number(match[2])];
            const row = group.rows.findIndex((item) => item === submitted || (submitted?.[group.key] != null && String(item[group.key]) === String(submitted[group.key])));
            if (row >= 0) group.session.setErrors([...group.session.errors(), ...[].concat(messages).map((message) => ({ row, field: match[3] || "", message }))]);
        });
        if (!Object.values(groups).some((group) => group.session.errors().length)) return;
        filter.val(""); redraw();
        for (const group of Object.values(groups)) {
            if (!group.session.firstError()) continue;
            if (group === groups.work) {
                workContainer.find('textarea[aria-invalid="true"]').first().trigger("focus");
                group.container[0]?.scrollIntoView({ block: "nearest" });
                break;
            }
            const hot = group.container.data("handsontable");
            group.session.focusFirstError(hot?.getSettings().columns, { resolveRow: (row) => hot?.getSourceData().indexOf(group.rows[row]) ?? -1 });
            group.container[0]?.scrollIntoView({ block: "nearest" });
            break;
        }
    };
    saveButton.prop("disabled", draftConflict);
    saveButton.off("click.seedlingUpdateSave").on("click.seedlingUpdateSave", function () {
        if (saving || draftConflict) return;
        seedlingPage.clearNotes();
        const payload = buildSavePayload();
        if (!hasChanges(payload)) {
            seedlingPage.setNote(".seedlingupdatesavenote", "沒有修改資料。", "success");
            return;
        }
        window.DataEntrySaveState.begin(saveState);
        makeAjaxRequest(
            seedlingPage.route("updateData"),
            JSON.stringify(payload),
            "POST",
            function (res) {
                window.DataEntrySaveState.finish(saveState);
                if (res.result === "ok") Object.entries(groups).forEach(([shape, group]) => {
                    group.session.markClean(group.rows);
                    group.baseline = new Map(group.rows.map((row) => [String(row[group.key] ?? row.id ?? ""), signature(row, editFields[shape])]));
                });
                else locateErrors(res, payload);
                seedlingPage.setNote(".seedlingupdatesavenote", res.datasavenote || "資料已儲存", res.datasavenote_type || "success");
                if (res.result === "ok" && window.Livewire) {
                    setSaving(true);
                    Livewire.dispatch("seedlingUpdateSaved", {
                        data: { tag: res.tag || tag, from: res.from || from, note: res.datasavenote || "資料已儲存", noteType: res.datasavenote_type || "success" },
                    });
                }
            },
            function (err) {
                window.DataEntrySaveState.finish(saveState);
                locateErrors(err?.xhr?.responseJSON || err?.response || {}, payload);
                window.DataEntrySaveState.fail(saveState, err, seedlingAjaxErrorDetail(err, "儲存失敗"));
                console.error("seedling update save failed", err);
            },
            { contentType: "application/json", processData: false, dataType: "json" },
        );
    });

    $("button[name=seedlingUpdateDeleteAll]")
        .off("click.seedlingUpdateDelete")
        .on("click.seedlingUpdateDelete", function () {
            if (!allowNavigation()) return;
            deleteSeedlingUpdateRows("all", {
                workRows,
                identityRows,
                masterRows,
            }, tag, from, saveState);
        });


    workContainer.off("click.seedlingWorkDelete").on("click.seedlingWorkDelete", ".seedling-update-work-delete", function () {
        if (!allowNavigation()) return;
        deleteSeedlingUpdateRows("work", [$(this).data("work-row")], tag, from, saveState);
    });

    masterContainer.add(identityContainer)
        .off("click.seedlingUpdateRowDelete")
        .on("click.seedlingUpdateRowDelete", ".seedling-update-row-delete", function (event) {
            event.preventDefault();
            if (saving || draftConflict) return;
            const button = $(this);
            const tableType = button.data("delete-table");
            const tableContainer = tableType === "work" ? workContainer : tableType === "identity" ? identityContainer : masterContainer;
            const hot = tableContainer.data("handsontable");
            if (!hot) return;

            const selectedCell = hot.getCoords(button.closest("td")[0]);
            const rowIndex = selectedCell ? selectedCell.row : -1;
            const row = rowIndex >= 0 ? hot.getSettings().data[hot.toPhysicalRow(rowIndex)] : null;
            if (!row) {
                seedlingPage.setNote(".seedlingupdatesavenote", "沒有可刪除資料。", "error");
                return;
            }

            if (tableType === "records" && row._new_record) {
                const index = masterRows.indexOf(row);
                if (index >= 0) masterRows.splice(index, 1);
                refreshDirty();
                redraw();
                return;
            }
            if (!allowNavigation()) return;
            deleteSeedlingUpdateRows(tableType, [row], tag, from, saveState);
        });

    return true;
}

function renderSeedlingUpdateTablesFromDom() {
    const payloadElement = document.getElementById("seedlingUpdatePayload");
    if (!payloadElement) {
        return false;
    }

    let payload = null;
    try {
        payload = JSON.parse(payloadElement.textContent || "{}");
    } catch (error) {
        console.error("seedling update payload parse failed", error);
        return false;
    }

    if (!payload || !payload.tag) {
        return false;
    }

    return renderSeedlingUpdateTables(
        payload.tag,
        payload.workRows || [],
        payload.identityRows || [],
        payload.masterRows || [],
        payload.csplist || [],
        payload.from || "",
        payload.censusPeriods || [],
    );
}

let seedlingUpdateRenderTimers = [];

function scheduleSeedlingUpdateRender(payload = null) {
    seedlingUpdateRenderTimers.forEach((timer) => clearTimeout(timer));
    seedlingUpdateRenderTimers = [];

    const render = () => {
        if (payload) {
            const rendered = renderSeedlingUpdateTables(
                payload.tag,
                payload.workRows || [],
                payload.identityRows || [],
                payload.masterRows || [],
                payload.csplist || [],
                payload.from || "",
                payload.censusPeriods || [],
            );
            if (rendered) return true;
        }

        return renderSeedlingUpdateTablesFromDom();
    };

    const firstDelay = payload ? 0 : 40;
    seedlingUpdateRenderTimers.push(setTimeout(() => {
        if (render()) return;

        seedlingUpdateRenderTimers.push(setTimeout(render, 80));
    }, firstDelay));
}

window.renderSeedlingUpdateTablesFromDom = renderSeedlingUpdateTablesFromDom;

document.addEventListener("livewire:init", () => {
    if (window.__boundSeedlingUpdateEvents) return;
    window.__boundSeedlingUpdateEvents = true;

    Livewire.on("seedling-update-data", ({ tag, workRows, identityRows, masterRows, csplist, from, censusPeriods }) => {
        scheduleSeedlingUpdateRender({ tag, workRows, identityRows, masterRows, csplist, from, censusPeriods });
    });

    scheduleSeedlingUpdateRender();
});

document.addEventListener("DOMContentLoaded", () => {
    scheduleSeedlingUpdateRender();
});
