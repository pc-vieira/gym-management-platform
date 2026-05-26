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
</head>
<body>

<header class="header">
  <nav class="container nav" aria-label="Main navigation">
    <a href="/index.php" class="logo" aria-label="LTW Gym — go to homepage">LTW<span>GYM</span></a>
    <ul class="nav-links" role="list">
      <?php 
        $currUser = is_logged_in() ? current_user() : null;
        $isMemberWithNoPlan = $currUser && $currUser['role'] === 'member' && ($currUser['plan'] ?? 'none') === 'none';
        $hideClassesAndEquipment = !is_logged_in() || $isMemberWithNoPlan;
      ?>
      <li>
        <a href="/index.php"
           <?= $activePage === 'home' ? 'class="active" aria-current="page"' : '' ?>>
          Home
        </a>
      </li>
      <?php if (!$hideClassesAndEquipment): ?>
        <li>
          <a href="/pages/classes.php"
             <?= $activePage === 'classes' ? 'class="active" aria-current="page"' : '' ?>>
            Classes
          </a>
        </li>
        <li>
          <a href="/pages/equipment.php"
             <?= $activePage === 'equipment' ? 'class="active" aria-current="page"' : '' ?>>
            Equipment
          </a>
        </li>
      <?php endif; ?>
      <?php if (is_logged_in()): ?>
        <?php if ($isMemberWithNoPlan): ?>
          <li>
            <a href="/pages/payment.php"
               <?= $activePage === 'payment' ? 'class="active" aria-current="page"' : '' ?>>
              Membership
            </a>
          </li>
        <?php else: ?>
          <li>
            <a href="/pages/dashboard/"
               <?= $activePage === 'dashboard' ? 'class="active" aria-current="page"' : '' ?>>
              Dashboard
            </a>
          </li>
        <?php endif; ?>
        <li>
          <a href="/pages/profile.php"
             <?= $activePage === 'profile' ? 'class="active" aria-current="page"' : '' ?>>
            Profile
          </a>
        </li>
      <?php else: ?>
        <li>
          <a href="/pages/payment.php"
             <?= $activePage === 'payment' ? 'class="active" aria-current="page"' : '' ?>>
            Membership
          </a>
        </li>
        <li>
          <a href="/pages/auth/login.php"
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
