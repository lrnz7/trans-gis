@props(['label', 'value', 'share' => null])
<div class="kpi"><span>{{ $label }}</span><strong class="num" x-text="fmt({{ $value }})">—</strong>
    @if ($share)<small class="num" x-text="{{ $share }}"></small>@endif
</div>
