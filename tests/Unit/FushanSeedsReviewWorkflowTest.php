<?php

namespace Tests\Unit;

use App\Jobs\FsSeedsCheck;
use App\Models\FsSeedsDateinfo;
use App\Models\FsSeedsReviewItem;
use App\Services\Fushan\SeedsReviewService;
use App\Support\Fushan\SeedTrap;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use ReflectionMethod;
use Tests\TestCase;

class FushanSeedsReviewWorkflowTest extends TestCase
{
    public function test_survey_count_excludes_not_surveyed_status(): void
    {
        $method = new ReflectionMethod(\App\Http\Controllers\Fushan\SeedsController::class, 'seedSurveyCounts');
        $counts = $method->invoke(new \App\Http\Controllers\Fushan\SeedsController, collect([
            ['status' => 'imported'], ['status' => 'not_surveyed'], ['status' => 'not_surveyed'],
            ['status' => null], ['status' => 'pending_review'],
        ]));
        $this->assertSame(['survey_count' => 3, 'skipped_count' => 2], $counts);
        $this->assertSame(['survey_count' => 0, 'skipped_count' => 0], $method->invoke(
            new \App\Http\Controllers\Fushan\SeedsController, collect()
        ));
    }

    public function test_seed_trap_is_normalized_to_three_digits(): void
    {
        $this->assertSame('002', SeedTrap::normalize(2));
        $this->assertSame('002', SeedTrap::normalize('02'));
        $this->assertSame('002', SeedTrap::normalize('002'));
        $this->assertSame(2, SeedTrap::validationValue('002'));
    }

    public function test_survey_traps_exclude_42_in_all_supported_formats(): void
    {
        foreach ([42, '42', '042', '0042', 0, 108, '', 'invalid'] as $trap) {
            $this->assertFalse(SeedTrap::isSurveyTrap($trap));
        }
        foreach ([1, '001', 41, 43, 107] as $trap) {
            $this->assertTrue(SeedTrap::isSurveyTrap($trap));
        }
        $this->assertCount(106, array_filter(range(1, 107), fn ($trap) => SeedTrap::isSurveyTrap($trap)));
    }

    public function test_seed_check_rejects_non_numeric_trap_text(): void
    {
        $checker = new FsSeedsCheck;

        foreach (['63.', '6 3', '63a', '63.0'] as $trap) {
            $result = $checker->check(['census' => '1177', 'trap' => $trap, 'csp' => 'nothing'], []);
            $this->assertSame('Trap 不正確', $result['checknote'], "{$trap} should be rejected");
        }

        $valid = $checker->check(['census' => '1177', 'trap' => '063', 'csp' => 'nothing'], []);
        $this->assertSame('', $valid['checknote']);
    }

    public function test_dateinfo_uses_census_as_its_primary_key(): void
    {
        $dateinfo = new FsSeedsDateinfo;

        $this->assertSame('census', $dateinfo->getKeyName());
        $this->assertFalse($dateinfo->getIncrementing());
        $this->assertSame('int', $dateinfo->getKeyType());
    }

    public function test_seed_review_routes_are_registered(): void
    {
        foreach ([
            'admin.fushan.seeds.submission-check',
            'admin.fushan.seeds.submissions',
            'admin.fushan.seeds.pending-data',
            'admin.fushan.seeds.scans',
            'admin.fushan.seeds.reviews',
            'admin.fushan.seeds.reviews.edit',
            'admin.fushan.seeds.reviews.items',
            'admin.fushan.seeds.reviews.table.save',
            'admin.fushan.seeds.reviews.rows.review',
            'admin.fushan.seeds.reviews.import',
            'admin.fushan.seeds.reviews.close',
            'admin.fushan.seeds.files.photos.destroy',
        ] as $name) {
            $this->assertTrue(Route::has($name), "Missing route {$name}");
        }
    }

    public function test_long_leaf_litsea_accepts_f_m_and_mf_only(): void
    {
        $checker = new FsSeedsCheck;

        foreach (['F', 'M', 'MF'] as $sex) {
            $result = $checker->check($this->flowerRow($sex), [], []);
            $this->assertSame('', $result['checknote'], "{$sex} should be accepted");
        }

        $invalid = $checker->check($this->flowerRow('FM'), [], []);
        $this->assertStringContainsString('F、M 或 MF', $invalid['checknote']);
    }

    public function test_seed_validation_applies_automatic_zeros_before_returning_other_errors(): void
    {
        $checker = new \App\Jobs\FsSeedsCheck();
        $result = $checker->check([
            'census' => '1177',
            'trap' => '001',
            'csp' => '測試種',
            'code' => '5',
            'count' => '0',
            'seeds' => '',
            'viability' => '',
            'fragments' => '',
            'sex' => '',
        ], []);

        $this->assertSame('數量 不得為 0。', $result['checknote']);
        $this->assertSame('0', $result['result']['seeds']);
        $this->assertSame('0', $result['result']['viability']);
        $this->assertSame('0', $result['result']['fragments']);
    }

    public function test_historical_non_code_three_fragment_na_is_preserved(): void
    {
        $checker = new FsSeedsCheck;
        $row = [
            'census' => '403',
            'trap' => '001',
            'csp' => '測試種',
            'code' => '5',
            'count' => '1',
            'seeds' => '0',
            'viability' => '0',
            'fragments' => 'NA',
            'sex' => '',
        ];

        $historical = $checker->check($row, []);
        $this->assertSame('', $historical['checknote']);
        $this->assertSame('NA', $historical['result']['fragments']);

        $row['census'] = '404';
        $current = $checker->check($row, []);
        $this->assertSame('碎片3數量 應為 空白/0。', $current['checknote']);
    }

