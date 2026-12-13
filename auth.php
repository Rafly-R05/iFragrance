<?php
require_once __DIR__ . '/includes/auth_helpers.php';
if (user()) redirect('index.php');
$tab = get('tab', 'login') === 'signup' ? 'signup' : 'login'; $err = ''; $errStep = 1;
$prefill = (string)($_SESSION['prefill_email'] ?? ''); unset($_SESSION['prefill_email']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $tab = post('mode') === 'signup' ? 'signup' : 'login';
    $email = strtolower(post('email')); $pass = (string)($_POST['password'] ?? '');
    if ($tab === 'signup') {
        $name = post('name'); $phone = post('phone'); $confirm = (string)($_POST['password_confirm'] ?? ''); $otp = post('otp');
        $rlKey = 'reg|' . client_ip(); $wait = rl_wait($rlKey, 5, 600);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $err = 'Nama harus 2 sampai 100 karakter.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $err = 'Format email tidak valid.';
        elseif ($phone !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) $err = 'Nomor WhatsApp tidak valid. Gunakan angka, contoh 08123456789.';
        elseif ($pwErr = password_problem($pass, $confirm)) $err = $pwErr;
        elseif ($wait > 0) { $err = rl_message($wait); $errStep = 1; }
        elseif (!otp_consume('register', $email, $otp)) { rl_fail($rlKey, 600); $err = 'Kode OTP registrasi tidak valid, kedaluwarsa, atau sudah digunakan. Minta kode baru.'; $errStep = 1; }
        elseif (one('SELECT 1 FROM users WHERE email=?', [$email])) $err = 'Email sudah terdaftar. Silakan log in.';
        else {
            try {
                q('INSERT INTO users (name,email,password_hash,phone) VALUES (?,?,?,?)', [$name, $email, password_hash($pass, PASSWORD_DEFAULT), $phone ?: null]);
                rl_clear($rlKey); login_user((int)db()->lastInsertId()); flash('ok', 'Akun dibuat. Selamat datang!'); $target = $_SESSION['back'] ?? 'index.php'; unset($_SESSION['back']); redirect($target);
            } catch (PDOException $ex) { $err = $ex->getCode() === '23000' ? 'Email sudah terdaftar. Silakan log in.' : 'Akun belum bisa dibuat. Coba lagi sebentar lagi.'; }
        }
    } else {
        $ipKey = 'login-ip|' . client_ip(); $emailKey = 'login-email|' . $email;
        $wait = max(rl_wait($ipKey, 10, 900), rl_wait($emailKey, 5, 900));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $err = 'Email atau password salah.';
        elseif ($wait > 0) $err = rl_message($wait);
        else {
            $u = one('SELECT * FROM users WHERE email=?', [$email]);
            if (!$u || !password_verify($pass, $u['password_hash'])) {
                rl_fail($ipKey, 900); rl_fail($emailKey, 900); $err = 'Email atau password salah.';
            } else {
                rl_clear($ipKey); rl_clear($emailKey);
                if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) q('UPDATE users SET password_hash=? WHERE user_id=?', [password_hash($pass, PASSWORD_DEFAULT), $u['user_id']]);
                login_user((int)$u['user_id']); $back = $_SESSION['back'] ?? null; unset($_SESSION['back']);
                if ($u['role'] === 'admin' && !$back) redirect('admin/index.php');
                redirect($back ?: 'index.php');
            }
        }
    }
}
$title = $tab === 'signup' ? 'Create account' : 'Log in'; require __DIR__ . '/includes/header.php'; ?>
<div class="auth-split">
  <?= auth_art() ?>
  <section class="auth-form">
    <div class="tabs"><a class="<?= $tab === 'login' ? 'on' : '' ?>" href="auth.php">Log in</a><a class="<?= $tab === 'signup' ? 'on' : '' ?>" href="auth.php?tab=signup">Sign up</a></div>
    <h1><?= $tab === 'signup' ? 'Create your account' : 'Welcome back' ?></h1>
    <p class="muted"><?= $tab === 'signup' ? 'Mulai perjalanan aroma Anda dalam dua langkah singkat.' : 'Masuk untuk melanjutkan belanja.' ?></p>
    <?php if ($err): ?><p class="alert" role="alert"><?= e($err) ?></p><?php endif; ?>
    <?php if ($tab === 'signup'): ?>
    <form method="post" id="signupForm" data-start="<?= (int)$errStep ?>" novalidate><?= csrf_field() ?><input type="hidden" name="mode" value="signup">
      <ol class="auth-prog" aria-label="Langkah pendaftaran"><li class="on" data-p="1"><span>1</span>Data akun</li><li data-p="2"><span>2</span>Verifikasi OTP</li></ol>
      <div class="auth-step" data-stage="1">
        <label for="name">Full name</label><input type="text" id="name" name="name" required maxlength="100" autocomplete="name" placeholder="Your name" value="<?= e(post('name')) ?>">
        <label for="phone">Nomor contoh (opsional)</label><input type="tel" id="phone" name="phone" autocomplete="tel" placeholder="08123456789" value="<?= e(post('phone')) ?>">
        <label for="email">Email address</label><input type="email" id="email" name="email" required maxlength="150" autocomplete="email" placeholder="you@example.com" value="<?= e(post('email')) ?>">
        <?= pw_field('password', 'Password', 'Minimal 8 karakter', ['id' => 'password']) ?>
        <?= pw_field('password_confirm', 'Confirm password', 'Ulangi password', ['id' => 'password_confirm', 'match' => 'password']) ?>
        <p class="auth-err" id="stepErr" role="alert" hidden></p>
        <button type="button" class="btn block lg" id="nextStep" style="margin-top:22px">Lanjut</button>
      </div>
      <div class="auth-step" data-stage="2" hidden>
        <p class="auth-note">Minta kode OTP untuk melanjutkan pendaftaran. Kode tampil di layar dan berlaku 10 menit.</p>
        <label for="otp">Kode OTP registrasi</label><input type="text" id="otp" name="otp" required maxlength="6" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" placeholder="Masukkan kode OTP" class="otp-input">
        <button type="button" class="btn ghost" id="requestOtp">Buat kode OTP</button><p class="small muted" id="otpStatus" role="status" aria-live="polite"></p>
        <div class="auth-actions"><button type="button" class="btn ghost" id="prevStep">Kembali</button><button class="btn lg">Create account</button></div>
      </div>
    </form>
    <script>
    (function(){ var f=document.getElementById('signupForm'); if(!f) return; f.classList.add('js'); var steps=f.querySelectorAll('.auth-step'), prog=f.querySelectorAll('.auth-prog li'), err=document.getElementById('stepErr'), cur=+f.dataset.start||1;
      function show(n){ cur=n; steps.forEach(function(s){ s.hidden = +s.dataset.stage!==n; }); prog.forEach(function(p){ p.classList.toggle('on', +p.dataset.p<=n); }); var first=steps[n-1].querySelector('input'); if(first) setTimeout(function(){ first.focus({preventScroll:true}); },60); }
      function problem(){ var g=function(i){return document.getElementById(i);}, n=g('name').value.trim(), em=g('email').value.trim(), ph=g('phone').value, p=g('password').value, c=g('password_confirm').value;
        if(n.length<2) return 'Nama minimal 2 karakter.'; if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(em)) return 'Format email tidak valid.';
        if(ph && !/^[0-9+\-\s]{8,20}$/.test(ph)) return 'Nomor WhatsApp tidak valid. Gunakan angka, contoh 08123456789.';
        if(p.length<8) return 'Password minimal 8 karakter.'; if(p!==c) return 'Password dan konfirmasi password tidak sama. Periksa kembali.'; return ''; }
      function next(){ var m=problem(); err.hidden=!m; err.textContent=m; if(!m) show(2); }
      document.getElementById('nextStep').addEventListener('click',next); document.getElementById('prevStep').addEventListener('click',function(){ show(1); });
      f.addEventListener('submit',function(e){ if(cur===1){ e.preventDefault(); next(); } });
      show(cur); })();
    document.getElementById('requestOtp').addEventListener('click',async function(){
      var status=document.getElementById('otpStatus'), b=this, email=document.getElementById('email').value.trim();
      if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)){status.textContent='Isi email akun terlebih dahulu.';return;}
      b.disabled=true; status.textContent='Membuat kode…';
      try{var fd=new FormData();fd.append('purpose','register');fd.append('email',email);var res=await fetch('api/otp.php',{method:'POST',headers:{'X-CSRF':document.querySelector('meta[name=csrf]').content},body:fd,cache:'no-store'});var j=await res.json();
        if(!res.ok||!j.ok) throw new Error(j.error||'Kode belum dapat dibuat.');
        if(j.demo_code) document.getElementById('otp').value=j.demo_code; status.textContent=j.demo_code?'Kode OTP: '+j.demo_code+' · '+j.message:j.message;
      }catch(e){status.textContent=e.message||'Koneksi gagal. Coba lagi.';}finally{b.disabled=false;}
    });
    </script>
    <?php else: ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="mode" value="login">
      <label for="email">Email address</label><input type="email" id="email" name="email" required maxlength="150" autocomplete="email" placeholder="you@example.com" value="<?= e(post('email') ?: $prefill) ?>">
      <?= pw_field('password', 'Password', 'Enter your password', ['id' => 'password', 'autocomplete' => 'current-password', 'min' => '1']) ?>
      <a class="auth-forgot" href="forgot.php">Lupa password?</a>
      <button class="btn block lg" style="margin-top:18px">Log in</button>
    </form>
    <?php endif; ?>
    <p class="muted small center" style="margin-top:18px"><?= $tab === 'signup' ? 'Sudah punya akun? <a href="auth.php">Log in</a>' : 'Baru di iFragrance? <a href="auth.php?tab=signup">Buat akun</a>' ?></p>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php';
