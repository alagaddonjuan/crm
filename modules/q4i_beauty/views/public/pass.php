<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($client->full_name); ?> — VIP Beauty &amp; Loyalty Pass</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #fdf2f8; color: #0f172a; padding-bottom: 40px; }
        .top { background: linear-gradient(135deg, #831843, #EC4899); color: #fff; padding: 22px 16px; text-align: center; }
        .wrap { max-width: 600px; margin: 16px auto; padding: 0 12px; }
        .card { background: #fff; border: 1px solid #fbcfe8; border-radius: 14px; padding: 18px; margin-bottom: 14px; box-shadow: 0 4px 12px rgba(131,24,67,0.06); }
        .pill { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #fce7f3; color: #9d174d; }
        .btn { display: inline-block; padding: 10px 14px; border-radius: 8px; background: #EC4899; color: #fff; text-decoration: none; font-weight: 700; font-size: 13px; margin-top: 6px; }
    </style>
</head>
<body>
    <div class="top">
        <div style="font-size:12px;opacity:0.9;"><?= html_escape($company_name); ?> · VIP Glam Pass</div>
        <h2 style="margin:4px 0;"><?= html_escape($client->full_name); ?></h2>
        <div style="font-size:13px;opacity:0.9;"><?= html_escape($client->beauty_code); ?></div>
    </div>

    <div class="wrap">
        <?php if (!empty($_GET['booked'])) : ?>
            <div class="card" style="background:#dcfce7;border-color:#86efac;color:#166534;">
                <strong>Booking Confirmed!</strong> Show this QR pass at reception or settle any required booking deposit below to lock in your slot.
            </div>
        <?php endif; ?>

        <div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;">
            <div>
                <div class="pill">QR VIP Loyalty Pass</div>
                <h3 style="margin:8px 0 4px;"><?= (int) $client->loyalty_points; ?> Loyalty Points</h3>
                <div style="font-size:13px;color:#475569;">Redeem points at checkout for instant discounts!</div>
            </div>
            <div><?= q4i_beauty_render_qr_svg(site_url('beauty/pass/' . $client->portal_token), 3); ?></div>
        </div>

        <div class="card">
            <h4 style="margin:0 0 10px;">Your Salon Appointments</h4>
            <?php if (empty($client->appointments)) : ?>
                <p style="font-size:13px;color:#64748b;">No bookings recorded yet.</p>
            <?php else : ?>
                <?php foreach ($client->appointments as $ap) : ?>
                    <div style="padding:10px;border:1px solid #f1f5f9;border-radius:8px;margin-bottom:8px;">
                        <div style="display:flex;justify-content:space-between;">
                            <strong><?= html_escape($ap->service_name ?: 'Beauty Appointment'); ?></strong>
                            <span class="pill"><?= html_escape(strtoupper($ap->status)); ?></span>
                        </div>
                        <div style="font-size:13px;color:#475569;margin-top:4px;">
                            <?= html_escape($ap->appt_date . ' ' . $ap->appt_time); ?> · <?= html_escape($ap->stylist_name ?: 'Stylist'); ?>
                        </div>
                        <?php if ((float) $ap->deposit_due > 0) : ?>
                            <div style="font-size:12px;margin-top:4px;">
                                Deposit: <strong><?= q4i_beauty_money($ap->deposit_due); ?></strong> (<?= html_escape(strtoupper($ap->deposit_status)); ?>)
                                <?php if ($ap->deposit_status !== 'paid' && !empty($ap->deposit_invoice_id) && !empty($ap->deposit_invoice_hash)) : ?>
                                    <br><a class="btn" href="<?= site_url('invoice/' . (int) $ap->deposit_invoice_id . '/' . $ap->deposit_invoice_hash); ?>">Pay Deposit Online Now</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if ($settings['enable_packages'] && !empty($client->packages)) : ?>
        <div class="card">
            <h4 style="margin:0 0 10px;">Bridal &amp; Spa Visit Packs</h4>
            <?php foreach ($client->packages as $cp) : ?>
                <div style="padding:10px;border:1px solid #f1f5f9;border-radius:8px;margin-bottom:8px;">
                    <div style="display:flex;justify-content:space-between;">
                        <strong><?= html_escape($cp->package_name); ?></strong>
                        <span class="pill"><?= (int) $cp->visits_remaining; ?> / <?= (int) $cp->visits_total; ?> Visits Left</span>
                    </div>
                    <div style="font-size:12px;color:#64748b;margin-top:4px;">Expires <?= html_escape($cp->expires_at); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
