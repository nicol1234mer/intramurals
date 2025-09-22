<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$user = current_user();
$pdo = get_db();

// Preload role-filtered user lists for admin (with optional department filter)
if ($user['role_name'] === 'admin') {
  $departments = $pdo->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
  $deptFilter = isset($_GET['dept']) ? (int)$_GET['dept'] : 0;

  $baseSql = "SELECT u.id, u.name, u.email, COALESCE(d.name,'') AS department FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN departments d ON d.id = u.department_id WHERE r.name = :role";
  $orderSql = " ORDER BY u.name";

  if ($deptFilter > 0) {
    $baseSql .= " AND u.department_id = :dept";
  }

  $stmt = $pdo->prepare($baseSql . $orderSql);
  $stmt->execute($deptFilter > 0 ? [':role' => 'chairperson', ':dept' => $deptFilter] : [':role' => 'chairperson']);
  $chairpersons = $stmt->fetchAll();

  $stmt = $pdo->prepare($baseSql . $orderSql);
  $stmt->execute($deptFilter > 0 ? [':role' => 'dean', ':dept' => $deptFilter] : [':role' => 'dean']);
  $deans = $stmt->fetchAll();

  $stmt = $pdo->prepare($baseSql . $orderSql);
  $stmt->execute($deptFilter > 0 ? [':role' => 'coach', ':dept' => $deptFilter] : [':role' => 'coach']);
  $coaches = $stmt->fetchAll();

  $stmt = $pdo->prepare($baseSql . $orderSql);
  $stmt->execute($deptFilter > 0 ? [':role' => 'student', ':dept' => $deptFilter] : [':role' => 'student']);
  $players = $stmt->fetchAll();

  // Active season for sports mapping
  $season = $pdo->query('SELECT id, name FROM seasons WHERE active = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
  $seasonId = $season['id'] ?? null;

  // Build coach sports map from coach_requests (approved in active season)
  $coachSports = [];
  if ($seasonId && $coaches) {
    $coachIds = implode(',', array_map('intval', array_column($coaches, 'id')));
    if ($coachIds) {
      $rows = $pdo->query('SELECT cr.coach_id AS uid, GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ", ") AS sports
                           FROM coach_requests cr JOIN sports s ON s.id = cr.sport_id
                           WHERE cr.season_id = ' . (int)$seasonId . ' AND cr.status = "approved" AND cr.coach_id IN (' . $coachIds . ')
                           GROUP BY cr.coach_id')->fetchAll(PDO::FETCH_ASSOC);
      foreach ($rows as $r) { $coachSports[(int)$r['uid']] = $r['sports']; }
    }
  }

  // Build player sports map from approved team memberships in active season
  $playerSports = [];
  if ($seasonId && $players) {
    $playerIds = implode(',', array_map('intval', array_column($players, 'id')));
    if ($playerIds) {
      $rows = $pdo->query('SELECT tp.user_id AS uid, GROUP_CONCAT(DISTINCT sp.name ORDER BY sp.name SEPARATOR ", ") AS sports
                           FROM team_players tp
                           JOIN teams t ON t.id = tp.team_id AND t.season_id = ' . (int)$seasonId . '
                           JOIN sports sp ON sp.id = t.sport_id
                           WHERE tp.status = "approved" AND tp.user_id IN (' . $playerIds . ')
                           GROUP BY tp.user_id')->fetchAll(PDO::FETCH_ASSOC);
      foreach ($rows as $r) { $playerSports[(int)$r['uid']] = $r['sports']; }
    }
  }

  // Build Chairpersons Directory (unfiltered) with assigned sports for the active season
  if ($season) {
    $chairpersons_all = $pdo->prepare(
      'SELECT u.id, u.name, u.email, COALESCE(d.name, "") AS department,
              GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ", ") AS sports
       FROM users u
       JOIN roles r ON r.id = u.role_id AND r.name = "chairperson"
       LEFT JOIN departments d ON d.id = u.department_id
       LEFT JOIN chair_requests cr ON cr.user_id = u.id AND cr.status = "approved" AND cr.season_id = :sid
       LEFT JOIN sports s ON s.id = cr.sport_id
       GROUP BY u.id, u.name, u.email, d.name
       ORDER BY u.name'
    );
    $chairpersons_all->execute([':sid' => $season['id']]);
    $chairpersons_all = $chairpersons_all->fetchAll();
  } else {
    $chairpersons_all = $pdo->query(
      'SELECT u.id, u.name, u.email, COALESCE(d.name, "") AS department, NULL AS sports
       FROM users u
       JOIN roles r ON r.id = u.role_id AND r.name = "chairperson"
       LEFT JOIN departments d ON d.id = u.department_id
       ORDER BY u.name'
    )->fetchAll();
  }
}

include __DIR__ . '/partials/header.php';
?>
<div class="row g-3">
  <div class="col-12">
    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h4 mb-1">Welcome back, <?php echo htmlspecialchars($user['name']); ?>!</h2>
        <p class="text-muted mb-0">Role: <?php echo htmlspecialchars($user['role_name']); ?><?php if ($user['department_name']) echo ' • Dept: ' . htmlspecialchars($user['department_name']); ?></p>
      </div>
    </div>
  </div>

  <?php if ($user['role_name'] === 'admin'): ?>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body">
        <h5 class="card-title">User Management</h5>
        <p class="card-text">Create and manage users, assign roles and departments.</p>
        <a href="<?php echo BASE_URL; ?>/admin/users.php" class="btn btn-primary">Manage Users</a>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body">
        <h5 class="card-title">Setup</h5>
        <p class="card-text">Manage departments, sports, and seasons.</p>
        <a href="<?php echo BASE_URL; ?>/admin/setup.php" class="btn btn-primary">Open Setup</a>
      </div>
    </div>
  </div>
  <div class="col-12">
    <div class="card h-100"><div class="card-body">
      <h5 class="card-title mb-3">User Directory</h5>
      <form class="row g-2 mb-2" method="get">
        <div class="col-sm-6 col-md-4 col-lg-3">
          <label class="form-label">Filter by Department</label>
          <select name="dept" class="form-select" onchange="this.form.submit()">
            <option value="0">All Departments</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?php echo (int)$d['id']; ?>" <?php if (!empty($deptFilter) && (int)$deptFilter === (int)$d['id']) echo 'selected'; ?>>
                <?php echo htmlspecialchars($d['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>
      <div class="row g-3">
        <div class="col-md-6 col-lg-4">
          <div class="border rounded p-2 h-100">
            <h6 class="mb-2">Deans</h6>
            <div class="table-responsive" style="max-height: 320px; overflow:auto;">
              <table class="table table-sm">
                <thead><tr><th>Name</th><th>Email</th><th>Department</th></tr></thead>
                <tbody>
                  <?php foreach ($deans as $u): ?>
                    <tr>
                      <td><?php echo htmlspecialchars($u['name']); ?></td>
                      <td><?php echo htmlspecialchars($u['email']); ?></td>
                      <td><?php echo htmlspecialchars($u['department']); ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if (empty($deans)): ?><tr><td colspan="3" class="text-muted">No deans</td></tr><?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div class="col-md-6 col-lg-4">
          <div class="border rounded p-2 h-100">
            <h6 class="mb-2">Coaches</h6>
            <div class="table-responsive" style="max-height: 320px; overflow:auto;">
              <table class="table table-sm">
                <thead><tr><th>Name</th><th>Email</th><th>Department</th><th>Sports</th></tr></thead>
                <tbody>
                  <?php foreach ($coaches as $u): ?>
                    <tr>
                      <td><?php echo htmlspecialchars($u['name']); ?></td>
                      <td><?php echo htmlspecialchars($u['email']); ?></td>
                      <td><?php echo htmlspecialchars($u['department']); ?></td>
                      <td><?php echo htmlspecialchars($coachSports[(int)$u['id']] ?? ''); ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if (empty($coaches)): ?><tr><td colspan="3" class="text-muted">No coaches</td></tr><?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div class="col-md-12 col-lg-4">
          <div class="border rounded p-2 h-100">
            <h6 class="mb-2">Players</h6>
            <div class="table-responsive" style="max-height: 320px; overflow:auto;">
              <table class="table table-sm">
                <thead><tr><th>Name</th><th>Email</th><th>Department</th><th>Sports</th></tr></thead>
                <tbody>
                  <?php foreach ($players as $u): ?>
                    <tr>
                      <td><?php echo htmlspecialchars($u['name']); ?></td>
                      <td><?php echo htmlspecialchars($u['email']); ?></td>
                      <td><?php echo htmlspecialchars($u['department']); ?></td>
                      <td><?php echo htmlspecialchars($playerSports[(int)$u['id']] ?? ''); ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if (empty($players)): ?><tr><td colspan="4" class="text-muted">No players</td></tr><?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div></div>
  </div>
  <?php endif; ?>

  <?php if ($user['role_name'] === 'admin'): ?>
  <div class="col-12">
    <div class="card h-100"><div class="card-body">
      <h5 class="card-title mb-3">Chairpersons Directory</h5>
      <div class="table-responsive">
        <table class="table table-sm">
          <thead><tr><th>Name</th><th>Email</th><th>Department</th><th>Sports (Active Season)</th></tr></thead>
          <tbody>
            <?php foreach ($chairpersons_all as $u): ?>
              <tr>
                <td><?php echo htmlspecialchars($u['name']); ?></td>
                <td><?php echo htmlspecialchars($u['email']); ?></td>
                <td><?php echo htmlspecialchars($u['department']); ?></td>
                <td><?php echo htmlspecialchars($u['sports'] ?? ''); ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($chairpersons_all)): ?><tr><td colspan="4" class="text-muted">No chairpersons</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div></div>
  </div>
  <?php endif; ?>

  <?php if ($user['role_name'] === 'chairperson'): ?>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body">
        <h5 class="card-title">Events</h5>
        <p class="card-text">Create schedules,  and verify scores.</p>
        <a href="<?php echo BASE_URL; ?>/chairperson/events.php" class="btn btn-primary">Manage Events</a>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($user['role_name'] === 'dean'): ?>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body">
        <h5 class="card-title">Approvals</h5>
        <p class="card-text">Approve department teams and rosters.</p>
        <a href="<?php echo BASE_URL; ?>/dean/approvals.php" class="btn btn-primary">View Approvals</a>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($user['role_name'] === 'coach'): ?>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body">
        <h5 class="card-title">Teams</h5>
        <p class="card-text">Manage team rosters and submit results.</p>
        <a href="<?php echo BASE_URL; ?>/coach/teams.php" class="btn btn-primary">Manage Teams</a>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($user['role_name'] === 'student'): ?>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body">
        <h5 class="card-title">My Department</h5>
        <p class="card-text">Choose or update your department for participation and visibility.</p>
        <a href="<?php echo BASE_URL; ?>/student/department.php" class="btn btn-primary">Set Department</a>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body">
        <h5 class="card-title">Schedule</h5>
        <p class="card-text">View upcoming fixtures and results.</p>
        <a href="<?php echo BASE_URL; ?>/student/schedule.php" class="btn btn-primary">View Schedule</a>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