    public function test_review_tables_use_the_shared_components(): void
    {
        $feedback = file_get_contents(resource_path('views/components/app-feedback.blade.php'));
        $this->assertStringContainsString('app-feedback-note--success', $feedback);
        $this->assertStringContainsString('app-feedback-note--error', $feedback);
        $this->assertStringContainsString('app-feedback-list', $feedback);

        $submissions = file_get_contents(resource_path('views/pages/fushan/seeds_submissions.blade.php'));
        $this->assertStringContainsString('workspace-content-body--table-width', $submissions);
        $this->assertStringContainsString('workspace-grid-panel--table-width', $submissions);
        $this->assertStringContainsString('<x-workspace-page-header title="送審資料｜尚未結案批次">', $submissions);
        $this->assertStringNotContainsString('<h2>', $submissions);
        $this->assertStringContainsString('workspace-page-meta', $submissions);
        $this->assertStringContainsString('data-table-wrap', $submissions);
        $this->assertStringNotContainsString('seeds-workflow-page', $submissions);
        $this->assertStringNotContainsString('style="width:', $submissions);

        $reviews = file_get_contents(resource_path('views/pages/fushan/seeds_reviews.blade.php'));
        $this->assertStringContainsString('workspace-content-body--table-width', $reviews);
        $this->assertStringContainsString('workspace-grid-panel--table-width', $reviews);
        $this->assertStringContainsString('<x-workspace-page-header title="資料審核｜待審核批次">', $reviews);
        $this->assertStringNotContainsString('<h2>', $reviews);
        $this->assertStringContainsString('workspace-page-meta', $reviews);
        $this->assertStringContainsString('data-table-wrap', $reviews);
        $this->assertStringNotContainsString('seeds-page-title', $reviews);
        $this->assertStringNotContainsString('seeds-workflow-page', $reviews);
        $this->assertStringNotContainsString('seeds-workflow-table', $reviews);

        foreach (['seeds_submission_check.blade.php', 'seeds_review_edit.blade.php', 'seeds_review_items.blade.php'] as $reviewPage) {
            $source = file_get_contents(resource_path("views/pages/fushan/{$reviewPage}"));
            $this->assertStringContainsString('workspace-content-body--table-width', $source);
            $this->assertStringContainsString('workspace-grid-panel--table-width', $source);
            $this->assertStringContainsString('workspace-action-row', $source);
            $this->assertStringNotContainsString('seeds-workflow-page', $source);
            $this->assertStringNotContainsString('seeds-page-title', $source);
            $this->assertStringNotContainsString('seeds-section-title', $source);
            $this->assertStringNotContainsString('style="', $source);
        }

        $reviewEdit = file_get_contents(resource_path('views/pages/fushan/seeds_review_edit.blade.php'));
        $reviewItems = file_get_contents(resource_path('views/pages/fushan/seeds_review_items.blade.php'));
        $workspaceCss = file_get_contents(public_path('css/data-management/workspace.css'));
        $this->assertStringContainsString('x-workspace-page-header title="資料審核｜完整資料檢查"', $reviewEdit);
        $this->assertStringContainsString('調查資料掃描檔：{{ $dateinfo->census }}.pdf', $reviewEdit);
        $this->assertStringNotContainsString('<h2>完整資料檢查</h2>', $reviewEdit);
        $this->assertStringContainsString('id="seeds-admin-review-hot-review-details"', $reviewEdit);
        $this->assertStringContainsString('class="text_box workspace-grid-panel--table-width seeds-review-detail-list" hidden', $reviewEdit);
        $this->assertStringContainsString('<h2>審核內容</h2>', $reviewEdit);
        $this->assertStringContainsString('x-workspace-page-header title="資料審核｜管理員審核"', $reviewItems);
        $this->assertStringContainsString('調查資料掃描檔：{{ $dateinfo->census }}.pdf', $reviewItems);
        $this->assertStringNotContainsString('<h2>管理員審核</h2>', $reviewItems);
        $this->assertStringContainsString('確認新版掃描檔', $reviewItems);
        // 管理員審核可切換上一週／下一週，送出表內按鈕後保留捲動位置。
        $this->assertStringContainsString('上一週（第 {{ $previousCensus }} 次）', $reviewItems);
        $this->assertStringContainsString('下一週（第 {{ $nextCensus }} 次）', $reviewItems);
        $this->assertStringContainsString("sessionStorage.setItem(key, String(window.scrollY))", $reviewItems);
        // 完整資料檢查的表格上下皆有分頁。
        $this->assertStringContainsString("'bottomPagination' => true", $reviewEdit);
        $this->assertStringContainsString('suffix="-bottom"', file_get_contents(resource_path('views/components/fushan/seeds-review-handsontable.blade.php')));
        $this->assertStringContainsString("['', '-bottom']", file_get_contents(public_path('js/handsontable-entry-pagination.js')));
        $this->assertStringContainsString('$batch->surveyScanFile', $reviews);
        $this->assertStringContainsString('確認新版', $reviews);
        $this->assertStringContainsString('.workspace-page-header > * + *', $workspaceCss);

        $reviewGrid = file_get_contents(resource_path('views/components/fushan/seeds-review-handsontable.blade.php'));
        $reviewGridJs = file_get_contents(public_path('js/seeds-review-grid.js'));
        $seedsCss = file_get_contents(public_path('css/seeds.css'));
        $this->assertStringContainsString('x-data-entry.handsontable', $reviewGrid);
        $this->assertStringContainsString('x-data-entry.pagination-navigation', $reviewGrid);
        $this->assertStringNotContainsString('data-seeds-review-save', $reviewGrid);
        $this->assertStringNotContainsString('<h2>審核內容</h2>', $reviewGrid);
        $this->assertStringNotContainsString('seeds-section-title', $reviewGrid);
        $this->assertStringNotContainsString('seeds-section-divider', $reviewGrid);
        $this->assertStringContainsString('HandsontablePaginationDraft.create', $reviewGridJs);
        $this->assertStringContainsString('const pageSize = 29;', $reviewGridJs);
        $this->assertStringContainsString('rows: pagination.rows()', $reviewGridJs);
        $this->assertStringContainsString('page: pagination?.page?.() || 1', $reviewGridJs);
        $this->assertStringContainsString('data-data-entry-save', $reviewGridJs);
        $this->assertStringContainsString('expandedSettings(initialRows.length, pageSize)', $reviewGridJs);
        $this->assertStringNotContainsString("height: '65vh'", $reviewGridJs);
        $this->assertStringNotContainsString('.seeds-review-grid-wrap', $seedsCss);
        $this->assertStringNotContainsString('.seeds-review-hot .ht_master', $seedsCss);
        $this->assertStringNotContainsString('.seeds-workflow-page', $seedsCss);
        $this->assertStringNotContainsString('.seeds-page-title', $seedsCss);
        $this->assertStringNotContainsString('.seeds-section-title', $seedsCss);
        $this->assertStringNotContainsString('.seeds-section-divider', $seedsCss);

        $scans = file_get_contents(resource_path('views/pages/fushan/seeds_scans.blade.php'));
        $this->assertStringContainsString('workspace-content-body--table-width', $scans);
        $this->assertStringContainsString('workspace-grid-panel--table-width', $scans);
        $this->assertStringNotContainsString('workspace-content-body--standard', $scans);

        $submissionDetail = file_get_contents(resource_path('views/pages/fushan/seeds_submission_detail.blade.php'));
        $this->assertStringContainsString('workspace-content-body--table-width', $submissionDetail);
        $this->assertStringNotContainsString('workspace-content-body--wide', $submissionDetail);
        $this->assertStringContainsString('x-workspace-page-header', $submissionDetail);
        $this->assertStringContainsString('workspace-action-row', $submissionDetail);
        $this->assertStringContainsString('workspace-page-meta', $submissionDetail);
        $this->assertStringContainsString('調查資料掃描檔：', $submissionDetail);
        $this->assertStringContainsString('workspace-note', $submissionDetail);
        $this->assertStringNotContainsString('app-feedback-note--warning', $submissionDetail);
        $this->assertSame(2, substr_count($submissionDetail, 'workspace-card-grid__item--full'));
        $this->assertSame(2, substr_count($submissionDetail, 'workspace-grid-panel--table-width'));
        $this->assertStringNotContainsString('seeds-workflow-page', $submissionDetail);
        $this->assertStringNotContainsString('seeds-section-title', $submissionDetail);
        $this->assertStringNotContainsString('style="width:', $submissionDetail);

        $pendingData = file_get_contents(resource_path('views/pages/fushan/seeds_pending_data.blade.php'));
        $this->assertStringContainsString("@include('pages.fushan.partials.seeds_record_table'", $pendingData);
        $this->assertStringContainsString("@include('pages.fushan.partials.seeds_record_table'", $reviewEdit);
        // 唯讀表格由送審完整資料與匯入後的完整資料檢查共用。
        $pendingData .= file_get_contents(resource_path('views/pages/fushan/partials/seeds_record_table.blade.php'));
        $this->assertStringContainsString('workspace-content-body--table-width', $pendingData);
        $this->assertStringContainsString('workspace-grid-panel--table-width', $pendingData);
        $this->assertStringContainsString('x-workspace-page-header', $pendingData);
        $this->assertStringContainsString('workspace-note', $pendingData);
        $this->assertStringNotContainsString('app-feedback-note--warning', $pendingData);
        $this->assertStringContainsString('data-table-wrap', $pendingData);
        $this->assertStringNotContainsString('data-table-wrap--viewport', $pendingData);
        $this->assertStringContainsString('data-table-row--modified', $pendingData);
        $this->assertStringContainsString('data-table-row--deleted', $pendingData);
        $this->assertStringContainsString('data-table-cell--note', $pendingData);
        $this->assertStringContainsString('x-data-table.pagination', $pendingData);
        $this->assertStringContainsString(':total="$activeCount"', $pendingData);
        $this->assertStringNotContainsString('seeds-workflow-page', $pendingData);
        $this->assertStringNotContainsString('seeds-workflow-table', $pendingData);
        $this->assertStringNotContainsString('style="', $pendingData);

        $seedlingExperimentViewer = file_get_contents(resource_path('views/livewire/fushan/seedling-experiment-dataviewer.blade.php'));
        $this->assertStringContainsString('x-data-table.livewire-pagination', $seedlingExperimentViewer);
        $this->assertStringContainsString(':total="$total"', $seedlingExperimentViewer);
        $this->assertStringContainsString("'showTotal' => false", $seedlingExperimentViewer);
        $this->assertStringNotContainsString('livewire.partials.dataviewer-pagination', $seedlingExperimentViewer);

        foreach (['livewire-pagination.blade.php', 'pagination.blade.php'] as $paginationView) {
            $pagination = file_get_contents(resource_path("views/components/data-table/{$paginationView}"));
            $this->assertStringContainsString('data-table-pagination', $pagination);
            $this->assertStringNotContainsString('style="', $pagination);
        }

        $workflowController = file_get_contents(app_path('Http/Controllers/Fushan/SeedsWorkflowController.php'));
        $pendingDataMethod = substr($workflowController, strpos($workflowController, 'public function pendingData'));
        $pendingDataMethod = substr($pendingDataMethod, 0, strpos($pendingDataMethod, 'public function scans'));
        $this->assertStringContainsString('->paginate(29)', $pendingDataMethod);
        $this->assertStringContainsString('$activeCount', $pendingDataMethod);
        $this->assertStringContainsString('$modifiedCount', $pendingDataMethod);
        $scansMethod = substr($workflowController, strpos($workflowController, 'public function scans'));
        $scansMethod = substr($scansMethod, 0, strpos($scansMethod, 'public function reviews'));
        $this->assertStringContainsString('->paginate(50)', $scansMethod);
        $destroyPhotoMethod = substr($workflowController, strpos($workflowController, 'public function destroyPhoto'));
        $destroyPhotoMethod = substr($destroyPhotoMethod, 0, strpos($destroyPhotoMethod, 'public function confirmScan'));
        $this->assertStringContainsString("with('reviewItem')", $destroyPhotoMethod);
        $this->assertStringContainsString("reviewItem?->status === 'confirmed'", $destroyPhotoMethod);

        $scans = file_get_contents(resource_path('views/pages/fushan/seeds_scans.blade.php'));
        $this->assertStringContainsString('workspace-content-body--table-width', $scans);
        $this->assertStringContainsString('workspace-grid-panel--table-width', $scans);
        $this->assertStringContainsString('<x-workspace-page-header title="調查資料掃描檔清單">', $scans);
        $this->assertStringNotContainsString('<h2>', $scans);
        $this->assertStringContainsString('workspace-form-row data-table-toolbar', $scans);
        $this->assertStringContainsString('x-data-table.pagination', $scans);
        $this->assertStringContainsString('data-table-wrap', $scans);
        $this->assertStringNotContainsString('seeds-workflow-page', $scans);
        $this->assertStringNotContainsString('seeds-workflow-table', $scans);
        $this->assertStringNotContainsString('style="', $scans);

        foreach ([
            'seeds_submission_check.blade.php',
            'seeds_submission_detail.blade.php',
            'seeds_review_items.blade.php',
        ] as $view) {
            $source = file_get_contents(resource_path("views/pages/fushan/{$view}"));
            $this->assertStringContainsString('x-fushan.seeds-review-items-table', $source);
        }

        foreach ([
            'seeds_submissions.blade.php',
            'seeds_submission_detail.blade.php',
            'seeds_submission_check.blade.php',
            'seeds_review_edit.blade.php',
            'seeds_reviews.blade.php',
            'seeds_review_items.blade.php',
            'seeds_scans.blade.php',
        ] as $view) {
            $source = file_get_contents(resource_path("views/pages/fushan/{$view}"));
            $this->assertStringContainsString('x-app-feedback', $source);
            $this->assertStringNotContainsString('seeds_workflow_messages', $source);
        }

        $submissionCheck = file_get_contents(resource_path('views/pages/fushan/seeds_submission_check.blade.php'));
        $this->assertStringNotContainsString('App\\Models\\FsSeedsCensusFile', $submissionCheck);
        $this->assertStringContainsString('$scan = $this->surveyScan($census);', $workflowController);
        $this->assertStringContainsString('workspace-content-body--table-width workspace-entry-page', $submissionCheck);
        $this->assertStringContainsString('class="workspace-button--primary"', $submissionCheck);
        $this->assertStringContainsString('<x-workspace-page-header title="輸入檢查與送審">', $submissionCheck);
        $this->assertStringNotContainsString('<h2>輸入檢查與送審</h2>', $submissionCheck);
        $this->assertLessThan(
            strpos($submissionCheck, '<h2>需要確認的檢查事項</h2>'),
            strpos($submissionCheck, '完成並送審')
        );

        $submitMethod = substr($workflowController, strpos($workflowController, 'public function submit'));
        $submitMethod = substr($submitMethod, 0, strpos($submitMethod, 'public function submissions'));
        $this->assertStringNotContainsString('automaticItemsHavePhotos', $submitMethod);
        $this->assertStringNotContainsString('surveyScan', $submitMethod);

        $reviewService = file_get_contents(app_path('Services/Fushan/SeedsReviewService.php'));
        $this->assertStringContainsString("['requires_species_photo' => \$uncertain]", $reviewService);

        $entryComponent = file_get_contents(resource_path('views/livewire/fushan/seeds-showentry.blade.php'));
        $this->assertStringContainsString('$photoReminders !== []', $entryComponent);
        $this->assertStringContainsString("route('admin.fushan.seeds.submissions.show'", $entryComponent);

        $itemsTable = file_get_contents(resource_path('views/components/fushan/seeds-review-items-table.blade.php'));
        $this->assertStringContainsString('data-table-wrap', $itemsTable);
        $this->assertStringNotContainsString('seeds-workflow-table-wrap', $itemsTable);
        $this->assertStringContainsString('requires_species_photo', $itemsTable);
        $this->assertStringContainsString('requires_label_photo', $itemsTable);
        $this->assertStringContainsString("'canDelete' => \$item->status !== 'confirmed'", $itemsTable);
        $this->assertStringContainsString('value="label_photo"', $itemsTable);

        $photoGallery = file_get_contents(resource_path('views/pages/fushan/partials/seeds_photo_gallery.blade.php'));
        $this->assertStringContainsString('@if($canDelete)', $photoGallery);

        $edit = file_get_contents(resource_path('views/pages/fushan/seeds_review_edit.blade.php'));
        $this->assertStringContainsString('x-fushan.seeds-review-handsontable', $edit);
        $this->assertStringContainsString(':review-items="$reviewItems"', $edit);

        $grid = file_get_contents(public_path('js/seeds-review-grid.js'));
        $component = file_get_contents(resource_path('views/components/fushan/seeds-review-handsontable.blade.php'));
        $this->assertStringContainsString('要求補樣本照片', $component);
        $this->assertStringContainsString('新增審核', $grid);
        $this->assertStringContainsString('review_count', $grid);
        $this->assertStringContainsString("{ data: 'trap', type: 'text' }", $grid);
    }

