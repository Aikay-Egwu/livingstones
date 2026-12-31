@php
    $text = strip_tags($slot);
    $text = preg_replace('/^[ \t]+/m', '', $text) ?? $text;
    $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;
    $text = trim($text);
@endphp
Living Stones Ministry
Raising Kings and Priests for Christ

{!! $text !!}

--
No 2 Bury Close, Ryhope Sunderland, SR2 0TJ
info@livingstoneministry.co.uk · 07752597317
