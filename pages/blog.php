<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$articles = [
    [
        'tag' => 'Espresso 101',
        'date' => '10 Des 2026',
        'read' => '4 menit',
        'title' => 'Kenapa Oat Milk Jadi Favorit di Bar Kami',
        'image' => 'assets/uploads/zen_oat_flat_white.jpg',
        'excerpt' => 'Susu oat memberi tekstur lembut dan rasa gurih yang membiarkan karakter biji kopi tetap menonjol.',
        'body' => 'Susu oat memiliki kandungan lemak nabati yang cukup untuk menghasilkan microfoam stabil, sehingga latte art tetap tajam dan rasa kopi tidak tertutup. Di ZEN COFFEE kami memilih oat milk yang tidak terlalu manis agar karamel alami dari espresso Gayo tetap terasa. Coba di Zen Oat Flat White atau Butterscotch Sea Salt Latte.',
    ],
    [
        'tag' => 'Teh & Botanikal',
        'date' => '03 Des 2026',
        'read' => '3 menit',
        'title' => 'Seremonial Matcha vs Hojicha: Apa Bedanya?',
        'image' => 'assets/uploads/zen_kyoto_matcha.png',
        'excerpt' => 'Dua wajah teh hijau Jepang: matcha yang grassy dan creamy, hojicha yang nutty dan low-caffeine.',
        'body' => 'Matcha dibuat dari daun teh hijau yang ditumbuk halus sehingga seluruh nutrisinya ikut diminum, menghasilkan warna hijau cerah dengan rasa vegetal dan creamy. Hojicha dibuat dari daun teh yang dipanggang, sehingga warnanya kecokelatan dan aromanya karamel-nutty. Cocok untuk sore hari karena kandungan kafeinnya lebih rendah.',
    ],
    [
        'tag' => 'Brew Guide',
        'date' => '25 Nov 2026',
        'read' => '5 menit',
        'title' => 'V60 Pour Over: Menyeduh Kopi dengan Sabar',
        'image' => 'assets/uploads/zen_v60_pourover.jpg',
        'excerpt' => 'Manual brew bukan soal cepat. Ini soal memberi ruang bagi biji kopi untuk bercerita.',
        'body' => 'V60 Pour Over memakai filter kertas dan tuangan air bertahap. Rasio yang kami gunakan di bar adalah 1:15 dengan air bersuhu 92–93°C. Mulai dengan bloom selama 30 detik, lalu tuang perlahan melingkar. Hasilnya adalah cangkir yang bersih dengan aroma bunga dan buah yang khas dari biji single origin.',
    ],
    [
        'tag' => 'Racikan Musiman',
        'date' => '18 Nov 2026',
        'read' => '3 menit',
        'title' => 'Cold Brew Tonic Yuzu: Perpaduan Berani untuk Siang Panas',
        'image' => 'assets/uploads/zen_cold_brew_yuzu.jpg',
        'excerpt' => 'Cold brew 12 jam dijodohkan dengan tonic dan sentuhan citrus yuzu — menyegarkan sekaligus pahitnya elegan.',
        'body' => 'Cold brew kami diseduh dingin selama 12 jam untuk menekan keasaman dan memunculkan rasa cokelat lembut. Ketika dicampur tonic dan yuzu, muncul lapisan rasa: pahit getir yang ringan, asam segar, dan bubbles halus yang membuatnya ringan diminum di siang hari. Versi ini paling enak diminum langsung saat disajikan.',
    ],
    [
        'tag' => 'Coffee & Mood',
        'date' => '09 Nov 2026',
        'read' => '4 menit',
        'title' => 'Mengapa Ritual Ngopi Mempengaruhi Mood Harian',
        'image' => 'assets/uploads/zen_hero_coffee.jpg',
        'excerpt' => 'Lebih dari sekadar kafein, momen menyeduh dan menikmati kopi membantu kita berhenti sejenak.',
        'body' => 'Penelitian menunjukkan bahwa ritual — mulai dari memilih biji, menuang air, hingga menyeruput perlahan — memberi efek menenangkan yang mirip meditasi ringan. Di ZEN COFFEE kami merancang bar dan menu agar setiap kunjungan terasa seperti jeda kecil dari kesibukan: tempat duduk yang nyaman, aroma biji segar, dan minuman yang diracik khusus untukmu.',
    ],
];

$pageTitle = 'Blog & Journal';
$activeNav = 'blog';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-hero">
  <div class="container page-hero-inner">
    <nav aria-label="Breadcrumb">
      <ol class="breadcrumb">
        <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
        <li aria-current="page">Blog</li>
      </ol>
    </nav>
    <span class="eyebrow">Journal</span>
    <h1>Catatan dari <span class="accent">Balik Bar.</span></h1>
    <p>Panduan seduh, cerita racikan, dan hal-hal kecil seputar kopi yang membuat harimu lebih nikmat.</p>
    <span class="page-hero-script">Brew, sip, repeat.</span>
  </div>
</section>

<section class="page-section">
  <div class="container">
    <div class="blog-grid">
      <?php foreach ($articles as $a): ?>
        <article class="blog-card" data-reveal>
          <figure class="blog-card-media">
            <img
              src="<?= e(url($a['image'])) ?>"
              alt="<?= e($a['title']) ?>"
              width="800"
              height="600"
              loading="lazy"
              decoding="async"
            >
          </figure>
          <div class="blog-card-body">
            <div class="blog-meta">
              <span><?= e($a['tag']) ?></span>
              <span><?= e($a['date']) ?></span>
              <span><?= e($a['read']) ?></span>
            </div>
            <h2><?= e($a['title']) ?></h2>
            <p><?= e($a['excerpt']) ?></p>
            <details>
              <summary>Baca Selengkapnya</summary>
              <p><?= e($a['body']) ?></p>
            </details>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <blockquote class="blog-quote" data-reveal>
      <p>“Good coffee doesn’t ask for attention. It simply makes the rest of your day feel lighter.”</p>
      <cite>— Barista Notes, ZEN COFFEE Samarinda</cite>
    </blockquote>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
