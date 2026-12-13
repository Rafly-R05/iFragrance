<?php
require_once __DIR__ . '/includes/orders.php';
$title = 'Fragrance Finder'; $nav = 'finder';
$Q = [
 'style' => ['Kesan apa yang ingin Anda tampilkan?', [
    'segar' => ['Segar dan bersih', 'Jernih, ringan, seperti baru mandi', ['Fresh', 'Aquatic'], ['Citrus', 'Fresh']],
    'hangat' => ['Hangat dan nyaman', 'Manis, lembut, memeluk', ['Warm', 'Gourmand', 'Spicy'], ['Oriental']],
    'elegan' => ['Elegan dan berkelas', 'Bunga, kayu, dan musk yang rapi', ['Floral', 'Musk', 'Earthy'], ['Floral', 'Woody']],
    'misterius' => ['Misterius dan intens', 'Gelap, pekat, meninggalkan kesan', ['Oud', 'Evening', 'Spicy'], ['Oriental', 'Woody']]]],
 'occasion' => ['Paling sering dipakai untuk apa?', [
    'harian' => ['Sehari-hari', 'Kuliah, jalan, aktivitas ringan', ['Daily', 'Fresh']],
    'kerja' => ['Kerja dan formal', 'Rapi, tidak mengganggu sekitar', ['Musk', 'Earthy', 'Daily']],
    'malam' => ['Malam dan kencan', 'Berkesan, hangat, memikat', ['Evening', 'Oud', 'Warm', 'Gourmand']],
    'spesial' => ['Acara spesial', 'Pesta, pernikahan, momen penting', ['Floral', 'Oud', 'Evening', 'Musk']]]],
 'intensity' => ['Seberapa kuat aromanya?', [
    'ringan' => ['Ringan', 'Tipis, cocok untuk cuaca panas', ['Daily', 'Fresh'], ['light', 'airy', 'clean', 'soft', 'calm']],
    'sedang' => ['Sedang', 'Seimbang, nyaman hampir di semua situasi', [], []],
    'pekat' => ['Pekat', 'Tahan lama dengan jejak kuat', ['Evening', 'Oud', 'Spicy'], ['intense', 'deep', 'rich', 'bold', 'smoky']]]],
 'budget' => ['Berapa budget Anda?', [
    'hemat' => ['Di bawah Rp 400.000', 'Pilihan hemat', [0, 400000]],
    'menengah' => ['Rp 400.000 – 800.000', 'Paling banyak dipilih', [400000, 800000]],
    'premium' => ['Rp 800.000 – 1.500.000', 'Premium', [800000, 1500000]],
    'bebas' => ['Fleksibel', 'Tunjukkan yang terbaik', [0, 99999999]]]],
];
$ans = []; foreach ($Q as $k => [, $opts]) { $v = get($k); $ans[$k] = isset($opts[$v]) ? $v : ''; }
$done = !in_array('', $ans, true); $results = [];
if ($done) {
    $rows = all('SELECT p.*, (SELECT GROUP_CONCAT(c.name) FROM product_categories pc JOIN categories c ON c.category_id=pc.category_id WHERE pc.product_id=p.product_id) cats FROM products p WHERE p.is_active=1 AND p.stock>0');
    foreach ($rows as $p) {
        $cats = $p['cats'] ? explode(',', $p['cats']) : []; $prof = strtolower((string)$p['scent_profile']); $score = 0; $why = [];
        [, , $sc, $sf] = $Q['style']['1'][$ans['style']] + [null, null, [], []];
        if ($m = array_intersect($cats, $sc)) { $score += 3 * min(2, count($m)); $why[] = 'Mood ' . implode(' & ', array_slice($m, 0, 2)); }
        if (in_array($p['family'], $sf, true)) { $score += 3; $why[] = 'Family ' . $p['family']; }
        $oc = $Q['occasion'][1][$ans['occasion']][2];
        if ($m = array_intersect($cats, $oc)) { $score += 3 * min(2, count($m)); $why[] = 'Cocok untuk ' . strtolower($Q['occasion'][1][$ans['occasion']][0]); }
        [, , $ic, $ik] = $Q['intensity'][1][$ans['intensity']] + [null, null, [], []];
        $hit = array_intersect($cats, $ic); $kw = array_filter($ik, fn($w) => str_contains($prof, $w));
        if ($hit || $kw) { $score += 3; $why[] = 'Intensitas ' . strtolower($Q['intensity'][1][$ans['intensity']][0]); } elseif ($ans['intensity'] === 'sedang') $score += 1;
        [$lo, $hi] = $Q['budget'][1][$ans['budget']][2];
        if ($p['price'] >= $lo && $p['price'] <= $hi) { $score += 4; $why[] = 'Sesuai budget'; } else $score -= 3;
        if ($score > 0) $results[] = ['p' => $p, 'score' => $score, 'why' => $why];
    }
    usort($results, fn($a, $b) => [$b['score'], $a['p']['price']] <=> [$a['score'], $b['p']['price']]);
    $results = array_slice($results, 0, 6);
}
require __DIR__ . '/includes/header.php'; ?>
<?php if (!$done): ?>
<section class="fd">
  <div class="fd-intro"><span class="eyebrow">Fragrance Finder</span><h1>Temukan aroma yang cocok untuk Anda.</h1><p class="muted">Empat pertanyaan, kurang dari satu menit. Kami urutkan parfum berdasarkan kecocokan.</p></div>
  <form id="fdForm" method="get" action="finder.php">
    <div class="fd-prog"><i id="fdBar"></i></div>
    <?php $i = 0; foreach ($Q as $k => [$qt, $opts]): $i++; ?>
    <fieldset class="fd-step" data-step="<?= $i ?>"><legend><span class="eyebrow">Pertanyaan <?= $i ?> dari <?= count($Q) ?></span><?= e($qt) ?></legend>
      <div class="fd-opts"><?php foreach ($opts as $ov => $o): ?>
        <label class="fd-opt"><input type="radio" name="<?= $k ?>" value="<?= $ov ?>" required><span><b><?= e($o[0]) ?></b><small><?= e($o[1]) ?></small></span></label><?php endforeach; ?></div>
    </fieldset><?php endforeach; ?>
    <div class="fd-nav"><button type="button" class="btn ghost" id="fdBack" hidden>Kembali</button><button class="btn lg" id="fdGo">Lihat rekomendasi</button></div>
  </form>