    public function test_entry_and_formal_data_use_the_native_shared_seed_grid(): void
    {
        $grid = file_get_contents(public_path('js/seeds/data-grid.js'));
        $page = file_get_contents(public_path('js/seeds.js'));
        $layout = file_get_contents(resource_path('views/layouts/seeds.blade.php'));
        $formalPage = file_get_contents(resource_path('views/pages/fushan/seeds_updatebackdata.blade.php'));
        $formalComponent = file_get_contents(resource_path('views/livewire/fushan/seeds-updatebackdata.blade.php'));

        $this->assertStringContainsString('new Handsontable(container', $grid);
        $this->assertStringContainsString('SeedsDataGrid.mount', $page);
        $this->assertStringContainsString('SeedsDataGrid.update', $page);
        $this->assertStringNotContainsString('createHandsontable(', $page);
        $this->assertStringContainsString('const minimumRows = Number(config.minimumRows || config.pageSize', $grid);
        $this->assertStringContainsString('HandsontableEntryLayout.expandedSettings', $grid);
        $this->assertStringContainsString('height: layout.height', $grid);
        $this->assertStringContainsString('renderAllRows: layout.renderAllRows', $grid);
        $this->assertStringContainsString('session.editedCellClass', $grid);
        $this->assertStringNotContainsString('seeds-hot-edited', $grid);
        $this->assertStringContainsString("'seeds-formal': { showSavedCells: true }", $grid);
        $this->assertStringContainsString('session.savedCellClass', $grid);
        $this->assertStringContainsString('session.applyCellClasses', $grid);
        $this->assertStringContainsString('width: tableWidth', $grid);
        $this->assertStringContainsString('container.style.width = `${tableWidth}px`', $grid);
        $this->assertStringContainsString('HandsontableEntryLayout.tableWidth', $grid);
        $this->assertStringContainsString('HandsontableEntryLayout.rowHeaderWidth', $grid);
        $this->assertStringContainsString('HandsontableEntrySession.create', $grid);
        $this->assertStringContainsString('HandsontablePaginationDraft.create', $grid);
        $this->assertStringContainsString('state.session.isCurrent()', $grid);
        $entrySession = file_get_contents(public_path('js/handsontable-entry-session.js'));
        $this->assertStringContainsString('isCurrent()', $entrySession);
        $this->assertStringContainsString('state.hot.rootElement === container', $entrySession);
        $this->assertStringContainsString("'seeds-entry'", $grid);
        $this->assertStringContainsString("'seeds-formal'", $grid);
        $this->assertStringContainsString("'seeds-unknown-formal'", $grid);
        $this->assertStringContainsString('hiddenColumns: { columns: hiddenColumnIndexes, indicators: false }', $grid);
        $this->assertStringNotContainsString("container.closest('.handsontable-content-shell')", $grid);
        $this->assertGreaterThanOrEqual(3, substr_count($page, 'SeedsSaveAdapter.save'));
        $this->assertStringContainsString("async function deleteid", $page);
        $this->assertStringContainsString("SeedsDataGrid.allowNavigation(mainGrid", $page);
        $this->assertStringContainsString("savingMessage: '正在刪除資料…'", $page);
        $saveAdapter = file_get_contents(public_path('js/seeds/save-adapter.js'));
        $this->assertStringContainsString('DataEntrySaveState.begin', $saveAdapter);
        $this->assertStringContainsString('DataEntrySaveState.finish', $saveAdapter);
        $this->assertStringContainsString("contentType: 'application/json; charset=UTF-8'", $saveAdapter);
        $this->assertStringContainsString('JSON.stringify(options.data || {})', $saveAdapter);
        $this->assertStringContainsString("defaultSort: 'trap'", $formalPage);
        $this->assertStringNotContainsString('data-seeds-sort-select', $formalComponent);
        $saveState = file_get_contents(public_path('js/data-entry-save-state.js'));
        $this->assertStringContainsString('function failureMessage', $saveState);
        $this->assertStringContainsString('error?.error', $saveState);
        $this->assertStringContainsString('validationDetail(payload.errors)', $saveState);
        $this->assertStringContainsString('未收到錯誤原因', $saveState);
        $this->assertStringContainsString("'檢查', '刪除'", $grid);
        $this->assertStringContainsString('180, 210, 55', $grid);
        $seedCss = file_get_contents(public_path('css/seeds.css'));
        $this->assertStringNotContainsString('.seeds-data-hot .htCore tbody tr > td', $seedCss);
        $entryLayout = file_get_contents(public_path('js/handsontable-entry-layout.js'));
        $sharedGrid = file_get_contents(public_path('js/data-entry-grid.js'));
        $this->assertStringContainsString('const rowHeight = 35', $entryLayout);
        $this->assertStringContainsString('const rowHeaderWidth = 34', $entryLayout);
        $this->assertStringContainsString('const outerBorderWidth = 1', $entryLayout);
        $this->assertStringContainsString('tableWidth(columnWidths, hiddenColumnIndexes = [])', $entryLayout);
        $this->assertStringContainsString("noteCellClassName = 'handsontable-note-cell'", $entryLayout);
        $this->assertStringContainsString("definition.data === 'note'", $entryLayout);
        $entryCss = file_get_contents(public_path('css/data-management/data-entry.css'));
        $this->assertStringContainsString('.handsontable-expanded-grid.handsontable th,', $entryCss);
        $this->assertStringContainsString("padding-top: 0;", $entryCss);
        $this->assertStringContainsString("padding-bottom: 0;", $entryCss);
        $this->assertStringContainsString("vertical-align: middle;", $entryCss);
        $this->assertStringContainsString('td.handsontable-note-cell', $entryCss);
        $this->assertStringContainsString('font-size: 80%;', $entryCss);
        $this->assertStringContainsString('HandsontableEntryLayout.tableWidth', $sharedGrid);
        $this->assertStringContainsString('HandsontableEntryLayout.noteCellClass', $sharedGrid);
        $this->assertStringContainsString('HandsontableEntryLayout.noteCellClass', $grid);
        $unsavedGuard = file_get_contents(public_path('js/handsontable-unsaved-guard.js'));
        $this->assertStringNotContainsString('scrollIntoView', $unsavedGuard);
        $this->assertStringContainsString("classes.push('text-red-500', 'data-entry-error-cell')", $grid);
        $this->assertStringContainsString("td.classList.toggle('text-red-500', hasPersistentCheckError)", $grid);
        $this->assertStringContainsString('.handsontable td.data-entry-error-cell', $entryCss);
        $this->assertStringContainsString('font-style: italic !important;', $entryCss);
        $this->assertStringContainsString('seedsInitialErrorPage(getSeedsDisplayData())', $page);
        $this->assertStringContainsString("closest('[data-entry-grid]')", $page);
        $this->assertStringNotContainsString('container.parent().find', $page);
        $this->assertStringContainsString('seeds/data-grid.js', $layout);
        $updatePage = file_get_contents(resource_path('views/pages/fushan/seeds_updatebackdata.blade.php'));
        $updateTable = file_get_contents(resource_path('views/livewire/fushan/seeds-updatebackdata.blade.php'));
        $this->assertStringNotContainsString('allowInsert: false', $updatePage);
        $this->assertStringNotContainsString("name='creattable'", $updateTable);
        $this->assertStringNotContainsString("id='seedstableout_empty'", $updateTable);
        $this->assertStringContainsString('workspace-content-body--table-width', $updateTable);
        $this->assertStringContainsString('workspace-entry-page', $updateTable);
        $this->assertStringContainsString('<x-workspace-page-header title="種子雨資料修改">', $updateTable);
        $this->assertStringContainsString('workspace-unit-selector', $updateTable);
        $this->assertStringContainsString('workspace-unit-navigation', $updateTable);
        $this->assertStringContainsString('currentValue: @js((string) $selectCensus)', $updateTable);
        $this->assertStringNotContainsString('this.value=\'{{ $selectCensus }}\'', $updateTable);
        $this->assertStringContainsString('wire:key="seeds-update-census-', $updateTable);
        $this->assertStringContainsString('$checkErrorCounts', $updateTable);
        $this->assertStringContainsString('尚有檢查錯誤未修正', $updateTable);
        $this->assertStringContainsString('<x-data-entry.handsontable', $updateTable);
        $this->assertStringContainsString(':id="$gridId"', $updateTable);
        $this->assertStringContainsString("'seeds-formal-'", $updateTable);
        $this->assertStringContainsString('$selectCensusDate', $updateTable);
        $this->assertStringNotContainsString('save-name=', $updateTable);
        $this->assertStringNotContainsString('<h6>', $updateTable);
        $this->assertStringNotContainsString('style=', $updateTable);
        $this->assertStringNotContainsString('toolbar-class="pages"', $updateTable);
        $this->assertStringNotContainsString('table-class="fs100"', $updateTable);
        $reviewGridView = file_get_contents(resource_path('views/components/fushan/seeds-review-handsontable.blade.php'));
        $this->assertStringContainsString('x-data-entry.handsontable', $reviewGridView);
        $this->assertStringNotContainsString('data-seeds-review-save', $reviewGridView);
        $reviewGrid = file_get_contents(public_path('js/seeds-review-grid.js'));
        $this->assertStringContainsString('saveButtons.forEach', $reviewGrid);
        $this->assertStringContainsString('HandsontableEntrySession.create', $reviewGrid);
        $this->assertStringContainsString('HandsontablePaginationDraft.create', $reviewGrid);

        $adminLayout = file_get_contents(resource_path('views/layouts/adminapp.blade.php'));
        $this->assertStringContainsString('handsontable-entry-session.js', $adminLayout);
        $this->assertStringContainsString('handsontable-entry-pagination.js', $adminLayout);
        $this->assertStringContainsString('handsontable-special-modification.js', $adminLayout);

        $entryView = file_get_contents(resource_path('views/livewire/fushan/seeds-showentry.blade.php'));
        $this->assertStringContainsString('workspace-content-body--table-width', $entryView);
        $this->assertStringContainsString('workspace-entry-page', $entryView);
        $this->assertStringContainsString('workspace-form-row', $entryView);
        $this->assertStringContainsString('workspace-action-row', $entryView);
        $this->assertStringContainsString('workspace-form-feedback', $entryView);
        $this->assertStringContainsString('data-entry-section="grid" hidden', $entryView);
        $this->assertStringContainsString('<x-workspace-page-header title="種子雨資料輸入">', $entryView);
        $this->assertSame(2, substr_count($entryView, '<x-data-entry.handsontable '));
        $this->assertStringContainsString('x-data-entry.pagination-navigation', $entryView);
        $this->assertStringContainsString(':id="$entryGridId"', $entryView);
        $this->assertStringNotContainsString('previous-class="prev"', $entryView);
        $paginationSource = file_get_contents(public_path('js/create-handsontable.js'));
        $this->assertGreaterThanOrEqual(2, substr_count($paginationSource, 'data.length <= pps'));
        $this->assertStringNotContainsString('data.length <= 40', $paginationSource);
        $this->assertStringNotContainsString('processDataTable(', file_get_contents(public_path('js/seeds.js')));
        $this->assertStringContainsString('HandsontablePaginationDraft.create', $grid);
        $this->assertStringContainsString('pagination.bindNavigation', $grid);
        $this->assertStringContainsString("'seeds-entry-'.\$thiscensus.'-grid'", $entryView);
        $this->assertStringContainsString("'seeds-entry-new-'.\$thiscensus.'-grid'", $entryView);
        $this->assertStringNotContainsString('save-name=', $entryView);
        $this->assertStringNotContainsString('class="totalnum"', $entryView);
        $this->assertStringNotContainsString('seeds-entry-page', $entryView);
        $this->assertStringNotContainsString('seeds-entry-form-row', $entryView);
        $this->assertStringNotContainsString('seeds-entry-actions', $entryView);
        $this->assertStringNotContainsString('seeds-entry-toolbar-group', $entryView);
        $this->assertStringNotContainsString('seeds-entry-card-feedback', $entryView);
        $this->assertStringNotContainsString('seeds-entry-grid-toolbar', $entryView);
        $this->assertStringNotContainsString('seeds-entry-completion', $entryView);
        $this->assertStringNotContainsString('seedssavenote', $entryView);
        $this->assertStringNotContainsString('finishnote', $entryView);
        $this->assertStringNotContainsString('entrytableout', $entryView);
        $this->assertStringNotContainsString('class="seedstable', $entryView);
        $this->assertStringNotContainsString('style=', $entryView);

        $sharedComponents = file_get_contents(public_path('css/data-management/components.css'));
        $this->assertStringContainsString('[hidden] {', $sharedComponents);
        $this->assertStringContainsString('display: none !important', $sharedComponents);
    }

