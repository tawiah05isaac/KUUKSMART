<?php
declare(strict_types=1);

function asset(string $path): string
{
    $f = APP_ROOT . '/' . $path;
    return $path . '?v=' . (is_file($f) ? filemtime($f) : 1);
}

function icon(string $name): string
{
    static $i = [
        'home' => '<path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10"/>',
        'scan' => '<path d="M4 7V5a1 1 0 0 1 1-1h2M17 4h2a1 1 0 0 1 1 1v2M20 17v2a1 1 0 0 1-1 1h-2M7 20H5a1 1 0 0 1-1-1v-2M7 12h10"/>',
        'list' => '<path d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01"/>',
        'box' => '<path d="M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'gear' => '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0M14 4v4M8 10v4M16 16v4"/>',
        'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10 21a2 2 0 0 0 4 0"/>',
        'out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
    ];
    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . ($i[$name] ?? '') . '</svg>';
}

function render_head(string $title, string $bodyClass = '', string $bodyAttrs = ''): void
{
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#1c6b45">
<title><?= h($title) ?> · Kuuks Mart</title>
<link rel="icon" href="assets/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= h(asset('assets/app.css')) ?>">
</head>
<body class="<?= h($bodyClass) ?>" <?= $bodyAttrs ?>>
<?php
}

function render_header(string $title, string $active = ''): void
{
    $u = require_login();
    render_head($title, 'app', 'data-csrf="' . h(csrf_token()) . '" data-today="' . h(today()) . '" data-alarm="'
        . (setting('alarm_enabled', '1') === '1' ? '1' : '0') . '"');
    $nav = [
        ['index', 'Dashboard', 'index.php', 'home', true],
        ['receive', 'Receive', 'receive.php', 'scan', can('receive')],
        ['triage', 'Triage', 'triage.php', 'list', true],
        ['products', 'Products', 'products.php', 'box', can('products')],
        ['reports', 'Reports', 'reports.php', 'chart', can('export')],
        ['staff', 'Staff', 'staff.php', 'users', is_admin()],
        ['settings', 'Settings', 'settings.php', 'gear', is_admin()],
    ];
    $store = setting('store_name', 'Kuuks Mart');
    ?>
<div class="shell">
  <aside class="side" aria-label="Main">
    <div class="brand"><span class="logo">K</span><span><b><?= h($store) ?></b><small>Expiry Watch</small></span></div>
    <nav>
      <?php foreach ($nav as [$key, $label, $href, $ic, $show]): if (!$show) continue; ?>
        <a href="<?= $href ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= $label ?></span></a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">
      <a href="account.php"><?= h($u['name']) ?><small><?= $u['role'] === 'admin' ? 'Administrator' : 'Staff' ?></small></a>
    </div>
  </aside>
  <div class="main">
    <header class="top">
      <h1 class="page-title"><?= h($title) ?></h1>
      <span class="sync" id="syncBadge" hidden></span>
      <button class="icon-btn" id="alarmToggle" type="button" title="Alarm sound" aria-pressed="false"><?= icon('bell') ?></button>
      <a class="icon-btn" href="logout.php" title="Sign out"><?= icon('out') ?></a>
    </header>
    <div id="alarmBanner" class="alarm" role="alert" hidden></div>
    <main class="content">
      <?php foreach (take_flashes() as [$type, $msg]): ?>
        <div class="flash <?= h($type) ?>"><?= h($msg) ?></div>
      <?php endforeach; ?>
<?php
}

function render_footer(): void
{
    ?>
    </main>
  </div>
</div>
<nav class="tabbar" aria-label="Main">
  <?php
  $items = [['index.php', 'Home', 'home', true], ['receive.php', 'Receive', 'scan', can('receive')], ['triage.php', 'Triage', 'list', true],
            ['products.php', 'Products', 'box', can('products')], ['staff.php', 'Staff', 'users', is_admin()], ['settings.php', 'Settings', 'gear', is_admin()], ['account.php', 'Me', 'gear', !is_admin()]];
  $cur = basename($_SERVER['SCRIPT_NAME'] ?? '');
  foreach ($items as [$href, $label, $ic, $show]) {
      if (!$show) continue;
      echo '<a href="' . $href . '"' . ($cur === $href ? ' aria-current="page"' : '') . '>' . icon($ic) . '<span>' . $label . '</span></a>';
  }
  ?>
</nav>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<script src="<?= h(asset('assets/app.js')) ?>"></script>
</body>
</html>
<?php
}

function auth_head(string $title): void
{
    render_head($title, 'auth');
    echo '<main class="auth-wrap"><div class="auth-card"><div class="auth-logo"><span class="logo big">K</span><div><b>Kuuks Mart</b><small>Expiry Watch</small></div></div>';
    foreach (take_flashes() as [$type, $msg]) echo '<div class="flash ' . h($type) . '">' . h($msg) . '</div>';
}

function auth_foot(): void
{
    echo '</div><p class="auth-note">Accounts are by invitation only. Ask your administrator if you need access.</p></main></body></html>';
}
