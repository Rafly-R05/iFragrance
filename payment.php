<?php
require_once __DIR__ . '/includes/payment_submission.php';
$u = require_login();
$title = 'Pembayaran';
$nav = 'cart';

$o = get_order((int)get('id'), $u['user_id']);
if (!$o) { flash('error', 'Pesanan tidak ditemukan.'); redirect('orders.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $result = submit_demo_payment($o['order_id'], (int)$u['user_id'], [
            'method' => post('method'),
            'payer_name' => post('payer_name'),
            'payer_provider' => post('payer_provider'),
            'payer_provider_other' => post('payer_provider_other'),
            'amount' => post('amount'),
            'transaction_reference' => post('transaction_reference'),
            'transaction_at' => post('transaction_at'),
        ], $_FILES['proof'] ?? []);
        flash('ok', 'Konfirmasi pembayaran berhasil dicatat.');
        if ($result['notification_warning']) flash('info', 'Status pembayaran tersimpan, tetapi proses notifikasi invoice perlu diperiksa admin.');
        redirect('success.php?id=' . $o['order_id']);
    } catch (DomainException $e) {
        flash('error', $e->getMessage());
        redirect('payment.php?id=' . $o['order_id'] . '&method=' . urlencode(post('method')));
    } catch (Throwable $e) {
        flash('error', 'Bukti atau data pembayaran belum dapat diproses. Periksa isian lalu coba lagi.');
        redirect('payment.php?id=' . $o['order_id'] . '&method=' . urlencode(post('method')));
    }
}

if (in_array($o['status'], ['paid', 'packed', 'shipped', 'completed'], true)) redirect('success.php?id=' . $o['order_id']);
$methods = demo_payment_methods();
$selected = get('method', 'bank_transfer');
if (!isset($methods[$selected])) $selected = 'bank_transfer';
$pending = $o['status'] === 'pending';
$left = max(0, strtotime((string)$o['expires_at']) - time());
$schemaReady = payment_submission_schema_ready();
$bank = (array)cfg('payment.bank_transfer', []);
$wallet = (array)cfg('payment.ewallet', []);
$qrisRel = (string)cfg('payment.qris_image', '');
$qrisUrl = null;
if (preg_match('/\Aassets\/img\/payment\/[A-Za-z0-9_-]+\.(?:png|jpe?g|webp|svg)\z/i', $qrisRel) && is_file(ROOT . '/' . $qrisRel)) {
    $qrisUrl = base_url($qrisRel);
}
require __DIR__ . '/includes/header.php'; ?>
<h1>Pembayaran</h1>
<div class="steps"><span class="done">01 Delivery</span><span class="on">02 Payment</span><span>03 Review</span></div>
<div class="two"><div>
<?php if (!$pending): ?>
  <div class="card empty"><h3>Pesanan <?= e($o['invoice_no']) ?> <?= $o['status'] === 'expired' ? 'kedaluwarsa' : 'dibatalkan' ?></h3><p>Stok sudah dikembalikan. Anda bisa berbelanja lagi.</p><a class="btn" href="shop.php">Kembali ke shop</a></div>
