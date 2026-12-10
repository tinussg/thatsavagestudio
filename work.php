<?php
require __DIR__ . '/app/lib.php';
send_security_headers();

$settings_seed = (require APP_DIR . '/seed.php')['settings'];
$S = function (string $k) use ($settings_seed) { return setting($k, $settings_seed[$k] ?? ''); };

$portfolio = portfolio_images();
$pfCount   = count($portfolio);
$email     = $S('contact_email');
$ig        = $S('instagram_url');
$address   = $S('address');
$hours     = $S('hours');
$meta      = 'Full portfolio — ' . $pfCount . ' pieces by That Savage Studio, Pretoria. Black & grey realism, colour work, portraits, religious, animals, sleeves.';

$menuImg = function (int $i) use ($portfolio, $pfCount): string {
    $im = $portfolio[$i] ?? null;
    return $im ? img_url($im, 800) : 'assets/img/logo-mark.webp';
};

$manifest = array_map('manifest_entry', $portfolio);
$pageData = [
    'images' => $manifest,
    'styles' => [],
    'email'  => $email,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portfolio — That Savage Studio</title>
  <meta name="description" content="<?= e($meta) ?>">
  <meta property="og:title" content="That Savage Studio — Portfolio">
  <meta property="og:image" content="assets/img/logo-1080.jpg">
  <meta name="theme-color" content="#0b0b0b">
  <link rel="icon" type="image/png" sizes="32x32" href="assets/img/favicon-32.png">
  <link rel="apple-touch-icon" href="assets/img/favicon-180.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Anton&family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400;1,500&family=Space+Grotesk:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>
  <div class="grain" aria-hidden="true"></div>

  <header class="site-header" id="siteHeader">
    <a href="index.php" class="header-logo" aria-label="That Savage Studio — home">
      <img src="assets/img/logo-mark.webp" alt="" width="88" height="49">
    </a>
    <div class="header-right">
      <a href="index.php#book" class="btn btn-pill">Book</a>
      <button class="menu-btn" id="menuBtn" aria-expanded="false" aria-controls="fullMenu" aria-label="Open menu">Menu</button>
    </div>
  </header>

  <div class="full-menu" id="fullMenu" role="dialog" aria-modal="true" aria-label="Menu" hidden>
    <div class="menu-inner">
      <nav class="menu-links" aria-label="Menu">
        <a href="index.php#work" data-img="<?= e($menuImg(0)) ?>">Work</a>
        <a href="work.php" data-img="<?= e($menuImg(1)) ?>">Portfolio</a>
        <a href="index.php#artist" data-img="<?= e($menuImg(2)) ?>">Artist</a>
        <a href="index.php#services" data-img="<?= e($menuImg(3)) ?>">Services</a>
        <a href="index.php#reviews" data-img="<?= e($menuImg(4)) ?>">Reviews</a>
        <a href="index.php#book" data-img="<?= e($menuImg($pfCount - 1)) ?>">Book</a>
      </nav>
      <div class="menu-preview" aria-hidden="true"><img id="menuPreviewImg" src="" alt=""></div>
    </div>
    <div class="menu-foot">
      <a href="<?= e($ig) ?>" rel="noopener">Instagram</a>
      <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
      <span><?= e(str_replace("\n", ', ', $address)) ?></span>
    </div>
  </div>

  <main id="main" class="portfolio">
    <section class="portfolio-head">
      <div class="title-meta"><span>(*)</span><span id="pfCount"><?= $pfCount ?> pieces</span></div>
      <h1 class="big-title mask-reveal"><span>Portfolio</span></h1>

      <div class="pf-controls">
        <div class="chips" id="chips" role="group" aria-label="Filter by style"></div>
        <div class="layout-toggle" role="group" aria-label="Layout">
          <button id="layGrid" type="button" aria-pressed="true">Grid</button>
          <button id="layMasonry" type="button" aria-pressed="false">Masonry</button>
        </div>
      </div>

      <div class="pf-grid" id="pfGrid"></div>
    </section>

    <section class="cta-band">
      <h2 class="big-title"><span>Ready when you are.</span></h2>
      <a href="index.php#book" class="btn btn-pill">Book a session</a>
    </section>
  </main>

  <div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Image viewer" hidden>
    <button class="lb-close" id="lbClose" aria-label="Close">×</button>
    <button class="lb-prev" id="lbPrev" aria-label="Previous image">‹</button>
    <figure class="lb-stage">
      <img id="lbImg" src="" alt="">
      <figcaption id="lbCounter" class="lb-counter"></figcaption>
    </figure>
    <button class="lb-next" id="lbNext" aria-label="Next image">›</button>
  </div>

  <footer class="site-footer">
    <div class="footer-cols">
      <div>
        <p class="label">Studio</p>
        <p><?= nl2br(e($address)) ?><br><br><?= nl2br(e($hours)) ?></p>
      </div>
      <div>
        <p class="label">Explore</p>
        <p><a href="index.php#work">Work</a><br><a href="work.php">Portfolio</a><br><a href="index.php#artist">Artist</a><br><a href="index.php#services">Services</a></p>
      </div>
      <div>
        <p class="label">Follow</p>
        <p><a href="<?= e($ig) ?>" rel="noopener">Instagram</a><br>
        <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p>
      </div>
    </div>
    <p class="copyright">© <span id="year"></span> That Savage Studio. All rights reserved.</p>
    <p class="footer-word" aria-hidden="true">That Savage Studio</p>
  </footer>

  <script>window.PAGE_DATA = <?= js_json($pageData) ?>;</script>
  <script src="assets/js/main.js"></script>
</body>
</html>
