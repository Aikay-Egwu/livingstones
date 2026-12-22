<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>Living Stones Ministry</title>
    @include('mail.partials.styles')
</head>
<body class="email-body" style="background-color:#f9f9ff; color:#424750; margin:0; padding:0; width:100%;">
    <table class="email-canvas" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f9f9ff; width:100%;">
        <tr>
            <td class="email-outer" align="center" style="padding:32px 12px;">
                <table class="email-card" role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" align="center" style="background-color:#ffffff; border:2px solid #c2c6d2; border-collapse:separate; border-radius:24px; border-spacing:0; max-width:600px; width:100%;">
                    @include('mail.partials.masthead')

                    <tr>
                        <td class="email-content" style="background-color:#ffffff; padding:30px 30px 28px;">
                            {!! $slot !!}
                        </td>
                    </tr>

                    @include('mail.partials.footer', [
                        'unsubscribeUrl' => null,
                        'footerNote' => null,
                    ])
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
