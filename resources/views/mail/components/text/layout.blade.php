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
47 – 49 Hylton Road, Sunderland, Tyne and Wear, SR4 7AF
info@livingstoneministry.co.uk · 07925563838
