<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/lib.php';
send_security_headers(true);
start_session();

$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$msg = '';

/* ---------- login / logout ---------- */
if (($_GET['logout'] ?? '') === '1' && $_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
    session_unset(); session_destroy();
    header('Location: /admin/'); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_user']) && !csrf_check()) {
    $msg = 'Session expired. Please try again.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_user'])) {
    ensure_login_attempts_schema();
    $p = db();
    $now = time();
    $uname = strtolower(trim((string)$_POST['login_user']));
    $p->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([$now - 86400]);
    // record first, then count (incl. this row) so parallel requests can't slip past the limit
    $p->prepare('INSERT INTO login_attempts (ip, username, attempted_at) VALUES (?,?,?)')->execute([$ip, substr($uname, 0, 64), $now]);
    $byIp = $p->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > ?');
    $byIp->execute([$ip, $now - 900]);
    $byUser = $p->prepare('SELECT COUNT(*) FROM login_attempts WHERE username = ? AND attempted_at > ?');
    $byUser->execute([substr($uname, 0, 64), $now - 900]);
    if ((int)$byIp->fetchColumn() > 5 || (int)$byUser->fetchColumn() > 10) {
        $msg = 'Too many attempts. Try again in a few minutes.';
    } else {
        $st = $p->prepare('SELECT * FROM users WHERE username = ?');
        $st->execute([trim((string)$_POST['login_user'])]);
        $row = $st->fetch();
        $hash = $row ? (string)$row['password_hash'] : login_dummy_hash();
        $pass = (string)($_POST['login_pass'] ?? '');
        if (password_verify($pass, $hash) && $row) {
            if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $p->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $row['id']]);
            }
            $p->prepare('DELETE FROM login_attempts WHERE ip = ? OR username = ?')->execute([$ip, substr($uname, 0, 64)]);
            $p->prepare('UPDATE users SET last_login_at = ? WHERE id = ?')
              ->execute([date('Y-m-d H:i:s'), $row['id']]);
            session_regenerate_id(true);
            $_SESSION['uid'] = $row['id'];
            $_SESSION['pwfp'] = hash('sha256', $hash);
            $_SESSION['last_act'] = time();
            csrf_token();
            header('Location: /admin/'); exit;
        }
        $msg = 'Incorrect username or password.';
    }
}

$user = current_user();

$page = $_GET['page'] ?? 'images';
$images = $user ? all_images() : [];
$slots  = [];
if ($user) foreach ($images as $im) $slots[$im['id']] = image_slots((int)$im['id']);

$seed = require APP_DIR . '/seed.php';
$S = function (string $k) use ($seed) { return setting($k, $seed['settings'][$k] ?? ''); };
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex,nofollow">
<title>Admin — That Savage Studio</title>
<link rel="icon" type="image/png" sizes="32x32" href="/assets/img/favicon-32.png">
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Space+Grotesk:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/admin.css">
</head>
<body class="admin">

<?php if (!$user): ?>
<main class="login-card">
  <img src="/assets/img/logo-mark.webp" alt="That Savage Studio" width="140" height="78" style="margin:0 auto 1rem;display:block">
  <h1 class="adm-title">Admin</h1>
  <?php if ($msg): ?><p class="err"><?= e($msg) ?></p><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label>Username <input name="login_user" required autocomplete="username" autofocus></label>
    <label>Password <input name="login_pass" type="password" required autocomplete="current-password"></label>
    <button class="btn-pill" type="submit">Log in</button>
  </form>
</main>
</body></html>
<?php exit; endif; ?>

<header class="adm-bar">
  <strong class="adm-brand">SAVAGE <span>admin</span></strong>
  <nav class="adm-nav">
    <a href="/admin/?page=images"  class="<?= $page==='images'?'on':'' ?>">Images</a>
    <a href="/admin/?page=arrange" class="<?= $page==='arrange'?'on':'' ?>">Arrange</a>
    <a href="/admin/?page=content" class="<?= $page==='content'?'on':'' ?>">Content</a>
    <a href="/admin/?page=users"   class="<?= $page==='users'?'on':'' ?>">Users</a>
  </nav>
  <div class="adm-bar-right">
    <a href="/index.php" target="_blank" rel="noopener">View site ↗</a>
    <form method="post" action="/admin/?logout=1" style="display:inline">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <button class="btn-line" type="submit">Log out</button>
    </form>
  </div>
</header>
<div id="toast" class="toast" hidden></div>
<script>window.CSRF = <?= js_json(csrf_token()) ?>;</script>

<main class="adm-main">

