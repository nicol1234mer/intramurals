<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_role(['dean']);
$pdo = get_db();
$user = current_user();

// Get active season
$season = $pdo->query('SELECT * FROM seasons WHERE active = 1 LIMIT 1')->fetch();
if (!$season) {
  include __DIR__ . '/../partials/header.php';
  echo '<div class="alert alert-warning m-3">No active season. Ask admin to activate a season.</div>';
  include __DIR__ . '/../partials/footer.php';
  exit;
}

// Dean requests assigning a coach to a sport (requires admin approval)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_coach'])) {
  $coach_id = (int)($_POST['coach_id'] ?? 0);
  $sport_id = (int)($_POST['sport_id'] ?? 0);
  // Coach must be in the same department and have coach role
  $coachChk = $pdo->prepare('SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND r.name = "coach" AND u.department_id = ?');
  $coachChk->execute([$coach_id, $user['department_id']]);
  // Sport must exist
  $sportChk = $pdo->prepare('SELECT 1 FROM sports WHERE id = ?');
  $sportChk->execute([$sport_id]);
  if (!$coachChk->fetchColumn()) {
    $error = 'Select a valid coach from your department.';
  } elseif (!$sportChk->fetchColumn()) {
    $error = 'Invalid sport selection.';
  } else {
    // Insert or reset to pending
    $ins = $pdo->prepare('INSERT INTO coach_requests (coach_id, sport_id, season_id, requested_by, status) VALUES (?,?,?,? ,"pending") ON DUPLICATE KEY UPDATE status = VALUES(status), notes = NULL, decided_at = NULL, decided_by = NULL');
    $ins->execute([$coach_id, $sport_id, $season['id'], $user['id']]);
    $notice = 'Coach assignment request submitted. Awaiting admin approval.';
  }
}

// Handle approve/reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['decide'])) {
  $tp_id = (int)$_POST['tp_id'];
  $action = $_POST['action'] === 'approve' ? 'approved' : 'rejected';
  $notes = trim($_POST['notes'] ?? '');
  // Only act on entries from the active season
  $stmt = $pdo->prepare('UPDATE team_players tp 
    JOIN teams t ON t.id = tp.team_id 
    SET tp.status = ?, tp.reviewed_by = ?, tp.reviewed_at = NOW(), tp.notes = ?
    WHERE tp.id = ? AND t.season_id = ? AND t.department_id = ? AND tp.status = "pending"');
  $stmt->execute([$action, $user['id'], $notes, $tp_id, $season['id'], $user['department_id']]);
  if ($stmt->rowCount() > 0) {
    $notice = 'Decision saved.';
  } else {
    $error = 'Unable to update. It may have been already reviewed.';
  }
}

