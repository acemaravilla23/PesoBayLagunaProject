<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Account Credentials</title>
    <style>
        body { font-family: Arial, sans-serif; color: #111827; }
        .container { max-width: 560px; margin: 0 auto; padding: 16px; }
        .card { border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; }
        .title { font-size: 18px; font-weight: 700; margin-bottom: 8px; }
        .muted { color: #6b7280; font-size: 14px; }
        .code { background: #f9fafb; padding: 8px 12px; border-radius: 6px; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
    </style>
    </head>
<body>
<div class="container">
    <div class="card">
        <div class="title">Welcome to PESO Bay Laguna Portal</div>
        <p class="muted">Your account has been created. Use the credentials below to sign in. Please change your password after your first login.</p>
        <p><strong>Email:</strong> {{ $email }}</p>
        <p><strong>Temporary Password:</strong> <span class="code">{{ $password }}</span></p>
        <p class="muted">If you did not expect this email, you can ignore it.</p>
    </div>
</div>
</body>
</html>

