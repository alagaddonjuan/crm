<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($company_name); ?> — Client Staging &amp; UAT Hub</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #eef2ff; color: #0f172a; }
        .card { max-width: 480px; margin: 60px auto; background: #fff; border: 1px solid #c7d2fe; border-radius: 16px; padding: 28px; text-align: center; }
    </style>
</head>
<body>
    <div class="card">
        <h2 style="margin:0 0 8px;color:#312e81;"><?= html_escape($company_name); ?></h2>
        <p style="color:#475569;font-size:14px;">Please use the secure project portal link or QR pass shared by your project manager to review staging links, approve milestones, or report UAT feedback.</p>
    </div>
</body>
</html>