    public function test_seed_documentation_pages_use_the_shared_workspace_layout(): void
    {
        $documents = file_get_contents(resource_path('views/pages/fushan/seeds_doc.blade.php'));
        $this->assertStringContainsString('workspace-content-body--narrow', $documents);
        $this->assertStringContainsString('workspace-card-grid', $documents);
        $this->assertStringContainsString('workspace-card-grid--three-columns', $documents);
        $this->assertStringNotContainsString('text_outbox', $documents);

        $workflow = file_get_contents(resource_path('views/pages/fushan/seeds_workflow.blade.php'));
        $this->assertStringContainsString('workspace-content-body--standard', $workflow);
        $this->assertStringContainsString('x-workspace-page-header', $workflow);
        $this->assertStringContainsString('workspace-note', $workflow);
        $this->assertStringContainsString('workspace-notice-list', $workflow);
        $this->assertStringContainsString('workspace-card-grid__item--full', $workflow);
        $this->assertStringContainsString('data-table-wrap', $workflow);
        $this->assertStringNotContainsString('text_box_note_out', $workflow);
        $this->assertStringNotContainsString('width:min(', $workflow);

        $notice = file_get_contents(resource_path('views/pages/fushan/seeds_note.blade.php'));
        $this->assertStringContainsString('workspace-content-body--standard', $notice);
        $this->assertStringContainsString('x-workspace-page-header', $notice);
        $this->assertStringContainsString('workspace-notice-list', $notice);
        $this->assertStringContainsString('workspace-note', $notice);
        $this->assertStringContainsString('workspace-card-grid__item--full', $notice);
        $this->assertStringNotContainsString('text_box_note_out', $notice);
        $this->assertStringNotContainsString('style=', $notice);

        $seedlingExperiment = file_get_contents(resource_path('views/pages/fushan/seedling-experiment/workspace.blade.php'));
        $this->assertMatchesRegularExpression(
            '/title="小苗實驗資料輸入注意事項" \/>\s*<div class="workspace-note">\s*<ul class="workspace-notice-list">/',
            $seedlingExperiment,
        );
    }

