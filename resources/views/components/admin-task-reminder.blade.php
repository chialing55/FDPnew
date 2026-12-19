@if($variant === 'indicator')
    @if($showSeedTasks && $seedBatchCount > 0)
        <span class="choice-card-task-indicator" role="status" aria-label="福山種子雨有資料待審" title="有資料待審">
            <i class="fa-solid fa-list-check" aria-hidden="true"></i>
            <span>有資料待審</span>
        </span>
    @endif
@elseif($total() > 0)
    <details class="admin-task-reminder">
        <summary>待辦事項 <span class="admin-task-count">{{ $total() }}</span></summary>
        <div class="admin-task-panel">
            @if($showSeedTasks && $seedBatchCount > 0)
                <a href="{{ route('admin.fushan.seeds.reviews') }}" class="admin-task-group">
                    <span><b>種子雨資料審核</b></span>
                    <span>{{ $seedBatchCount }} 期</span>
                </a>
                <ul>
                    @foreach($seedTasks as $label => $count)
                        <li><span>{{ $label }}</span><b>{{ $count }} 期</b></li>
                    @endforeach
                </ul>
            @endif
            @if($showSeedTasks && $seedUnlistedSpecies > 0)
                <a href="{{ route('admin.fushan.seeds.splist-manage') }}" class="admin-task-group">
                    <span><b>種子雨名錄有新種類</b></span>
                    <span>{{ $seedUnlistedSpecies }} 種</span>
                </a>
            @endif
            @if($pendingUsers > 0)
                <a href="{{ route('admin.users.index') }}" class="admin-task-group">
                    <span><b>待審使用者</b></span>
                    <span>{{ $pendingUsers }} 人</span>
                </a>
            @endif
        </div>
    </details>
@endif