// Fetch pending and recent decisions
$pending = $pdo->prepare('SELECT tp.id, u.name AS player_name, u.email AS player_email, t.name AS team_name, s.name AS sport_name, d.name AS department_name
  FROM team_players tp
  JOIN users u ON u.id = tp.user_id
  JOIN teams t ON t.id = tp.team_id
  JOIN sports s ON s.id = t.sport_id
  JOIN departments d ON d.id = t.department_id
  WHERE tp.status = "pending" AND t.season_id = ? AND t.department_id = ?
  ORDER BY d.name, s.name, u.name');
$pending->execute([$season['id'], $user['department_id']]);
$pending = $pending->fetchAll();

$recent = $pdo->prepare('SELECT tp.id, tp.status, tp.reviewed_at, tp.notes, u.name AS player_name, t.name AS team_name, s.name AS sport_name, d.name AS department_name
  FROM team_players tp
  JOIN users u ON u.id = tp.user_id
  JOIN teams t ON t.id = tp.team_id
  JOIN sports s ON s.id = t.sport_id
  JOIN departments d ON d.id = t.department_id
  WHERE tp.status IN ("approved","rejected") AND t.season_id = ? AND t.department_id = ?
  ORDER BY tp.reviewed_at DESC
  LIMIT 20');
$recent->execute([$season['id'], $user['department_id']]);
$recent = $recent->fetchAll();

// Data sources for coach assignment requests by this dean
$coachList = $pdo->prepare('SELECT u.id, u.name FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = "coach" AND u.department_id = ? ORDER BY u.name');
$coachList->execute([$user['department_id']]);
$coachList = $coachList->fetchAll();
$sportsList = $pdo->query('SELECT id, name FROM sports ORDER BY name')->fetchAll();

$pendingCoach = $pdo->prepare('SELECT cr.id, u.name AS coach_name, s.name AS sport_name, cr.created_at, cr.coach_consent
  FROM coach_requests cr
  JOIN users u ON u.id = cr.coach_id
  JOIN sports s ON s.id = cr.sport_id
  WHERE cr.status = "pending" AND cr.requested_by = ? AND cr.season_id = ?
  ORDER BY cr.created_at ASC');
$pendingCoach->execute([$user['id'], $season['id']]);
$pendingCoach = $pendingCoach->fetchAll();

$recentCoach = $pdo->prepare('SELECT cr.id, cr.status, cr.decided_at, cr.notes, u.name AS coach_name, s.name AS sport_name, cr.coach_consent
  FROM coach_requests cr
  JOIN users u ON u.id = cr.coach_id
  JOIN sports s ON s.id = cr.sport_id
  WHERE cr.status IN ("approved","rejected") AND cr.requested_by = ? AND cr.season_id = ?
  ORDER BY cr.decided_at DESC LIMIT 20');
$recentCoach->execute([$user['id'], $season['id']]);
$recentCoach = $recentCoach->fetchAll();

include __DIR__ . '/../partials/header.php';
?>

<h1 class="h4 mb-3">Roster Approvals (<?php echo htmlspecialchars($season['name']); ?>)</h1>

<?php if (!empty($notice)): ?><div class="alert alert-success"><?php echo htmlspecialchars($notice); ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card h-100"><div class="card-body">
      <h5>Pending Roster Entries</h5>
      <?php if (!$pending): ?><div class="alert alert-info">No pending items.</div><?php endif; ?>
      <?php if ($pending): ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead><tr><th>Player</th><th>Team</th><th>Sport</th><th>Department</th><th class="text-end">Action</th></tr></thead>
          <tbody>
            <?php foreach ($pending as $p): ?>
            <tr>
              <td><?php echo htmlspecialchars($p['player_name']); ?><br><small class="text-muted"><?php echo htmlspecialchars($p['player_email']); ?></small></td>
              <td><?php echo htmlspecialchars($p['team_name']); ?></td>
              <td><?php echo htmlspecialchars($p['sport_name']); ?></td>
              <td><?php echo htmlspecialchars($p['department_name']); ?></td>
              <td class="text-end">
                <form method="post" class="d-flex gap-2 justify-content-end">
                  <input type="hidden" name="tp_id" value="<?php echo (int)$p['id']; ?>">
                  <input type="hidden" name="decide" value="1">
                  <input type="text" name="notes" class="form-control form-control-sm" placeholder="Notes (optional)" style="max-width: 200px;">
                  <button class="btn btn-sm btn-outline-danger" name="action" value="reject">Reject</button>
                  <button class="btn btn-sm btn-success" name="action" value="approve">Approve</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div></div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100"><div class="card-body">
      <h5>Recent Decisions</h5>
      <?php if (!$recent): ?><div class="alert alert-light">No recent approvals/rejections.</div><?php endif; ?>
      <?php if ($recent): ?>
      <ul class="list-group list-group-flush">
        <?php foreach ($recent as $r): ?>
          <li class="list-group-item d-flex justify-content-between align-items-start">
            <div>
              <div><strong><?php echo htmlspecialchars($r['player_name']); ?></strong> — <?php echo htmlspecialchars($r['team_name']); ?> (<?php echo htmlspecialchars($r['sport_name']); ?>)</div>
              <div class="small text-muted"><?php echo htmlspecialchars($r['department_name']); ?> • <?php echo htmlspecialchars($r['reviewed_at']); ?><?php if (!empty($r['notes'])): ?> • Notes: <?php echo htmlspecialchars($r['notes']); ?><?php endif; ?></div>
            </div>
            <span class="badge <?php echo $r['status']==='approved' ? 'bg-success' : 'bg-danger'; ?>"><?php echo ucfirst($r['status']); ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div></div>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-lg-7">
    <div class="card h-100"><div class="card-body">
      <h5>Request Coach Assignment</h5>
      <form method="post" class="row g-2 align-items-end">
        <div class="col-md-5">
          <label class="form-label">Coach (<?php echo htmlspecialchars($user['department_name']); ?>)</label>
          <select name="coach_id" class="form-select" required>
            <option value="">Select coach</option>
            <?php foreach ($coachList as $c): ?>
              <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5">
          <label class="form-label">Sport</label>
          <select name="sport_id" class="form-select" required>
            <option value="">Select sport</option>
            <?php foreach ($sportsList as $s): ?>
              <option value="<?php echo (int)$s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <button class="btn btn-primary w-100" name="request_coach">Request</button>
        </div>
      </form>
      <div class="mt-3">
        <h6>My Pending Requests</h6>
        <?php if (!$pendingCoach): ?><div class="text-muted">No pending coach requests.</div><?php endif; ?>
        <?php if ($pendingCoach): ?>
          <ul class="list-group list-group-flush">
            <?php foreach ($pendingCoach as $r): ?>
              <li class="list-group-item d-flex justify-content-between">
                <span><?php echo htmlspecialchars($r['coach_name']); ?> — <?php echo htmlspecialchars($r['sport_name']); ?></span>
                <span class="d-inline-flex gap-2 align-items-center">
                  <span class="badge bg-warning text-dark">Pending</span>
                  <span class="badge <?php echo $r['coach_consent']==='accepted' ? 'bg-success' : ($r['coach_consent']==='declined' ? 'bg-danger' : 'bg-secondary'); ?>">Coach: <?php echo ucfirst($r['coach_consent']); ?></span>
                </span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div></div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100"><div class="card-body">
      <h5>Recent Coach Decisions</h5>
      <?php if (!$recentCoach): ?><div class="alert alert-light">No recent items.</div><?php endif; ?>
      <?php if ($recentCoach): ?>
        <ul class="list-group list-group-flush">
          <?php foreach ($recentCoach as $r): ?>
            <li class="list-group-item d-flex justify-content-between align-items-start">
              <div>
                <div><strong><?php echo htmlspecialchars($r['coach_name']); ?></strong> — <?php echo htmlspecialchars($r['sport_name']); ?></div>
                <div class="small text-muted"><?php echo htmlspecialchars($r['decided_at']); ?><?php if (!empty($r['notes'])): ?> • Notes: <?php echo htmlspecialchars($r['notes']); ?><?php endif; ?></div>
              </div>
              <div class="d-flex gap-2 align-items-center">
                <span class="badge <?php echo $r['status']==='approved' ? 'bg-success' : 'bg-danger'; ?>"><?php echo ucfirst($r['status']); ?></span>
                <span class="badge <?php echo $r['coach_consent']==='accepted' ? 'bg-success' : ($r['coach_consent']==='declined' ? 'bg-danger' : 'bg-secondary'); ?>">Coach: <?php echo ucfirst($r['coach_consent']); ?></span>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div></div>
  </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
