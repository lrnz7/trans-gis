@props(['label', 'value', 'share' => null, 'helper' => null])
<div class="kpi"><span>{{ $label }}</span><strong class="num" x-text="fmt({{ $value }})">—</strong>
    @if ($share)<small class="num" x-text="{{ $share }}"></small>@endif
    @if ($helper)<span class="helper">{{ $helper }}</span>@endif
</div>
