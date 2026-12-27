<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'index.php');
}

$errors = [];
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $emailValue = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Masukkan alamat email yang valid.';
    }
    if ($password === '') {
        $errors[] = 'Kata sandi wajib diisi.';
    }

    if (empty($errors)) {
        $conn = db();
        $stmt = $conn->prepare('SELECT id, nama, email, password, role FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $emailValue);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            login_user($user);
            set_flash('success', 'Selamat datang kembali di ZEN COFFEE, ' . $user['nama'] . '.');
            redirect($user['role'] === 'admin' ? 'admin/index.php' : 'pages/catalog.php');
        } else {
            $errors[] = 'Email atau kata sandi tidak sesuai. Periksa kembali lalu coba lagi.';
        }
    }
}

$pageTitle = 'Login Akun';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-block">
  <div class="container">
    <div class="form-card">
      <span class="badge badge-yellow" style="margin-bottom: 0.75rem;">AKSES ANGGOTA ZEN COFFEE</span>
      <h1 style="font-size: 2rem; font-weight: 900; margin-bottom: 0.5rem;">Login ke ZEN COFFEE</h1>
      <p style="color: var(--muted); margin-bottom: 1.4rem;">
        Masuk untuk memesan kopi favorit, memilih ukuran dan topping, serta memantau status pesanan Anda.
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
          <label class="form-label" for="login-email">Alamat Email</label>
          <input
            class="form-control"
            id="login-email"
            name="email"
            type="email"
            value="<?= e($emailValue) ?>"
            required
            autocomplete="email"
            spellcheck="false"
            placeholder="nama@email.com…"
          >
        </div>

        <div class="form-group">
          <label class="form-label" for="login-password">Kata Sandi</label>
          <input
            class="form-control"
            id="login-password"
            name="password"
            type="password"
            required
            autocomplete="current-password"
            placeholder="Masukkan kata sandi…"
          >
        </div>

        <button type="submit" class="btn btn-primary btn-block">Login Sekarang</button>
      </form>

      <div style="margin-top: 1.35rem; padding-top: 1rem; border-top: var(--border-sm); font-size: 0.92rem;">
        Belum punya akun pelanggan?
        <a href="<?= e(url('auth/register.php')) ?>" style="font-weight: 700; text-decoration: underline;">Daftar di sini</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
