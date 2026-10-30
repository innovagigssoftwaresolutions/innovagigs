@props(['value' => 0, 'success' => false, 'label' => null])

@php $v = max(0, min(100, (int) $value)); @endphp
<div class="ig-progress{{ $success || $v >= 100 ? ' is-success' : '' }}" role="progressbar"
    aria-valuenow="{{ $v }}" aria-valuemin="0" aria-valuemax="100"
    @if ($label) aria-label="{{ $label }}" @endif>
    <span style="width: {{ $v }}%;"></span>
</div>
