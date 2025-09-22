<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';
$valid_token = false;
$user_id = null;

// Validate token
if (!empty($token)) {
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT user_id FROM password_reset_tokens WHERE token = ? AND used = 0 AND expires_at > NOW()');
    $stmt->execute([$token]);
    $result = $stmt->fetch();
    
    if ($result) {
        $valid_token = true;
        $user_id = $result['user_id'];
    } else {
        $error = 'Invalid or expired password reset link. Please request a new one.';
    }
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_token) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Update user's password
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([$hash, $user_id]);
        
        // Mark token as used
        $stmt = $pdo->prepare('UPDATE password_reset_tokens SET used = 1 WHERE token = ?');
        $stmt->execute([$token]);
        
        $success = 'Your password has been reset successfully. You can now <a href="login.php">login</a> with your new password.';
        $valid_token = false; // Hide the form after successful reset
    }
}

include __DIR__ . '/partials/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-6 col-lg-5">
    <div class="card shadow-sm">
      <div class="card-body">
        <h1 class="h4 mb-3">Reset Your Password</h1>
        
        <?php if ($error): ?>
          <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
          <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($valid_token): ?>
          <form method="post" action="">
            <div class="mb-3">
              <label for="password" class="form-label">New Password</label>
              <input type="password" class="form-control" id="password" name="password" required minlength="8">
              <div class="form-text">Must be at least 8 characters long.</div>
            </div>
            <div class="mb-3">
              <label for="confirm_password" class="form-label">Confirm New Password</label>
              <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
            </div>
            <div class="d-grid gap-2">
              <button type="submit" class="btn btn-primary">Reset Password</button>
            </div>
          </form>
        <?php elseif (empty($error) && empty($success)): ?>
          <div class="alert alert-warning">No password reset token provided.</div>
          <a href="forgot-password.php" class="btn btn-primary">Request Password Reset</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
