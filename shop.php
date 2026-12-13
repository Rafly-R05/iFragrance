<?php
require_once __DIR__ . '/includes/orders.php';
$title = 'Shop'; $nav = 'shop';
$where = ['p.is_active=1']; $params = [];
$qq = mb_substr(get('q'), 0, 100);
if ($qq !== '') { $where[] = '(p.name LIKE ? OR p.brand LIKE ? OR p.family LIKE ? OR p.top_notes LIKE ? OR p.middle_notes LIKE ? OR p.base_notes LIKE ?)'; array_push($params, ...array_fill(0, 6, '%' . addcslashes($qq, '%_\\') . '%')); }
$mood = mb_substr(get('mood'), 0, 100);
if ($mood !== '') { $where[] = 'EXISTS (SELECT 1 FROM product_categories pc JOIN categories c ON c.category_id=pc.category_id WHERE pc.product_id=p.product_id AND c.name=?)'; $params[] = $mood; }
$rawFamily = $_GET['family'] ?? []; $fam = is_array($rawFamily) ? array_values(array_unique(array_filter($rawFamily, 'is_string'))) : [];
$fam = array_values(array_filter($fam, static fn($value) => in_array($value, ['Citrus','Floral','Woody','Oriental','Fresh'], true)));
if ($fam) { $where[] = 'p.family IN (' . implode(',', array_fill(0, count($fam), '?')) . ')'; array_push($params, ...$fam); }
$rawBrand = $_GET['brand'] ?? []; $brandsFilter = is_array($rawBrand) ? array_values(array_unique(array_filter($rawBrand, 'is_string'))) : [];
$knownBrands = array_column(all('SELECT DISTINCT brand FROM products WHERE is_active=1'), 'brand');
$brandsFilter = array_values(array_filter($brandsFilter, static fn($value) => in_array($value, $knownBrands, true)));
if ($brandsFilter) { $where[] = 'p.brand IN (' . implode(',', array_fill(0, count($brandsFilter), '?')) . ')'; array_push($params, ...$brandsFilter); }
$note = mb_substr(get('note'), 0, 80);
if ($note !== '') { $where[] = '(p.top_notes LIKE ? OR p.middle_notes LIKE ? OR p.base_notes LIKE ?)'; array_push($params, ...array_fill(0, 3, '%' . $note . '%')); }
$allPrice = (float)(one('SELECT COALESCE(MAX(price),2000000) p FROM products WHERE is_active=1')['p'] ?? 2000000);
$sliderMax = max(2000000, (int)(ceil($allPrice / 250000) * 250000));
$hasPrice = isset($_GET['max']) && is_scalar($_GET['max']) && ctype_digit((string)$_GET['max']);
$max = $hasPrice ? max(0, min($sliderMax, (int)$_GET['max'])) : $sliderMax;
if ($hasPrice && $max < $sliderMax) { $where[] = 'p.price<=?'; $params[] = $max; }
$sort = get('sort', 'new');
$ordersValid = "SELECT COALESCE(SUM(oi.quantity),0) FROM order_items oi JOIN orders o ON o.order_id=oi.order_id WHERE oi.product_id=p.product_id AND o.status IN ('paid','packed','shipped','completed')";
$sortSql = [
    'new' => 'p.created_at DESC,p.product_id DESC', 'low' => 'p.price ASC,p.product_id DESC',
    'high' => 'p.price DESC,p.product_id DESC', 'name' => 'p.name ASC,p.product_id DESC',
    'best' => '(' . $ordersValid . ') DESC,p.product_id DESC',
];
if (!isset($sortSql[$sort])) $sort = 'new';
$predicate = implode(' AND ', $where);
$totalCount = (int)one('SELECT COUNT(*) c FROM products p WHERE ' . $predicate, $params)['c'];
$perPage = 12; $pageCount = max(1, (int)ceil($totalCount / $perPage));
$pageNumber = max(1, min($pageCount, (int)get('page', '1'))); $offset = ($pageNumber - 1) * $perPage;
$list = all('SELECT p.* FROM products p WHERE ' . $predicate . ' ORDER BY ' . $sortSql[$sort] . ' LIMIT ' . $perPage . ' OFFSET ' . $offset, $params);
$brands = $knownBrands;
$cats = array_column(all('SELECT name FROM categories ORDER BY category_id'), 'name');
$ccount = array_column(all('SELECT c.name,COUNT(DISTINCT p.product_id) n FROM categories c LEFT JOIN product_categories pc ON pc.category_id=c.category_id LEFT JOIN products p ON p.product_id=pc.product_id AND p.is_active=1 GROUP BY c.category_id, c.name'), 'n', 'name');
$totalAll = (int)one('SELECT COUNT(*) c FROM products WHERE is_active=1')['c'];
$sorts = ['best' => 'Terlaris', 'new' => 'Terbaru', 'low' => 'Harga: terendah', 'high' => 'Harga: tertinggi', 'name' => 'Nama A–Z'];
$filtered = $fam || $brandsFilter || $note || $qq || $hasPrice;
$query = $_GET; unset($query['page']); $queryString = http_build_query($query);
require __DIR__ . '/includes/header.php'; ?>
<section class="page-head">
  <span class="eyebrow">Collection</span>
  <h1><?= $mood ? e($mood) . ' fragrances' : ($qq ? 'Hasil untuk “' . e($qq) . '”' : 'All fragrances') ?></h1>
  <p class="muted"><?= $totalCount ?> aroma ditemukan<?= $filtered || $mood ? ' · <a href="shop.php">hapus semua filter</a>' : '' ?></p>
