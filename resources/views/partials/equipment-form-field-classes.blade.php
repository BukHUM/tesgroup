{{--
  Prefer @php extract(\App\Support\EquipmentFormFieldClasses::tokens(), EXTR_SKIP); @endphp
  in the parent view — @include of this file will NOT expose $fc/$fl to the caller
  (Laravel renders includes in an isolated view scope).
--}}
@php
    extract(\App\Support\EquipmentFormFieldClasses::tokens(), EXTR_SKIP);
@endphp