    public function test_all_seed_pages_use_the_new_workspace_outer_shell(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/seeds.blade.php'));

        $this->assertStringContainsString('workspace-content-page workspace-content-page--centered', $layout);
        $this->assertStringContainsString("@yield('workspace')", $layout);
        $this->assertStringNotContainsString("class='right'", $layout);
        $this->assertStringNotContainsString("@yield('rightbox')", $layout);
        $this->assertStringNotContainsString('justify-items: center', $layout);

        foreach (glob(resource_path('views/pages/fushan/seeds*.blade.php')) as $page) {
            $source = file_get_contents($page);
            if (! str_contains($source, "@extends('layouts/seeds')")) {
                continue;
            }

            $this->assertStringContainsString("@section('workspace')", $source, basename($page));
            $this->assertStringNotContainsString("@section('rightbox')", $source, basename($page));
        }
    }

    public function test_seed_history_viewer_uses_the_shared_viewer_shell_without_replacing_its_table(): void
    {
        $page = file_get_contents(resource_path('views/pages/fushan/seeds_dataviewer.blade.php'));
        $viewer = file_get_contents(resource_path('views/livewire/fushan/seeds-dataviewer.blade.php'));

        $this->assertStringNotContainsString('@section(\'pagejs\')', $page);
        $this->assertStringContainsString('workspace-content-body--table-width', $viewer);
        $this->assertStringContainsString('workspace-grid-panel--table-width', $viewer);
        $this->assertStringContainsString('livewire.partials.dataviewer-summary', $viewer);
        $this->assertStringContainsString('data-table-wrap', $viewer);
        $this->assertStringContainsString("id='sptable'", $viewer);
        $this->assertStringContainsString("wire:model='year'", $viewer);
        $this->assertStringContainsString("wire:model='month'", $viewer);
        $this->assertStringContainsString("wire:model='trap'", $viewer);
        $this->assertStringContainsString("wire:model='species'", $viewer);
        $this->assertStringContainsString("wire:model='code'", $viewer);
    }

    public function test_seed_unknown_catalog_uses_a_standard_list_and_protects_admin_actions(): void
    {
        $page = file_get_contents(resource_path('views/pages/fushan/seeds_unknown.blade.php'));
        $catalog = file_get_contents(resource_path('views/livewire/fushan/seeds-unknown.blade.php'));
        $editor = file_get_contents(resource_path('views/livewire/fushan/partials/unknown-editor-panel.blade.php'));
        $component = file_get_contents(app_path('Http/Livewire/Fushan/SeedsUnknown.php'));
        $script = file_get_contents(public_path('js/seeds.js'));
        $sharedComponents = file_get_contents(public_path('css/data-management/components.css'));

        $this->assertStringNotContainsString('@section(\'pagejs\')', $page);
        $this->assertStringContainsString('workspace-content-body--standard', $catalog);
        $this->assertStringContainsString('<x-workspace-page-header title="UNKNOWN">', $catalog);
        $this->assertStringContainsString('workspace-note', $catalog);
        $this->assertStringContainsString('workspace-notice-list', $catalog);
        $this->assertStringNotContainsString('livewire.partials.dataviewer-summary', $catalog);
        $this->assertStringContainsString('unknown-record-list', $catalog);
        $this->assertStringContainsString('unknown-record-row', $catalog);
        $this->assertStringNotContainsString('尚無描述', $catalog);
        $this->assertStringContainsString('$loop->index < 3', $catalog);
        $this->assertStringNotContainsString('unknown-card-grid', $catalog);
        $this->assertStringContainsString('auth()->user()?->is_admin', $catalog);
        $this->assertStringContainsString('auth()->user()?->is_admin', $editor);
        $this->assertStringContainsString('編輯說明／照片', $catalog);
        $this->assertStringContainsString('workspace-button-link admin-only-body-link', $catalog);
        $this->assertStringContainsString('data-fancybox="unknown-', $catalog);
        $this->assertStringContainsString("Fancybox.bind('[data-fancybox]'", $script);
        $this->assertStringContainsString('a.workspace-button-link:hover', $sharedComponents);
        $this->assertStringContainsString('private function authorizeAdmin(): void', $component);
        $this->assertGreaterThanOrEqual(7, substr_count($component, '$this->authorizeAdmin();'));
        $this->assertStringContainsString("->whereIn('unkname', \$visibleUnknownNames)", $component);
    }

    public function test_seed_unknown_data_update_uses_the_shared_page_and_handsontable_structure(): void
    {
        $page = file_get_contents(resource_path('views/livewire/fushan/seeds-unknown-data.blade.php'));
        $gridComponent = file_get_contents(resource_path('views/components/data-entry/handsontable.blade.php'));

        $this->assertStringContainsString('workspace-content-body--table-width', $page);
        $this->assertStringContainsString('x-workspace-page-header', $page);
        $this->assertStringContainsString('workspace-grid-panel--table-width', $page);
        $this->assertStringContainsString('x-data-entry.note', $page);
        $this->assertStringContainsString('x-data-entry.handsontable', $page);
        $this->assertStringContainsString("'seeds-unknown-grid'", $page);
        $this->assertStringNotContainsString('save-name=', $page);
        $this->assertStringContainsString('<x-slot:toolbar>', $page);
        $this->assertStringNotContainsString('(限管理者)', $page);
        $this->assertSame(2, substr_count($gridComponent, 'id="{{ $id }}-save-'));
        $this->assertStringContainsString("isset(\$toolbar)", $gridComponent);
        $this->assertStringContainsString('data-entry-grid', $gridComponent);
        $this->assertSame(2, substr_count($gridComponent, 'data-entry-feedback="save"'));
        $this->assertSame(2, substr_count($gridComponent, 'data-data-entry-save="{{ $id }}"'));
    }

