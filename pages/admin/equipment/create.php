<?php
 
declare(strict_types=1);
 
require_once __DIR__ . '/../../../includes/lib/session.php';
require_once __DIR__ . '/../../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../../includes/data.php';
 
require_role('admin', '/pages/dashboard/');
 
$editId = positive_int_filter($_GET['id'] ?? 0);
$isEdit = $editId > 0;
$backUrl = trim($_GET['from'] ?? '');
if ($backUrl === '' || !str_starts_with($backUrl, '/')) {
    $backUrl = '/pages/admin/equipment/manage.php';
}
$item   = null;
 
if ($isEdit) {
    $item = admin_get_equipment($editId);
    if (!$item) {
        flash_set('error', 'Equipment not found.');
        header('Location: /pages/admin/equipment/manage.php');
        exit;
    }
}
 
$errors = [];
$values = [
    'name'           => $item['name'] ?? '',
    'description'    => $item['description'] ?? '',
    'category'       => $item['category'] ?? 'cardio',
    'status'         => $item['status'] ?? 'available',
    'equipment_code' => $item['equipment_code'] ?? '',
    'zone'           => $item['zone'] ?? '',
];
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
 
    $values['name']           = trim($_POST['name'] ?? '');
    $values['description']    = trim($_POST['description'] ?? '');
    $values['category']       = valid_filter($_POST['category'] ?? '', ['cardio', 'strength', 'functional', 'recovery']);
    $values['status']         = valid_filter($_POST['status'] ?? '', ['available', 'in-use', 'maintenance']);
    $values['equipment_code'] = trim($_POST['equipment_code'] ?? '');
    $values['zone']           = trim($_POST['zone'] ?? '');
 
    if ($values['name'] === '')           $errors[] = 'Name is required.';
    if ($values['description'] === '')    $errors[] = 'Description is required.';
    if ($values['category'] === '')       $errors[] = 'Invalid category.';
    if ($values['status'] === '')         $errors[] = 'Invalid status.';
    if ($values['equipment_code'] === '') $errors[] = 'Equipment code is required.';
    if ($values['zone'] === '')           $errors[] = 'Zone is required.';
 
    if (empty($errors)) {
        if ($isEdit) {
            if (admin_equipment_code_taken_by_other($editId, $values['equipment_code']))
                $errors[] = 'Equipment code already in use.';
        } else {
            if (admin_equipment_code_exists($values['equipment_code']))
                $errors[] = 'Equipment code already in use.';
        }
    }
 
    if (empty($errors)) {
        if ($isEdit) {
            admin_update_equipment(
                $editId,
                $values['name'], $values['description'], $values['category'],
                $values['status'], $values['equipment_code'], $values['zone']
            );
            flash_set('success', 'Equipment updated successfully.');
        } else {
            admin_create_equipment(
                $values['name'], $values['description'], $values['category'],
                $values['status'], $values['equipment_code'], $values['zone']
            );
            flash_set('success', 'Equipment created successfully.');
        }
        header('Location: /pages/admin/equipment/manage.php');
        exit;
    }
}
 
$pageTitle  = ($isEdit ? 'Edit Equipment' : 'New Equipment') . ' | LTW Gym';
$activePage = 'dashboard';
 
require __DIR__ . '/../../../includes/layout/header.php';
?>
 
<main class="container">
  <header class="page-header">
    <span class="badge">Admin</span>
    <h1><?= $isEdit ? 'Edit' : 'New' ?> <br/><span>Equipment</span></h1>
    <div class="page-header-actions">
      <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-outline btn-sm">← Back</a>
    </div>
  </header>
 
  <?php if (!empty($errors)): ?>
    <div class="flash flash--error mt-m">
      <?php foreach ($errors as $err): ?>
        <p><?= e($err) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
 
  <div class="form-card mt-l">
    <form method="post" action="">
      <?= csrf_field() ?>
 
      <div class="form-group">
        <label for="name">Name</label>
        <input type="text" id="name" name="name" value="<?= e($values['name']) ?>" required>
      </div>
 
      <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" required><?= e($values['description']) ?></textarea>
      </div>
 
      <div class="form-row">
        <div class="form-group">
          <label for="category">Category</label>
          <select id="category" name="category">
            <option value="cardio"     <?= $values['category'] === 'cardio'     ? 'selected' : '' ?>>Cardio</option>
            <option value="strength"   <?= $values['category'] === 'strength'   ? 'selected' : '' ?>>Strength</option>
            <option value="functional" <?= $values['category'] === 'functional' ? 'selected' : '' ?>>Functional</option>
            <option value="recovery"   <?= $values['category'] === 'recovery'   ? 'selected' : '' ?>>Recovery</option>
          </select>
        </div>
        <div class="form-group">
          <label for="status">Status</label>
          <select id="status" name="status">
            <option value="available"   <?= $values['status'] === 'available'   ? 'selected' : '' ?>>Available</option>
            <option value="in-use"      <?= $values['status'] === 'in-use'      ? 'selected' : '' ?>>In Use</option>
            <option value="maintenance" <?= $values['status'] === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
          </select>
        </div>
      </div>
 
      <div class="form-row">
        <div class="form-group">
          <label for="equipment_code">Equipment Code</label>
          <input type="text" id="equipment_code" name="equipment_code"
                 value="<?= e($values['equipment_code']) ?>"
                 placeholder="e.g. TM-001" required>
        </div>
        <div class="form-group">
          <label for="zone">Zone</label>
          <input type="text" id="zone" name="zone"
                 value="<?= e($values['zone']) ?>"
                 placeholder="e.g. Cardio Zone" required>
        </div>
      </div>
 
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">
          <?= $isEdit ? 'Save Changes' : 'Add Equipment' ?>
        </button>
        <a href="/pages/admin/equipment/manage.php" class="btn btn-outline">Cancel</a>
      </div>
    </form>
  </div>
</main>
 
<?php require __DIR__ . '/../../../includes/layout/footer.php'; ?>