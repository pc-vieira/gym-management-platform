<?php
// includes/header.php
// Shared HTML <head> + sticky nav — include at the top of every page
// Expected variables from the calling page:
//   $pageTitle       (string) — browser tab title
//   $pageDescription (string) — meta description
//   $activePage      (string) — 'home'|'classes'|'equipment'|'login'|...

declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/sanitize.php';

$pageTitle       ??= 'LTW Gym';
$pageDescription ??= 'LTW Gym — High-performance training and community well-being.';
$activePage      ??= '';

$flash = flash_get();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="<?= attr($pageDescription) ?>" />
  <title><?= e($pageTitle) ?></title>
  <link rel="stylesheet" href="/css/reset.css" />
  <link rel="stylesheet" href="/css/base.css" />
  <link rel="stylesheet" href="/css/components.css" />
  <link rel="stylesheet" href="/css/layout.css" />
  <link rel="stylesheet" href="/css/pages.css" />
  <link rel="stylesheet" href="/css/admin.css" />
</head>
<body>

<header class="header">
  <nav class="container nav" aria-label="Main navigation">
    <a href="/index.php" class="logo" aria-label="LTW Gym — go to homepage">LTW<span>GYM</span></a>
    <ul class="nav-links" role="list">
      <li>
        <a href="/index.php"
           <?= $activePage === 'home' ? 'class="active" aria-current="page"' : '' ?>>
          Home
        </a>
      </li>
      <li>
        <a href="/classes.php"
           <?= $activePage === 'classes' ? 'class="active" aria-current="page"' : '' ?>>
          Classes
        </a>
      </li>
      <li>
        <a href="/equipment.php"
           <?= $activePage === 'equipment' ? 'class="active" aria-current="page"' : '' ?>>
          Equipment
        </a>
      </li>
      <?php if (is_logged_in()): ?>
        <li>
          <a href="/dashboard.php"
             <?= $activePage === 'dashboard' ? 'class="active" aria-current="page"' : '' ?>>
            Dashboard
          </a>
        </li>
        <li>
          <a href="/profile.php"
             <?= $activePage === 'profile' ? 'class="active" aria-current="page"' : '' ?>>
            Profile
          </a>
        </li>

      <?php else: ?>
        <li>
          <a href="/auth/login.php"
             <?= $activePage === 'login' ? 'class="active" aria-current="page"' : '' ?>>
            Login
          </a>
        </li>
      <?php endif; ?>
    </ul>
  </nav>
  <?php if ($flash): ?>
    <div id="global-flash" class="flash flash--<?= e($flash['type']) ?>" role="alert" aria-live="polite">
      <div class="container">
        <?= e($flash['message']) ?>
      </div>
    </div>
    <script>
      setTimeout(() => {
          const flash = document.getElementById('global-flash');
          if (flash) {
              flash.style.transition = 'opacity 0.4s ease-out';
              flash.style.opacity = '0';
              setTimeout(() => flash.remove(), 400);
          }
      }, 3500);
    </script>
  <?php endif; ?>
</header>
