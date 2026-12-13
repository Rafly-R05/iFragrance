</main></div>
<script src="<?= e(base_url('assets/js/app.js')) ?>?v=<?= @filemtime(ROOT . '/assets/js/app.js') ?>"></script>
<script>
/* Tekan "/" untuk langsung mengetik di kotak cari */
document.addEventListener('keydown',function(e){ var t=e.target.tagName; if(e.key==='/' && t!=='INPUT' && t!=='TEXTAREA' && t!=='SELECT'){ var i=document.querySelector('.adm-search input'); if(i){ e.preventDefault(); i.focus(); } } });
</script>
<script>
/* Notifikasi pesanan baru (dibayar) tanpa memuat ulang halaman */
(function(){
  var KEY='ifr_last_paid', box=document.getElementById('toasts'); if(!box) return;
  function badge(n){var a=document.querySelector('.side nav a[href="orders.php"]'); if(!a) return; var em=a.querySelector('em');
    if(n>0){ if(!em){em=document.createElement('em');a.appendChild(em);} em.textContent=n; } else if(em){ em.remove(); } }
  async function poll(){
    try{ var j=await (await fetch('api_stats.php',{cache:'no-store'})).json(); if(!j.ok) return; badge(j.to_pack);
      var last=sessionStorage.getItem(KEY); sessionStorage.setItem(KEY,j.latest_paid);
      if(last!==null && j.latest_paid>+last){ var t=document.createElement('a'); t.className='toast'; t.href='order.php?id='+j.latest_paid;
        t.textContent='Pesanan baru dibayar: '+j.latest_invoice+' · '+j.latest_name+' · '+j.latest_total; t.style.textDecoration='none'; t.style.display='block'; box.appendChild(t); setTimeout(function(){t.remove()},9000); }
    }catch(e){}
  }
  poll(); setInterval(function(){ if(!document.hidden) poll(); },20000);
})();
</script></body></html>