</section>
<div class="chips"><a class="chip <?= !$mood ? 'on' : '' ?>" href="shop.php">All <em><?= $totalAll ?></em></a><?php foreach ($cats as $category): ?><a class="chip <?= $mood === $category ? 'on' : '' ?>" href="shop.php?mood=<?= urlencode($category) ?>"><?= e($category) ?> <em><?= (int)($ccount[$category] ?? 0) ?></em></a><?php endforeach; ?></div>
<div class="shop">
  <form class="filter" id="filterForm" method="get">
    <?php if ($mood): ?><input type="hidden" name="mood" value="<?= e($mood) ?>"><?php endif; ?>
    <?php if ($qq): ?><input type="hidden" name="q" value="<?= e($qq) ?>"><?php endif; ?>

    <h4>Family</h4><?php foreach (['Citrus', 'Floral', 'Woody', 'Oriental', 'Fresh'] as $family): ?><label class="chk"><input type="checkbox" name="family[]" value="<?= e($family) ?>" <?= in_array($family, $fam, true) ? 'checked' : '' ?>> <?= e($family) ?></label><?php endforeach; ?>
    <h4>Harga maksimum</h4><div class="small muted" id="priceLabel" aria-live="polite"></div><input type="range" id="priceRange" min="0" max="<?= $sliderMax ?>" step="50000" value="<?= $max ?>" data-active="<?= $hasPrice ? '1' : '0' ?>" aria-label="Harga maksimum">
    <h4>Notes</h4><input type="text" name="note" placeholder="mis. Vanilla, Cedar" value="<?= e($note) ?>"><button class="btn small ghost" style="margin-top:8px">Terapkan</button>
    <h4>Brand</h4><?php foreach ($brands as $brand): ?><label class="chk"><input type="checkbox" name="brand[]" value="<?= e($brand) ?>" <?= in_array($brand, $brandsFilter, true) ? 'checked' : '' ?>> <?= e($brand) ?></label><?php endforeach; ?>
    <a class="reset" href="shop.php">Reset filters</a>
  </form>
  <div>
    <div class="sortbar"><span class="muted small"><?= $totalCount ?> produk</span>
      <label class="sortsel">Urutkan <select form="filterForm" name="sort" onchange="this.form.submit()" aria-label="Urutkan produk"><?php foreach ($sorts as $key => $label): ?><option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label></div>
    <?php if (!$list): ?><div class="empty"><h3>Tidak ada parfum yang cocok</h3><p>Coba ubah filter atau kata kunci pencarian.</p><a class="btn" href="shop.php">Lihat semua parfum</a></div>
    <?php else: ?><div class="products"><?php foreach ($list as $p): require __DIR__ . '/includes/pcard.php'; endforeach; ?></div>
      <?php if ($pageCount > 1): ?><nav class="pagination" aria-label="Halaman katalog">
        <?php if ($pageNumber > 1): ?><a href="?<?= e($queryString . ($queryString ? '&' : '') . 'page=' . ($pageNumber - 1)) ?>" rel="prev">← Sebelumnya</a><?php endif; ?>
        <span aria-current="page">Halaman <?= $pageNumber ?> dari <?= $pageCount ?></span>
        <?php if ($pageNumber < $pageCount): ?><a href="?<?= e($queryString . ($queryString ? '&' : '') . 'page=' . ($pageNumber + 1)) ?>" rel="next">Berikutnya →</a><?php endif; ?>
      </nav><?php endif; ?>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php';
