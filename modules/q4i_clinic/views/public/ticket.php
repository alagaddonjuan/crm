<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Ticket #<?= html_escape($appt->appt_code); ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; padding: 24px 14px; }
        .ticket { max-width: 420px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 24px 18px; text-align: center; box-shadow: 0 10px 26px rgba(15,23,42,0.08); }
        .qnum { display: inline-block; background: #eff6ff; color: #0878F8; padding: 6px 16px; border-radius: 999px; font-weight: 800; font-size: 16px; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="ticket">
        <div style="font-size:12px;font-weight:700;color:#1e3a8a;text-transform:uppercase;"><?= html_escape($company_name); ?></div>
        <h2 style="margin:6px 0 4px;">Ticket #<?= html_escape($appt->appt_code); ?></h2>
        <div class="qnum">Queue Number #<?= (int) $appt->queue_number; ?></div>

        <div style="margin:12px 0;">
            <?= q4i_clinic_render_qr_svg(site_url('clinic/ticket/' . $appt->appt_code), 4); ?>
        </div>

        <div style="font-size:14px;line-height:1.6;">
            Patient: <strong><?= html_escape($appt->patient_name); ?></strong> (<?= html_escape($appt->mrn); ?>)<br>
            Practitioner: <strong><?= html_escape($appt->doctor_name); ?></strong><br>
            Schedule: <strong><?= html_escape($appt->appt_date . ' ' . $appt->appt_time); ?></strong><br>
            Location: <strong><?= html_escape($appt->room_label); ?></strong><br>
            Status: <strong><?= strtoupper(str_replace('_', ' ', $appt->queue_status)); ?></strong>
        </div>
    </div>
</body>
</html>
