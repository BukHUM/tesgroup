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
                        <p class="portal-evidence-stepper__time">
                            <i class="fas fa-clock" aria-hidden="true"></i>
                            {{ \Carbon\Carbon::parse($completedAt)->format('d/m/Y H:i') }}
                        </p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
@endif
