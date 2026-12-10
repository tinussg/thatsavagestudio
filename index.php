<?php
require __DIR__ . '/app/lib.php';
send_security_headers();

$settings_seed = (require APP_DIR . '/seed.php')['settings'];
$S = function (string $k) use ($settings_seed) { return setting($k, $settings_seed[$k] ?? ''); };

$images   = all_images();
$byKey    = [];
foreach ($images as $im) $byKey[$im['file_key']] = $im;
$portfolio = array_values(array_filter($images, fn($i) => (int)$i['in_portfolio'] === 1));
$pfCount  = count($portfolio);

$hero    = slot_images('hero');
$slider  = slot_images('slider');
$teaser  = slot_images('teaser');
$artist  = slot_images('artist');
$artistImg = $artist[0] ?? ($byKey['14'] ?? $portfolio[0] ?? null);

$stats    = setting_json('stats', json_decode($settings_seed['stats'], true));
$services = setting_json('services', json_decode($settings_seed['services'], true));
$process  = setting_json('process', json_decode($settings_seed['process'], true));
$reviews  = setting_json('reviews', json_decode($settings_seed['reviews'], true));
$faqs     = setting_json('faq', json_decode($settings_seed['faq'], true));
$marquee  = $S('marquee_words');
$email    = $S('contact_email');
$ig       = $S('instagram_url');
$address  = $S('address');
$hours    = $S('hours');
$meta     = $S('meta_description');

/* styles rows: labels in fixed order, hide empty */
$labels = tag_labels();
$counts = [];
$styleImgs = [];
foreach ($portfolio as $im) {
    foreach (image_tags($im) as $t) {
        $counts[$t] = ($counts[$t] ?? 0) + 1;
        if (count($styleImgs[$t] ?? []) < 4) $styleImgs[$t][] = $im['file_key'];
    }
}
$stylesOut = [];
foreach ($labels as $slug => $name) {
    if (!empty($counts[$slug])) $stylesOut[] = ['slug' => $slug, 'name' => $name, 'count' => $counts[$slug], 'imgs' => $styleImgs[$slug]];
}

$menuImg = function (int $i) use ($portfolio, $slider, $artistImg, $pfCount): string {
    $im = $portfolio[$i] ?? $slider[0] ?? $artistImg ?? null;
    return $im ? img_url($im, 800) : 'assets/img/logo-mark.webp';
};

