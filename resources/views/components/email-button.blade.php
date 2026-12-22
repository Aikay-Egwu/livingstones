@props([
    'href',
    'color' => 'primary',
])

@php
    $isError = $color === 'error';
    $background = $isError ? '#ba1a1a' : '#003c7c';
    $border = $isError ? '#ba1a1a' : '#fc9418';
@endphp

<table class="email-action" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; margin:26px 0 20px; width:100%;">
    <tr>
        <td align="left" style="text-align:left;">
            <table class="email-button-table" role="presentation" cellpadding="0" cellspacing="0" border="0" align="left" style="border-collapse:separate;">
                <tr>
                    <td class="email-button-cell{{ $isError ? ' email-button-cell-error' : '' }}" align="center" bgcolor="{{ $background }}" style="background-color:{{ $background }}; border:2px solid {{ $border }}; border-radius:999px; text-align:center;">
                        <a href="{{ $href }}" class="email-button{{ $isError ? ' email-button-error' : '' }}" target="_blank" rel="noopener" style="background-color:{{ $background }}; border-radius:999px; color:#ffffff; display:inline-block; font-family:'Capriola','Trebuchet MS','Segoe UI',Helvetica,Arial,sans-serif; font-size:15px; font-weight:700; line-height:1.2; padding:14px 30px; text-align:center; text-decoration:none;">{{ $slot }}</a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
