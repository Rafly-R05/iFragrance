<?php require_once __DIR__ . '/wishlist.php'; $soldOut = $p['stock'] < 1; $href = e(base_url('product.php?id=' . $p['product_id'])); ?>
<article class="pc">
  <button type="button" class="heart <?= in_array((int)$p['product_id'], wish_ids(), true) ? 'on' : '' ?>" data-wish="<?= (int)$p['product_id'] ?>" aria-label="Simpan ke wishlist"><?= heart_svg() ?></button>
  <a class="pc-img" href="<?= $href ?>" style="--c:<?= e($p['color'] ?? '#B8A088') ?>" aria-label="<?= e($p['name']) ?>">
    <?= bottle($p) ?>
    <?php if (!empty($match)): ?><span class="pc-match"><?= (int)$match ?>% match</span><?php endif; ?>
    <?php if ($soldOut): ?><span class="pc-tag out">Sold out</span><?php elseif ($p['stock'] <= 5): ?><span class="pc-tag">Tinggal <?= (int)$p['stock'] ?></span><?php endif; ?>
  </a>
  <div class="pc-body">
    <div class="pc-meta"><span><?= e($p['brand']) ?></span><span><?= e($p['family'] ?? '') ?> · <?= (int)$p['size_ml'] ?> ml</span></div>
    <h3><a href="<?= $href ?>"><?= e($p['name']) ?></a></h3>
    <button type="button" class="pc-cmp" data-cmp="<?= (int)$p['product_id'] ?>">+ Bandingkan</button>
    <div class="pc-foot"><b><?= rp($p['price']) ?></b>
      <?php if ($soldOut): ?><button class="pc-add" disabled>Habis</button><?php else: ?><button class="pc-add" type="button" data-add="<?= (int)$p['product_id'] ?>">Add to bag</button><?php endif; ?></div>
  </div>
</article>
