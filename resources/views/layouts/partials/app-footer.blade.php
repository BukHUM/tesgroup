<footer class="tes-app-footer" role="contentinfo">
    <div class="tes-app-footer__inner">
        <p class="tes-app-footer__brand">
            <strong class="tes-app-footer__mark">WTMS</strong>
            <span class="tes-app-footer__sep" aria-hidden="true">—</span>
            <span class="tes-app-footer__sub">ระบบจัดการการขนส่งขยะติดเชื้อและขยะอันตราย</span>
        </p>
        <p class="tes-app-footer__meta">
            <span>v{{ config('app.version', '1.0.2') }} ({{ config('app.build', '4') }})</span>
            <span class="tes-app-footer__sep" aria-hidden="true">·</span>
            <span>© {{ now()->year }} TES Group</span>
        </p>
    </div>
</footer>
