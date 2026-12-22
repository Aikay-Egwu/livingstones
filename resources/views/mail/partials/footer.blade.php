@php
    $footerNote ??= 'You are receiving this because you subscribed to Living Stones Ministry updates.';
@endphp

<tr>
    <td class="email-footer" style="background-color:#f9f9ff; border-radius:0 0 22px 22px; border-top:2px solid #c2c6d2; padding:24px 30px 26px;">
        <p class="email-footer-tagline" style="color:#003c7c; font-family:'Boogaloo','Arial Rounded MT Bold','Trebuchet MS','Segoe UI',sans-serif; font-size:20px; font-weight:400; line-height:1.2; margin:0 0 12px; text-align:left;">
            Raising Kings and Priests for Christ
        </p>
        <p class="email-footer-copy" style="color:#424750; font-size:13px; line-height:1.6; margin:0;">
            <a href="mailto:info@livingstoneministry.co.uk" style="color:#003c7c; text-decoration:none;">info@livingstoneministry.co.uk</a>
            &middot;
            <a href="tel:+447925563838" style="color:#003c7c; text-decoration:none;">07925563838</a>
            <br>
            47 &ndash; 49 Hylton Road, Sunderland, Tyne and Wear, SR4 7AF
        </p>

        @if (! empty($unsubscribeUrl))
            <p class="email-footer-unsubscribe" style="border-top:1px solid #c2c6d2; color:#424750; font-size:12px; line-height:1.6; margin:16px 0 0; padding-top:14px;">
                {{ $footerNote }}
                <a href="{{ $unsubscribeUrl }}" style="color:#8c4f00; font-weight:700; text-decoration:underline;">Unsubscribe</a>
            </p>
        @endif

        <p class="email-footer-meta" style="color:#424750; font-size:12px; line-height:1.6; margin:14px 0 0;">
            &copy; {{ date('Y') }} Living Stones Ministry &middot; Sunderland, United Kingdom
        </p>
    </td>
</tr>
