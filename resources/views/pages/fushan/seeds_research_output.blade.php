@extends('layouts/seeds')

@section('pagejs')
<script>
$(function() {

  const hasAppliedRange = @json($hasAppliedRange);
  const startCensus = @json($selectedStartCensus);
  const endCensus = @json($selectedEndCensus);
  const itemUrls = @json($itemUrls ?? []);
  const clearSessionUrl = @json($clearSessionUrl ?? null);
  const csrfToken = @json(csrf_token());
  let researchOutputQueue = Promise.resolve();
  let skipNextSessionClear = false;

  if (!hasAppliedRange) {
    return;
  }

  $('.js-research-output-detail').on('toggle', function() {
    const detail = this;
    if (!detail.open || detail.dataset.loaded === '1' || detail.dataset.loading === '1') {
      return;
    }

    const item = detail.dataset.item;
    const url = itemUrls[item];
    const body = detail.querySelector('.js-research-output-body');

    if (!url || !body) {
      return;
    }

    detail.dataset.loading = '1';
    body.innerHTML = '<p class="research-output-loading-message">資料與圖檔產生中，請稍候...</p>';

    const params = new URLSearchParams({
      start_census: startCensus,
      end_census: endCensus,
    });

    researchOutputQueue = researchOutputQueue
      .catch(function() {})
      .then(function() {
        return fetch(url + '?' + params.toString(), {
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          credentials: 'same-origin',
        });
      });

    researchOutputQueue
      .then(function(response) {
        return response.json().then(function(data) {
          if (!response.ok) {
            throw new Error(data.error || '載入失敗');
          }
          return data;
        });
      })
      .then(function(data) {
        body.innerHTML = data.html || '<p class="research-output-empty-message">無資料。</p>';
        detail.dataset.loaded = '1';
      })
      .catch(function(error) {
        body.innerHTML = '<p class="research-output-error-message">' + error.message + '</p>';
      })
      .finally(function() {
        detail.dataset.loading = '0';
      });
  });

  document.addEventListener('click', function(event) {
    const link = event.target.closest('a[href*="/research-output/asset/"]');

    if (!link) {
      return;
    }

    skipNextSessionClear = true;
    window.setTimeout(function() {
      skipNextSessionClear = false;
    }, 3000);
  });

  window.addEventListener('pagehide', function() {
    if (!clearSessionUrl || skipNextSessionClear) {
      return;
    }

    const payload = new FormData();
    payload.append('_token', csrfToken);
    navigator.sendBeacon(clearSessionUrl, payload);
  });
});
</script>
@endsection

@section('workspace')
@php
    $outputItems = [
        ['key' => 'composition', 'label' => '種子雨之植物組成'],
        ['key' => 'phenology', 'label' => '開花與結果物種數隨時間之變化'],
        ['key' => 'distribution', 'label' => '花、果實之空間分布'],
    ];
@endphp

<div class="workspace-content-body workspace-content-body--standard research-output-page">
    <aside class="workspace-note" aria-labelledby="seeds-research-output-note-title">
        <h6 id="seeds-research-output-note-title">使用說明</h6>
        <ul>
            <li>選擇資料範圍並按「套用」，再展開研究成果項目產生摘要與圖表。</li>
            <li>重新選擇範圍並套用後，已產生的成果會依新範圍重新整理。</li>
            <li>圖表產生可能需要一些時間，請等待該項目載入完成。</li>
        </ul>
    </aside>

    <section class="text_box">
        <h2>資料範圍</h2>
        <hr>
        <x-research-output.range-selector
            id-prefix="seeds-output"
            :date-options="$dateOptions"
            :selected-start-census="$selectedStartCensus"
            :selected-end-census="$selectedEndCensus"
            empty-label="尚無 dateinfo 資料"
        />
    </section>

    <section class="text_box">
        <h2>研究成果項目</h2>
        <hr>
        <x-research-output.item-list :items="$outputItems" :has-applied-range="$hasAppliedRange" />
    </section>
</div>
@endsection