</section>
<script>
(function(){const steps=[...document.querySelectorAll('.fd-step')],bar=document.getElementById('fdBar'),back=document.getElementById('fdBack'),go=document.getElementById('fdGo'),form=document.getElementById('fdForm');let cur=0;
 document.querySelector('.fd').classList.add('js');
 function show(n){cur=n;steps.forEach((s,i)=>s.hidden=i!==n);bar.style.width=((n+1)/steps.length*100)+'%';back.hidden=n===0;go.hidden=n!==steps.length-1;}
 steps.forEach((s,i)=>s.addEventListener('change',()=>{if(i<steps.length-1)setTimeout(()=>show(i+1),180);}));
 back.addEventListener('click',()=>show(Math.max(0,cur-1)));show(0);})();
</script>
<?php else: ?>
<section class="page-head"><span class="eyebrow">Hasil Fragrance Finder</span><h1>Rekomendasi untuk Anda</h1>
  <div class="fd-sum"><?php foreach ($ans as $k => $v): ?><span><?= e($Q[$k][1][$v][0]) ?></span><?php endforeach; ?><a href="finder.php">Ulangi kuis</a></div></section>
<?php if (!$results): ?><div class="empty"><h3>Belum ada yang cocok</h3><p>Coba longgarkan budget atau intensitasnya.</p><a class="btn" href="finder.php">Ulangi kuis</a></div>
<?php else: ?><div class="products fd-res"><?php foreach ($results as $i => $r): $p = $r['p']; $match = min(100, (int)round($r['score'] / 22 * 100)); ?>
  <div class="fd-item"><?php if ($i === 0): ?><span class="fd-top">Paling cocok</span><?php endif; ?><?php require __DIR__ . '/includes/pcard.php'; ?>
    <p class="fd-why"><?= e(implode(' · ', $r['why'])) ?></p></div><?php endforeach; ?></div>
<p class="muted small" style="margin-top:28px">Persentase menunjukkan seberapa cocok jawaban Anda dengan karakter tiap parfum. <a href="shop.php">Lihat semua koleksi</a></p><?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php';
