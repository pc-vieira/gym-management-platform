<?php
// index.php — Home page

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/sanitize.php';

$pageTitle       = 'LTW Gym | Home';
$pageDescription = 'LTW Gym — High-performance training and community well-being.';
$activePage      = 'home';

require __DIR__ . '/includes/header.php';
?>

<main>
  <!-- Hero -->
  <section class="hero-section" aria-labelledby="hero-heading">
    <div class="container hero-content">
      <span class="badge badge-hero">Estd. 2026</span>
      <h1 id="hero-heading">Forge your<br /><span>Path to Power.</span></h1>
      <p>Professional coaching and premium equipment in a space built for results.</p>
      <div class="hero-actions">
        <a href="/classes.php" class="btn btn-primary">Browse Classes</a>
        <?php if (!is_logged_in() || (current_user()['plan'] ?? 'none') === 'none'): ?>
          <a href="/auth/register.php" class="btn btn-primary">Join the Club</a>
        <?php endif; ?>
      </div>

    </div>
  </section>

  <!-- Features -->
  <section class="features-section" aria-labelledby="features-heading">
    <div class="container">
      <header class="section-header">
        <span class="badge">The Experience</span>
        <h2 id="features-heading">Everything you need<br /><span>to progress</span></h2>
      </header>
      <ul class="grid" role="list">
        <li>
          <article class="card">
            <img src="images/personalTrainer.webp"
                 alt="A certified personal trainer coaching a gym member."
                 class="card-image" loading="lazy" />
            <span class="badge">Support</span>
            <h3>Expert Coaching</h3>
            <p>Guidance from certified professionals who care about your form and progress.</p>
          </article>
        </li>
        <li>
          <article class="card">
            <img src="images/premiumGear.webp"
                 alt="Racks of barbells and weight plates on a gym floor."
                 class="card-image" loading="lazy" />
            <span class="badge">Hardware</span>
            <h3>Premium Gear</h3>
            <p>Train with industry-leading equipment maintained for peak performance.</p>
          </article>
        </li>
        <li>
          <article class="card">
            <img src="images/wellness.webp"
                 alt="A dedicated wellness and recovery area."
                 class="card-image" loading="lazy" />
            <span class="badge">Vitality</span>
            <h3>Wellness Area</h3>
            <p>A dedicated space for recovery and bio-hacking your physical health.</p>
          </article>
        </li>
      </ul>
    </div>
  </section>

  <!-- Membership — hidden for staff accounts -->
  <?php if (!is_logged_in() || current_role() === 'member'): ?>
  <?php
    $homePlans = [
      'starter' => ['label' => 'Starter',    'price' => '€39', 'perks' => ['Basic Equipment Access', 'Standard Group Classes', 'Locker Room Access'],           'cta' => 'Choose Plan'],
      'pro'     => ['label' => 'Pro Member', 'price' => '€59', 'perks' => ['All Starter Benefits', 'Advanced Workshop Access', 'Personalised Goals Track'],      'cta' => 'Most Popular'],
      'elite'   => ['label' => 'Elite Club', 'price' => '€99', 'perks' => ['Unlimited Access 24/7', 'Private Coaching Sessions', 'Premium Wellness Suite'],      'cta' => 'Go Elite'],
    ];
    $userPlan = is_logged_in() ? (current_user()['plan'] ?? 'none') : 'none';
    $homeTiers = ['none' => 0, 'starter' => 1, 'pro' => 2, 'elite' => 3];
  ?>
  <section class="membership-section" aria-labelledby="membership-heading">
    <div class="container">
      <header class="section-header">
        <span class="badge">Membership</span>
        <h2 id="membership-heading">Find the right plan<br /><span>for you</span></h2>
      </header>
      <ul class="grid" role="list">
        <?php foreach ($homePlans as $key => $plan):
          $isCurrent   = $key === $userPlan;
          $isDowngrade = ($homeTiers[$key] ?? 0) < ($homeTiers[$userPlan] ?? 0);
          $featured    = $userPlan === 'none' ? $key === 'pro' : $isCurrent;
        ?>
        <li>
          <article class="card card-centered <?= $featured ? 'card-featured' : '' ?> <?= $isCurrent ? 'card-selected' : '' ?>">
            <h3 class="card-title"><?= $plan['label'] ?></h3>
            <p class="price-text"><?= $plan['price'] ?><small>/mo</small></p>
            <ul>
              <?php foreach ($plan['perks'] as $perk): ?><li><?= $perk ?></li><?php endforeach; ?>
            </ul>
            <?php if ($isCurrent): ?>
              <span class="status-badge status-available card-plan-status">Current Plan</span>
            <?php elseif (!$isDowngrade): ?>
              <a href="<?= is_logged_in() ? '/payment.php?plan=' . $key : '/auth/register.php' ?>"
                 class="btn <?= $featured ? 'btn-primary' : 'btn-outline' ?> btn-full">
                <?= $userPlan === 'none' ? $plan['cta'] : 'Upgrade' ?>
              </a>
            <?php endif; ?>
          </article>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>
  <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
