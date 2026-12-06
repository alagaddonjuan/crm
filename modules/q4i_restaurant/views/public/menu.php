<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($company_name); ?> — Digital Menu</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f8fafc; color: #0f172a; padding-bottom: 90px; }
        .hero { background: linear-gradient(135deg, #0B3A75, #0878F8); color: #fff; padding: 20px 16px; }
        .hero h1 { margin: 0 0 4px; font-size: 22px; }
        .badge { display: inline-block; background: rgba(255,255,255,0.2); padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; margin-top: 6px; }
        .container { max-width: 780px; margin: 0 auto; padding: 14px; }
        .cats { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 8px; margin-bottom: 12px; }
        .cat-pill { border: 1px solid #cbd5e1; background: #fff; padding: 7px 14px; border-radius: 999px; font-size: 13px; white-space: nowrap; cursor: pointer; font-weight: 600; }
        .cat-pill.active { background: #0878F8; color: #fff; border-color: #0878F8; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .card img { width: 78px; height: 78px; border-radius: 10px; object-fit: cover; flex-shrink: 0; }
        .title { font-weight: 700; font-size: 15px; margin-bottom: 4px; }
        .desc { font-size: 12px; color: #64748b; margin-bottom: 6px; line-height: 1.4; }
        .price { font-weight: 800; color: #0878F8; font-size: 15px; }
        .btn-add { background: #0878F8; color: #fff; border: none; padding: 8px 14px; border-radius: 8px; font-weight: 600; cursor: pointer; font-size: 13px; flex-shrink: 0; }
        .floating-cart { position: fixed; left: 0; right: 0; bottom: 0; background: #0B3A75; color: #fff; padding: 14px 18px; display: none; justify-content: space-between; align-items: center; max-width: 780px; margin: 0 auto; border-radius: 16px 16px 0 0; box-shadow: 0 -6px 24px rgba(15,23,42,0.18); }
        .modal-bg { position: fixed; inset: 0; background: rgba(15,23,42,0.55); display: none; align-items: flex-end; justify-content: center; z-index: 99; }
        .modal-sheet { background: #fff; width: 100%; max-width: 600px; border-radius: 18px 18px 0 0; padding: 20px; max-height: 88vh; overflow-y: auto; }
        input, textarea, select { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 10px; font-size: 14px; }
        .btn-submit { width: 100%; background: #10b981; color: #fff; border: none; padding: 13px; border-radius: 10px; font-weight: 700; font-size: 15px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="hero">
        <div class="container" style="padding:0;">
            <h1><?= html_escape($company_name); ?></h1>
            <div style="font-size:13px;opacity:0.9;">
                <?php if ($table) : ?>
                    You are viewing the menu for <strong><?= html_escape($table->name); ?></strong>
                <?php else : ?>
                    Freshly Prepared Menu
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

    <div class="container">
        <div class="cats">
            <button type="button" class="cat-pill active" onclick="q4iPubCat('all', this)">All</button>
            <?php foreach ($categories as $cat) : ?>
                <button type="button" class="cat-pill" onclick="q4iPubCat('<?= (int) $cat->id; ?>', this)">
                    <?= html_escape($cat->name); ?>
                </button>
            <?php endforeach; ?>
        </div>

        <div id="q4i-pub-items">
            <?php foreach ($items as $item) : ?>
                <div class="card q4i-pub-card" data-cat="<?= (int) $item->category_id; ?>">
                    <?php if (!empty($item->image_url)) : ?>
                        <img src="<?= html_escape($item->image_url); ?>" alt="">
                    <?php endif; ?>
                    <div style="flex:1;">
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
        <div><strong id="q4iBarCount">0 items</strong> &middot; <span id="q4iBarTotal">₦0.00</span></div>
        <div style="background:#10b981;padding:8px 14px;border-radius:8px;font-weight:700;font-size:13px;">
            <?= $settings['qr_mode'] === 'pay_before_kitchen' ? 'Review & Pay' : 'Review Order'; ?>
        </div>
    </div>

    <div class="modal-bg" id="q4iPubModal">
        <div class="modal-sheet">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <h3 style="margin:0;">Your Table Order</h3>
                <button type="button" onclick="document.getElementById('q4iPubModal').style.display='none'" style="border:none;background:#f1f5f9;padding:6px 12px;border-radius:6px;cursor:pointer;">Close</button>
            </div>
            <div id="q4iPubCartRows" style="margin-bottom:14px;"></div>
            <label style="font-size:13px;font-weight:600;">Your Name</label>
            <input type="text" id="q4iPubName" placeholder="<?= $table ? 'e.g. Tunde (' . html_escape($table->name) . ')' : 'Your Name'; ?>">
            <label style="font-size:13px;font-weight:600;">WhatsApp / Phone Number (for ready alerts)</label>
            <input type="text" id="q4iPubPhone" placeholder="080...">
            <label style="font-size:13px;font-weight:600;">Kitchen Note (Optional)</label>
            <textarea id="q4iPubNotes" rows="2" placeholder="Allergies, spice level, etc."></textarea>
            <div id="q4iPubSummary" style="font-weight:700;margin-bottom:12px;"></div>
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
            html += '<div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #e2e8f0;">' +
                '<div><strong>' + c.name + '</strong><br><small>₦' + c.price.toLocaleString() + '</small></div>' +
                '<div><button type="button" onclick="q4iPubQty(' + idx + ',-1)">-</button> <strong>' + c.qty + '</strong> <button type="button" onclick="q4iPubQty(' + idx + ',1)">+</button></div></div>';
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
