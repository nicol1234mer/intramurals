<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_role(['coach']);
$pdo = get_db();
$user = current_user();

// Detect if sports.min_players exists
$hasMinPlayers = false;
try {
  $hasMinPlayers = (bool)$pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sports' AND COLUMN_NAME = 'min_players'")->fetchColumn();
} catch (Throwable $e) { $hasMinPlayers = false; }

// Handle coach consent decisions for assignment requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['coach_consent_decide'])) {
    $req_id = (int)($_POST['req_id'] ?? 0);
    $decision = $_POST['decision'] === 'accept' ? 'accepted' : 'declined';
    // Only allow changing when request belongs to this coach, active season, and still pending admin decision
    $upd = $pdo->prepare('UPDATE coach_requests SET coach_consent = ?, coach_consented_at = NOW()
      WHERE id = ? AND coach_id = ? AND season_id = ? AND status = "pending" AND coach_consent = "pending"');
    $upd->execute([$decision, $req_id, $user['id'], $season['id']]);
    if ($upd->rowCount() > 0) {
      $notice = $decision === 'accepted' ? 'You accepted the assignment.' : 'You declined the assignment.';
    } else {
      $error = 'Unable to update. This request may have been processed already.';
    }
  }
}

// Load coach assignment requests for this coach (active season)
$coachReqs = $pdo->prepare('SELECT cr.id, sp.name AS sport_name, du.name AS requested_by_name, cr.coach_consent, cr.status, cr.created_at, cr.coach_consented_at
  FROM coach_requests cr
  JOIN sports sp ON sp.id = cr.sport_id
  JOIN users du ON du.id = cr.requested_by
  WHERE cr.coach_id = ? AND cr.season_id = ?
  ORDER BY cr.created_at DESC');
$coachReqs->execute([$user['id'], $season['id']]);
$coachReqs = $coachReqs->fetchAll();

// Get active season
$season = $pdo->query('SELECT * FROM seasons WHERE active = 1 LIMIT 1')->fetch();
if (!$season) {
  include __DIR__ . '/../partials/header.php';
  echo '<div class="alert alert-warning m-3">No active season. Please contact admin.</div>';
  include __DIR__ . '/../partials/footer.php';
  exit;
}

// Determine sports approved for this coach in the active season
$appr = $pdo->prepare('SELECT sport_id FROM coach_requests WHERE coach_id = ? AND season_id = ? AND status = "approved"');
$appr->execute([$user['id'], $season['id']]);
$approvedSportIds = array_map('intval', array_column($appr->fetchAll(PDO::FETCH_ASSOC), 'sport_id'));
// If none, ensure queries yield empty by using IN (NULL)
$inList = $approvedSportIds ? implode(',', $approvedSportIds) : 'NULL';

// Fetch only approved sports for this coach
if ($hasMinPlayers) {
  $sports = $pdo->query('SELECT id, name, COALESCE(min_players, 0) AS min_players FROM sports WHERE id IN (' . $inList . ') ORDER BY name')->fetchAll();
} else {
  $sports = $pdo->query('SELECT id, name FROM sports WHERE id IN (' . $inList . ') ORDER BY name')->fetchAll();
}

// Ensure a team exists per sport for this coach's department in current season when requested
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['create_team'])) {
    $sport_id = (int)$_POST['sport_id'];
    // Ensure coach is approved for this sport
    if (!in_array($sport_id, $approvedSportIds, true)) {
      $error = 'You are not approved to manage this sport.';
    } else {
    // Avoid duplicates
    $stmt = $pdo->prepare('SELECT id FROM teams WHERE department_id = ? AND sport_id = ? AND season_id = ?');
    $stmt->execute([$user['department_id'], $sport_id, $season['id']]);
    $existing = $stmt->fetchColumn();
    if (!$existing) {
      $sportName = $pdo->prepare('SELECT name FROM sports WHERE id = ?');
      $sportName->execute([$sport_id]);
      $sname = $sportName->fetchColumn() ?: 'Team';
      $team_name = ($user['department_name'] ?? 'Dept') . ' ' . $sname;
      $ins = $pdo->prepare('INSERT INTO teams (name, department_id, sport_id, season_id) VALUES (?,?,?,?)');
      $ins->execute([$team_name, $user['department_id'], $sport_id, $season['id']]);
      $notice = 'Team created: ' . htmlspecialchars($team_name);
    }
    }
  }
  if (isset($_POST['add_player'])) {
    $team_id = (int)$_POST['team_id'];
    $fullname = trim($_POST['fullname'] ?? '');
    // Check coach owns team
    $owns = $pdo->prepare('SELECT 1 FROM teams WHERE id = ? AND department_id = ? AND season_id = ? AND sport_id IN (' . $inList . ')');
    $owns->execute([$team_id, $user['department_id'], $season['id']]);
    if ($owns->fetch()) {
      // Find first user by full name and proceed
      $find = $pdo->prepare('SELECT id, department_id FROM users WHERE name = ? LIMIT 1');
      $find->execute([$fullname]);
      $urow = $find->fetch(PDO::FETCH_ASSOC);
      if ($urow && isset($urow['id'])) {
        if ((int)$urow['department_id'] !== (int)$user['department_id']) {
          $error = 'You can only add players from your own department.';
        } else {
          // Insert pending player
          $ins = $pdo->prepare('INSERT INTO team_players (team_id, user_id, added_by, status) VALUES (?,?,?,"pending") ON DUPLICATE KEY UPDATE status = VALUES(status)');
          $ins->execute([$team_id, (int)$urow['id'], $user['id']]);
          $notice = 'Player added (pending approval).';
        }
      } else {
        $error = 'User not found by that name.';
      }
    } else {
      $error = 'Invalid team access.';
    }
  }
  if (isset($_POST['remove_player'])) {
    $tp_id = (int)$_POST['tp_id'];
    $team_id = (int)$_POST['team_id'];
    $del = $pdo->prepare('DELETE tp FROM team_players tp JOIN teams t ON t.id = tp.team_id WHERE tp.id = ? AND tp.team_id = ? AND t.department_id = ? AND t.season_id = ? AND t.sport_id IN (' . $inList . ') AND tp.status = "pending"');
    $del->execute([$tp_id, $team_id, $user['department_id'], $season['id']]);
    if ($del->rowCount() > 0) {
      $notice = 'Pending player removed.';
    } else {
      $error = 'Cannot remove: only pending entries can be removed.';
    }
  }
}

// Get teams for this coach's department in active season, only for approved sports
$teamsStmt = $pdo->prepare('SELECT t.*, s.name AS sport_name FROM teams t JOIN sports s ON s.id = t.sport_id WHERE t.department_id = ? AND t.season_id = ? AND t.sport_id IN (' . $inList . ') ORDER BY s.name');
$teamsStmt->execute([$user['department_id'], $season['id']]);
$teams = $teamsStmt->fetchAll();

// Fetch roster per team
$rosters = [];
if ($teams) {
  $ids = implode(',', array_map('intval', array_column($teams, 'id')));
  $rows = $pdo->query("SELECT tp.*, u.name AS player_name, u.email AS player_email, t.id AS team_id FROM team_players tp JOIN users u ON u.id = tp.user_id JOIN teams t ON t.id = tp.team_id WHERE tp.team_id IN ($ids) ORDER BY tp.status, u.name")->fetchAll();
  foreach ($rows as $r) { $rosters[$r['team_id']][] = $r; }
}

include __DIR__ . '/../partials/header.php';
?>

<h1 class="h4 mb-3">Team Management (<?php echo htmlspecialchars($season['name']); ?>)</h1>

<?php if (!empty($notice)): ?><div class="alert alert-success"><?php echo htmlspecialchars($notice); ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-12">
    <div class="card h-100"><div class="card-body">
      <h5>Coach Assignments</h5>
      <?php if (!$coachReqs): ?><div class="alert alert-light">No assignment requests.</div><?php endif; ?>
      <?php if ($coachReqs): ?>
      <ul class="list-group list-group-flush">
        <?php foreach ($coachReqs as $cr): ?>
          <li class="list-group-item d-flex justify-content-between align-items-start">
            <div>
              <div><strong><?php echo htmlspecialchars($cr['sport_name']); ?></strong> • Requested by: <?php echo htmlspecialchars($cr['requested_by_name']); ?></div>
              <div class="small text-muted">Created: <?php echo htmlspecialchars($cr['created_at']); ?><?php if (!empty($cr['coach_consented_at'])): ?> • Consented: <?php echo htmlspecialchars($cr['coach_consented_at']); ?><?php endif; ?></div>
            </div>
            <div class="d-flex gap-2 align-items-center">
              <span class="badge <?php
                echo $cr['status']==='pending' ? 'bg-warning text-dark' : ($cr['status']==='approved' ? 'bg-success' : 'bg-danger');
              ?>"><?php echo ucfirst($cr['status']); ?></span>
              <span class="badge <?php
                echo $cr['coach_consent']==='pending' ? 'bg-secondary' : ($cr['coach_consent']==='accepted' ? 'bg-success' : 'bg-danger');
              ?>"><?php echo 'Coach: ' . ucfirst($cr['coach_consent']); ?></span>
              <?php if ($cr['status']==='pending' && $cr['coach_consent']==='pending'): ?>
                <form method="post" class="d-inline">
                  <input type="hidden" name="req_id" value="<?php echo (int)$cr['id']; ?>">
                  <input type="hidden" name="coach_consent_decide" value="1">
                  <button class="btn btn-sm btn-outline-danger" name="decision" value="decline">Decline</button>
                  <button class="btn btn-sm btn-success" name="decision" value="accept">Accept</button>
                </form>
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card h-100"><div class="card-body">
      <h5>Sports</h5>
      <ul class="list-group list-group-flush">
        <?php foreach ($sports as $s): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <span><?php echo htmlspecialchars($s['name']); ?><?php if ($hasMinPlayers && isset($s['min_players']) && (int)$s['min_players']>0): ?> <small class="text-muted">(min <?php echo (int)$s['min_players']; ?>)</small><?php endif; ?></span>
            <form method="post" class="m-0">
              <input type="hidden" name="sport_id" value="<?php echo (int)$s['id']; ?>">
              <button class="btn btn-sm btn-outline-primary" name="create_team">Create Team</button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    </div></div>
  </div>
  <div class="col-md-8">
    <div class="card h-100"><div class="card-body">
      <h5>Your Teams</h5>
      <?php if (!$teams): ?>
        <div class="alert alert-info">No teams yet. Create one from the Sports list.</div>
      <?php endif; ?>
      <?php foreach ($teams as $t): ?>
        <div class="border rounded p-3 mb-3">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <strong><?php echo htmlspecialchars($t['name']); ?> <small class="text-muted">(<?php echo htmlspecialchars($t['sport_name']); ?>)</small></strong>
            <form method="post" class="d-flex gap-2">
              <input type="hidden" name="team_id" value="<?php echo (int)$t['id']; ?>">
              <input type="text" name="fullname" class="form-control form-control-sm" placeholder="Student full name" required>
              <button class="btn btn-sm btn-primary" name="add_player">Add Player</button>
            </form>
          </div>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead><tr><th>Player</th><th>Email</th><th>Status</th><th class="text-end">Action</th></tr></thead>
              <tbody>
                <?php foreach ($rosters[$t['id']] ?? [] as $p): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($p['player_name']); ?></td>
                    <td><?php echo htmlspecialchars($p['player_email']); ?></td>
                    <td>
                      <?php if ($p['status']==='approved'): ?><span class="badge bg-success">Approved</span>
                      <?php elseif ($p['status']==='rejected'): ?><span class="badge bg-danger">Rejected</span>
                      <?php else: ?><span class="badge bg-warning text-dark">Pending</span><?php endif; ?>
                    </td>
                    <td class="text-end">
                      <?php if ($p['status']==='pending'): ?>
                      <form method="post" class="d-inline">
                        <input type="hidden" name="tp_id" value="<?php echo (int)$p['id']; ?>">
                        <input type="hidden" name="team_id" value="<?php echo (int)$t['id']; ?>">
                        <button class="btn btn-sm btn-outline-danger" name="remove_player">Remove</button>
                      </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endforeach; ?>
    </div></div>
  </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
