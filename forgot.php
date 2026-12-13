<?php
require_once __DIR__ . '/includes/auth_helpers.php';
if (user()) redirect('index.php');
if (isset($_SESSION['reset']) && $_SESSION['reset']['exp'] <= time()) unset($_SESSION['reset']);
$err = ''; $step = (isset($_SESSION['reset']) && get('step') === 'new') ? 2 : 1;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = post('action');
    if ($act === 'verify') {
        $email = strtolower(post('email')); $ipKey = 'rst|' . client_ip(); $emKey = 'rst|' . $email;
        $wait = max(rl_wait($ipKey, 5, 600), rl_wait($emKey, 8, 900));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $err = 'Format email tidak valid.';
        elseif ($wait > 0) $err = rl_message($wait);
        elseif (!otp_consume('reset', $email, post('otp'))) { rl_fail($ipKey, 600); rl_fail($emKey, 900); $err = 'Kode OTP pemulihan tidak valid, kedaluwarsa, atau sudah digunakan. Minta kode baru.'; }
        else {
            $u = one('SELECT user_id, email, role FROM users WHERE email=?', [$email]);
            if (!$u) $err = 'Jika email dan kode cocok dengan akun yang dapat dipulihkan, Anda dapat melanjutkan. Periksa kembali lalu minta kode baru.';
            elseif ($u['role'] === 'admin' && cfg('auth.block_admin_reset', false)) $err = 'Akun ini tidak dapat dipulihkan lewat OTP. Hubungi pengelola sistem.';
            else {
                rl_clear($ipKey); rl_clear($emKey); session_regenerate_id(true);
                $_SESSION['reset'] = ['uid' => (int)$u['user_id'], 'email' => $u['email'], 'exp' => time() + 600];
                redirect('forgot.php?step=new');
            }
        }
    } elseif ($act === 'change') {
        if (!isset($_SESSION['reset'])) { flash('error', 'Sesi pemulihan berakhir. Ulangi verifikasi OTP.'); redirect('forgot.php'); }
        $step = 2; $pwErr = password_problem((string)($_POST['password'] ?? ''), (string)($_POST['password_confirm'] ?? ''));
        if ($pwErr) $err = $pwErr;
        else {
            try {
                $st = q('UPDATE users SET password_hash=? WHERE user_id=?', [password_hash((string)$_POST['password'], PASSWORD_DEFAULT), $_SESSION['reset']['uid']]);   // akun diambil dari sesi server, bukan dari form
                if ($st->rowCount() < 1) throw new RuntimeException('no rows');
                $_SESSION['prefill_email'] = $_SESSION['reset']['email']; unset($_SESSION['reset']); session_regenerate_id(true);
                flash('ok', 'Password berhasil diubah. Silakan log in dengan password baru.'); redirect('auth.php');
            } catch (Throwable $ex) { if ($ex instanceof PDOException || $ex instanceof RuntimeException) $err = 'Password gagal diubah. Coba lagi sebentar lagi.'; else throw $ex; }
        }
    }
}
$title = 'Lupa password'; require __DIR__ . '/includes/header.php'; ?>
<div class="auth-split">
  <?= auth_art() ?>
  <section class="auth-form">
    <ol class="auth-prog" aria-label="Langkah pemulihan"><li class="on" data-p="1"><span>1</span>Verifikasi OTP</li><li class="<?= $step === 2 ? 'on' : '' ?>" data-p="2"><span>2</span>Password baru</li></ol>
    <?php if ($step === 1): ?>
      <h1>Lupa password?</h1><p class="muted">Masukkan email akun Anda dan <b>kode OTP pemulihan</b> yang tampil setelah menekan tombol Buat kode OTP untuk membuat password baru.</p>
      <?php if ($err): ?><p class="alert" role="alert"><?= e($err) ?></p><?php endif; ?>
      <form method="post" class="auth-step"><?= csrf_field() ?><input type="hidden" name="action" value="verify">
        <label for="email">Email address</label><input type="email" id="email" name="email" required maxlength="150" autocomplete="email" placeholder="you@example.com" value="<?= e(post('email')) ?>">
        <label for="otp">Kode OTP pemulihan</label><input type="text" id="otp" name="otp" required maxlength="6" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" placeholder="Masukkan kode OTP" class="otp-input">
        <button type="button" class="btn ghost" id="requestOtp">Buat kode OTP</button><p class="small muted" id="otpStatus" role="status" aria-live="polite"></p>
        <button class="btn block lg" style="margin-top:22px">Verifikasi</button>
      </form>
    <?php else: ?>
      <h1>Buat password baru</h1><p class="muted">Untuk akun <b><?= e(mask_email($_SESSION['reset']['email'])) ?></b>. Sesi ini berlaku 10 menit.</p>
      <?php if ($err): ?><p class="alert" role="alert"><?= e($err) ?></p><?php endif; ?>
      <form method="post" class="auth-step"><?= csrf_field() ?><input type="hidden" name="action" value="change">
        <?= pw_field('password', 'New password', 'Minimal 8 karakter', ['id' => 'password']) ?>
        <?= pw_field('password_confirm', 'Confirm new password', 'Ulangi password baru', ['id' => 'password_confirm', 'match' => 'password']) ?>
        <button class="btn block lg" style="margin-top:22px">Simpan password baru</button>
      </form>
    <?php endif; ?>
    <p class="muted small center" style="margin-top:18px"><a href="auth.php">← Kembali ke Log in</a></p>
  </section>
</div>
<?php if ($step === 1): ?><script>
(function(){var b=document.getElementById('requestOtp');if(!b)return;b.addEventListener('click',async function(){var email=document.getElementById('email').value.trim(),status=document.getElementById('otpStatus');if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)){status.textContent='Isi email akun terlebih dahulu.';return;}b.disabled=true;status.textContent='Membuat kode…';try{var fd=new FormData();fd.append('purpose','reset');fd.append('email',email);var res=await fetch('api/otp.php',{method:'POST',headers:{'X-CSRF':document.querySelector('meta[name=csrf]').content},body:fd,cache:'no-store'});var j=await res.json();if(!res.ok||!j.ok)throw new Error(j.error||'Kode belum dapat dibuat.');if(j.demo_code)document.getElementById('otp').value=j.demo_code;status.textContent=j.demo_code?'Kode OTP: '+j.demo_code+' · '+j.message:j.message;}catch(e){status.textContent=e.message||'Koneksi gagal. Coba lagi.';}finally{b.disabled=false;}});})();
</script><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php';
