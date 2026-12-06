<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($company_name); ?> — Client Tax &amp; Audit Portal</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f0fdfa; color: #0f172a; }
        .card { max-width: 480px; margin: 60px auto; background: #fff; border: 1px solid #99f6e4; border-radius: 16px; padding: 28px; text-align: center; }
    </style>
</head>
<body>
    <div class="card">
        <h2 style="margin:0 0 8px;color:#134e4a;"><?= html_escape($company_name); ?></h2>
        <p style="color:#475569;font-size:14px;">Please open the unique compliance &amp; PBC upload link shared by your accountant or audit partner to upload trial balances, receipts, and view statutory filing receipts.</p>
    </div>
</body>
</html>
