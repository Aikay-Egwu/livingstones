<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $title ?? 'Living Stones Ministry' }}</title>
    @include('mail.partials.styles')
</head>
<body class="email-body" style="background-color:#f9f9ff; color:#424750; margin:0; padding:0; width:100%;">
    @if (! empty($preheader))
        <div class="email-preheader" style="display:none; font-size:1px; line-height:1px; max-height:0; max-width:0; opacity:0; overflow:hidden; mso-hide:all;">
            {{ $preheader }}
            &#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;
        </div>
    @endif

    <table class="email-canvas" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f9f9ff; width:100%;">
        <tr>
            <td class="email-outer" align="center" style="padding:32px 12px;">
                <table class="email-card" role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" align="center" style="background-color:#ffffff; border:2px solid #c2c6d2; border-collapse:separate; border-radius:24px; border-spacing:0; max-width:600px; width:100%;">
                    @include('mail.partials.masthead')

                    @hasSection('hero')
                        @yield('hero')
                    @endif

                    <tr>
                        <td class="email-content" style="background-color:#ffffff; padding:30px 30px 28px;">
                            @yield('content')
                        </td>
                    </tr>

                    @include('mail.partials.footer', [
                        'unsubscribeUrl' => $unsubscribeUrl ?? null,
                        'footerNote' => $footerNote ?? null,
                    ])
                </table>
            </td>
        </tr>
    </table>

    @yield('tracking')
</body>
</html>
