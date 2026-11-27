<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Access Restricted — NIS-PCRMS</title>
    <style>
        body { font-family: Inter, Arial, sans-serif; background: #F5F7F5; color: #202923; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 16px; }
        .box { max-width: 460px; width: 100%; background: #FFF; border: 1px solid #E1E6E2; border-top: 4px solid #B42318; border-radius: 6px; padding: 28px; }
        h1 { font-size: 18px; margin: 0 0 8px; }
        p { font-size: 14px; color: #5A665D; margin: 0 0 18px; }
        a { display: inline-block; background: #207027; color: #FFF; text-decoration: none; padding: 8px 16px; border-radius: 4px; font-size: 13.5px; font-weight: 600; }
    </style>
</head>
<body>
<div class="box">
    <h1>403 — Access Denied</h1>
    <p>Your officer account does not hold the required role permission to perform this action or view this restricted resource. This access attempt may be recorded in the audit log.</p>
    <a href="{{ url('/dashboard') }}">Return to Dashboard</a>
</div>
</body>
</html>
