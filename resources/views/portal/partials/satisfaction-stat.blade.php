@php
    $report = $report ?? [];
@endphp
<div class="portal-stat-card hospital-stat-card hospital-stat-card--amber portal-stat-card--static">
    <span class="hospital-stat-card__icon"><i class="fas fa-star" aria-hidden="true"></i></span>
    <span class="portal-stat-card__body">
        @if(($report['avg_score'] ?? null) !== null)
            <span class="portal-stat-card__value portal-stat-card__value--amber">
                {{ number_format($report['avg_score'], 1) }}<span class="portal-stat-card__value-suffix">/5</span>
            </span>
            <span class="portal-stat-card__label">ความพึงพอใจ · {{ number_format($report['rated_count']) }} ครั้ง</span>
        @else
            <span class="portal-stat-card__value portal-stat-card__value--muted">—</span>
            <span class="portal-stat-card__label">ความพึงพอใจ</span>
        @endif
    </span>
</div>
