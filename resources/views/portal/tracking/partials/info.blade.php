<div id="portal-track-info" class="portal-track-info {{ $context['badge_class'] ?? '' }}">
  <p class="portal-track-info__label" id="portal-track-phase">{{ $context['tracking_label'] ?? '' }}</p>
  <h2 class="portal-track-info__headline" id="portal-track-headline">{{ $context['headline'] ?? '' }}</h2>
  <p class="portal-track-info__detail" id="portal-track-detail">{{ $context['detail'] ?? '' }}</p>
  <p class="portal-track-info__subline" id="portal-track-subline">
    <i class="fab fa-line mr-1" aria-hidden="true"></i>{{ $context['subline'] ?? '' }}
  </p>
  @if(!empty($context['ref_no']))
    <p class="portal-track-info__ref font-mono" id="portal-track-ref">รหัสงาน {{ $context['ref_no'] }}</p>
  @else
    <p class="portal-track-info__ref font-mono hidden" id="portal-track-ref"></p>
  @endif
</div>