<?php else: ?>
  <div class="pay-head">
    <span class="pay-mode"><i></i>Pembayaran</span>
    <span class="pay-timer" id="payTimer" data-left="<?= $left ?>">Batas pembayaran <b>--:--:--</b></span>
  </div>
  <?php if (!$schemaReady): ?>
    <div class="card payment-migration"><h3>Pembayaran belum disiapkan</h3><p class="muted">Admin perlu menjalankan migrasi database pembayaran sebelum formulir ini dapat digunakan.</p></div>
  <?php else: ?>
  <form method="post" enctype="multipart/form-data" class="card payment-form">
    <?= csrf_field() ?>
    <h3>Pilih metode pembayaran</h3>
    <div class="payment-methods">
      <?php foreach ($methods as $key => $label): ?>
        <label class="payment-method-option"><input type="radio" name="method" value="<?= e($key) ?>" required <?= $selected === $key ? 'checked' : '' ?>><span><b><?= e($label) ?></b><small><?= $key === 'bank_transfer' ? 'Transfer bank' : ($key === 'ewallet' ? 'Pembayaran E-Wallet' : 'QRIS toko') ?></small></span></label>
      <?php endforeach; ?>
    </div>

    <div class="payment-instructions" data-instructions="bank_transfer" <?= $selected !== 'bank_transfer' ? 'hidden' : '' ?>>
      <h4>Tujuan transfer bank</h4>
      <?php if (!empty($bank['bank_name']) && !empty($bank['account_number']) && !empty($bank['account_name'])): ?>
        <div class="payment-destination"><b><?= e($bank['bank_name']) ?></b><span><?= e($bank['account_number']) ?></span><small>a.n. <?= e($bank['account_name']) ?></small></div>
      <?php else: ?><p class="payment-unconfigured">Informasi rekening belum diatur. Admin dapat mengisinya pada bagian <code>payment.bank_transfer</code> di konfigurasi.</p><?php endif; ?>
    </div>
    <div class="payment-instructions" data-instructions="ewallet" <?= $selected !== 'ewallet' ? 'hidden' : '' ?>>
      <h4>Tujuan E-Wallet</h4>
      <?php if (!empty($wallet['provider']) && !empty($wallet['account_number']) && !empty($wallet['account_name'])): ?>
        <div class="payment-destination"><b><?= e($wallet['provider']) ?></b><span><?= e($wallet['account_number']) ?></span><small>a.n. <?= e($wallet['account_name']) ?></small></div>
      <?php else: ?><p class="payment-unconfigured">Informasi akun E-Wallet belum diatur. Admin dapat mengisinya pada bagian <code>payment.ewallet</code> di konfigurasi.</p><?php endif; ?>
    </div>
    <div class="payment-instructions" data-instructions="qris" <?= $selected !== 'qris' ? 'hidden' : '' ?>>
        <h4>QRIS toko</h4>
      <?php if ($qrisUrl): ?><img class="payment-qris-image" src="<?= e($qrisUrl) ?>" alt="QRIS pembayaran iFragrance">
      <?php else: ?><p class="payment-unconfigured">QRIS toko. Isi data fiktif dan unggah gambar contoh.</p><?php endif; ?>
    </div>

    <h3 class="payment-section-title">Data transaksi</h3>
    <div class="payment-fields">
    <label class="payment-control">Nama pemilik rekening atau akun<input type="text" name="payer_name" maxlength="100" required autocomplete="name" placeholder="Nama sesuai akun pembayaran"></label>
    <div class="payment-provider-fields">
      <label class="payment-control" id="bankProviderWrap">Bank yang digunakan
        <select id="bankProvider" name="payer_provider" required>
          <option value="">Pilih bank</option><option value="BCA">BCA</option><option value="BRI">BRI</option><option value="MANDIRI">MANDIRI</option><option value="other">Lainnya</option>
        </select>
      </label>
      <label class="payment-control" id="otherBankWrap" hidden>Nama bank lainnya <span class="muted small">(akan disimpan dengan huruf kapital)</span>
        <input id="otherBank" type="text" name="payer_provider_other" maxlength="60" autocomplete="organization" autocapitalize="characters" spellcheck="false" placeholder="Ketik nama bank" disabled>
      </label>
      <label class="payment-control" id="walletProviderWrap" hidden>Penyedia layanan E-Wallet
        <select id="walletProvider" name="payer_provider" disabled>
          <option value="">Pilih layanan E-Wallet</option><option value="GoPay">GoPay</option><option value="OVO">OVO</option><option value="DANA">DANA</option><option value="other">Lainnya</option>
        </select>
      </label>
      <label class="payment-control" id="otherWalletWrap" hidden>Nama penyedia lainnya <span class="muted small">(akan disimpan dengan huruf kapital)</span>
        <input id="otherWallet" type="text" name="payer_provider_other" maxlength="60" autocomplete="organization" autocapitalize="characters" spellcheck="false" placeholder="Ketik nama penyedia" disabled>
      </label>
    </div>
    <label class="payment-control">Nominal transaksi (Rp)<input name="amount" type="number" min="0" step="0.01" inputmode="decimal" value="<?= e(number_format((float)$o['total_price'], 2, '.', '')) ?>" required></label>
    <label class="payment-control">Nomor referensi transaksi <span class="muted small">(opsional)</span><input type="text" name="transaction_reference" maxlength="100" placeholder="Nomor referensi jika tersedia"></label>
    <label class="payment-control">Tanggal dan waktu transaksi<input name="transaction_at" type="datetime-local" value="<?= e(date('Y-m-d\TH:i')) ?>" required></label>
    <label class="payment-control payment-proof-field">Bukti pembayaran <span class="muted small">(JPG, PNG, WEBP · maksimal <?= number_format(payment_proof_max_bytes() / 1048576, 0) ?> MB)</span><input id="paymentProof" name="proof" type="file" accept="image/jpeg,image/png,image/webp" required></label>
    </div>
    <div id="paymentProofPreview" class="payment-proof-preview" hidden></div>
    <button class="btn lg payment-submit" type="submit">Kirim bukti dan konfirmasi</button>
    <p class="muted small payment-footnote">Konfirmasi dicatat otomatis berdasarkan data dan bukti yang Anda unggah.</p>
  </form>
  <?php endif; ?>
