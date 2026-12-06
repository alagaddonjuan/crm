<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo html_escape($title); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col justify-between p-4 sm:p-6">

    <div class="max-w-md w-full mx-auto space-y-6 pt-4">

        <!-- Top Profile Card -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-2xl backdrop-blur text-center space-y-4">
            
            <!-- Staff Avatar / Profile Photo -->
            <div class="relative inline-block">
                <?php 
                    $profile_image_url = staff_profile_image_url($staff->staffid, 'full');
                    if (empty($profile_image_url) || strpos($profile_image_url, 'null') !== false) {
                        $profile_image_url = 'https://ui-avatars.com/api/?name=' . urlencode($staff->firstname . ' ' . $staff->lastname) . '&size=200&background=4f46e5&color=fff';
                    }
                ?>
                <img src="<?php echo $profile_image_url; ?>" alt="Staff Photo" class="w-28 h-28 rounded-full object-cover border-4 border-indigo-500 shadow-xl mx-auto">
                <div class="absolute bottom-1 right-2 w-6 h-6 rounded-full bg-emerald-500 border-2 border-slate-950 flex items-center justify-center text-[10px] text-white">
                    <i class="fa-solid fa-check"></i>
                </div>
            </div>

            <!-- Name & Title -->
            <div>
                <h1 class="font-extrabold text-2xl text-white tracking-tight"><?php echo html_escape($staff->firstname . ' ' . $staff->lastname); ?></h1>
                <p class="text-xs font-semibold text-indigo-400 uppercase tracking-wider mt-0.5">
                    <?php echo !empty(get_option('companyname')) ? html_escape(get_option('companyname')) : 'Team Member'; ?>
                </p>
                <?php if (!empty($staff->email)) { ?>
                    <p class="text-xs text-slate-400 mt-1"><?php echo html_escape($staff->email); ?></p>
                <?php } ?>
            </div>

            <!-- Primary 1-Tap Action: Add to Phone Contacts -->
            <a href="<?php echo site_url('perfex_dynamic_qr/qr/vcard/' . $qr->slug); ?>" class="w-full bg-gradient-to-r from-indigo-500 to-cyan-500 hover:from-indigo-600 hover:to-cyan-600 text-white font-bold py-3.5 px-6 rounded-2xl text-sm flex items-center justify-center gap-2 shadow-lg shadow-indigo-500/30 transition transform active:scale-95">
                <i class="fa-solid fa-address-book text-base"></i>
                <span>Save to Phone Contacts</span>
            </a>

            <!-- Quick Action Circles -->
            <div class="grid grid-cols-3 gap-3 pt-2 text-center">
                <?php if (!empty($staff->phonenumber)) { ?>
                <a href="tel:<?php echo preg_replace('/[^0-9+]/', '', $staff->phonenumber); ?>" class="flex flex-col items-center gap-1.5 p-3 rounded-2xl bg-slate-950/80 border border-slate-800 hover:border-indigo-500 transition">
                    <div class="w-10 h-10 rounded-full bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-base">
                        <i class="fa-solid fa-phone"></i>
                    </div>
                    <span class="text-xs text-slate-300 font-medium">Call</span>
                </a>

                <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $staff->phonenumber); ?>" target="_blank" class="flex flex-col items-center gap-1.5 p-3 rounded-2xl bg-slate-950/80 border border-slate-800 hover:border-emerald-500 transition">
                    <div class="w-10 h-10 rounded-full bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-base">
                        <i class="fa-brands fa-whatsapp"></i>
                    </div>
                    <span class="text-xs text-slate-300 font-medium">WhatsApp</span>
                </a>
                <?php } ?>

                <?php if (!empty($staff->email)) { ?>
                <a href="mailto:<?php echo html_escape($staff->email); ?>" class="flex flex-col items-center gap-1.5 p-3 rounded-2xl bg-slate-950/80 border border-slate-800 hover:border-cyan-500 transition">
                    <div class="w-10 h-10 rounded-full bg-cyan-500/10 text-cyan-400 flex items-center justify-center text-base">
                        <i class="fa-solid fa-envelope"></i>
                    </div>
                    <span class="text-xs text-slate-300 font-medium">Email</span>
                </a>
                <?php } ?>
            </div>
        </div>

        <!-- Two-Way Contact Exchange Section (Pushes directly into Perfex Leads) -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl backdrop-blur space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-indigo-500/20 text-indigo-400 flex items-center justify-center text-sm font-bold">
                    <i class="fa-solid fa-handshake"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-white">Connect with <?php echo html_escape($staff->firstname); ?></h2>
                    <p class="text-[11px] text-slate-400">Share your details to be added to our contacts list</p>
                </div>
            </div>

            <!-- Dynamic Alert Response -->
            <div id="exchange-alert" class="hidden p-3.5 rounded-xl text-xs font-medium border"></div>

            <form id="exchange-form" class="space-y-3">
                <input type="hidden" name="staff_id" value="<?php echo (int) $staff->staffid; ?>">
                <input type="hidden" name="slug" value="<?php echo html_escape($qr->slug); ?>">
                <?php if (function_exists('get_csrf_token_name')) { ?>
                    <input type="hidden" name="<?php echo get_csrf_token_name(); ?>" value="<?php echo get_csrf_hash(); ?>">
                <?php } ?>

                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Your Full Name <span class="text-rose-400">*</span></label>
                    <input type="text" name="name" required placeholder="Jane Doe" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 transition">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Phone Number <span class="text-rose-400">*</span></label>
                        <input type="tel" name="phone" required placeholder="+1 234 567 890" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Email</label>
                        <input type="email" name="email" placeholder="jane@example.com" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Company / Organization</label>
                    <input type="text" name="company" placeholder="Acme Corp (Optional)" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 transition">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Quick Note</label>
                    <textarea name="notes" rows="2" placeholder="Nice meeting you at the conference..." class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 transition"></textarea>
                </div>

                <button type="submit" id="submit-btn" class="w-full bg-slate-800 hover:bg-slate-700 text-white font-semibold py-3 px-4 rounded-xl text-xs transition flex items-center justify-center gap-2 border border-slate-700">
                    <span>Send My Contact Info</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </button>
            </form>
        </div>

    </div>

    <!-- Footer -->
    <footer class="text-center text-[11px] text-slate-600 py-4">
        &copy; <?php echo date('Y'); ?> <?php echo html_escape(get_option('companyname')); ?>. Powered by Perfex CRM.
    </footer>

    <script>
    document.getElementById('exchange-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const btn = document.getElementById('submit-btn');
        const alertBox = document.getElementById('exchange-alert');
        const formData = new FormData(this);

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Sending...';

        fetch('<?php echo site_url('perfex_dynamic_qr/qr/exchange_contact'); ?>', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(data => {
            alertBox.classList.remove('hidden', 'bg-rose-500/10', 'border-rose-500/30', 'text-rose-400', 'bg-emerald-500/10', 'border-emerald-500/30', 'text-emerald-400');
            if (data.success) {
                alertBox.classList.add('bg-emerald-500/10', 'border-emerald-500/30', 'text-emerald-400');
                alertBox.innerHTML = '<i class="fa-solid fa-circle-check mr-1.5"></i> ' + data.message;
                document.getElementById('exchange-form').reset();
            } else {
                alertBox.classList.add('bg-rose-500/10', 'border-rose-500/30', 'text-rose-400');
                alertBox.innerHTML = '<i class="fa-solid fa-circle-xmark mr-1.5"></i> ' + data.message;
            }
        })
        .catch(err => {
            alertBox.classList.remove('hidden');
            alertBox.classList.add('bg-rose-500/10', 'border-rose-500/30', 'text-rose-400');
            alertBox.innerHTML = '<i class="fa-solid fa-circle-xmark mr-1.5"></i> Failed to submit. Please try again.';
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = '<span>Send My Contact Info</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>';
        });
    });
    </script>
</body>
</html>
