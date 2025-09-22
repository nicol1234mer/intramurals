<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_role(['admin']);
$pdo = get_db();

// Handle create/update role assignments
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $role_id = (int)$_POST['role_id'];
        $department_id = $_POST['department_id'] !== '' ? (int)$_POST['department_id'] : null;
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role_id, department_id, created_at) VALUES (?,?,?,?,?,NOW())');
        $stmt->execute([$name, $email, $hash, $role_id, $department_id]);
    } elseif (isset($_POST['update_role'])) {
        $user_id = (int)$_POST['user_id'];
        $role_id = (int)$_POST['role_id'];
        $department_id = $_POST['department_id'] !== '' ? (int)$_POST['department_id'] : null;
        $stmt = $pdo->prepare('UPDATE users SET role_id = ?, department_id = ? WHERE id = ?');
        $stmt->execute([$role_id, $department_id, $user_id]);
    }
}

$roles = $pdo->query('SELECT id, name FROM roles ORDER BY id')->fetchAll();
$departments = [
    ['id' => 1, 'name' => 'CCS'],
    ['id' => 2, 'name' => 'BSBA'],
    ['id' => 3, 'name' => 'BSCRIM'],
    ['id' => 4, 'name' => 'BSHM'],
    ['id' => 5, 'name' => 'BTVTED'],
    ['id' => 6, 'name' => 'BSSW'],
    ['id' => 7, 'name' => 'BSAGRI'],
    ['id' => 8, 'name' => 'BSM']
];
// Filters
$filter_role_id = isset($_GET['role_id']) && $_GET['role_id'] !== '' ? (int)$_GET['role_id'] : null;
$filter_department_id = isset($_GET['department_id']) && $_GET['department_id'] !== '' ? (int)$_GET['department_id'] : null;

// Build users query with optional filters
$sql = 'SELECT u.*, r.name AS role_name, d.name AS department_name FROM users u
  LEFT JOIN roles r ON r.id = u.role_id
  LEFT JOIN departments d ON d.id = u.department_id';
$where = [];
$params = [];
if ($filter_role_id !== null) {
  $where[] = 'u.role_id = ?';
  $params[] = $filter_role_id;
}
if ($filter_department_id !== null) {
  $where[] = 'u.department_id = ?';
  $params[] = $filter_department_id;
}
if ($where) {
  $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY u.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

include __DIR__ . '/../partials/header.php';
?>
<h1 class="h4 mb-3">User Management</h1>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="card">
      <div class="card-body">
        <h5 class="card-title">Create User</h5>
        <form method="post">
          <input type="hidden" name="create" value="1">
          <div class="mb-2"><label class="form-label">Name</label><input name="name" class="form-control" required></div>
          <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
          <div class="mb-2"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
          <div class="mb-2">
            <label class="form-label">Role</label>
            <select name="role_id" class="form-select" required>
              <?php foreach ($roles as $r): ?>
                <option value="<?php echo (int)$r['id']; ?>"><?php echo htmlspecialchars($r['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Department (optional)</label>
            <select name="department_id" class="form-select">
              <option value="">-- None --</option>
              <?php foreach ($departments as $d): ?>
                <option value="<?php echo (int)$d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button class="btn btn-primary">Create</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card">
      <div class="card-body">
        <h5 class="card-title">Users</h5>
        <form method="get" class="row g-2 mb-3">
          <div class="col-md-4">
            <select name="role_id" class="form-select form-select-sm">
              <option value="">All Roles</option>
              <?php foreach ($roles as $r): ?>
                <option value="<?php echo (int)$r['id']; ?>" <?php echo ($filter_role_id === (int)$r['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($r['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <select name="department_id" class="form-select form-select-sm">
              <option value="">All Departments</option>
              <?php foreach ($departments as $d): ?>
                <option value="<?php echo (int)$d['id']; ?>" <?php echo ($filter_department_id === (int)$d['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-sm btn-primary" type="submit">Filter</button>
            <a class="btn btn-sm btn-outline-secondary" href="users.php">Clear</a>
          </div>
        </form>
        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Dept</th><th>Change</th></tr></thead>
            <tbody>
              <?php foreach ($users as $u): ?>
              <tr>
                <td><?php echo htmlspecialchars($u['name']); ?></td>
                <td><?php echo htmlspecialchars($u['email']); ?></td>
                <td><?php echo htmlspecialchars($u['role_name']); ?></td>
                <td><?php echo htmlspecialchars($u['department_name'] ?? ''); ?></td>
                <td>
                  <form method="post" class="d-flex gap-2">
                    <input type="hidden" name="update_role" value="1">
                    <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                    <select name="role_id" class="form-select form-select-sm" style="width: 140px">
                      <?php foreach ($roles as $r): ?>
                        <option value="<?php echo (int)$r['id']; ?>" <?php if ($r['id']==$u['role_id']) echo 'selected'; ?>><?php echo htmlspecialchars($r['name']); ?></option>
                      <?php endforeach; ?>
                    </select>
                    <select name="department_id" class="form-select form-select-sm" style="width: 160px">
                      <option value="">-- None --</option>
                      <?php foreach ($departments as $d): ?>
                        <option value="<?php echo (int)$d['id']; ?>" <?php if ($u['department_id']==$d['id']) echo 'selected'; ?>><?php echo htmlspecialchars($d['name']); ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button class="btn btn-sm btn-outline-primary">Save</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../partials/footer.php'; ?>