<?php endif; ?></div>
<div class="card sum"><div class="muted small">ORDER <?= e($o['invoice_no']) ?></div>
  <?php foreach ($o['items'] as $it): ?><div class="row"><span><?= e($it['name']) ?> × <?= (int)$it['quantity'] ?></span><b><?= rp($it['price'] * $it['quantity']) ?></b></div><?php endforeach; ?>
  <div class="row"><span>Subtotal</span><span><?= rp($o['subtotal']) ?></span></div><?php if ($o['discount'] > 0): ?><div class="row disc"><span>Diskon<?= $o['voucher_code'] ? ' (' . e($o['voucher_code']) . ')' : '' ?></span><span>− <?= rp($o['discount']) ?></span></div><?php endif; ?><div class="row"><span>Pengiriman</span><span><?= $o['shipping_cost'] > 0 ? rp($o['shipping_cost']) : 'Gratis' ?></span></div>
  <div class="row total"><span>Total</span><span><?= rp($o['total_price']) ?></span></div>
  <p class="small muted" style="margin-bottom:0"><?= e($o['recipient_name']) ?> · <?= e($o['recipient_phone']) ?><br><?= nl2br(e($o['shipping_address'])) ?></p></div></div>
<script>
(function(){
  var timer=document.getElementById('payTimer');
  if(timer){var left=+timer.dataset.left,b=timer.querySelector('b'),t0=Date.now();function tick(){var s=Math.max(0,left-Math.floor((Date.now()-t0)/1000)),h=Math.floor(s/3600),m=Math.floor(s%3600/60),x=s%60;b.textContent=[h,m,x].map(function(n){return String(n).padStart(2,'0')}).join(':');timer.classList.toggle('low',s<900);if(s<=0){clearInterval(i);location.reload();}}var i=setInterval(tick,1000);tick();}
  var radios=document.querySelectorAll('input[name="method"]'),panels=document.querySelectorAll('[data-instructions]');
  var bankWrap=document.getElementById('bankProviderWrap'),bankSelect=document.getElementById('bankProvider'),otherBankWrap=document.getElementById('otherBankWrap'),otherBank=document.getElementById('otherBank');
  var walletWrap=document.getElementById('walletProviderWrap'),walletSelect=document.getElementById('walletProvider'),otherWalletWrap=document.getElementById('otherWalletWrap'),otherWallet=document.getElementById('otherWallet');
  function showMethod(){var picked=document.querySelector('input[name="method"]:checked');if(!picked)return;panels.forEach(function(p){p.hidden=p.dataset.instructions!==picked.value;});var isBank=picked.value==='bank_transfer',isWallet=picked.value==='ewallet';bankWrap.hidden=!isBank;bankSelect.disabled=!isBank;bankSelect.required=isBank;walletWrap.hidden=!isWallet;walletSelect.disabled=!isWallet;walletSelect.required=isWallet;var isOtherBank=isBank&&bankSelect.value==='other',isOtherWallet=isWallet&&walletSelect.value==='other';otherBankWrap.hidden=!isOtherBank;otherBank.disabled=!isOtherBank;otherBank.required=isOtherBank;otherWalletWrap.hidden=!isOtherWallet;otherWallet.disabled=!isOtherWallet;otherWallet.required=isOtherWallet;}
  function uppercaseInput(input){if(input)input.addEventListener('input',function(){var start=this.selectionStart,end=this.selectionEnd;this.value=this.value.toLocaleUpperCase('id-ID');if(start!==null)this.setSelectionRange(start,end);});}
  radios.forEach(function(r){r.addEventListener('change',showMethod);});if(bankSelect)bankSelect.addEventListener('change',showMethod);if(walletSelect)walletSelect.addEventListener('change',showMethod);uppercaseInput(otherBank);uppercaseInput(otherWallet);showMethod();
  var file=document.getElementById('paymentProof'),preview=document.getElementById('paymentProofPreview');
  if(file&&preview)file.addEventListener('change',function(){preview.replaceChildren();var f=file.files&&file.files[0];if(!f){preview.hidden=true;return;}if(!/^image\/(jpeg|png|webp)$/.test(f.type)){preview.textContent='Pilih gambar JPG, PNG, atau WEBP.';preview.hidden=false;return;}var img=document.createElement('img');img.src=URL.createObjectURL(f);img.alt='Pratinjau bukti pembayaran';preview.appendChild(img);preview.hidden=false;});
})();
</script>
<?php require __DIR__ . '/includes/footer.php';
