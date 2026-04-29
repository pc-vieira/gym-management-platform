<?php
// index.php — Home page

declare(strict_types=1);

require_once __DIR__ . '/database/database.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/sanitize.php';

$pageTitle       = 'LTW Gym | Home';
$pageDescription = 'LTW Gym — High-performance training and community well-being.';
$activePage      = 'home';

$dayLabels = [
    'mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday',
    'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday',
];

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
        <a href="/auth/register.php" class="btn btn-primary">Join the Club</a>
      </div>
    </div>
  </section>

  <!-- Features -->
  <section class="features-section" aria-labelledby="features-heading">
    <div class="container">
      <div class="section-header">
        <span class="badge">The Experience</span>
        <h2 id="features-heading">Everything you need<br /><span>to progress</span></h2>
      </div>
      <div class="grid">
        <article class="card">
          <img src="images/personalTrainer.webp"
               alt="A certified personal trainer coaching a gym member."
               class="card-image" loading="lazy" />
          <span class="badge">Support</span>
          <h3>Expert Coaching</h3>
          <p>Guidance from certified professionals who care about your form and progress.</p>
        </article>
        <article class="card">
          <img src="images/premiumGear.webp"
               alt="Racks of barbells and weight plates on a gym floor."
               class="card-image" loading="lazy" />
          <span class="badge">Hardware</span>
          <h3>Premium Gear</h3>
          <p>Train with industry-leading equipment maintained for peak performance.</p>
        </article>
        <article class="card">
          <img src="images/wellness.webp"
               alt="A dedicated wellness and recovery area."
               class="card-image" loading="lazy" />
          <span class="badge">Vitality</span>
          <h3>Wellness Area</h3>
          <p>A dedicated space for recovery and bio-hacking your physical health.</p>
        </article>
      </div>
    </div>
  </section>

  <!-- Membership -->
  <section class="membership-section" aria-labelledby="membership-heading">
    <div class="container">
      <div class="section-header">
        <span class="badge">Membership</span>
        <h2 id="membership-heading">Find the right plan<br /><span>for you</span></h2>
      </div>
      <div class="grid">
        <article class="card card-centered">
          <span class="badge">Starter</span>
          <p class="price-text">€39<small>/mo</small></p>
          <ul>
            <li>Basic Equipment Access</li>
            <li>Standard Group Classes</li>
            <li>Locker Room Access</li>
          </ul>
          <a href="/auth/register.php" class="btn btn-outline btn-full">Choose Plan</a>
        </article>
        <article class="card card-centered card-featured">
          <span class="badge">Pro Member</span>
          <p class="price-text">€59<small>/mo</small></p>
          <ul>
            <li>All Starter Benefits</li>
            <li>Advanced Workshop Access</li>
            <li>Personalised Goals Track</li>
          </ul>
          <a href="/auth/register.php" class="btn btn-primary btn-full">Most Popular</a>
        </article>
        <article class="card card-centered">
          <span class="badge">Elite Club</span>
          <p class="price-text">€99<small>/mo</small></p>
          <ul>
            <li>Unlimited Access 24/7</li>
            <li>Private Coaching Sessions</li>
            <li>Premium Wellness Suite</li>
          </ul>
          <a href="/auth/register.php" class="btn btn-outline btn-full">Go Elite</a>
        </article>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
