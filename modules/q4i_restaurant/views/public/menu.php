<?php
function _q4i_menu_icon($name, $size = 13) {
    $s = (int) $size;
    $p = [
        'chef_hat' => '<path d="M6 13.87A4 4 0 0 1 7.41 6a5.11 5.11 0 0 1 1.05-1.54 5 5 0 0 1 7.08 0A5.11 5.11 0 0 1 16.59 6 4 4 0 0 1 18 13.87V21H6Z"/><line x1="6" y1="17" x2="18" y2="17"/>',
        'flame'    => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
        'cocktail' => '<path d="M8 22h8"/><path d="M12 11v11"/><path d="m19 3-7 8-7-8Z"/>',
        'cloche'   => '<path d="M2 17h20"/><path d="M4 17a8 8 0 0 1 16 0"/><circle cx="12" cy="7" r="1.5"/>',
    ];
    $d = $p[$name] ?? $p['cloche'];
    return '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink:0;">' . $d . '</svg>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($company_name); ?> — Digital Menu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@600;700&family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --obsidian: #070B14;
            --navy: #0F1B33;
            --gold: #D4AF37;
            --gold-light: #F3D37A;
            --emerald: #10B981;
            --emerald-dark: #059669;
            --bg: #F4F6FA;
            --card: #FFFFFF;
            --ink: #0B1221;
            --muted: #64748B;
            --border: rgba(15, 23, 42, 0.08);
        }
        * { box-sizing: border-box; }
        body {
            font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            margin: 0; background: var(--bg); color: var(--ink); padding-bottom: 108px;
            -webkit-font-smoothing: antialiased;
        }
        .hero {
            background:
                radial-gradient(ellipse at 85% 0%, rgba(212, 175, 55, 0.24), transparent 52%),
                linear-gradient(145deg, var(--obsidian), var(--navy));
            color: #fff; padding: 28px 18px 26px;
            border-bottom: 2px solid var(--gold);
            box-shadow: 0 12px 30px rgba(7, 11, 20, 0.25);
        }
        .hero-inner { max-width: 820px; margin: 0 auto; display: flex; align-items: center; gap: 14px; }
        .hero-crest {
            width: 56px; height: 56px; border-radius: 15px; flex-shrink: 0;
            background: rgba(255,255,255,0.06); border: 1.5px solid var(--gold);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            font-family: "Playfair Display", Georgia, serif; font-size: 16px; font-weight: 700; color: var(--gold-light);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.14);
        }
        .station-chip {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700;
            letter-spacing: 0.35px; text-transform: uppercase; margin-bottom: 5px;
            background: #F1F5F9; color: #334155; border: 1px solid #E2E8F0;
        }
        .station-chip.st-grill { background: #FFF7ED; color: #C2410C; border-color: #FED7AA; }
        .station-chip.st-bar { background: #FAF5FF; color: #7E22CE; border-color: #E9D5FF; }
        .station-chip.st-kitchen { background: #EFF6FF; color: #1D4ED8; border-color: #BFDBFE; }
        .hero h1 { font-family: "Playfair Display", Georgia, serif; margin: 0 0 3px; font-size: 25px; letter-spacing: 0.2px; }
        .hero-sub { font-size: 13px; color: rgba(226, 232, 240, 0.82); }
        .badge {
            display: inline-block; background: rgba(212, 175, 55, 0.18);
            border: 1px solid rgba(212, 175, 55, 0.45); color: var(--gold-light);
            padding: 4px 12px; border-radius: 999px; font-size: 11px; font-weight: 700;
            margin-top: 8px; letter-spacing: 0.25px;
        }
        .container { max-width: 820px; margin: 0 auto; padding: 18px 16px; }
        .cats { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 10px; margin-bottom: 12px; }
        .cat-pill {
            border: 1px solid rgba(15, 23, 42, 0.12); background: #fff; color: #334155;
            padding: 8px 16px; border-radius: 999px; font-size: 12.5px; white-space: nowrap;
            cursor: pointer; font-weight: 700; font-family: inherit; transition: all 0.15s ease;
        }
        .cat-pill.active {
            background: linear-gradient(135deg, var(--obsidian), var(--navy));
            color: var(--gold-light); border-color: var(--gold);
            box-shadow: 0 6px 16px -6px rgba(7, 11, 20, 0.35);
        }
        .card {
            background: var(--card); border: 1px solid var(--border); border-radius: 16px;
            padding: 15px 16px; margin-bottom: 12px;
            display: flex; justify-content: space-between; align-items: center; gap: 14px;
            box-shadow: 0 10px 26px -14px rgba(10, 20, 45, 0.12);
            transition: transform 0.15s ease, border-color 0.15s ease;
        }
        .card:hover { transform: translateY(-1px); border-color: rgba(212, 175, 55, 0.45); }
        .card img { width: 84px; height: 84px; border-radius: 12px; object-fit: cover; flex-shrink: 0; border: 1px solid var(--border); }
        .title { font-weight: 800; font-size: 15px; margin-bottom: 4px; color: var(--ink); }
        .desc { font-size: 12.5px; color: var(--muted); margin-bottom: 7px; line-height: 1.45; }
        .price { font-family: "JetBrains Mono", monospace; font-weight: 700; color: var(--navy); font-size: 15px; }
        .btn-add {
            background: linear-gradient(135deg, #E5C158, #C99E26); color: #070B14;
            border: 1px solid #B88F1D; padding: 9px 15px; border-radius: 10px;
            font-weight: 800; cursor: pointer; font-size: 12.5px; flex-shrink: 0; font-family: inherit;
            box-shadow: 0 6px 14px -6px rgba(184, 143, 29, 0.5);
        }
        .empty-state {
            background: #fff; border: 1px dashed rgba(15,23,42,0.18); border-radius: 16px;
            padding: 36px 20px; text-align: center; color: var(--muted);
        }
        .floating-cart {
            position: fixed; left: 12px; right: 12px; bottom: 14px;
            background: linear-gradient(135deg, var(--obsidian), var(--navy));
            border: 1.5px solid var(--gold); color: #fff;
            padding: 13px 18px; display: none; justify-content: space-between; align-items: center;
            max-width: 796px; margin: 0 auto; border-radius: 16px;
            box-shadow: 0 18px 40px rgba(7, 11, 20, 0.42); cursor: pointer; z-index: 50;
        }
        .modal-bg { position: fixed; inset: 0; background: rgba(7, 11, 20, 0.68); backdrop-filter: blur(6px); display: none; align-items: flex-end; justify-content: center; z-index: 99; }
        .modal-sheet {
            background: #fff; width: 100%; max-width: 620px; border-radius: 22px 22px 0 0;
            padding: 22px 20px 26px; max-height: 88vh; overflow-y: auto;
            border-top: 3px solid var(--gold);
        }
        input, textarea, select {
            width: 100%; padding: 11px 12px; border: 1px solid #CBD5E1; border-radius: 10px;
            margin-bottom: 11px; font-size: 14px; font-family: inherit;
        }
        input:focus, textarea:focus { outline: none; border-color: var(--gold); box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.2); }
        .btn-submit {
            width: 100%; background: linear-gradient(135deg, var(--emerald), var(--emerald-dark));
            color: #fff; border: none; padding: 14px; border-radius: 12px;
            font-weight: 800; font-size: 14.5px; cursor: pointer; font-family: inherit;
        }
        .qty-btn {
            border: 1px solid #CBD5E1; background: #F8FAFC; color: var(--ink);
            width: 28px; height: 28px; border-radius: 7px; font-weight: 800; cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="hero">
        <div class="hero-inner">
            <div class="hero-crest">
                <?= _q4i_menu_icon('chef_hat', 20); ?>
                <span style="line-height:1;margin-top:2px;"><?= html_escape(strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $company_name), 0, 3)) ?: 'Q4I'); ?></span>
            </div>
            <div>
                <h1><?= html_escape($company_name); ?></h1>
                <div class="hero-sub">
                    <?php if ($table) : ?>
                        Serving <strong><?= html_escape($table->name); ?></strong>
                    <?php else : ?>
                        Curated Dining &amp; Lounge Menu
                    <?php endif; ?>
                </div>
                <div class="badge">
                    <?php if ($settings['qr_mode'] === 'view_only') : ?>
                        View-Only Menu — Ask Waiter to Place Order
                    <?php elseif ($settings['qr_mode'] === 'pay_before_kitchen') : ?>
                        Order &amp; Pay Online — Kitchen Fires Automatically
                    <?php else : ?>
                        Tap Items to Order Directly to Your Table
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="cats">
            <button type="button" class="cat-pill active" onclick="q4iPubCat('all', this)">All Dishes</button>
            <?php foreach ($categories as $cat) : ?>
                <button type="button" class="cat-pill" onclick="q4iPubCat('<?= (int) $cat->id; ?>', this)">
                    <?= html_escape($cat->name); ?>
                </button>
            <?php endforeach; ?>
        </div>

        <div id="q4i-pub-items">
            <?php if (empty($items)) : ?>
                <div class="empty-state">
                    <strong style="color:#0F1B33;">Menu items are being prepared</strong>
                    <div style="font-size:13px;margin-top:4px;">Please ask your host or check back in a moment.</div>
                </div>
            <?php endif; ?>
            <?php foreach ($items as $item) : ?>
                <div class="card q4i-pub-card" data-cat="<?= (int) $item->category_id; ?>">
                    <?php if (!empty($item->image_url)) : ?>
                        <img src="<?= html_escape($item->image_url); ?>" alt="">
                    <?php endif; ?>
                    <div style="flex:1;min-width:0;">
                        <?php
                        $stKey  = strtolower(trim((string) ($item->station ?? 'kitchen')));
                        $stIcon = $stKey === 'grill' ? 'flame' : ($stKey === 'bar' ? 'cocktail' : ($stKey === 'kitchen' ? 'chef_hat' : 'cloche'));
                        $stCls  = in_array($stKey, ['grill', 'bar', 'kitchen'], true) ? 'st-' . $stKey : '';
                        ?>
                        <span class="station-chip <?= $stCls; ?>">
                            <?= _q4i_menu_icon($stIcon, 12); ?>
                            <?= html_escape(strtoupper($stKey === 'grill' ? 'Grill & Suya' : ($stKey === 'bar' ? 'VIP Bar' : ($stKey === 'kitchen' ? 'Main Kitchen' : $stKey)))); ?>
                        </span>
                        <div class="title"><?= html_escape($item->name); ?></div>
                        <?php if ($item->description) : ?>
                            <div class="desc"><?= html_escape($item->description); ?></div>
                        <?php endif; ?>
                        <div class="price"><?= q4i_restaurant_money($item->price); ?></div>
                    </div>
                    <?php if ($settings['qr_mode'] !== 'view_only') : ?>
                        <button type="button" class="btn-add" onclick="q4iPubAdd(<?= (int) $item->id; ?>)">+ Add</button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($settings['qr_mode'] !== 'view_only') : ?>
    <div class="floating-cart" id="q4iPubBar" onclick="q4iOpenCheckout()">
        <div><strong id="q4iBarCount">0 items</strong> &middot; <span id="q4iBarTotal" style="font-family:'JetBrains Mono',monospace;color:#F3D37A;">₦0.00</span></div>
        <div style="background:linear-gradient(135deg,#E5C158,#C99E26);color:#070B14;padding:8px 15px;border-radius:10px;font-weight:800;font-size:12.5px;">
            <?= $settings['qr_mode'] === 'pay_before_kitchen' ? 'Review & Pay →' : 'Review Order →'; ?>
        </div>
    </div>

    <div class="modal-bg" id="q4iPubModal">
        <div class="modal-sheet">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
                <h3 style="margin:0;font-family:'Playfair Display',Georgia,serif;font-size:21px;color:#0F1B33;">Your Table Order</h3>
                <button type="button" onclick="document.getElementById('q4iPubModal').style.display='none'" style="border:1px solid #CBD5E1;background:#F8FAFC;padding:6px 12px;border-radius:8px;cursor:pointer;font-weight:700;">Close</button>
            </div>
            <div id="q4iPubCartRows" style="margin-bottom:14px;"></div>
            <label style="font-size:12px;font-weight:700;text-transform:uppercase;color:#64748B;display:block;margin-bottom:4px;">Your Name</label>
            <input type="text" id="q4iPubName" placeholder="<?= $table ? 'e.g. Tunde (' . html_escape($table->name) . ')' : 'Your Name'; ?>">
            <label style="font-size:12px;font-weight:700;text-transform:uppercase;color:#64748B;display:block;margin-bottom:4px;">WhatsApp / Phone Number (ready alerts)</label>
            <input type="text" id="q4iPubPhone" placeholder="080...">
            <label style="font-size:12px;font-weight:700;text-transform:uppercase;color:#64748B;display:block;margin-bottom:4px;">Kitchen Note (Optional)</label>
            <textarea id="q4iPubNotes" rows="2" placeholder="Allergies, spice level, etc."></textarea>
            <div id="q4iPubSummary" style="font-weight:800;margin-bottom:14px;font-family:'JetBrains Mono',monospace;font-size:13px;color:#0F1B33;"></div>
            <button type="button" class="btn-submit" id="q4iPubSubmitBtn" onclick="q4iPubSubmit()">
                <?= $settings['qr_mode'] === 'pay_before_kitchen' ? 'Proceed to Online Payment' : 'Send Order to Kitchen'; ?>
            </button>
        </div>
    </div>

    <script>
    const Q4I_PUB_ITEMS = <?= json_encode($items); ?>;
    const Q4I_PUB_TABLE_TOKEN = <?= json_encode($table ? $table->qr_token : ''); ?>;
    const Q4I_CSRF_NAME = <?= json_encode($this->security->get_csrf_token_name()); ?>;
    const Q4I_CSRF_HASH = <?= json_encode($this->security->get_csrf_hash()); ?>;
    const Q4I_SUBMIT_URL = <?= json_encode(site_url('dine/submit_order')); ?>;
    let pubCart = [];

    function q4iPubCat(cat, btn) {
        document.querySelectorAll('.cat-pill').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        document.querySelectorAll('.q4i-pub-card').forEach(c => {
            c.style.display = (cat === 'all' || c.dataset.cat === String(cat)) ? 'flex' : 'none';
        });
    }

    function q4iPubAdd(itemId) {
        const it = Q4I_PUB_ITEMS.find(x => Number(x.id) === Number(itemId));
        if (!it) return;
        const found = pubCart.find(c => c.menu_item_id === Number(itemId));
        if (found) found.qty += 1;
        else pubCart.push({ menu_item_id: Number(it.id), name: it.name, price: Number(it.price), qty: 1 });
        q4iPubRenderBar();
    }

    function q4iPubRenderBar() {
        let count = 0, total = 0;
        pubCart.forEach(c => { count += c.qty; total += c.qty * c.price; });
        const bar = document.getElementById('q4iPubBar');
        bar.style.display = count > 0 ? 'flex' : 'none';
        document.getElementById('q4iBarCount').textContent = count + (count === 1 ? ' item' : ' items');
        document.getElementById('q4iBarTotal').textContent = '₦' + total.toLocaleString(undefined, { minimumFractionDigits: 2 });
    }

    function q4iOpenCheckout() {
        let html = '', sub = 0;
        pubCart.forEach((c, idx) => {
            sub += c.qty * c.price;
            html += '<div style="display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid #e2e8f0;">' +
                '<div><strong>' + c.name + '</strong><br><small style="font-family:\'JetBrains Mono\',monospace;color:#64748b;">₦' + c.price.toLocaleString() + '</small></div>' +
                '<div style="display:flex;align-items:center;gap:6px;"><button type="button" class="qty-btn" onclick="q4iPubQty(' + idx + ',-1)">−</button> <strong>' + c.qty + '</strong> <button type="button" class="qty-btn" onclick="q4iPubQty(' + idx + ',1)">+</button></div></div>';
        });
        document.getElementById('q4iPubCartRows').innerHTML = html;
        document.getElementById('q4iPubSummary').textContent = 'Items Subtotal: ₦' + sub.toLocaleString(undefined, { minimumFractionDigits: 2 }) + ' (plus applicable tax/service charge)';
        document.getElementById('q4iPubModal').style.display = 'flex';
    }

    function q4iPubQty(idx, delta) {
        pubCart[idx].qty += delta;
        if (pubCart[idx].qty <= 0) pubCart.splice(idx, 1);
        q4iPubRenderBar();
        if (pubCart.length === 0) document.getElementById('q4iPubModal').style.display = 'none';
        else q4iOpenCheckout();
    }

    function q4iPubSubmit() {
        if (!pubCart.length) return;
        const btn = document.getElementById('q4iPubSubmitBtn');
        btn.disabled = true;
        btn.textContent = 'Submitting...';

        const fd = new FormData();
        fd.append('ajax', '1');
        fd.append(Q4I_CSRF_NAME, Q4I_CSRF_HASH);
        fd.append('table_token', Q4I_PUB_TABLE_TOKEN);
        fd.append('customer_name', document.getElementById('q4iPubName').value);
        fd.append('customer_phone', document.getElementById('q4iPubPhone').value);
        fd.append('notes', document.getElementById('q4iPubNotes').value);
        fd.append('items', JSON.stringify(pubCart));

        fetch(Q4I_SUBMIT_URL, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (res.ok && res.redirect_url) {
                    window.location.href = res.redirect_url;
                } else {
                    alert(res.message || 'Could not submit order.');
                    btn.disabled = false;
                    btn.textContent = 'Try Again';
                }
            })
            .catch(() => {
                alert('Network error submitting order.');
                btn.disabled = false;
                btn.textContent = 'Try Again';
            });
    }
    </script>
    <?php else : ?>
    <script>
    function q4iPubCat(cat, btn) {
        document.querySelectorAll('.cat-pill').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        document.querySelectorAll('.q4i-pub-card').forEach(c => {
            c.style.display = (cat === 'all' || c.dataset.cat === String(cat)) ? 'flex' : 'none';
        });
    }
    </script>
    <?php endif; ?>
</body>
</html>
