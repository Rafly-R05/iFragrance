<?php
require_once __DIR__ . '/includes/orders.php';
$u = require_login(); $title = 'Order confirmed'; $nav = 'orders';
$o = get_order((int)get('id'), $u['user_id']); if (!$o || $o['pay_status'] !== 'success') redirect('orders.php');
$paymentMode = $o['confirmation_mode'] ?? '';
$logs = []; foreach (all('SELECT channel,status,recipient,detail FROM notification_logs WHERE order_id=? ORDER BY id DESC', [$o['order_id']]) as $l) $logs[$l['channel']] ??= $l;
$state = fn($s) => ['sent' => ['Terkirim', 'ok'], 'simulated' => ['Disimpan lokal', 'warn'], 'failed' => ['Gagal', 'bad']][$s] ?? ['Menunggu', 'info'];
require __DIR__ . '/includes/header.php'; ?>
<div class="steps"><span class="done">01 Delivery</span><span class="done">02 Payment</span><span class="on">03 Review</span></div>
<div class="done-card">
  <div class="done-ic"><svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></div>
  <span class="eyebrow"><?= $paymentMode === 'demo_auto' ? 'Konfirmasi pembayaran tercatat' : 'Pembayaran berhasil' ?></span><h1>Terima kasih, <?= e(explode(' ', $o['recipient_name'])[0]) ?>.</h1>
  <p class="muted">Pesanan <b><?= e($o['invoice_no']) ?></b> sebesar <b><?= rp($o['total_price']) ?></b> sudah tercatat di sistem. <?= $paymentMode === 'demo_auto' ? 'Konfirmasi pembayaran telah dicatat berdasarkan formulir dan bukti unggahan.' : 'Pesanan akan segera diproses.' ?></p>
  <div class="done-grid">
    <div class="card"><span class="eyebrow">Ringkasan</span>
      <?php foreach ($o['items'] as $it): ?><div class="row"><span><?= e($it['name']) ?> × <?= (int)$it['quantity'] ?></span><b><?= rp($it['price'] * $it['quantity']) ?></b></div><?php endforeach; ?>
      <?php if ($o['discount'] > 0): ?><div class="row disc"><span>Diskon<?= $o['voucher_code'] ? ' (' . e($o['voucher_code']) . ')' : '' ?></span><span>− <?= rp($o['discount']) ?></span></div><?php endif; ?><div class="row"><span>Ongkir</span><span><?= $o['shipping_cost'] > 0 ? rp($o['shipping_cost']) : 'Gratis' ?></span></div><div class="row"><span>Metode</span><span><?= e(strtoupper(str_replace('_', ' ', $o['pay_method']))) ?></span></div><div class="row total"><span>Total</span><span><?= rp($o['total_price']) ?></span></div></div>
    <div class="card"><span class="eyebrow">Status notifikasi</span>
      <?php foreach (['email' => [$o['email'], 'Email'], 'whatsapp' => [$o['recipient_phone'], 'WhatsApp']] as $ch => [$to, $lab]): [$sl, $sc] = $state($logs[$ch]['status'] ?? ''); ?>
        <div class="notif"><div><b><?= $lab ?></b><br><span class="muted small"><?= e($to) ?></span></div><span class="badge <?= $sc ?>"><?= $sl ?></span></div><?php endforeach; ?>
      <?php if (($logs['email']['status'] ?? '') === 'simulated' || ($logs['whatsapp']['status'] ?? '') === 'simulated'): ?><p class="small muted" style="margin:12px 0 0">Salinan invoice tersimpan di server. Tidak ada pesan keluar.</p><?php endif; ?>
      <p class="small muted" style="margin:12px 0 0">Dikirim ke <?= e($o['recipient_name']) ?>, <?= e($o['recipient_phone']) ?>.</p></div>
  </div>
  <div class="done-cta"><a class="btn lg" href="tracking.php?id=<?= (int)$o['order_id'] ?>">Track order</a><a class="btn ghost lg" target="_blank" href="<?= e(invoice_url($o)) ?>">Lihat invoice</a></div>
</div>
<script>
(function(){ if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) return; var k='ifr_confetti_<?= (int)$o['order_id'] ?>'; try { if (sessionStorage.getItem(k)) return; sessionStorage.setItem(k, '1'); } catch (e) {}
  var c=['#b08d4c','#1b3329','#e2c7bb','#7f9b86','#f1dfc6'], box=document.createElement('div'); box.className='confetti';
  for (var i=0;i<46;i++){ var p=document.createElement('i'); p.style.left=(Math.random()*100)+'vw'; p.style.background=c[i%c.length]; p.style.animationDelay=(Math.random()*0.8)+'s'; p.style.animationDuration=(2.2+Math.random()*1.6)+'s'; box.appendChild(p); }
  document.body.appendChild(box); setTimeout(function(){ box.remove(); }, 5000); })();
</script>
<?php require __DIR__ . '/includes/footer.php';
