<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Confirm your subscription</title>
</head>
<body style="font-family: system-ui, sans-serif; color: #191c20; background: #f9f9ff; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 2px solid #c2c6d2; border-radius: 24px; padding: 32px;">
        <h1 style="color: #00315e; font-size: 24px; margin-top: 0;">Confirm your subscription</h1>
        <p>Thank you for signing up to Living Stones Ministry updates. Please confirm your email address to complete your subscription.</p>
        <p style="margin: 24px 0;">
            <a href="{{ $confirmUrl }}" style="background: #00315e; color: #ffffff; padding: 12px 24px; border-radius: 9999px; text-decoration: none;">Confirm subscription</a>
        </p>
        <p style="font-size: 13px; color: #424750;">If you did not request this, you can safely ignore this email.</p>
        <p style="font-size: 13px;"><a href="{{ $unsubscribeUrl }}" style="color: #8c4f00;">Unsubscribe</a></p>
    </div>
</body>
</html>
