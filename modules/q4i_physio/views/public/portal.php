<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($patient->full_name); ?> — Rehab &amp; HEP Portal</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; padding-bottom: 40px; }
        .top { background: linear-gradient(135deg, #065f46, #10B981); color: #fff; padding: 22px 16px; text-align: center; }
        .wrap { max-width: 640px; margin: 16px auto; padding: 0 12px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; margin-bottom: 14px; box-shadow: 0 4px 12px rgba(15,23,42,0.04); }
        .pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #dcfce7; color: #166534; }
        input, textarea { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 10px; font-size: 14px; }
        .btn { width: 100%; padding: 12px; border: none; border-radius: 10px; background: #065f46; color: #fff; font-weight: 700; cursor: pointer; font-size: 14px; }
    </style>
</head>
<body>
    <div class="top">
        <div style="font-size:12px;opacity:0.9;"><?= html_escape($company_name); ?> · Patient Portal</div>
        <h2 style="margin:4px 0;"><?= html_escape($patient->full_name); ?></h2>
        <div style="font-size:13px;opacity:0.9;"><?= html_escape($patient->patient_code); ?></div>
    </div>

    <div class="wrap">
        <?php if (!empty($_GET['booked'])) : ?>
            <div class="card" style="background:#dcfce7;border-color:#86efac;color:#166534;">
                <strong>Appointment Confirmed!</strong> Save or bookmark this page to track your session credits, ROM progress, and daily Home Exercise Program.
            </div>
        <?php endif; ?>
        <?php if (!empty($_GET['logged'])) : ?>
            <div class="card" style="background:#dbeafe;border-color:#93c5fd;color:#1e40af;">
                <strong>Home Exercise Check-In Saved!</strong> Your physiotherapist will review your pain score before your next session.
            </div>
        <?php endif; ?>

        <div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;">
            <div>
                <div class="pill">QR Rehab Pass</div>
                <h3 style="margin:8px 0 4px;"><?= $patient->active_case ? html_escape($patient->active_case->title) : 'Active Physiotherapy Care'; ?></h3>
                <?php if (!empty($patient->appointments)) : ?>
                    <?php $nextAppt = $patient->appointments[0]; ?>
                    <div style="font-size:13px;color:#475569;">
                        Next Visit: <strong><?= html_escape($nextAppt->appt_date . ' ' . $nextAppt->appt_time); ?></strong> (<?= html_escape($nextAppt->therapist_name ?: 'Therapist'); ?>)
                    </div>
                <?php endif; ?>
            </div>
            <div><?= q4i_physio_render_qr_svg(site_url('physio/portal/' . $patient->portal_token), 3); ?></div>
        </div>

        <?php if ($settings['enable_packages'] && !empty($patient->packages)) : ?>
        <div class="card">
            <h4 style="margin:0 0 10px;">Your Prepaid Session Packages</h4>
            <?php foreach ($patient->packages as $pk) : ?>
                <div style="padding:10px;border:1px solid #e2e8f0;border-radius:8px;margin-bottom:8px;">
                    <div style="display:flex;justify-content:space-between;">
                        <strong><?= html_escape($pk->package_name); ?></strong>
                        <span class="pill"><?= (int) $pk->sessions_remaining; ?> / <?= (int) $pk->sessions_total; ?> Remaining</span>
                    </div>
                    <div style="font-size:12px;color:#64748b;margin-top:4px;">Code: <?= html_escape($pk->enrollment_code); ?> · Expires: <?= html_escape($pk->expires_at); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($patient->active_case) : ?>
        <div class="card">
            <h4 style="margin:0 0 8px;">Pain Score &amp; Mobility (ROM) Recovery Curve</h4>
            <?= q4i_physio_render_progress_svg($patient->sessions, (int) $patient->active_case->target_rom_deg); ?>
        </div>
        <?php endif; ?>

        <?php if ($settings['enable_hep'] && $patient->active_case) : ?>
        <div class="card">
            <h4 style="margin:0 0 10px;">Today's Home Exercise Program (HEP)</h4>
            <?php if (empty($patient->hep_exercises)) : ?>
                <p style="font-size:13px;color:#64748b;">Your therapist will prescribe customized exercises after your session.</p>
            <?php else : ?>
                <?php foreach ($patient->hep_exercises as $he) : ?>
                    <div style="padding:10px;border-left:4px solid #10B981;background:#f8fafc;border-radius:6px;margin-bottom:10px;">
                        <strong><?= html_escape($he->exercise_name); ?></strong>
                        <div style="font-size:13px;color:#065f46;font-weight:600;margin:2px 0;">
                            <?= (int) $he->sets; ?> sets × <?= (int) $he->reps; ?> reps · Hold <?= (int) $he->hold_seconds; ?>s · <?= html_escape($he->frequency_text); ?>
                        </div>
                        <div style="font-size:13px;color:#475569;"><?= html_escape($he->instructions); ?></div>
                        <?php if (!empty($he->therapist_cue)) : ?>
                            <div style="font-size:12px;color:#0369a1;margin-top:4px;">Therapist Tip: <?= html_escape($he->therapist_cue); ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <hr style="border:none;border-top:1px solid #e2e8f0;margin:14px 0;">
                <h4 style="margin:0 0 8px;">Log Today's Home Check-In</h4>
                <?= form_open(site_url('physio/log_home')); ?>
                    <input type="hidden" name="portal_token" value="<?= html_escape($patient->portal_token); ?>">
                    <label style="font-size:13px;font-weight:600;">Exercises Completed Today</label>
                    <input type="number" name="exercises_completed" min="0" value="<?= count($patient->hep_exercises); ?>" required>
                    <label style="font-size:13px;font-weight:600;">Today's Pain Level (0 = Pain-Free, 10 = Severe)</label>
                    <input type="number" name="home_pain_vas" min="0" max="10" value="3" required>
                    <label style="font-size:13px;font-weight:600;">Feedback for Your Physiotherapist (Optional)</label>
                    <textarea name="patient_feedback" rows="2" placeholder="e.g., Knee stiffness easing after warm-up..."></textarea>
                    <button type="submit" class="btn">Submit Daily Progress Log</button>
                <?= form_close(); ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
