<footer class="tes-app-footer" role="contentinfo">
    <div class="tes-app-footer__bar">
        <div class="tes-app-footer__brand">
            <p class="tes-app-footer__title">Waste Transportation Management System (WTMS)</p>
            <p class="tes-app-footer__sub">ระบบจัดการการขนส่งขยะติดเชื้อและขยะอันตราย</p>
        </div>

        <div class="tes-app-footer__meta">
            <div class="tes-app-footer__meta-item">
                <span class="tes-app-footer__icon" aria-hidden="true">
                    <i class="fas fa-info-circle"></i>
                </span>
                <span class="tes-app-footer__line">เวอร์ชัน {{ config('app.version', '1.0.0') }}</span>
            </div>
            <span class="tes-app-footer__sep" aria-hidden="true">·</span>
            <p class="tes-app-footer__muted">© {{ now()->year }} TES Group</p>
        </div>
    </div>
</footer>
