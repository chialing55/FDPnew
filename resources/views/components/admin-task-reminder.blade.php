@if($total() > 0)
    <details class="admin-task-reminder">
        <summary>待辦事項 <span class="admin-task-count">{{ $total() }}</span></summary>
        <div class="admin-task-panel">
            @if($seedBatchCount > 0)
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
            @if($pendingUsers > 0)
                <a href="{{ route('admin.users.index') }}" class="admin-task-group">
                    <span><b>待審使用者</b></span>
                    <span>{{ $pendingUsers }} 人</span>
                </a>
            @endif
        </div>
    </details>
@endif
