<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ config('app.name') }}</title>
</head>
<body style="font-family: system-ui, sans-serif; color: #191c20; background: #f9f9ff; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 2px solid #c2c6d2; border-radius: 24px; padding: 32px;">
        <div style="border-bottom: 2px solid #f3f3f9; padding-bottom: 16px; margin-bottom: 24px;">
            <strong style="color: #00315e; font-size: 18px;">{{ config('app.name') }}</strong>
        </div>
        <div style="line-height: 1.7;">
            {!! nl2br(e($body)) !!}
        </div>
        @if ($unsubscribeUrl)
            <hr style="border: none; border-top: 1px solid #c2c6d2; margin: 32px 0 16px;">
            <p style="font-size: 12px; color: #424750;">
                You are receiving this because you subscribed to Living Stones Ministry updates.
                <a href="{{ $unsubscribeUrl }}" style="color: #8c4f00;">Unsubscribe</a>
            </p>
        @endif
    </div>
</body>
</html>