<?php /* ================= IMAGES ================= */ ?>
<?php if ($page === 'images'): ?>
<section class="adm-section">
  <h2 class="adm-title">Images <span class="dim">(<?= count($images) ?>)</span></h2>

  <div class="dropzone" id="dropzone">
    <p>Drag &amp; drop images, or</p>
    <label class="btn-pill">Choose files<input id="fileInput" type="file" accept="image/*" multiple hidden></label>
    <div id="upList" class="up-list"></div>
  </div>

  <div class="img-grid" id="imgGrid">
    <?php foreach ($images as $im): ?>
    <figure class="img-cell" data-id="<?= (int)$im['id'] ?>" data-tags="<?= e($im['tags']) ?>" data-alt="<?= e($im['alt']) ?>">
      <img src="/<?= e(img_url($im, 800)) ?>" alt="" loading="lazy" style="background:<?= e($im['color']) ?>">
      <figcaption>
        <span class="key"><?= e($im['file_key']) ?></span>
        <span class="badges">
          <?php foreach ($slots[$im['id']] as $sl): ?><em class="badge"><?= e($sl) ?></em><?php endforeach; ?>
          <?php if (!(int)$im['in_portfolio']): ?><em class="badge warn">hidden</em><?php endif; ?>
        </span>
      </figcaption>
      <button class="edit-btn" type="button">Edit</button>
    </figure>
    <?php endforeach; ?>
  </div>
</section>

<!-- edit drawer -->
<div class="drawer" id="drawer" hidden>
  <div class="drawer-card" role="dialog" aria-modal="true" aria-label="Edit image">
    <img id="dImg" src="" alt="">
    <div class="drawer-body">
      <h3 id="dKey"></h3>
      <label>Alt text <input id="dAlt" type="text" placeholder="Auto from tags if blank"></label>
      <fieldset><legend>Tags</legend><div id="dTags" class="checks"></div></fieldset>
      <fieldset><legend>Placements</legend><div id="dSlots" class="checks">
        <label><input type="checkbox" value="hero"> Hero</label>
        <label><input type="checkbox" value="slider"> Selected Work</label>
        <label><input type="checkbox" value="teaser"> Teaser</label>
        <label><input type="checkbox" value="artist"> Artist</label>
      </div></fieldset>
      <label class="check-line"><input id="dPortfolio" type="checkbox"> Show in portfolio</label>
      <div class="drawer-actions">
        <button id="dSave" class="btn-pill" type="button">Save</button>
        <button id="dDelete" class="btn-danger" type="button">Delete</button>
        <button id="dClose" class="btn-line" type="button">Close</button>
      </div>
    </div>
  </div>
</div>
<script>window.TAG_LABELS = <?= js_json(tag_labels()) ?>;</script>

<?php /* ================= ARRANGE ================= */ ?>
<?php elseif ($page === 'arrange'):
  $slotDefs = ['hero' => 'Hero background', 'slider' => 'Selected Work', 'teaser' => 'Home teaser', 'portfolio' => 'Portfolio order'];
?>
<section class="adm-section">
  <h2 class="adm-title">Arrange</h2>
  <p class="hint">Drag to reorder (touch works), or use ↑ ↓. Changes save automatically.</p>
  <?php foreach ($slotDefs as $slot => $label):
      $list = $slot === 'portfolio' ? $images : slot_images($slot); ?>
  <div class="arr-panel" data-slot="<?= $slot ?>">
    <h3><?= e($label) ?> <span class="dim">(<?= count($list) ?>)</span></h3>
    <ol class="arr-list">
      <?php foreach ($list as $im): ?>
      <li draggable="true" data-id="<?= (int)$im['id'] ?>">
        <img src="/<?= e(img_url($im, 800)) ?>" alt="" style="background:<?= e($im['color']) ?>">
        <span class="k"><?= e($im['file_key']) ?></span>
        <span class="arr-btns">
          <button type="button" class="mv" data-d="-1" aria-label="Move up">↑</button>
          <button type="button" class="mv" data-d="1" aria-label="Move down">↓</button>
          <?php if ($slot !== 'portfolio'): ?><button type="button" class="rm" aria-label="Remove">✕</button><?php endif; ?>
        </span>
      </li>
      <?php endforeach; ?>
    </ol>
    <?php if ($slot !== 'portfolio'): ?>
    <div class="arr-add">
      <select><?php foreach ($images as $im): ?>
        <option value="<?= (int)$im['id'] ?>"><?= e($im['file_key']) ?></option>
      <?php endforeach; ?></select>
      <button class="btn-line add-img" type="button">Add</button>
    </div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</section>

