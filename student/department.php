<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_role(['student']);
$pdo = get_db();
$user = current_user();

// Load departments
$departments = $pdo->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_department'])) {
    $dept_id = (int)($_POST['department_id'] ?? 0);
    // Validate department exists
    $chk = $pdo->prepare('SELECT 1 FROM departments WHERE id = ?');
    $chk->execute([$dept_id]);
    if (!$chk->fetchColumn()) {
        $error = 'Invalid department selected.';
    } else {
        $upd = $pdo->prepare('UPDATE users SET department_id = ? WHERE id = ?');
        $upd->execute([$dept_id, $user['id']]);
        $notice = 'Your department has been updated.';
        // Refresh user data for display
        $user = current_user();
    }
}

include __DIR__ . '/../partials/header.php';
?>
<h1 class="h4 mb-3">My Department</h1>
<?php if (!empty($notice)): ?><div class="alert alert-success"><?php echo htmlspecialchars($notice); ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="card">
  <div class="card-body">
    <form method="post" class="vstack gap-2">
      <div>
        <label class="form-label">Select Department</label>
        <select name="department_id" class="form-select" required>
          <option value="">Choose department</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?php echo (int)$d['id']; ?>" <?php if ((int)$user['department_id'] === (int)$d['id']) echo 'selected'; ?>>
              <?php echo htmlspecialchars($d['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <button class="btn btn-primary" name="save_department">Save</button>
        <a href="<?php echo BASE_URL; ?>/dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
