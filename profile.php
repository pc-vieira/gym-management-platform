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
?>

<main class="standalone-page">
    <div class="standalone-card-lg card">
        <div class="standalone-card-header">
            <span class="badge">Profile</span>
            <h1>Your<br /><span>Profile</span></h1>
        </div>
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
                        <div class="profile-photo" id="photo-preview-container">
                            <?php if (!empty($user['profile_picture'])): ?>
                                <img src="<?= e($user['profile_picture']) ?>" alt="Profile Photo" id="photo-preview-img">
                            <?php else: ?>
                                <span class="profile-photo-placeholder" id="photo-preview-placeholder">
                                    <?= e(strtoupper(substr($user['username'], 0, 1))) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <div id="photo-form" class="hidden mt-s">
                            <input type="file" name="photo" id="photo" accept="image/jpeg, image/png, image/webp, image/gif" class="input profile-photo-input profile-input" disabled>
                            <div class="mt-s">
                                <button type="button" id="remove-photo-btn" class="btn btn-outline btn-sm" <?= empty($user['profile_picture']) ? 'disabled' : '' ?>>Remove Photo</button>
                            </div>
                            <input type="checkbox" name="remove_photo" id="remove_photo_input" value="1" class="hidden" disabled>
                        </div>
                    </div>
                </div>
                
                <div class="input-group">
                    <label for="username" class="label">Username</label>
                    <input type="text" id="username" name="username" class="input profile-input" value="<?= e($user['username']) ?>" required disabled>
                </div>
                
                <div class="input-group">
                    <label for="full_name" class="label">Name</label>
                    <input type="text" id="full_name" name="full_name" class="input profile-input" value="<?= e($user['full_name']) ?>" required disabled>
                </div>
                
                <div class="input-group">
                    <label for="email" class="label">Email</label>
                    <input type="email" id="email" name="email" class="input profile-input" value="<?= e($user['email']) ?>" required disabled>
                </div>
                
                <div class="mt-s hidden" id="profile-action-btns">
                    <button type="submit" id="save-profile-btn" class="btn btn-primary btn-sm">Save Changes</button>
                    <button type="button" id="cancel-profile-btn" class="btn btn-outline btn-sm" style="margin-left: 8px;">Cancel</button>
                </div>
            </div>
        </form>
        <div class="standalone-card-footer">
            <a href="/auth/logout.php" class="btn btn-outline btn-sm">Logout</a>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const editBtn = document.getElementById('edit-profile-btn');
    const inputs = document.querySelectorAll('.profile-input');
    const actionBtns = document.getElementById('profile-action-btns');
    const cancelBtn = document.getElementById('cancel-profile-btn');
    const photoForm = document.getElementById('photo-form');
    const photoInput = document.getElementById('photo');
    const removeBtn = document.getElementById('remove-photo-btn');
    const removeInput = document.getElementById('remove_photo_input');
    const form = document.getElementById('profile-info-form');
    
    const previewContainer = document.getElementById('photo-preview-container');
    const initialPhotoHTML = previewContainer.innerHTML;
    const initialRemoveBtnDisabled = removeBtn.disabled;
    
    const fallbackPlaceholder = `
        <span class="profile-photo-placeholder" id="photo-preview-placeholder">
            <?= e(strtoupper(substr($user['username'], 0, 1))) ?>
        </span>
    `;
    
    editBtn.addEventListener('click', () => {
        // Enable fields
        inputs.forEach(input => input.disabled = false);
        removeInput.disabled = false;
        
        // Unhide controls
        actionBtns.classList.remove('hidden');
        photoForm.classList.remove('hidden');
        editBtn.classList.add('hidden');
        
        document.getElementById('username').focus();
    });

    cancelBtn.addEventListener('click', () => {
        // Revert form values and HTML
        form.reset();
        previewContainer.innerHTML = initialPhotoHTML;
        removeBtn.disabled = initialRemoveBtnDisabled;
        
        // Disable fields again
        inputs.forEach(input => input.disabled = true);
        removeInput.disabled = true;
        
        // Hide controls and show edit button
        actionBtns.classList.add('hidden');
        photoForm.classList.add('hidden');
        editBtn.classList.remove('hidden');
    });

    // Handle photo preview
    photoInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                previewContainer.innerHTML = `<img src="${e.target.result}" alt="Profile Photo Preview" id="photo-preview-img">`;
                removeInput.checked = false; 
                removeBtn.disabled = false;
            }
            reader.readAsDataURL(this.files[0]);
        }
    });

    // Handle photo removal
    removeBtn.addEventListener('click', () => {
        photoInput.value = ''; 
        removeInput.checked = true; 
        removeBtn.disabled = true; 
        previewContainer.innerHTML = fallbackPlaceholder;
    });
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>