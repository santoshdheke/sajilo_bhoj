<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your verification code</title>
</head>
<body style="margin:0;padding:24px;font-family:Arial,sans-serif;font-size:16px;line-height:1.5;color:#1c2430;">
    <p>Hi {{ $name }},</p>
    <p>Here is your code to verify your email and finish registering your school:</p>
    <p style="font-size:32px;font-weight:bold;letter-spacing:8px;">{{ $code }}</p>
    <p>The code works for {{ $minutes }} minutes. If you didn't try to register a school, you can ignore this email.</p>
</body>
</html>