$manifest = array_map('manifest_entry', $images);
$pageData = [
    'images'  => $manifest,
    'slider'  => array_map(fn($i) => $i['file_key'], $slider),
    'teaser'  => array_map(fn($i) => $i['file_key'], $teaser),
    'styles'  => $stylesOut,
    'email'   => $email,
    'menuImgs' => [],
];
foreach (array_slice($portfolio, 0, 6) as $pi) $pageData['menuImgs'][] = img_url($pi, 800);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>That Savage Studio — Black &amp; Grey Realism Tattoos, Pretoria</title>
  <meta name="description" content="<?= e($meta) ?>">
  <meta property="og:title" content="That Savage Studio">
  <meta property="og:description" content="<?= e($S('hero_tagline')) ?>">
  <meta property="og:type" content="website">
  <meta property="og:image" content="assets/img/logo-1080.jpg">
  <meta name="theme-color" content="#0b0b0b">
  <link rel="icon" type="image/png" sizes="32x32" href="assets/img/favicon-32.png">
  <link rel="apple-touch-icon" href="assets/img/favicon-180.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Anton&family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400;1,500&family=Space+Grotesk:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/styles.css">
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "TattooParlor",
    "name": "That Savage Studio",
    "description": <?= js_json($meta) ?>,
    "image": "assets/img/logo-1080.jpg",
    "address": { "@type": "PostalAddress", "addressLocality": "Pretoria", "addressRegion": "Gauteng", "addressCountry": "ZA" },
    "email": <?= js_json($email) ?>,
    "sameAs": [<?= js_json($ig) ?>]
  }
  </script>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>
  <div class="grain" aria-hidden="true"></div>

  <div class="loader" id="loader" hidden aria-hidden="true">
    <img src="assets/img/logo-mark.webp" alt="" width="791" height="441">
    <span class="loader-count" id="loaderCount">0</span>
  </div>

  <header class="site-header" id="siteHeader">
    <a href="index.php" class="header-logo" aria-label="That Savage Studio — home">
      <img src="assets/img/logo-mark.webp" alt="" width="88" height="49">
    </a>
    <div class="header-right">
      <a href="#book" class="btn btn-pill">Book</a>
      <button class="menu-btn" id="menuBtn" aria-expanded="false" aria-controls="fullMenu" aria-label="Open menu">Menu</button>
    </div>
  </header>

  <div class="full-menu" id="fullMenu" role="dialog" aria-modal="true" aria-label="Menu" hidden>
    <div class="menu-inner">
      <nav class="menu-links" aria-label="Menu">
        <a href="#work" data-img="<?= e($menuImg(0)) ?>">Work</a>
        <a href="work.php" data-img="<?= e($menuImg(0)) ?>">Portfolio</a>
        <a href="#artist" data-img="<?= e($menuImg(1)) ?>">Artist</a>
        <a href="#services" data-img="<?= e($menuImg(2)) ?>">Services</a>
        <a href="#reviews" data-img="<?= e($menuImg(3)) ?>">Reviews</a>
        <a href="#book" data-img="<?= e($menuImg($pfCount - 1)) ?>">Book</a>
      </nav>
      <div class="menu-preview" aria-hidden="true"><img id="menuPreviewImg" src="" alt=""></div>
    </div>
    <div class="menu-foot">
      <a href="<?= e($ig) ?>" rel="noopener">Instagram</a>
      <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
      <span><?= e(str_replace("\n", ', ', $address)) ?></span>
    </div>
  </div>

  <main id="main">
    <section class="hero" id="top">
      <div class="hero-slides" aria-hidden="true">
        <?php foreach ($hero as $i => $im): ?>
        <img class="hero-slide<?= $i === 0 ? ' is-active' : '' ?>" src="<?= e(img_url($im, 1600)) ?>" alt="" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
        <?php endforeach; ?>
      </div>
      <div class="hero-shade" aria-hidden="true"></div>
      <h1 class="hero-word" id="heroWord" aria-hidden="true">SAVAGE</h1>
      <div class="hero-inner">
        <img class="hero-logo" src="assets/img/logo-mark.webp" alt="That Savage Studio" width="791" height="441" fetchpriority="high" decoding="async">
        <p class="hero-tag"><?= e($S('hero_tagline')) ?></p>
        <div class="hero-ctas">
          <a href="#work" class="btn btn-pill">View the work</a>
          <a href="#book" class="btn btn-pill btn-ghost">Book a consult</a>
        </div>
      </div>
      <div class="scroll-hint" aria-hidden="true"><span></span></div>
    </section>

    <div class="marquee" aria-hidden="true">
      <div class="marquee-track">
        <span><?= e($marquee) ?></span>
        <span><?= e($marquee) ?></span>
      </div>
    </div>

    <section class="selected" id="work">
      <div class="title-meta"><span>(01)</span><span><?= count($slider) < 10 ? '0' . count($slider) : count($slider) ?> pieces</span></div>
      <h2 class="big-title mask-reveal"><span>Selected Work</span></h2>
      <div class="slider" id="slider" tabindex="0" aria-roledescription="carousel" aria-label="Selected work">
        <div class="slider-track" id="sliderTrack"></div>
      </div>
      <div class="slider-ui">
        <button class="slider-btn" id="slPrev" aria-label="Previous piece">←</button>
        <span class="slider-counter" id="slCounter">01 / <?= count($slider) < 10 ? '0' . count($slider) : count($slider) ?></span>
        <button class="slider-btn" id="slNext" aria-label="Next piece">→</button>
        <div class="slider-bar"><span id="slBar"></span></div>
      </div>
    </section>

    <section class="styles-index" id="styles">
      <div class="title-meta"><span>(02)</span><span><?= count($stylesOut) < 10 ? '0' . count($stylesOut) : count($stylesOut) ?> styles</span></div>
      <h2 class="big-title mask-reveal"><span>Styles</span></h2>
      <ul class="style-list" id="styleList"></ul>
      <div class="cursor-img" id="cursorImg" aria-hidden="true"><img src="" alt=""></div>
    </section>

    <section class="teaser">
      <div class="title-meta"><span>(03)</span><span><?= $pfCount ?> total</span></div>
      <h2 class="big-title mask-reveal"><span>More Pieces</span></h2>
      <div class="teaser-grid" id="teaserGrid"></div>
      <a class="teaser-cta" href="work.php">View full portfolio <em>(<?= $pfCount ?>)</em></a>
    </section>

    <section class="artist" id="artist">
      <div class="title-meta"><span>(04)</span><span>The studio</span></div>
      <h2 class="big-title mask-reveal"><span>The Artist</span></h2>
      <div class="artist-spread">
        <div class="artist-media reveal-img">
          <?php if ($artistImg): ?>
          <img src="<?= e(img_url($artistImg, 800)) ?>" srcset="<?= e(img_url($artistImg, 800)) ?> 800w, <?= e(img_url($artistImg, 1600)) ?> <?= min((int)$artistImg['w'], 1600) ?>w" sizes="(max-width:800px) 90vw, 45vw" alt="<?= e(image_alt($artistImg)) ?>" width="<?= (int)$artistImg['w'] ?>" height="<?= (int)$artistImg['h'] ?>" loading="lazy" decoding="async" style="background-color:<?= e($artistImg['color']) ?>">
          <?php endif; ?>
        </div>
        <div class="artist-copy">
          <p class="artist-name"><?= e($S('artist_name')) ?></p>
          <blockquote class="pull-quote">&ldquo;<?= e($S('artist_quote')) ?>&rdquo;</blockquote>
          <?php foreach (preg_split('/\n\s*\n/', trim($S('artist_bio'))) as $para): ?>
          <p><?= e($para) ?></p>
          <?php endforeach; ?>
          <img class="artist-sign" src="assets/img/logo-mark.webp" alt="That Savage Studio" width="120" height="67" loading="lazy" decoding="async">
          <dl class="stats">
            <?php foreach ($stats as $st): ?>
            <div><dt><?= e($st['value']) ?></dt><dd><?= e($st['label']) ?></dd></div>
            <?php endforeach; ?>
          </dl>
        </div>
      </div>
    </section>

    <section class="services" id="services">
      <div class="title-meta"><span>(05)</span><span>Rates in ZAR</span></div>
      <h2 class="big-title mask-reveal"><span>Services</span></h2>
      <ul class="service-list">
        <?php foreach ($services as $sv): ?>
        <li class="service" data-service="<?= e($sv['service'] ?? $sv['name']) ?>">
          <div class="service-top"><h3><?= e($sv['name']) ?></h3><span class="service-price"><?= e($sv['price']) ?></span></div>
          <p><?= e($sv['desc']) ?></p>
          <div class="service-meta"><span><?= e($sv['duration']) ?></span><button class="btn btn-line book-this" type="button">Book this</button></div>
        </li>
        <?php endforeach; ?>
      </ul>
    </section>

    <section class="process" id="process">
      <div class="title-meta"><span>(06)</span><span><?= count($process) < 10 ? '0' . count($process) : count($process) ?> steps</span></div>
      <h2 class="big-title mask-reveal"><span>Process</span></h2>
      <ol class="steps">
        <?php foreach ($process as $i => $p): ?>
        <li class="step reveal"><span class="step-num"><?= sprintf('%02d', $i + 1) ?></span><h3><?= e($p['title']) ?></h3><p><?= e($p['desc']) ?></p></li>
        <?php endforeach; ?>
      </ol>
    </section>

    <section class="reviews" id="reviews">
      <div class="title-meta"><span>(07)</span><span>Placeholder</span></div>
      <h2 class="big-title mask-reveal"><span>Reviews</span></h2>
      <ul class="review-row">
        <?php foreach ($reviews as $rv): ?>
        <li class="review"><span class="stars"><?= str_repeat('★', max(1, min(5, (int)$rv['stars']))) ?></span><p>&ldquo;<?= e($rv['quote']) ?>&rdquo;</p><footer>— <?= e($rv['name']) ?><?= $rv['piece'] !== '' ? ', ' . e($rv['piece']) : '' ?></footer></li>
        <?php endforeach; ?>
      </ul>
    </section>

    <section class="faq" id="faq">
      <div class="title-meta"><span>(08)</span><span>FAQ</span></div>
      <h2 class="big-title mask-reveal"><span>Good to Know</span></h2>
      <div class="faq-list">
        <?php foreach ($faqs as $f): ?>
        <details><summary><?= e($f['q']) ?></summary><p><?= e($f['a']) ?></p></details>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="booking" id="book">
      <div class="title-meta"><span>(09)</span><span>Bookings open</span></div>
      <h2 class="big-title mask-reveal"><span>Let&rsquo;s make</span><span>something savage.</span></h2>
      <p class="booking-sub">Tell us about the piece. We&rsquo;ll reply within a few days.</p>
      <form id="bookForm" class="book-form" novalidate>
        <div class="field">
          <label for="f-name">Name *</label>
          <input id="f-name" name="name" type="text" required autocomplete="name">
          <p class="err" id="err-name" hidden>Please enter your name.</p>
        </div>
        <div class="field">
          <label for="f-email">Email *</label>
          <input id="f-email" name="email" type="email" required autocomplete="email">
          <p class="err" id="err-email" hidden>Please enter a valid email address.</p>
        </div>
        <div class="field">
          <label for="f-phone">Phone</label>
          <input id="f-phone" name="phone" type="tel" autocomplete="tel">
        </div>
        <div class="field">
          <label for="f-service">Service</label>
          <select id="f-service" name="service">
            <option value="">General enquiry</option>
            <?php foreach ($services as $sv): ?>
            <option><?= e($sv['service'] ?? $sv['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="f-placement">Placement *</label>
          <input id="f-placement" name="placement" type="text" required placeholder="e.g. left forearm">
          <p class="err" id="err-placement" hidden>Where on the body?</p>
        </div>
        <div class="field">
          <label for="f-size">Approx. size *</label>
          <select id="f-size" name="size" required>
            <option value="">Choose…</option>
            <option>Small (under 10cm)</option>
            <option>Medium (10–20cm)</option>
            <option>Large / half sleeve</option>
            <option>Full sleeve / back piece</option>
          </select>
          <p class="err" id="err-size" hidden>Pick a rough size.</p>
        </div>
        <div class="field field-full">
          <label for="f-ref">Reference link</label>
          <input id="f-ref" name="ref" type="url" placeholder="https://…">
        </div>
        <div class="field field-full">
          <label for="f-desc">Describe the piece *</label>
          <textarea id="f-desc" name="desc" rows="5" required></textarea>
          <p class="err" id="err-desc" hidden>A sentence or two helps a lot.</p>
        </div>
        <div class="field-full form-foot">
          <button type="submit" class="btn btn-pill">Send request</button>
          <p class="form-note">Opens your mail app — <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p>
        </div>
      </form>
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

  <a href="#book" class="sticky-book" id="stickyBook" hidden>Book a session</a>

  <footer class="site-footer">
    <div class="footer-cols">
      <div>
        <p class="label">Studio</p>
        <p><?= nl2br(e($address)) ?><br><br><?= nl2br(e($hours)) ?></p>
      </div>
      <div>
        <p class="label">Explore</p>
        <p><a href="#work">Work</a><br><a href="work.php">Portfolio</a><br><a href="#artist">Artist</a><br><a href="#services">Services</a></p>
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
