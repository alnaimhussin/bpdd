<?php
/**
 * ========================================================================
 * FILE:        auth/login.php
 * PROJECT:     BPDD - Basilan Provincial Development Data Bank
 * DESCRIPTION: The sign-in page, laid out exactly as PENMS's own
 *              (www/penms, app/Views/auth/login.php): the same card, brand
 *              panel, fields, phone paddings and SweetAlert behaviour, on
 *              BPDD's own wording. Kept in step with PENMS so the two
 *              systems look like one family.
 *
 *              The field is "username" and accepts either the account's
 *              username or its e-mail address (UserModel::findActiveByLogin).
 * LOCATION:    app/Views/auth/
 * ========================================================================
 */

// Read once: a flash message is consumed as it is read.
$flashSuccess = session()->getFlashdata('success');
$flashError   = session()->getFlashdata('error');
$flashErrors  = session()->getFlashdata('errors');
$flashMessage = session()->getFlashdata('message');
$assetUrl = static function (string $relative): string {
    $stamp = 0;
    foreach ([FCPATH, ROOTPATH] as $base) {
        $file = $base . $relative;
        if (is_file($file)) {
            $stamp = max($stamp, (int) filemtime($file));
        }
    }

    return base_url($relative) . '?v=' . ($stamp ?: '1');
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>BPDD | Log in</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="<?= base_url('img/seal_128x128.png') ?>">
  <link rel="stylesheet" href="<?= $assetUrl('assets/vendor/font-awesome/css/fontawesome.min.css') ?>">
  <link rel="stylesheet" href="<?= $assetUrl('assets/vendor/font-awesome/css/solid.min.css') ?>">
  <link rel="stylesheet" href="<?= $assetUrl('assets/vendor/font/source-sans-pro.css') ?>">

  <style>
    * { box-sizing: border-box; }

    /* margin: 0 - the browser's own 8px on the body, added to a 100vh page, is what leaves
       sixteen spare pixels and therefore a scrollbar on a page that has nothing to scroll. */
    body {
      margin: 0;
      background: #eef2f6;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: 'Source Sans Pro', sans-serif;
      padding: 20px;
    }

    .login-card {
      width: 100%;
      max-width: 880px;
      background: #fff;
      border-radius: 20px;
      box-shadow: 0 25px 60px rgba(185, 28, 28, 0.18);
      overflow: hidden;
      display: flex;
      min-height: 560px;
    }

    /* ---------------- LEFT: brand panel ---------------- */
    .panel-brand {
      flex: 0 0 42%;
      background: linear-gradient(160deg, #450a0a 0%, #991b1b 55%, #b91c1c 100%);
      color: #fff;
      padding: 44px 36px;
      display: flex;
      flex-direction: column;
      position: relative;
    }

    .brand-top { display: flex; align-items: center; gap: 12px; }
    .brand-top img {
      width: 46px; height: 46px; border-radius: 50%;
      background: #fff; padding: 3px;
    }
    .brand-top span {
      font-size: 0.95rem; font-weight: 700; letter-spacing: 0.3px;
      line-height: 1.3;
    }

    .brand-mid { margin-top: auto; margin-bottom: auto; }
    .brand-mid h1 {
      font-size: 1.9rem; font-weight: 700; margin: 0 0 14px;
      letter-spacing: -0.01em;
    }
    .brand-mid p {
      font-size: 0.95rem; line-height: 1.6; color: rgba(255,255,255,0.82);
      margin: 0 0 30px; max-width: 30ch;
    }

    .brand-attribution {
      font-size: 0.76rem; line-height: 1.5; color: rgba(255,255,255,0.72);
      margin: 0 0 10px; padding-top: 18px;
      border-top: 1px solid rgba(255,255,255,0.18);
    }

    .brand-footer {
      font-size: 0.78rem; color: rgba(255,255,255,0.6);
    }

    /* ---------------- RIGHT: form panel ---------------- */
    .panel-form {
      flex: 1;
      padding: 48px 48px 36px;
      display: flex;
      flex-direction: column;
    }

    .form-title { font-size: 1.5rem; font-weight: 700; color: #1c1917; margin: 0 0 6px; }
    .form-subtitle { font-size: 0.9rem; color: #78716c; margin: 0 0 30px; }

    .field { margin-bottom: 18px; }
    .field-shell {
      display: flex;
      align-items: stretch;
      border-radius: 10px;
      overflow: hidden;
      border: 1.5px solid #e6e2e0;
      background: #f9f6f5;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .field-shell:focus-within {
      border-color: #b91c1c;
      box-shadow: 0 0 0 4px rgba(185, 28, 28, 0.1);
    }
    .field-icon {
      flex: 0 0 46px;
      display: flex; align-items: center; justify-content: center;
      background: #fdebe9;
      color: #991b1b;
      font-size: 0.95rem;
    }
    .field-shell input {
      flex: 1;
      border: none;
      background: transparent;
      padding: 13px 14px;
      font-size: 0.92rem;
      color: #1c1917;
      min-width: 0;
      appearance: none;
      -webkit-appearance: none;
    }
    .field-shell input:focus { outline: none; }
    .field-shell input::placeholder { color: #a8a29e; }

    .field-toggle {
      flex: 0 0 42px;
      display: flex; align-items: center; justify-content: center;
      color: #a8a29e;
      cursor: pointer;
      font-size: 0.85rem;
    }

    .btn-login {
      width: 100%;
      padding: 14px;
      background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
      border: none;
      border-radius: 10px;
      color: #fff;
      font-size: 0.98rem;
      font-weight: 700;
      letter-spacing: 0.5px;
      cursor: pointer;
      transition: all 0.25s ease;
      box-shadow: 0 6px 18px rgba(185, 28, 28, 0.3);
      margin-top: 8px;
    }
    .btn-login:hover { transform: translateY(-2px); box-shadow: 0 8px 22px rgba(185, 28, 28, 0.4); }
    .btn-login:active { transform: translateY(0); }

    .panel-footer {
      margin-top: auto;
      padding-top: 22px;
      text-align: center;
      font-size: 0.78rem;
      color: #a8a29e;
    }
    .panel-footer a { color: #b91c1c; text-decoration: none; font-weight: 600; }
    .panel-footer a:hover { text-decoration: underline; }

    @media (max-width: 760px) {
      .login-card { flex-direction: column; min-height: 0; }
      .panel-brand { flex: 0 0 auto; padding: 32px 28px; }
      .brand-mid { margin: 18px 0 24px; }
      .brand-mid p { max-width: none; }
      .panel-form { padding: 36px 28px 28px; }
      /* 16px in the fields: anything smaller makes an iPhone zoom in on focus. */
      .field-shell input { font-size: 16px; }
      .field-toggle { flex-basis: 48px; font-size: 1rem; }
      /* A flex item will not shrink past its longest word, so the card used to run off the
         right of a phone screen and cut the password box in half. Let it shrink and let the
         long sentences wrap. */
      .login-card, .panel-brand, .panel-form { min-width: 0; }
      .brand-top span, .brand-mid p, .brand-attribution { overflow-wrap: anywhere; }
    }
  </style>
</head>
<body>

<div class="login-card">

  <!-- LEFT: brand panel -->
  <div class="panel-brand">
    <div class="brand-top">
      <img src="<?= base_url('img/seal_128x128.png') ?>" alt="Seal of the Province of Basilan">
      <span>Provincial Government of Basilan</span>
    </div>
    <div class="brand-mid">
      <h1>BPDD</h1>
      <p>Basilan Provincial Development Data Bank &mdash; validated, source-attributed provincial development data, indicators and planning information for the Province of Basilan.</p>
    </div>
    <div class="brand-attribution">
      An official application of the Provincial Government of Basilan.
      Developed, implemented, and maintained by the Information and Communication Division (ICTD).
    </div>
    <div class="brand-footer">&copy; <?= date('Y') ?> PGB. All Rights Reserved.</div>
  </div>

  <!-- RIGHT: form panel -->
  <div class="panel-form">
    <h2 class="form-title">Sign In</h2>
    <p class="form-subtitle">Enter your credentials to access your account</p>

    <form action="<?= site_url('login') ?>" method="post" id="loginForm">
      <?= csrf_field() ?>

      <div class="field">
        <div class="field-shell">
          <span class="field-icon"><i class="fas fa-user"></i></span>
          <input type="text" name="username" id="username" placeholder="Username or e-mail address" value="<?= esc(old('username')) ?>" required autocomplete="username" autofocus>
        </div>
      </div>

      <div class="field">
        <div class="field-shell">
          <span class="field-icon"><i class="fas fa-lock"></i></span>
          <input type="password" name="password" id="password" placeholder="Password" required autocomplete="current-password">
          <span class="field-toggle" onclick="togglePassword()"><i class="fas fa-eye"></i></span>
        </div>
      </div>

      <button type="submit" class="btn-login" id="btnLogin">
        <i class="fas fa-sign-in-alt" style="margin-right:6px;"></i> Sign In
      </button>
    </form>

    <div class="panel-footer">
      Provincial Government of Basilan &middot; BPDD<br>
      <a href="<?= site_url('published-tables') ?>">Browse published data tables</a><br>
      <span style="font-size:0.72rem;">Contact your BPDD administrator if you cannot sign in.</span>
    </div>
  </div>

</div>

<!-- The pop-up that says why a sign-in was refused -->
<script src="<?= $assetUrl('assets/vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>
<script>
  function togglePassword() {
    var input = document.getElementById('password');
    var icon = document.querySelector('.field-toggle i');

    if (input.type === 'password') {
      input.type = 'text';
      icon.classList.remove('fa-eye');
      icon.classList.add('fa-eye-slash');
    } else {
      input.type = 'password';
      icon.classList.remove('fa-eye-slash');
      icon.classList.add('fa-eye');
    }
  }

  <?php if ($flashSuccess !== null): ?>
  Swal.fire({
    title: 'Done',
    text: <?= json_encode((string) $flashSuccess) ?>,
    icon: 'success',
    confirmButtonColor: '#b91c1c'
  });
  <?php elseif ($flashError !== null): ?>
  Swal.fire({
    title: 'Cannot sign in',
    text: <?= json_encode((string) $flashError) ?>,
    icon: 'error',
    confirmButtonColor: '#b91c1c'
  });
  <?php elseif ($flashMessage !== null): ?>
  Swal.fire({
    title: 'Notice',
    text: <?= json_encode((string) $flashMessage) ?>,
    icon: 'info',
    confirmButtonColor: '#b91c1c'
  });
  <?php elseif (!empty($flashErrors)): ?>
  Swal.fire({
    title: 'Please check your entry',
    html: <?= json_encode(implode('<br>', array_map('esc', (array) $flashErrors))) ?>,
    icon: 'warning',
    confirmButtonColor: '#b91c1c'
  });
  <?php endif; ?>
</script>

</body>
</html>
