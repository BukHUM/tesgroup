@php
    $steps = $evidenceSteps ?? [];
@endphp

@if(count($steps) > 0)
    <ol class="portal-evidence-stepper" aria-label="ขั้นตอนการบันทึกน้ำหนักและหลักฐาน">
        @foreach($steps as $index => $step)
            @php
                $state = $step['state'] ?? 'pending';
                $completedAt = $step['completed_at'] ?? null;
                $isLast = $index === count($steps) - 1;
            @endphp
            <li class="portal-evidence-stepper__item portal-evidence-stepper__item--{{ $state }} portal-evidence-stepper__item--{{ $step['tone'] ?? 'default' }}{{ $isLast ? ' portal-evidence-stepper__item--last' : '' }}">
                <div class="portal-evidence-stepper__marker" aria-hidden="true">
                    @if($state === 'done')
                        <i class="fas fa-check"></i>
                    @else
                        <span class="portal-evidence-stepper__dot"></span>
                    @endif
                </div>
                <div class="portal-evidence-stepper__content">
                    <div class="portal-evidence-stepper__header">
                        <span class="portal-evidence-stepper__icon" aria-hidden="true">
                            <i class="fas {{ $step['icon'] ?? 'fa-circle' }}"></i>
                        </span>
                        <p class="portal-evidence-stepper__label">{{ $step['label'] }}</p>
                    </div>
                    <p class="portal-evidence-stepper__status">{{ $step['status_label'] ?? 'รอดำเนินการ' }}</p>
                    @if($completedAt)
                        <div class="portal-evidence-stepper__meta">
                            <p class="portal-evidence-stepper__time">
                                <i class="fas fa-clock" aria-hidden="true"></i>
                                {{ \Carbon\Carbon::parse($completedAt)->format('d/m/Y H:i') }}
                            </p>
                            @if(!empty($step['location']['maps_url']))
                                <a href="{{ $step['location']['maps_url'] }}"
                                   class="portal-evidence-stepper__location"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   title="เปิดตำแหน่งบนแผนที่">
                                    <i class="fas fa-location-dot" aria-hidden="true"></i>
                                    <span>{{ $step['location']['label'] ?? 'ดูพิกัด' }}</span>
                                </a>
                            @endif
                            @if(!empty($step['confirmer_label']))
                                <p class="portal-evidence-stepper__confirmer">
                                    <i class="fab fa-line" aria-hidden="true"></i>
                                    <span>{{ $step['confirmer_label'] }}</span>
                                </p>
                            @endif
                        </div>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
@endif
