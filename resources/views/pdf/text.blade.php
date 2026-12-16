@php
    $value = (string) ($text ?? '');
    // Follow the first letter's direction. Keep numbers next to Latin units in Arabic text.
    preg_match('/\p{L}/u', $value, $firstLetter);
    $rtl = isset($firstLetter[0]) && preg_match('/^\p{Arabic}$/u', $firstLetter[0]);
    if ($rtl) {
        $value = preg_replace('/(?<![\p{L}\p{N}])(\p{N}+(?:[.,٫]\p{N}+)?[ \t]*[A-Za-z]+(?:\/[A-Za-z]+)?)/u',
            "\u{200E}" . '$1' . "\u{200E}", $value) ?? $value;
    }
@endphp
<span dir="{{ $rtl ? 'rtl' : 'ltr' }}">{{ $value }}</span>
