<?php
require_once __DIR__ . '/includes/core.php';
$title = 'Home'; $nav = 'home';
require __DIR__ . '/includes/header.php';

$hero  = all('SELECT * FROM products WHERE is_active=1 ORDER BY product_id LIMIT 3');
$feat  = all('SELECT * FROM products WHERE is_active=1 ORDER BY created_at DESC, product_id DESC LIMIT 4');
$total = (int)one('SELECT COUNT(*) c FROM products WHERE is_active=1')['c'];
$demo  = one("SELECT * FROM products WHERE is_active=1 AND COALESCE(top_notes,'')<>'' ORDER BY product_id LIMIT 1");
$cnt   = array_column(all('SELECT c.name, COUNT(p.product_id) n FROM categories c JOIN product_categories pc ON pc.category_id=c.category_id JOIN products p ON p.product_id=pc.product_id AND p.is_active=1 GROUP BY c.category_id, c.name'), 'n', 'name');
$tints = ['#dfe9dc', '#f1dfc6', '#e4d8c8', '#f3dcd8', '#e8e4ee', '#d9e6ea', '#ecd9c9', '#e0e3d2'];
$desc = ['Fresh' => 'Citrus dan clean', 'Warm' => 'Amber dan vanilla', 'Earthy' => 'Woody dan musk', 'Floral' => 'Rose dan jasmine', 'Musk' => 'Lembut seperti kulit', 'Aquatic' => 'Angin laut yang segar', 'Gourmand' => 'Manis seperti dessert', 'Spicy' => 'Rempah yang hangat', 'Oud' => 'Pekat dan mewah', 'Daily' => 'Ringan untuk sehari-hari', 'Evening' => 'Untuk malam hari'];
$moodRows = all('SELECT c.name, COUNT(p.product_id) n FROM categories c JOIN product_categories pc ON pc.category_id=c.category_id JOIN products p ON p.product_id=pc.product_id AND p.is_active=1 GROUP BY c.category_id, c.name HAVING n>0 ORDER BY n DESC, c.name LIMIT 8');
$moods = []; foreach ($moodRows as $i => $r) $moods[] = [$r['name'], $desc[$r['name']] ?? 'Koleksi pilihan', $tints[$i % count($tints)]];
$nCats = (int)one('SELECT COUNT(*) c FROM categories')['c'];
$bestSold = all("SELECT p.*, s.q FROM products p JOIN (SELECT oi.product_id, SUM(oi.quantity) q FROM order_items oi JOIN orders o ON o.order_id=oi.order_id WHERE o.status IN ('paid','packed','shipped','completed') GROUP BY oi.product_id) s ON s.product_id=p.product_id WHERE p.is_active=1 ORDER BY s.q DESC, p.product_id LIMIT 4");
$reviews = all("SELECT r.rating, r.comment, u.name, p.name pname, p.product_id FROM reviews r JOIN users u ON u.user_id=r.user_id JOIN products p ON p.product_id=r.product_id WHERE p.is_active=1 AND COALESCE(r.comment,'')<>'' ORDER BY r.rating DESC, r.review_id DESC LIMIT 3");
$first = fn($s) => trim(explode(',', (string)$s)[0]);
?>
<style>
.hm-hero{display:grid;grid-template-columns:1.1fr .9fr;gap:24px;align-items:center;background:var(--forest);color:var(--ivory);border-radius:32px;padding:56px 56px 0;overflow:hidden;min-height:520px}
.hm-hero h1{color:var(--ivory);font-size:clamp(40px,6vw,76px);line-height:1.02;margin:0 0 18px;letter-spacing:-.01em}
.hm-hero p{color:#bccbc2;font-size:17px;max-width:460px;margin:0 0 28px}
.hm-cta{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:36px}
.hm-hero .btn{background:var(--ivory);color:var(--forest);border-color:var(--ivory);padding:13px 28px}
.hm-hero .btn:hover{background:#fff}.hm-hero .btn.ghost{background:transparent;color:var(--ivory);border-color:rgba(247,241,232,.4)}.hm-hero .btn.ghost:hover{background:rgba(255,255,255,.08)}
.hm-facts{display:flex;gap:32px;padding-bottom:48px;color:#bccbc2;font-size:13px}.hm-facts b{display:block;font-family:var(--serif);font-size:30px;color:var(--ivory);font-weight:500;line-height:1}
.hm-stage{position:relative;align-self:end;justify-self:center;width:min(380px,100%)}
.hm-arch{height:440px;background:linear-gradient(180deg,var(--blush),#efd9cd);border-radius:999px 999px 0 0;display:flex;align-items:flex-end;justify-content:center;gap:0;padding:0;overflow:hidden}
.hm-hero-art{display:block;width:100%;height:100%;object-fit:cover;object-position:center}
.hm-chip{position:absolute;background:var(--paper);color:var(--forest);border-radius:999px;padding:6px 14px;font-size:12px;box-shadow:0 8px 24px rgba(0,0,0,.18)}.hm-chip small{color:var(--muted);margin-right:4px}
.hm-chip.c1{left:-34px;top:120px}.hm-chip.c2{right:-30px;top:210px}.hm-chip.c3{left:-14px;top:310px}
.hm-strip{display:grid;grid-template-columns:repeat(3,1fr);margin:28px 0 56px;border-block:1px solid var(--line)}
.hm-strip div{padding:20px 24px;border-right:1px solid var(--line);font-size:14px}.hm-strip div:last-child{border:0}.hm-strip b{display:block;color:var(--forest);font-family:var(--serif);font-size:20px;font-weight:600}.hm-strip span{color:var(--muted)}
.hm-head{display:flex;justify-content:space-between;align-items:end;gap:16px;margin:0 0 20px}.hm-head h2{margin:0;font-size:36px}.hm-head a{font-size:14px;color:var(--forest)}
.hm-sec{margin-bottom:72px}
.hm-moods{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
.hm-mood{display:flex;flex-direction:column;justify-content:space-between;min-height:170px;border-radius:22px;padding:20px;text-decoration:none;background:var(--t);transition:transform .2s}
.hm-mood:hover{transform:translateY(-4px)}.hm-mood b{font-family:var(--serif);font-size:30px;font-weight:500;color:var(--forest);line-height:1}.hm-mood span{font-size:13px;color:#5a574f}.hm-mood em{font-style:normal;font-size:12px;color:var(--forest);font-weight:600}
.hm-notes{display:grid;grid-template-columns:1fr 1fr;gap:56px;align-items:center;background:var(--ivory);border-radius:32px;padding:56px}
.hm-notes h2{font-size:44px;margin-bottom:14px}.hm-notes p{color:var(--muted);max-width:440px}
.hm-pyr{display:flex;flex-direction:column;align-items:center;gap:8px}
.hm-pyr div{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:14px 18px;text-align:center;border-radius:14px;color:#fff;min-height:84px}
.hm-pyr div:nth-child(1){width:52%;background:var(--champagne);clip-path:polygon(18% 0,82% 0,100% 100%,0 100%)}.hm-pyr div:nth-child(2){width:76%;background:#7f9b86}.hm-pyr div:nth-child(3){width:100%;background:#5b4a3e}
.hm-pyr small{font-size:12px;opacity:.85}.hm-pyr b{font-family:var(--serif);font-size:19px;font-weight:600}
.hm-steps{display:grid;grid-template-columns:repeat(4,1fr);gap:0;counter-reset:s}
.hm-steps div{counter-increment:s;padding:0 24px 0 0}.hm-steps div::before{content:counter(s);display:grid;place-items:center;width:34px;height:34px;border-radius:50%;background:var(--forest);color:var(--ivory);font-size:14px;margin-bottom:14px}
.hm-steps b{display:block;color:var(--forest);font-family:var(--serif);font-size:22px;font-weight:600}.hm-steps span{font-size:14px;color:var(--muted)}
.hm-rev{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}.hm-rev blockquote{margin:0;background:#fff;border:1px solid var(--line);border-radius:20px;padding:24px}
.hm-rev p{font-family:var(--serif);font-size:21px;line-height:1.35;color:var(--forest);margin:8px 0 14px}.hm-rev cite{font-style:normal;font-size:13px;color:var(--muted)}
.hm-band{background:var(--blush);border-radius:32px;padding:48px;display:flex;justify-content:space-between;align-items:center;gap:24px;flex-wrap:wrap}.hm-band h2{font-size:38px;margin:0}
@media(max-width:960px){.hm-hero{grid-template-columns:1fr;padding:36px 24px 0}.hm-stage{width:min(320px,100%)}.hm-arch{height:360px}.hm-chip{display:block;padding:7px 10px;font-size:11px}.hm-chip.c1{left:8px;top:90px}.hm-chip.c2{right:8px;top:170px}.hm-chip.c3{left:8px;top:270px}.hm-moods{grid-template-columns:repeat(2,1fr)}.hm-notes{grid-template-columns:1fr;padding:32px 24px}.hm-steps,.hm-rev,.hm-strip{grid-template-columns:1fr 1fr}.hm-strip div:nth-child(2){border-right:0}.hm-steps div{margin-bottom:24px}.hm-band{padding:32px 24px}}
@media(max-width:560px){.hm-steps,.hm-rev,.hm-strip{grid-template-columns:1fr}.hm-strip div{border-right:0;border-bottom:1px solid var(--line)}.hm-facts{gap:20px}}
</style>

<section class="hm-hero">
  <div>
    <h1>Find a fragrance that feels like you.</h1>
    <p>Koleksi parfum modern dengan catatan aroma yang dijelaskan sederhana, dari semprotan pertama sampai aroma yang menetap di kulit.</p>
    <div class="hm-cta"><a class="btn" href="shop.php">Explore collection</a><a class="btn ghost" href="#notes">Pelajari notes</a></div>
    <div class="hm-facts"><div><b><?= $total ?></b>aroma pilihan</div><div><b>24 jam</b>stok ditahan</div><div><b>Gratis</b>ongkir mulai  <?= e(number_format(cfg('store.free_shipping_min') / 1000, 0, ',', '.')) ?>rb</div></div>
  </div>
  <div class="hm-stage">
    <div class="hm-arch"><img class="hm-hero-art" src="<?= e(base_url('assets/img/hero-fragrance-realistic.png')) ?>" alt="Tiga botol parfum kaca dengan bergamot, kayu cedar, dan kain lembut" width="1120" height="1400" fetchpriority="high"></div>
    <?php if (count($hero) >= 3): ?>
      <span class="hm-chip c1"><small>Top</small><?= e($first($hero[0]['top_notes'])) ?></span>
      <span class="hm-chip c2"><small>Heart</small><?= e($first($hero[0]['middle_notes'])) ?></span>
      <span class="hm-chip c3"><small>Base</small><?= e($first($hero[0]['base_notes'])) ?></span>
    <?php endif; ?>
  </div>
</section>

<div class="hm-strip">
  <div><b>Invoice otomatis</b><span>Tersedia di akun setelah pembayaran</span></div>
  <div><b>Tracking jelas</b><span>Dari dikemas sampai paket tiba</span></div>
  <div><b>Stok terjamin</b><span>Pesanan menahan stok selama 24 jam</span></div>
</div>

<section class="hm-finder">
  <div><span class="eyebrow">Fragrance Finder</span><h2>Bingung memilih? Jawab 4 pertanyaan singkat.</h2><p>Kami cocokkan gaya, kesempatan, intensitas, dan budget Anda dengan <?= (int)$total ?> parfum di koleksi.</p></div>
  <a class="btn lg" href="finder.php">Temukan aroma saya</a>
</section>

<section class="hm-sec" id="collections">
  <div class="hm-head"><h2>Shop by mood</h2><a href="shop.php"><?= (int)$total ?> parfum · <?= $nCats ?> kategori</a></div>
  <div class="hm-moods"><?php foreach ($moods as [$m, $d, $c]): ?>
    <a class="hm-mood" style="--t:<?= e($c) ?>" href="shop.php?mood=<?= urlencode($m) ?>"><div><b><?= e($m) ?></b><br><span><?= e($d) ?></span></div><em><?= (int)($cnt[$m] ?? 0) ?> parfum</em></a>
  <?php endforeach; ?></div>
</section>

<section class="hm-sec">
  <div class="hm-head"><h2>New in</h2><a href="shop.php?sort=new">Lihat yang terbaru</a></div>
  <div class="products"><?php foreach ($feat as $p): require __DIR__ . '/includes/pcard.php'; endforeach; ?></div>
</section>

<section class="hm-sec" id="recentWrap" hidden><div class="hm-head"><h2>Terakhir dilihat</h2></div><div class="recent" id="recent"></div></section>

<?php if (count($bestSold) >= 2): ?>
<section class="hm-sec">
  <div class="hm-head"><h2>Best sellers</h2><a href="shop.php?sort=best">Lihat terlaris</a></div>
  <div class="products"><?php foreach ($bestSold as $p): require __DIR__ . '/includes/pcard.php'; endforeach; ?></div>
</section>
<?php endif; ?>

<section class="hm-sec hm-notes" id="notes">
  <div>
    <h2>Know the notes before you buy.</h2>
    <p>Setiap parfum punya tiga lapisan aroma. Top notes tercium pertama dan cepat menguap, middle notes membentuk karakter, base notes bertahan paling lama di kulit.</p>
    <?php if ($demo): ?><a class="btn" style="margin-top:18px" href="product.php?id=<?= (int)$demo['product_id'] ?>">Lihat contoh: <?= e($demo['name']) ?></a><?php endif; ?>
  </div>
  <div class="hm-pyr">
    <div><small>Top · 0–15 menit</small><b><?= e($demo['top_notes'] ?? 'Bergamot') ?></b></div>
    <div><small>Middle · 2–4 jam</small><b><?= e($demo['middle_notes'] ?? 'Cedarwood') ?></b></div>
    <div><small>Base · 6 jam lebih</small><b><?= e($demo['base_notes'] ?? 'Musk') ?></b></div>
  </div>
</section>

<section class="hm-sec">
  <div class="hm-head"><h2>Cara belanja</h2></div>
  <div class="hm-steps">
    <div><b>Pilih aroma</b><span>Filter berdasarkan family, harga, notes, atau brand.</span></div>
    <div><b>Checkout</b><span>Isi alamat dan pilih pengiriman reguler atau express.</span></div>
    <div><b>Bayar</b><span>Konfirmasi pembayaran, lalu buka invoice dari akun Anda.</span></div>
    <div><b>Lacak pesanan</b><span>Pantau status dan nomor resi sampai paket tiba.</span></div>
  </div>
</section>

<?php if ($reviews): ?>
<section class="hm-sec">
  <div class="hm-head"><h2>Kata pelanggan</h2></div>
  <div class="hm-rev"><?php foreach ($reviews as $r): ?>
    <blockquote><span class="star"><?= stars((float)$r['rating']) ?></span><p>“<?= e($r['comment']) ?>”</p><cite><?= e($r['name']) ?> · <a href="product.php?id=<?= (int)$r['product_id'] ?>"><?= e($r['pname']) ?></a></cite></blockquote>
  <?php endforeach; ?></div>
</section>
<?php endif; ?>

<section class="hm-band"><h2>Temukan aroma khas Anda hari ini.</h2><a class="btn" href="shop.php">Mulai belanja</a></section>
<?php require __DIR__ . '/includes/footer.php';
