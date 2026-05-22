{{-- path เดียวกับโฮสต์ปัจจุบัน — หลีกเลี่ยง redirect ไป APP_URL คนละโดเมน --}}
@php
    $returnToFallback = $fallback ?? request()->getRequestUri();
@endphp
<input type="hidden" name="return_to" value="{{ request('return_to', $returnToFallback) }}">