<?php /* ================= CONTENT ================= */ ?>
<?php elseif ($page === 'content'):
  $scalarDefs = [
    'hero_tagline'     => 'Hero tagline',
    'artist_name'      => 'Artist name',
    'artist_quote'     => 'Pull quote',
    'artist_bio'       => 'Artist bio (blank line = new paragraph)',
    'contact_email'    => 'Contact email',
    'instagram_url'    => 'Instagram URL',
    'address'          => 'Address',
    'hours'            => 'Hours',
    'phone'            => 'Phone',
    'meta_description' => 'Meta description (SEO)',
    'marquee_words'    => 'Marquee strip text',
  ];
  $listDefs = content_list_fields();
?>
<section class="adm-section">
  <h2 class="adm-title">Content</h2>
  <form id="contentForm">
    <div class="c-grid">
      <?php foreach ($scalarDefs as $k => $label): $v = $S($k); ?>
      <label class="c-field <?= in_array($k, ['artist_bio', 'meta_description', 'marquee_words'], true) ? 'wide' : '' ?>">
        <?= e($label) ?>
        <?php if (in_array($k, ['artist_bio', 'meta_description', 'marquee_words'], true)): ?>
          <textarea name="<?= $k ?>" rows="3"><?= e($v) ?></textarea>
        <?php else: ?>
          <input name="<?= $k ?>" value="<?= e($v) ?>">
        <?php endif; ?>
      </label>
      <?php endforeach; ?>
    </div>

    <?php foreach ($listDefs as $k => $def):
        $rows = setting_json($k, json_decode($seed['settings'][$k], true) ?? []); ?>
    <fieldset class="list-editor" data-key="<?= $k ?>" data-fields="<?= e(json_encode(array_keys($def['fields']))) ?>">
      <legend><?= e($def['title']) ?></legend>
      <div class="le-rows">
        <?php foreach ($rows as $r): ?>
        <div class="le-row">
          <?php foreach ($def['fields'] as $f => $flabel): ?>
            <?php if (in_array($f, ['desc', 'a', 'quote'], true)): ?>
              <textarea data-f="<?= $f ?>" rows="2" placeholder="<?= e($flabel) ?>"><?= e((string)($r[$f] ?? '')) ?></textarea>
            <?php else: ?>
              <input data-f="<?= $f ?>" value="<?= e((string)($r[$f] ?? '')) ?>" placeholder="<?= e($flabel) ?>">
            <?php endif; ?>
          <?php endforeach; ?>
          <span class="le-btns">
            <button type="button" class="mv" data-d="-1">↑</button>
            <button type="button" class="mv" data-d="1">↓</button>
            <button type="button" class="rm">✕</button>
          </span>
        </div>
        <?php endforeach; ?>
      </div>
      <button type="button" class="btn-line le-add">+ Add row</button>
    </fieldset>
    <?php endforeach; ?>

    <button class="btn-pill" type="submit">Save all content</button>
  </form>
</section>

<?php /* ================= USERS ================= */ ?>
<?php elseif ($page === 'users'):
  $users = db()->query('SELECT id, username, created_at, last_login_at FROM users ORDER BY id')->fetchAll(); ?>
<section class="adm-section">
  <h2 class="adm-title">Users</h2>
  <table class="u-table">
    <thead><tr><th>Username</th><th>Created</th><th>Last login</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($users as $ur): ?>
      <tr data-id="<?= (int)$ur['id'] ?>">
        <td><?= e($ur['username']) ?><?= (int)$ur['id'] === (int)$user['id'] ? ' <em class="badge">you</em>' : '' ?></td>
        <td><?= e((string)$ur['created_at']) ?></td>
        <td><?= e((string)($ur['last_login_at'] ?? '—')) ?></td>
        <td><?php if ((int)$ur['id'] !== (int)$user['id']): ?><button class="btn-danger u-del" type="button">Delete</button><?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <h3>Add user</h3>
  <form id="addUser" class="inline-form">
    <input name="username" placeholder="Username" required>
    <input name="password" type="password" placeholder="Password (min 10)" required minlength="10">
    <button class="btn-pill" type="submit">Add</button>
  </form>

  <h3>Change your password</h3>
  <form id="chgPass" class="inline-form">
    <input name="current" type="password" placeholder="Current password" required>
    <input name="password" type="password" placeholder="New password (min 10)" required minlength="10">
    <button class="btn-pill" type="submit">Change</button>
  </form>
</section>
<?php endif; ?>
</main>
<script src="/admin/admin.js"></script>
</body></html>
