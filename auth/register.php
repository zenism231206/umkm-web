<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'index.php');
}

$errors = [];
$nama = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $nama = trim((string) ($_POST['nama'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['password_confirm'] ?? '');

    if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
        $errors[] = 'Nama lengkap wajib 3 hingga 100 karakter.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Masukkan alamat email yang valid.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Kata sandi minimal 8 karakter.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Konfirmasi kata sandi tidak cocok.';
    }

    if (empty($errors)) {
        $conn = db();
        $check = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->bind_param('s', $email);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $check->close();

        if ($exists) {
            $errors[] = 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'customer';
            $stmt = $conn->prepare('INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $nama, $email, $hash, $role);
            $stmt->execute();
            $newId = (int) $stmt->insert_id;
            $stmt->close();

            login_user([
                'id' => $newId,
                'nama' => $nama,
                'email' => $email,
                'role' => $role,
            ]);

            set_flash('success', 'Akun ZEN COFFEE Anda berhasil dibuat. Selamat menikmati racikan kami!');
            redirect('pages/catalog.php');
        }
    }
}

$pageTitle = 'Daftar Pelanggan';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-block">
  <div class="container">
    <div class="form-card">
      <span class="badge badge-black" style="margin-bottom: 0.75rem;">PELANGGAN BARU</span>
      <h1 style="font-size: 2rem; font-weight: 900; margin-bottom: 0.5rem;">Gabung Klub ZEN COFFEE</h1>
      <p style="color: var(--muted); margin-bottom: 1.4rem;">
        Buat akun untuk memesan Dine In, Take Away, atau Delivery serta memantau proses racikan minuman Anda.
      </p>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error" style="margin-bottom: 1.25rem; display: block;">
          <ul style="margin: 0; padding-left: 1.2rem;">
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" class="form-stack">
        <?= csrf_field() ?>

        <div class="form-group">
          <label class="form-label" for="reg-nama">Nama Lengkap</label>
          <input
            class="form-control"
            id="reg-nama"
            name="nama"
            type="text"
            value="<?= e($nama) ?>"
            required
            minlength="3"
            autocomplete="name"
            placeholder="Nama lengkap Anda…"
          >
        </div>

        <div class="form-group">
          <label class="form-label" for="reg-email">Alamat Email</label>
          <input
            class="form-control"
            id="reg-email"
            name="email"
            type="email"
            value="<?= e($email) ?>"
            required
            autocomplete="email"
            spellcheck="false"
            placeholder="nama@email.com…"
          >
        </div>

        <div class="form-group">
          <label class="form-label" for="reg-pass">Kata Sandi</label>
          <input
            class="form-control"
            id="reg-pass"
            name="password"
            type="password"
            required
            minlength="8"
            autocomplete="new-password"
            placeholder="Minimal 8 karakter…"
          >
        </div>

        <div class="form-group">
          <label class="form-label" for="reg-pass-confirm">Konfirmasi Kata Sandi</label>
          <input
            class="form-control"
            id="reg-pass-confirm"
            name="password_confirm"
            type="password"
            required
            minlength="8"
            autocomplete="new-password"
            placeholder="Ulangi kata sandi…"
          >
        </div>

        <button type="submit" class="btn btn-primary btn-block">Buat Akun Sekarang</button>
      </form>

      <div style="margin-top: 1.35rem; padding-top: 1rem; border-top: var(--border-sm); font-size: 0.92rem;">
        Sudah punya akun?
        <a href="<?= e(url('auth/login.php')) ?>" style="font-weight: 700; text-decoration: underline;">Login di sini</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
