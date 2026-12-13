</main>
<footer class="foot">
  <div class="foot-in">
    <div class="fb"><span class="logo">iFragrance</span><p>iFragrance — parfum pilihan dengan catatan aroma yang dijelaskan sederhana, dari semprotan pertama sampai dry down.</p></div>
    <div><h4>Belanja</h4><a href="<?= e(base_url('shop.php')) ?>">Semua parfum</a><a href="<?= e(base_url('finder.php')) ?>">Fragrance Finder</a><a href="<?= e(base_url('shop.php?mood=Fresh')) ?>">Fresh</a><a href="<?= e(base_url('shop.php?mood=Warm')) ?>">Warm</a><a href="<?= e(base_url('shop.php?mood=Floral')) ?>">Floral</a></div>
    <div><h4>Akun</h4><a href="<?= e(base_url('orders.php')) ?>">Pesanan saya</a><a href="<?= e(base_url('cart.php')) ?>">Bag</a><a href="<?= e(base_url('account.php')) ?>">Profil</a></div>
    <div><h4>Bantuan</h4><span>iFragrance</span><span>Invoice dapat dilihat dan dicetak melalui akun Anda.</span></div>
  </div>
  <div class="foot-bar"><span>© <?= date('Y') ?> iFragrance</span><span>Pengiriman reguler 2–4 hari kerja</span></div>
</footer>
<nav class="mobile-dock" aria-label="Navigasi cepat">
  <a href="<?= e(base_url('shop.php')) ?>" class="<?= $nav === 'shop' ? 'on' : '' ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10 12 3l8 7v10H4zM9 20v-6h6v6"/></svg><label>Shop</label></a>
  <a href="<?= e(base_url('finder.php')) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6"/><path d="m16 16 5 5M11 8v6M8 11h6"/></svg><label>Finder</label></a>
  <a href="<?= e(base_url('wishlist.php')) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 8.6c0 5.4-8.8 11-8.8 11s-8.8-5.6-8.8-11A4.6 4.6 0 0 1 12 6a4.6 4.6 0 0 1 8.8 2.6Z"/></svg><label>Wishlist</label><span data-wish-count><?= wish_count() ?></span></a>
  <a href="<?= e(base_url('cart.php')) ?>" class="<?= $nav === 'cart' ? 'on' : '' ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h2l2 12h9l3-9H7M10 21h.01M18 21h.01"/></svg><label>Bag</label><span data-bag-count><?= cart_count() ?></span></a>
  <a href="<?= e(base_url(user() ? 'account.php' : 'auth.php')) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><label><?= user() ? 'Akun' : 'Masuk' ?></label></a>
</nav>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body></html>