    public function test_seed_download_uses_the_shared_layout_and_lists_each_file_field_definition(): void
    {
        $view = file_get_contents(resource_path('views/pages/fushan/seeds_download.blade.php'));
        $controller = file_get_contents(app_path('Http/Controllers/Fushan/SeedsController.php'));
        $catalog = file_get_contents(app_path('Support/Fushan/SeedDownloadFieldCatalog.php'));

        $this->assertStringContainsString('workspace-content-body workspace-content-body--standard', $view);
        $this->assertStringNotContainsString('x-workspace-page-header', $view);
        $this->assertStringContainsString('workspace-note workspace-download-note', $view);
        $this->assertStringContainsString('<h2>可下載資料</h2>', $view);
        $this->assertStringContainsString('workspace-download-field-list', $view);
        $this->assertStringContainsString("{{ \$download['title'] }} 資料欄位說明", $view);
        $this->assertStringContainsString('<th>欄位</th>', $view);
        $this->assertStringContainsString('<th>資料意義</th>', $view);
        $this->assertStringContainsString('<th>限制與判讀</th>', $view);
        $this->assertStringContainsString('data-table-wrap', $view);
        $this->assertStringNotContainsString('style=', $view);
        $this->assertStringContainsString("'downloadFieldSets' => [", $controller);
        $this->assertStringContainsString('SeedDownloadFieldCatalog::fulldataColumns', $controller);
        $this->assertStringContainsString('seedDateinfoColumns', $controller);
        $this->assertStringContainsString("'census' => ['種子網收集調查期次'", $catalog);
        $this->assertSame(
            ['census', 'trap', 'note'],
            \App\Support\Fushan\SeedDownloadFieldCatalog::fulldataColumns([
                'id', 'census', 'row_uuid', 'trap', 'note', 'checknote', 'updated_id', 'updated_at',
            ]),
        );
        $this->assertSame(
            ['census', 'date', 'workers', 'note'],
            \App\Support\Fushan\SeedDownloadFieldCatalog::dateinfoColumns([
                'census', 'date', 'workers', 'note', 'status', 'review_started', 'scan_status', 'updated_id', 'updated_at',
            ]),
        );
        $this->assertStringNotContainsString("'row_uuid' =>", $catalog);
        $this->assertStringNotContainsString("'updated_id' =>", $catalog);
    }

    public function test_seed_research_output_uses_the_shared_page_components(): void
    {
        $view = file_get_contents(resource_path('views/pages/fushan/seeds_research_output.blade.php'));
        $rangeSelector = file_get_contents(resource_path('views/components/research-output/range-selector.blade.php'));
        $itemList = file_get_contents(resource_path('views/components/research-output/item-list.blade.php'));
        $layout = file_get_contents(resource_path('views/layouts/adminapp.blade.php'));
        $css = file_get_contents(public_path('css/data-management/research-output.css'));
        $spec = file_get_contents(base_path('docs/data-management/interface-specs/research-output.md'));

        $this->assertStringContainsString('workspace-content-body workspace-content-body--standard research-output-page', $view);
        $this->assertStringNotContainsString('x-workspace-page-header', $view);
        $this->assertStringContainsString('class="workspace-note"', $view);
        $this->assertStringContainsString('<h2>資料範圍</h2>', $view);
        $this->assertStringContainsString('<h2>研究成果項目</h2>', $view);
        $this->assertStringContainsString('<x-research-output.range-selector', $view);
        $this->assertStringContainsString('<x-research-output.item-list', $view);
        $this->assertStringNotContainsString('style=', $view);
        $this->assertStringContainsString('research-output-range-form', $rangeSelector);
        $this->assertStringContainsString('js-research-output-detail', $itemList);
        $this->assertStringContainsString("data-management/research-output.css", $layout);
        $this->assertStringContainsString('.research-output-page > .text_box {', $css);
        $this->assertStringContainsString('研究成果頁面規範', $spec);
    }

    public function test_standardized_data_entry_pages_use_the_shared_note_component(): void
    {
        foreach ([
            'livewire/fushan/seedling-experiment-entry.blade.php',
            'livewire/fushan/seeds-showentry.blade.php',
            'livewire/fushan/seeds-updatebackdata.blade.php',
            'livewire/fushan/seeds-unknown-data.blade.php',
            'components/tree-entry/panel.blade.php',
        ] as $view) {
            $source = file_get_contents(resource_path("views/{$view}"));
            $this->assertStringContainsString('x-data-entry.note', $source, "Missing shared entry note in {$view}");
            $this->assertStringNotContainsString('id="simplenote"', $source, "Legacy note id remains in {$view}");
            $this->assertStringNotContainsString("id='simplenote'", $source, "Legacy note id remains in {$view}");
        }

        $component = file_get_contents(resource_path('views/components/data-entry/note.blade.php'));
        $css = file_get_contents(public_path('css/data-management/data-entry.css'));
        $this->assertStringContainsString("['data-entry-note', 'workspace-content-notice']", $component);
        $this->assertStringContainsString('.data-entry-note {', $css);
        $this->assertStringContainsString('background-color: #ffffb9', $css);
        $this->assertStringContainsString('border: 1px dotted #f7c600', $css);
    }

    public function test_normal_seed_saves_do_not_write_review_system_fields(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/Fushan/SeedsSaveController.php'));
        $grid = file_get_contents(public_path('js/seeds/data-grid.js'));
        $page = file_get_contents(public_path('js/seeds.js'));

        $this->assertStringContainsString('private const REVIEW_SYSTEM_FIELDS', $controller);
        $this->assertStringContainsString("'admin_modified'", $controller);
        $this->assertStringContainsString("'admin_deleted'", $controller);
        $this->assertStringContainsString('in_array($key, self::REVIEW_SYSTEM_FIELDS, true)', $controller);
        $this->assertStringNotContainsString('seedssavenote', $controller);
        $this->assertStringNotContainsString('seedssavenote_type', $controller);
        $this->assertStringContainsString('normalizeSeedInputRow', $controller);
        $this->assertStringNotContainsString('seedssavenote', $grid);
        $this->assertStringNotContainsString('seedssavenote', $page);
        $this->assertGreaterThanOrEqual(5, substr_count($controller, "'ok' =>"));
        $this->assertGreaterThanOrEqual(5, substr_count($controller, "'status' =>"));
        $this->assertGreaterThanOrEqual(5, substr_count($controller, "'message' =>"));
        $this->assertGreaterThanOrEqual(5, substr_count($controller, "'errors' =>"));
        $this->assertStringContainsString('result.ok !== true', $grid);
        $defaults = file_get_contents(app_path('Support/Fushan/SeedRecordDefaults.php'));
        $workflow = file_get_contents(app_path('Http/Controllers/Fushan/SeedsWorkflowController.php'));
        $this->assertStringContainsString("NOTHING_IDENTIFIER = '張楊家豪'", $defaults);
        $this->assertStringContainsString("'identifier' => SeedRecordDefaults::NOTHING_IDENTIFIER", $controller);
        $this->assertStringContainsString("'identifier' => SeedRecordDefaults::NOTHING_IDENTIFIER", $workflow);
    }

    public function test_seed_save_feedback_and_delete_refresh_keep_the_grid_in_sync(): void
    {
        $controller = new \App\Http\Controllers\Fushan\SeedsSaveController;
        $feedbackMethod = new ReflectionMethod($controller, 'saveFeedback');
        $feedbackMethod->setAccessible(true);

        $feedback = $feedbackMethod->invoke($controller, '已更新資料', [
            ['checknote' => ''],
            ['checknote' => '種子數不得為 0。'],
        ]);

        $this->assertSame('partial', $feedback['status']);
        $this->assertStringContainsString('1 筆未通過檢查', $feedback['message']);
        $this->assertSame(1, $feedback['errors'][0]['row']);
        $this->assertArrayHasKey('recordKey', $feedback['errors'][0]);
        $this->assertSame('checknote', $feedback['errors'][0]['field']);

        $page = file_get_contents(public_path('js/seeds.js'));
        $grid = file_get_contents(public_path('js/seeds/data-grid.js'));
        $session = file_get_contents(public_path('js/handsontable-entry-session.js'));
        $saveState = file_get_contents(public_path('js/data-entry-save-state.js'));
        $saveAdapter = file_get_contents(public_path('js/seeds/save-adapter.js'));
        $pagination = file_get_contents(public_path('js/handsontable-entry-pagination.js'));
        $deleteHandler = substr($page, strpos($page, 'function deleteid('));
        $this->assertStringContainsString("fsseedstableupdate(displayData, targetPage, seedsPageSize, { authoritative: true })", $deleteHandler);
        $this->assertStringNotContainsString('SeedsDataGrid.markClean(mainGrid, fdata)', $deleteHandler);
        $this->assertStringContainsString('HandsontableEntrySession.applyServerRows', $grid);
        $this->assertStringContainsString('SeedsSaveAdapter.save', $page);
        $this->assertStringContainsString('DataEntrySaveState.begin', $saveAdapter);
        $this->assertStringContainsString('DataEntrySaveState.finish', $saveAdapter);
        $this->assertStringContainsString('result.errors || []', $saveAdapter);
        $this->assertStringContainsString('seeds/save-adapter.js', file_get_contents(resource_path('views/layouts/seeds.blade.php')));
        $this->assertStringNotContainsString('checknote', $saveState);
        $this->assertStringNotContainsString('applyServerRows', $saveState);
        $this->assertStringContainsString('applyServerRows(options = {})', $session);
        $this->assertStringContainsString('state.baseline[resolvedRow]?.[field]', $session);
        $this->assertStringContainsString("comparable(originalValue).trim() !== ''", $session);
        $this->assertStringContainsString('savedCellsForRows(rows, diffOptions = {})', $session);
        $this->assertStringContainsString('state.session.savedCellsForRows(options.draftRows', $grid);
        $this->assertStringContainsString('pagination.replace(rows, { sync: false })', $session);
        $this->assertStringContainsString('pagination.setPage(page, pageSize, { sync: false })', $session);
        $this->assertStringContainsString("if (setOptions.sync !== false) this.sync()", $pagination);
        $this->assertStringContainsString('draft.findIndex', $pagination);
        $this->assertStringContainsString('String(error.recordKey)', $pagination);
    }

