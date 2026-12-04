@if(($status ?? '') === 'Completed')
    <span class="td-badge td-badge-success"><i class="bi bi-check2-all"></i>COMPLETED</span>
@else
    <span class="td-badge td-badge-progress"><i class="bi bi-arrow-repeat"></i>ON PROGRESS</span>
@endif
