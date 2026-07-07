@if(session('portal_error'))
    <div class="portal-alert portal-alert--error" role="alert">
        <i class="fas fa-circle-exclamation shrink-0 mt-0.5"></i>
        <span>{{ session('portal_error') }}</span>
    </div>
@endif
@if(session('portal_success'))
    <div class="portal-alert portal-alert--success" role="alert">
        <i class="fas fa-circle-check shrink-0 mt-0.5"></i>
        <span>{{ session('portal_success') }}</span>
    </div>
@endif
@if(session('warning'))
    <div class="portal-alert portal-alert--warning" role="alert">
        <i class="fas fa-triangle-exclamation shrink-0 mt-0.5"></i>
        <span>{{ session('warning') }}</span>
    </div>
@endif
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