    public function test_row_viability_review_uses_weighted_history_and_fifteen_point_threshold(): void
    {
        $service = new SeedsReviewService;
        $history = new ReflectionMethod($service, 'historicViabilityRates');
        $rowRate = new ReflectionMethod($service, 'rowViabilityRate');
        $outlier = new ReflectionMethod($service, 'isViabilityOutlier');

        // 加權：(2 + 49) ÷ (2 + 98)，不是兩週活性率直接平均的 75%。
        $rates = $history->invoke($service, new Collection([
            (object) ['csp' => '測試種', 'seeds' => 2, 'viability' => 2],
            (object) ['csp' => '測試種', 'seeds' => 98, 'viability' => 49],
            (object) ['csp' => '測試種', 'seeds' => 'NA', 'viability' => 1],
        ]));
        $this->assertEqualsWithDelta(0.51, $rates->get('測試種'), 1e-9);

        // 種子數 ≥ 10 的 Code 1／2 才逐筆計算。
        $this->assertSame(0.5, $rowRate->invoke($service, (object) ['code' => '1', 'seeds' => 10, 'viability' => 5]));
        $this->assertNull($rowRate->invoke($service, (object) ['code' => '2', 'seeds' => 9, 'viability' => 9]));
        $this->assertNull($rowRate->invoke($service, (object) ['code' => '6', 'seeds' => 20, 'viability' => 10]));
        $this->assertNull($rowRate->invoke($service, (object) ['code' => '1', 'seeds' => 20, 'viability' => 'NA']));

        $this->assertFalse($outlier->invoke($service, 0.45, 0.60));
        $this->assertTrue($outlier->invoke($service, 0.449, 0.60));
        $this->assertTrue($outlier->invoke($service, 0.751, 0.60));

        $workflow = file_get_contents(resource_path('views/pages/fushan/seeds_workflow.blade.php'));
        $this->assertStringContainsString('種子數 10 以上', $workflow);
        $this->assertStringContainsString('相差超過 15 個百分點', $workflow);
    }

    public function test_admin_changes_auto_confirm_items_whose_conditions_no_longer_hold(): void
    {
        $service = file_get_contents(app_path('Services/Fushan/SeedsReviewService.php'));
        $controller = file_get_contents(app_path('Http/Controllers/Fushan/SeedsWorkflowController.php'));
        $table = file_get_contents(resource_path('views/components/fushan/seeds-review-items-table.blade.php'));

        // 只對管理員異動過的資料自動確認，條件再成立時只重開系統自動確認的項目。
        $this->assertStringContainsString("where('admin_modified', true)->orWhere('admin_deleted', true)", $service);
        $this->assertStringContainsString("'confirmed_by' => FsSeedsReviewItem::AUTO_CONFIRMER", $service);
        $this->assertStringContainsString('if ($item->isAutoConfirmed())', $service);
        $this->assertStringContainsString('已改名為「{$csp}」', $service);

        $toggleDelete = substr($controller, strpos($controller, 'public function toggleDelete'));
        $toggleDelete = substr($toggleDelete, 0, strpos($toggleDelete, 'public function requestSupplement'));
        $this->assertStringContainsString('syncAutomaticItems($census, $actor)', $toggleDelete);
        $createRowReview = substr($controller, strpos($controller, 'public function createRowReview'));
        $createRowReview = substr($createRowReview, 0, strpos($createRowReview, 'public function toggleDelete'));
        $this->assertStringContainsString('syncAutomaticItems($census, $actor)', $createRowReview);

        $this->assertStringContainsString('原檢查條件不再成立（系統自動確認）', $table);

        $item = new FsSeedsReviewItem(['status' => 'confirmed', 'confirmed_by' => FsSeedsReviewItem::AUTO_CONFIRMER]);
        $this->assertTrue($item->isAutoConfirmed());
        $item->confirmed_by = 'admin';
        $this->assertFalse($item->isAutoConfirmed());
    }

    public function test_import_and_close_are_separate_steps(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/Fushan/SeedsWorkflowController.php'));
        $import = substr($controller, strpos($controller, 'public function importData'));
        $import = substr($import, 0, strpos($import, 'public function close'));
        $this->assertStringContainsString('importBlockers($dateinfo)', $import);
        $importBlockers = substr($controller, strpos($controller, 'private function importBlockers'));
        $importBlockers = substr($importBlockers, 0, strpos($importBlockers, 'private function closeBlockers'));
        $this->assertStringContainsString("dataConfirm()->where('status', '<>', 'confirmed')", $importBlockers);
        $this->assertStringContainsString("'status' => 'imported_pending'", $import);
        $this->assertStringNotContainsString('->delete()', $import);
        $this->assertStringNotContainsString('surveyScan', $import);

        $close = substr($controller, strpos($controller, 'public function close'));
        $close = substr($close, 0, strpos($close, 'private function pendingBatches'));
        $this->assertStringContainsString('closeBlockers($dateinfo)', $close);
        $this->assertStringNotContainsString('FsSeedsFulldata', $close);

        $blockers = substr($controller, strpos($controller, 'private function closeBlockers'));
        $blockers = substr($blockers, 0, strpos($blockers, 'private function openDateinfo'));
        $this->assertStringContainsString("'imported_pending'", $blockers);
        $this->assertStringContainsString('surveyScan', $blockers);

        $page = file_get_contents(resource_path('views/pages/fushan/seeds_review_items.blade.php'));
        $this->assertStringContainsString('@disabled(!$canClose)', $page);
        $this->assertStringContainsString('@disabled(!$canImport)', $page);

        $this->assertContains('imported_pending', \App\Models\FsSeedsDateinfo::OPEN_STATUSES);
        $item = new \App\Models\FsSeedsReviewItem(['event_type' => 'admin_change', 'requires_label_photo' => true]);
        $this->assertTrue($item->isPostChange());
        $item->event_type = 'automatic_check';
        $this->assertFalse($item->isPostChange());
    }

    public function test_admin_can_confirm_data_items_without_species_photo_but_not_label_photo(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/Fushan/SeedsWorkflowController.php'));
        $confirm = substr($controller, strpos($controller, 'public function confirmItem'));
        $confirm = substr($confirm, 0, strpos($confirm, 'public function upload'));
        $this->assertStringContainsString("\$request->boolean('skip_species_photo') && ! \$review->isPostChange()", $confirm);
        $this->assertStringContainsString("if (\$review->requires_label_photo && ! \$review->files->contains('file_type', 'label_photo'))", $confirm);
        $this->assertStringContainsString('! $skipSpeciesPhoto && $review->requires_species_photo', $confirm);

        $table = file_get_contents(resource_path('views/components/fushan/seeds-review-items-table.blade.php'));
        $this->assertStringContainsString('$canSkipSpeciesPhoto = !$canConfirm && !$item->isPostChange() && !$missingLabelPhoto', $table);
        $this->assertStringContainsString('name="skip_species_photo" value="1"', $table);
        $this->assertStringContainsString('尚未上傳樣本照片，確定確認完成？', $table);
    }

    public function test_survey_dates_can_be_created_ahead_but_entry_follows_census_order(): void
    {
        $component = file_get_contents(app_path('Http/Livewire/Fushan/SeedsShowentry.php'));
        $submit = substr($component, strpos($component, 'public function submitForm('));
        $submit = substr($submit, 0, strpos($submit, 'public function skipCurrentCensus'));
        $this->assertStringNotContainsString('目前已有輸入中的期次', $submit);
        $this->assertStringNotContainsString('createTable', $submit);
        $this->assertStringContainsString("FsSeedsDateinfo::currentEntryCensus(), 409", $component);

        $this->assertStringContainsString('$openCensus === FsSeedsDateinfo::currentEntryCensus()',
            file_get_contents(app_path('Http/Controllers/Fushan/SeedsController.php')));
        $save = file_get_contents(app_path('Http/Controllers/Fushan/SeedsSaveController.php'));
        $this->assertStringContainsString("\$status === 'in_progress' && (int) \$census !== FsSeedsDateinfo::currentEntryCensus()", $save);
        $this->assertSame(2, substr_count($save, "['census'] = \$requestCensus;"));
        $workflow = file_get_contents(app_path('Http/Controllers/Fushan/SeedsWorkflowController.php'));
        $this->assertSame(2, substr_count($workflow, '$census === FsSeedsDateinfo::currentEntryCensus()'));

        $view = file_get_contents(resource_path('views/livewire/fushan/seeds-showentry.blade.php'));
        $this->assertStringContainsString('待前一期送審', $view);
        // 進入輸入表後隱藏照片待補提示（seeds.js 隱藏 continue 區塊）。
        $this->assertStringContainsString('app-feedback-note--block-spaced" data-entry-section="continue"', $view);
        $this->assertStringContainsString('<section class="text_box" data-entry-section="date-info">'."\n".'        <h2>新建種子雨收集日期</h2>', $view);
    }

