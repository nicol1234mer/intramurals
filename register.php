<?php
require_once __DIR__ . '/includes/auth.php';
$pdo = get_db();

$msg = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $dept = null;

    if (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        [$ok, $msgOrErr] = register_student($name, $email, $password, $dept);
        if ($ok) {
            $msg = $msgOrErr . '. You can now login.';
        } else {
            $error = $msgOrErr;
        }
    }
}
include __DIR__ . '/partials/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-8 col-lg-6">
    <div class="card shadow-sm">
      <div class="card-body">
        <h1 class="h4 mb-3">Student Registration</h1>
        <?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <form method="post">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Full Name</label>
              <input type="text" name="name" class="form-control" required>
            </div>
            <div class="col-12">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" required>
            </div>
            <div class="col-12">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" required>
            </div>
            <!-- Department selection removed - only admins can assign departments -->
          </div>
          <div class="mt-3">
            <button class="btn btn-success w-100" type="submit">Register</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
