@php($logoPath = $logo ? public_path('storage/' . $logo) : null)
@if ($logoPath && is_file($logoPath) && is_readable($logoPath))
    <img src="{{ $logoPath }}" alt="Hospital Logo" class="hospital-logo"
        style="width: {{ $width }}px; height: auto; margin-bottom: 10px" />
@endif