    public function test_survey_dates_are_edited_in_a_dialog_and_dates_lock_after_submission(): void
    {
        $component = file_get_contents(app_path('Http/Livewire/Fushan/SeedsShowentry.php'));
        $this->assertStringNotContainsString('function deleteForm', $component);
        $this->assertStringNotContainsString('deleteLastCensus', $component);
        $this->assertStringContainsString("\$this->date3Editable = \$info->status === 'in_progress';", $component);

        $submit = substr($component, strpos($component, 'public function submitForm3'));
        $submit = substr($submit, 0, strpos($submit, 'private function finishDateinfoEdit'));
        $this->assertStringContainsString("\$dateChanged && \$info->status !== 'in_progress'", $submit);
        $this->assertLessThan(strpos($submit, 'SeedsDateinfoSyncService::saveDateinfo'), strpos($submit, 'if (! $dateChanged)'));
        $this->assertStringContainsString('調查日期必須早於下一次 5～10 天', $submit);

        $view = file_get_contents(resource_path('views/livewire/fushan/seeds-showentry.blade.php'));
        $this->assertStringNotContainsString('<h2>修改調查日期資料</h2>', $view);
        $this->assertStringContainsString('wire:click="editDateinfo({{ $info[\'census\'] }})"', $view);
        $this->assertStringContainsString('<dialog id="seeds-date-dialog" class="seeds-review-dialog seeds-date-dialog" wire:ignore.self>', $view);
        $this->assertStringContainsString('@disabled(!$date3Editable)', $view);
        $this->assertStringContainsString("addEventListener('seeds-date-dialog'", file_get_contents(public_path('js/seeds.js')));
    }

    public function test_only_the_current_entry_census_is_labelled_in_progress(): void
    {
        $this->assertSame('輸入中', FsSeedsDateinfo::labelFor('in_progress', 1253, 1253));
        $this->assertSame('待輸入', FsSeedsDateinfo::labelFor('in_progress', 1254, 1253));
        $this->assertSame('送審中', FsSeedsDateinfo::labelFor('pending_review', 1252, 1253));
        $this->assertSame('輸入中', FsSeedsDateinfo::labelFor('in_progress', 1254, null));

        $this->assertStringContainsString('$batch->statusLabel($currentEntryCensus)',
            file_get_contents(resource_path('views/pages/fushan/seeds_scans.blade.php')));
        $this->assertStringContainsString('FsSeedsDateinfo::labelFor(',
            file_get_contents(resource_path('views/livewire/fushan/seeds-showentry.blade.php')));
    }

    public function test_admin_changes_can_be_marked_as_input_errors_without_paper_update(): void
    {
        $item = new \App\Models\FsSeedsReviewItem([
            'event_type' => 'admin_change',
            'before_data' => ['trap' => '63.', 'csp' => '柏拉木', 'code' => '6'],
            'after_data' => ['trap' => '063', 'csp' => '柏拉木', 'code' => '6'],
        ]);
        $this->assertTrue($item->isAdminEvent());
        $this->assertFalse($item->changesLabel());
        $item->after_data = ['trap' => '063', 'csp' => '野牡丹', 'code' => '6'];
        $this->assertTrue($item->changesLabel());
        $this->assertFalse((new \App\Models\FsSeedsReviewItem(['event_type' => 'automatic_check']))->isAdminEvent());

        $service = file_get_contents(app_path('Services/Fushan/SeedsReviewService.php'));
        $this->assertStringContainsString("'requires_paper_update' => true,", $service);
        $this->assertStringContainsString('public function setInputError', $service);
        $this->assertStringContainsString('public function syncScanRequirement', $service);

        $controller = file_get_contents(app_path('Http/Controllers/Fushan/SeedsWorkflowController.php'));
        $close = substr($controller, strpos($controller, 'private function closeBlockers'));
        $close = substr($close, 0, strpos($close, 'private function openDateinfo'));
        $this->assertStringContainsString('requiresPaperUpdate()->exists()', $close);
        $this->assertStringNotContainsString("admin_modified', true", $close);
        $this->assertTrue(Route::has('admin.fushan.seeds.reviews.items.input-error'));

        $table = file_get_contents(resource_path('views/components/fushan/seeds-review-items-table.blade.php'));
        $this->assertStringContainsString('輸入錯誤已修正，紙本無需更正。', $table);
        $this->assertStringContainsString("route('admin.fushan.seeds.reviews.items.input-error', \$item)", $table);
    }

    public function test_review_table_groups_events_of_the_same_record_and_shows_delete_reason(): void
    {
        $make = function (int $id, string $uuid, array $attributes): FsSeedsReviewItem {
            $item = (new FsSeedsReviewItem)->forceFill(array_merge([
                'id' => $id, 'census' => 1, 'row_uuid' => $uuid, 'trap' => '012', 'code' => '1',
                'source' => 'admin', 'status' => 'confirmed', 'confirmed_by' => 'tester',
            ], $attributes));

            return $item->setRelation('files', collect());
        };
        $row = fn (int $id, string $uuid, string $csp, bool $deleted) => (new \App\Models\FsSeedsRecord1)->forceFill([
            'id' => $id, 'row_uuid' => $uuid, 'trap' => '012', 'csp' => $csp, 'code' => '1', 'admin_deleted' => $deleted,
        ]);
        $items = collect([
            $make(3, 'a', ['csp' => '樹杞', 'event_type' => 'admin_delete', 'description' => '刪除原因：非收集樣本；照片可見',
                'before_data' => ['admin_deleted' => false], 'after_data' => ['admin_deleted' => true]]),
            $make(1, 'a', ['csp' => 'UNK01', 'source' => 'automatic', 'event_type' => 'automatic_check',
                'description' => 'UNK 或不在種子雨種類名單', 'confirmed_by' => FsSeedsReviewItem::AUTO_CONFIRMER]),
            $make(2, 'b', ['csp' => '香楠', 'source' => 'automatic', 'event_type' => 'automatic_check', 'status' => 'pending']),
        ]);
        $records = collect([$row(10, 'a', '樹杞', true), $row(11, 'b', '香楠', false)])->keyBy('row_uuid');
        $render = fn (string $mode, string $status): string => view('components.fushan.seeds-review-items-table', [
            'items' => $items, 'census' => 1, 'mode' => $mode, 'recordRows' => $records, 'censusStatus' => $status, 'allowEdit' => true,
        ])->render();

        $html = $render('admin', 'pending_review');
        $this->assertSame(2, substr_count($html, '<tbody'));
        $this->assertStringNotContainsString('UNK01', $html);
        $this->assertStringContainsString('<li>刪除原因：非收集樣本；照片可見</li>', $html);
        $this->assertLessThan(strpos($html, '刪除原因：'), strpos($html, 'UNK 或不在種子雨種類名單'));
        $this->assertSame(1, substr_count($html, '復原資料</button>'));
        $this->assertSame(1, substr_count($html, 'data-seeds-delete-row'));
        $this->assertSame(1, substr_count($html, 'data-seeds-edit-row'));
        $this->assertTrue(Route::has('admin.fushan.seeds.reviews.rows.update'));

        // 匯入大表後及調查者端不提供刪除與復原，但仍可看到原因。
        foreach ([$render('admin', 'imported_pending'), $render('supplement', 'pending_review')] as $html) {
            $this->assertStringContainsString('刪除原因：', $html);
            $this->assertStringNotContainsString('復原資料</button>', $html);
            $this->assertStringNotContainsString('data-seeds-delete-row', $html);
            $this->assertStringNotContainsString('data-seeds-edit-row', $html);
        }
    }

    public function test_scan_list_shows_dash_for_not_surveyed_censuses(): void
    {
        $view = file_get_contents(resource_path('views/pages/fushan/seeds_scans.blade.php'));
        $this->assertStringContainsString("@if(in_array(\$batch->status, ['imported','not_surveyed'])) － @elseif(\$file)", $view);
        $this->assertStringContainsString("{{ in_array(\$batch->status, ['imported','not_surveyed']) ? '－' :", $view);
    }

    private function flowerRow(string $sex): array
    {
        return [
            'census' => 1178,
            'trap' => '001',
            'csp' => '長葉木薑子',
            'code' => '6',
            'count' => '1',
            'seeds' => '0',
            'viability' => '0',
            'fragments' => '0',
            'sex' => $sex,
            'identifier' => '黃小俊',
            'note' => '',
        ];
    }
}
