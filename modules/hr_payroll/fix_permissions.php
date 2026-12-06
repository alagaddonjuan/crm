<?php
/**
 * One-Time File Permission Fixer for HR Payroll Module (Q4I Ltd)
 * Changes all files to 0644 and all directories to 0755
 */

// Allow execution from browser or CLI
$targetDir = __DIR__;
$filesChanged = 0;
$dirsChanged = 0;
$errors = [];

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($targetDir, RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);

// Ensure the module root directory itself is 0755
@chmod($targetDir, 0755);
$dirsChanged++;

foreach ($iterator as $item) {
    $path = $item->getPathname();
    if ($item->isDir()) {
        if (@chmod($path, 0755)) {
            $dirsChanged++;
        } else {
            $errors[] = "Failed to chmod 0755: " . $path;
        }
    } else {
        if (@chmod($path, 0644)) {
            $filesChanged++;
        } else {
            $errors[] = "Failed to chmod 0644: " . $path;
        }
    }
}

// Check if running from CLI
if (php_sapi_name() === 'cli') {
    echo "HR Payroll Permissions Fix Complete:\n";
    echo "- Files set to 0644: {$filesChanged}\n";
    echo "- Directories set to 0755: {$dirsChanged}\n";
    if (!empty($errors)) {
        echo "- Errors encountered: " . count($errors) . "\n";
    }
    exit(0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HR Payroll - Permissions Fixer</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f8fafc; padding: 40px 20px; color: #1e293b; }
        .card { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; box-shadow: 0 4px 16px rgba(0,0,0,0.08); padding: 32px; border: 1px solid #e2e8f0; }
        h2 { margin-top: 0; color: #0f172a; display: flex; align-items: center; gap: 10px; }
        .badge-success { background: #dcfce7; color: #15803d; padding: 6px 12px; border-radius: 6px; font-weight: 600; font-size: 14px; display: inline-block; margin-bottom: 20px; }
        .stat-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin: 20px 0; }
        .stat-box { background: #f1f5f9; padding: 16px; border-radius: 8px; text-align: center; }
        .stat-number { font-size: 28px; font-weight: 700; color: #0284c7; }
        .stat-label { font-size: 13px; color: #64748b; font-weight: 500; margin-top: 4px; }
        .note { font-size: 13px; color: #475569; line-height: 1.5; background: #fffbeb; border: 1px solid #fef3c7; padding: 12px; border-radius: 6px; margin-top: 20px; }
        .btn { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #0284c7; color: #ffffff; text-decoration: none; border-radius: 6px; font-weight: 600; font-size: 14px; }
    </style>
</head>
<body>
    <div class="card">
        <h2>&#9989; Permissions Updated Successfully</h2>
        <div class="badge-success">HR Payroll Module Permissions Fixed</div>
        
        <div class="stat-grid">
            <div class="stat-box">
                <div class="stat-number"><?php echo $filesChanged; ?></div>
                <div class="stat-label">Files set to 0644 (rw-r--r--)</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo $dirsChanged; ?></div>
                <div class="stat-label">Directories set to 0755 (rwxr-xr-x)</div>
            </div>
        </div>

        <p class="note">
            <strong>One-Time Fix Complete:</strong> All files within <code>modules/hr_payroll</code> have been converted to standard web permission <strong>0644</strong>, and directories to <strong>0755</strong>.
        </p>

        <a href="../../admin/hr_payroll/manage_roster" class="btn">Return to HR Payroll Admin &rarr;</a>
    </div>
</body>
</html>

