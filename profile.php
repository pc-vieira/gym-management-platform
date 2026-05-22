<?php 

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/sanitize.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/components.php';

$pageTitle = 'Profile - LTW Gym';
$activePage = 'profile';
require_once __DIR__ . '/includes/header.php';

$user = current_user();

$isTrainer    = ($user['role'] ?? 'member') === 'trainer';
$trainerSpecs = $isTrainer ? get_trainer_attributes((int)$user['id'], 'specialization') : [];
$trainerCerts = $isTrainer ? get_trainer_attributes((int)$user['id'], 'certification') : [];
?>

<main class="standalone-page">
    <div class="standalone-card-lg card">
        <header class="standalone-card-header">
            <span class="badge">Profile</span>
            <h1>Your<br /><span>Profile</span></h1>
        </header>
        <div class="card-header">
            <h2 class="card-title">Personal Information</h2>
            <button type="button" id="edit-profile-btn" class="btn btn-outline btn-sm">Edit Profile</button>
        </div>
        <form action="/actions/update_profile.php" method="POST" enctype="multipart/form-data" id="profile-info-form">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="input-group">
                    <label for="photo" class="label">Photo</label>
                    <div class="profile-photo-container">
                        <div class="profile-photo" id="photo-preview-container" data-initial="<?= e(strtoupper(substr($user['username'], 0, 1))) ?>">
                            <?php if (!empty($user['profile_picture'])): ?>
                                <img src="<?= e($user['profile_picture']) ?>" alt="Profile Photo" id="photo-preview-img">
                            <?php else: ?>
                                <span class="profile-photo-placeholder" id="photo-preview-placeholder">
                                    <?= e(strtoupper(substr($user['username'], 0, 1))) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div id="photo-form" class="profile-photo-form hidden mt-s">
                            <input type="file" name="photo" id="photo" accept="image/jpeg, image/png, image/webp, image/gif" class="input profile-photo-input profile-input" disabled>
                            <button type="button" id="remove-photo-btn" class="btn btn-outline btn-sm" <?= empty($user['profile_picture']) ? 'disabled' : '' ?>>Remove Photo</button>
                            <input type="checkbox" name="remove_photo" id="remove_photo_input" value="1" class="hidden" disabled>
                        </div>
                    </div>
                </div>

                <p id="profile-error" class="form-error hidden"></p>

                <div class="input-group">
                    <label for="username" class="label">Username</label>
                    <input type="text" id="username" name="username" class="input profile-input" value="<?= e($user['username']) ?>" required disabled>
                    <p id="username-error" class="form-error hidden"></p>
                </div>

                <div class="input-group">
                    <label for="full_name" class="label">Name</label>
                    <input type="text" id="full_name" name="full_name" class="input profile-input" value="<?= e($user['full_name']) ?>" required disabled>
                </div>

                <div class="input-group">
                    <label for="email" class="label">Email</label>
                    <input type="email" id="email" name="email" class="input profile-input" value="<?= e($user['email']) ?>" required disabled>
                    <p id="email-error" class="form-error hidden"></p>
                </div>
            </div>

            <?php if ($isTrainer): ?>
                <section class="card-section mt-m">
                    <header class="card-header">
                        <h2 class="card-title">Professional Information</h2>
                    </header>
                    <div class="card-body">
                        <label for="bio" class="label">Bio</label>
                        <textarea id="bio" name="bio" rows="4" class="input profile-input textarea" placeholder="Tell members about your coaching style and experience…" required disabled><?= e($user['bio'] ?? '') ?></textarea>

                        <p class="label mt-m">Specializations</p>
                        <?php if (empty($trainerSpecs)): ?>
                            <p class="text-muted" data-readonly>Not specified.</p>
                        <?php else: ?>
                            <ul class="profile-list" data-readonly>
                                <?php foreach ($trainerSpecs as $spec): ?><li><?= e($spec) ?></li><?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <div class="repeatable hidden" data-name="specializations">
                            <div class="repeatable-list">
                                <?php foreach ($trainerSpecs as $spec): ?>
                                    <div class="repeatable-row">
                                        <input type="text" name="specializations[]" class="input profile-input" value="<?= e($spec) ?>" disabled>
                                        <button type="button" class="btn btn-outline btn-sm repeatable-remove hidden" aria-label="Remove specialization">&times;</button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="btn btn-outline btn-sm repeatable-add hidden mt-xs">+ Add specialization</button>
                        </div>

                        <p class="label mt-m">Certifications</p>
                        <?php if (empty($trainerCerts)): ?>
                            <p class="text-muted" data-readonly>Not specified.</p>
                        <?php else: ?>
                            <ul class="profile-list" data-readonly>
                                <?php foreach ($trainerCerts as $cert): ?><li><?= e($cert) ?></li><?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <div class="repeatable hidden" data-name="certifications">
                            <div class="repeatable-list">
                                <?php foreach ($trainerCerts as $cert): ?>
                                    <div class="repeatable-row">
                                        <input type="text" name="certifications[]" class="input profile-input" value="<?= e($cert) ?>" disabled>
                                        <button type="button" class="btn btn-outline btn-sm repeatable-remove hidden" aria-label="Remove certification">&times;</button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="btn btn-outline btn-sm repeatable-add hidden mt-xs">+ Add certification</button>
                        </div>

                        <a href="/trainer.php?id=<?= (int)$user['id'] ?>" id="trainer-profile-btn" class="btn btn-outline btn-sm mt-s">View Public Profile</a>
                    </div>
                </section>
            <?php endif; ?>

            <section id="password-section" class="hidden mt-m">
                <header class="card-header">
                    <h3 class="card-title">Change Password</h3>
                </header>
                <div class="card-body">
                    <p id="password-error" class="form-error hidden"></p>

                    <div class="input-group">
                        <label for="current_password" class="label">Current Password</label>
                        <input type="password" id="current_password" name="current_password" class="input profile-input" disabled>
                    </div>
                    <div class="input-group">
                        <label for="new_password" class="label">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="input profile-input" disabled>
                        <small class="text-muted">At least 8 characters.</small>
                    </div>
                    <div class="input-group">
                        <label for="confirm_password" class="label">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="input profile-input" disabled>
                    </div>
                </div>
            </section>

            <div class="card-body hidden" id="profile-action-btns">
                <button type="submit" id="save-profile-btn" class="btn btn-primary btn-sm">Save Changes</button>
                <button type="button" id="cancel-profile-btn" class="btn btn-outline btn-sm ml-xs">Cancel</button>
            </div>
        </form>

        <?php if (($user['role'] ?? 'member') === 'member'):
            $planLabels  = ['none' => 'No Plan', 'starter' => 'Starter', 'pro' => 'Pro Member', 'elite' => 'Elite Club'];
            $planPrices  = ['none' => null, 'starter' => '€39/mo', 'pro' => '€59/mo', 'elite' => '€99/mo'];
            $currentPlan = $user['plan'] ?? 'none';
        ?>
        <div class="card-header mt-m">
            <h2 class="card-title">Membership</h2>
        </div>
        <div class="card-body">
            <?php if ($currentPlan === 'none'): ?>
                <p class="text-muted">You don't have an active plan.</p>
            <?php else: ?>
                <p><strong><?= e($planLabels[$currentPlan]) ?></strong>
                <span class="text-muted"> — <?= e($planPrices[$currentPlan]) ?></span></p>
            <?php endif; ?>
            <a href="/payment.php" class="btn btn-primary btn-sm mt-s">
                <?= $currentPlan === 'none' ? 'Choose a Plan' : 'Manage Plan' ?>
            </a>
        </div>
        <?php endif; ?>

        <div class="standalone-card-footer">
            <a href="/auth/logout.php" class="btn btn-outline btn-sm">Logout</a>
        </div>
    </div>
</main>

<script src="/js/profile.js"></script>

<?php require __DIR__ . '/includes/footer.php'; ?>