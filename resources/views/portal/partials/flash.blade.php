@if(session('error'))
    <div class="portal-alert portal-alert--error" role="alert">
        <i class="fas fa-circle-exclamation shrink-0 mt-0.5"></i>
        <span>{{ session('error') }}</span>
    </div>
@endif
@if(session('success'))
    <div class="portal-alert portal-alert--success" role="alert">
        <i class="fas fa-circle-check shrink-0 mt-0.5"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif
