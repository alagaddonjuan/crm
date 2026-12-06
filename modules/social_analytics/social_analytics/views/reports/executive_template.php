<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Social Media Executive Report - <?php echo html_escape($report['dates']['from_date'] . ' to ' . $report['dates']['to_date']); ?></title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #2d3436; background: #f8f9fa; margin: 0; padding: 20px; }
        .report-container { max-width: 960px; margin: 0 auto; background: #ffffff; padding: 40px; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
        .header-title { font-size: 24px; font-weight: 700; color: #0984e3; margin: 0; }
        .report-meta { color: #636e72; font-size: 13px; margin-top: 5px; }
        .kpi-box { background: #f1f2f6; border-radius: 6px; padding: 15px; margin-bottom: 20px; text-align: center; }
        .kpi-box .val { font-size: 22px; font-weight: 700; color: #2d3436; margin-top: 5px; }
        .kpi-box .lbl { font-size: 11px; text-transform: uppercase; color: #747d8c; font-weight: 600; letter-spacing: 0.5px; }
        .section-heading { border-bottom: 2px solid #0984e3; padding-bottom: 6px; margin: 30px 0 15px 0; font-size: 16px; font-weight: 700; color: #2d3436; }
        .table > thead > tr > th { background-color: #f5f6fa; border-bottom: 2px solid #dcdde1; font-size: 12px; }
        .badge-platform { font-size: 11px; padding: 4px 8px; border-radius: 4px; font-weight: 600; }
        .bg-crm { background: #e8f8f5; border: 1px solid #2ecc71; border-radius: 6px; padding: 15px; margin: 20px 0; }
        @media print {
            body { background: #ffffff; padding: 0; }
            .report-container { box-shadow: none; padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="report-container">
    <!-- Action Controls (Hidden when printing) -->
    <div class="row no-print" style="margin-bottom: 20px;">
        <div class="col-md-6">
            <a href="javascript:history.back();" class="btn btn-default btn-sm">&larr; Return to Dashboard</a>
        </div>
        <div class="col-md-6 text-right">
            <button onclick="window.print();" class="btn btn-primary btn-sm"><i class="glyphicon glyphicon-print"></i> Print / Save as PDF</button>
        </div>
    </div>

    <!-- Report Header -->
    <div class="row">
        <div class="col-xs-8">
            <h1 class="header-title">Executive Social Media & Campaign ROI Report</h1>
            <div class="report-meta">
                Period: <strong><?php echo html_escape($report['dates']['from_date']); ?></strong> to <strong><?php echo html_escape($report['dates']['to_date']); ?></strong>
                (<?php echo (int)$report['dates']['days_count']; ?> days)
            </div>
        </div>
        <div class="col-xs-4 text-right">
            <div style="font-size: 16px; font-weight: 700; color: #2d3436;"><?php echo get_option('companyname') ?: 'Executive Analytics'; ?></div>
            <div class="report-meta">Generated: <?php echo date('Y-m-d H:i'); ?></div>
        </div>
    </div>

    <hr style="margin: 20px 0; border-color: #dfe6e9;">

    <!-- Top KPI Grid -->
    <div class="row">
        <div class="col-xs-3">
            <div class="kpi-box">
                <div class="lbl">Total Impressions</div>
                <div class="val text-primary"><?php echo number_format($report['kpis']['total_impressions']['value']); ?></div>
            </div>
        </div>
        <div class="col-xs-3">
            <div class="kpi-box">
                <div class="lbl">Total Engagements</div>
                <div class="val text-success"><?php echo number_format($report['kpis']['total_engagements']['value']); ?></div>
            </div>
        </div>
        <div class="col-xs-3">
            <div class="kpi-box">
                <div class="lbl">Posts Published</div>
                <div class="val"><?php echo number_format($report['kpis']['total_posts']['value']); ?></div>
            </div>
        </div>
        <div class="col-xs-3">
            <div class="kpi-box">
                <div class="lbl">Reactions & Likes</div>
                <div class="val text-danger"><?php echo number_format($report['kpis']['total_reactions']['value']); ?></div>
            </div>
        </div>
    </div>

    <!-- CRM Lead & Revenue Attribution -->
    <?php if (!empty($report['attribution'])) { ?>
        <div class="bg-crm">
            <h4 style="margin-top: 0; font-weight: 700; color: #27ae60;">Perfex CRM Campaign ROI & Attribution</h4>
            <div class="row" style="margin-top: 10px;">
                <div class="col-xs-3">
                    <div style="font-size: 12px; color: #636e72;">Attributed Leads</div>
                    <div style="font-size: 18px; font-weight: 700;"><?php echo number_format($report['attribution']['attributed_leads']); ?></div>
                </div>
                <div class="col-xs-3">
                    <div style="font-size: 12px; color: #636e72;">Invoiced Revenue</div>
                    <div style="font-size: 18px; font-weight: 700; color: #2980b9;">$<?php echo number_format($report['attribution']['attributed_revenue'], 2); ?></div>
                </div>
                <div class="col-xs-3">
                    <div style="font-size: 12px; color: #636e72;">Lead Conversion Rate</div>
                    <div style="font-size: 18px; font-weight: 700;"><?php echo number_format($report['attribution']['conversion_rate'], 1); ?>%</div>
                </div>
                <div class="col-xs-3">
                    <div style="font-size: 12px; color: #636e72;">Estimated Campaign ROI</div>
                    <div style="font-size: 18px; font-weight: 700; color: #27ae60;"><?php echo number_format($report['attribution']['campaign_roi'], 1); ?>%</div>
                </div>
            </div>
        </div>
    <?php } ?>

    <!-- Channel Performance Summary Table -->
    <div class="section-heading">Cross-Channel Channel Performance</div>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Platform</th>
                <th>Engagements</th>
                <th>Impressions</th>
                <th>Posts Published</th>
                <th>Share of Engagements</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $tot_eng = max(1, (int)$report['kpis']['total_engagements']['value']);
            if (!empty($report['platform_breakdown'])) {
                foreach ($report['platform_breakdown'] as $pb) {
                    $pct = round(($pb['platform_engagements'] / $tot_eng) * 100, 1);
            ?>
                <tr>
                    <td><strong><?php echo ucfirst(html_escape($pb['platform'])); ?></strong></td>
                    <td><?php echo number_format($pb['platform_engagements']); ?></td>
                    <td><?php echo number_format($pb['platform_impressions']); ?></td>
                    <td><?php echo number_format($pb['platform_posts']); ?></td>
                    <td><?php echo $pct; ?>%</td>
                </tr>
            <?php }
            } ?>
        </tbody>
    </table>

    <!-- Connected Accounts Performance Matrix -->
    <div class="section-heading">Connected Account Performance Matrix</div>
    <table class="table table-striped">
        <thead>
            <tr>
                <th>Account Name</th>
                <th>Platform</th>
                <th>Audience</th>
                <th>Impressions</th>
                <th>Engagements</th>
                <th>Engagement Rate</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($report['account_comparison'])) {
                foreach ($report['account_comparison'] as $acc) {
                    $imp = (int)($acc['total_impressions'] ?? 0);
                    $eng = (int)($acc['total_engagements'] ?? 0);
                    $rate = ($imp > 0) ? round(($eng / $imp) * 100, 2) : 0;
            ?>
                <tr>
                    <td><strong><?php echo html_escape($acc['account_name']); ?></strong> (<?php echo html_escape($acc['account_external_id']); ?>)</td>
                    <td><?php echo ucfirst(html_escape($acc['platform'])); ?></td>
                    <td><?php echo number_format($acc['current_followers'] ?? 0); ?></td>
                    <td><?php echo number_format($imp); ?></td>
                    <td><strong><?php echo number_format($eng); ?></strong></td>
                    <td><?php echo number_format($rate, 2); ?>%</td>
                </tr>
            <?php }
            } ?>
        </tbody>
    </table>

    <div style="margin-top: 40px; text-align: center; color: #b2bec3; font-size: 11px;">
        Generated by Advanced Social Media Analytics for Perfex CRM &copy; <?php echo date('Y'); ?>
    </div>
</div>

</body>
</html>

