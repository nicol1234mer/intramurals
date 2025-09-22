<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_role(['chairperson']);
$pdo = get_db();
$user = current_user();

// Active season
$season = $pdo->query('SELECT * FROM seasons WHERE active = 1 LIMIT 1')->fetch();
if (!$season) {
  include __DIR__ . '/../partials/header.php';
  echo '<div class="alert alert-warning m-3">No active season. Ask admin to activate a season.</div>';
  include __DIR__ . '/../partials/footer.php';
  exit;
}

// Determine chairperson's approved sport for this season
$approvedStmt = $pdo->prepare('SELECT cr.*, s.name AS sport_name FROM chair_requests cr JOIN sports s ON s.id = cr.sport_id WHERE cr.user_id = ? AND cr.season_id = ? AND cr.status = "approved" LIMIT 1');
$approvedStmt->execute([$user['id'], $season['id']]);
$approved = $approvedStmt->fetch();

// Pending request (if any)
$pendingStmt = $pdo->prepare('SELECT cr.*, s.name AS sport_name FROM chair_requests cr JOIN sports s ON s.id = cr.sport_id WHERE cr.user_id = ? AND cr.season_id = ? AND cr.status = "pending" LIMIT 1');
$pendingStmt->execute([$user['id'], $season['id']]);
$pending = $pendingStmt->fetch();

// Load sports for request dropdown
$allSports = $pdo->query('SELECT id, name FROM sports ORDER BY name')->fetchAll();

// If approved, limit available sports to the approved one for scheduling UI
$sports = [];
if ($approved) { $sports = [[ 'id' => $approved['sport_id'], 'name' => $approved['sport_name'] ]]; }
$teamsBySport = [];
$teamsStmt = $pdo->prepare('SELECT t.id, t.name, t.sport_id, d.name AS department_name FROM teams t JOIN departments d ON d.id = t.department_id WHERE t.season_id = ? ORDER BY d.name, t.name');
$teamsStmt->execute([$season['id']]);
foreach ($teamsStmt->fetchAll() as $t) { $teamsBySport[$t['sport_id']][] = $t; }

// Handle request/create/update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Submit or resubmit sport request
  if (isset($_POST['request_sport'])) {
    $req_sport_id = (int)($_POST['sport_id'] ?? 0);
    // Validate sport exists
    $chk = $pdo->prepare('SELECT 1 FROM sports WHERE id = ?');
    $chk->execute([$req_sport_id]);
    if (!$chk->fetchColumn()) {
      $error = 'Invalid sport selected.';
    } else {
      // Insert or reset to pending for this season
      $ins = $pdo->prepare('INSERT INTO chair_requests (user_id, sport_id, season_id, status) VALUES (?,?,?,"pending") ON DUPLICATE KEY UPDATE status = VALUES(status), notes = NULL, decided_at = NULL, decided_by = NULL');
      $ins->execute([$user['id'], $req_sport_id, $season['id']]);
      $notice = 'Request submitted. Awaiting admin approval.';
      // Refresh flags
      $approved = false; $pending = ['sport_id' => $req_sport_id];
    }
  }
  // Create fixture
  if (isset($_POST['create_fixture'])) {
    $sport_id = (int)($_POST['sport_id'] ?? 0);
    $home_team_id = (int)($_POST['home_team_id'] ?? 0);
    $away_team_id = (int)($_POST['away_team_id'] ?? 0);
    $date = trim($_POST['match_date'] ?? ''); // format YYYY-MM-DD
    $time = trim($_POST['match_time'] ?? ''); // format HH:MM (24h)
    $venue = trim($_POST['venue'] ?? '');

    // Basic validations
    if ($home_team_id === $away_team_id) {
      $error = 'Home and away teams must be different.';
    } else {
      // Only allow scheduling if approved for this sport in the active season
      $allow = $pdo->prepare('SELECT 1 FROM chair_requests WHERE user_id = ? AND season_id = ? AND sport_id = ? AND status = "approved"');
      $allow->execute([$user['id'], $season['id'], $sport_id]);
      if (!$allow->fetchColumn()) {
        $error = 'You are not approved to manage this sport. Please request and wait for admin approval.';
      } else {
      // Ensure teams belong to sport and active season
      $chk = $pdo->prepare('SELECT COUNT(*) FROM teams WHERE id IN (?, ?) AND sport_id = ? AND season_id = ?');
      $chk->execute([$home_team_id, $away_team_id, $sport_id, $season['id']]);
      if ((int)$chk->fetchColumn() !== 2) {
        $error = 'Selected teams are invalid for the chosen sport/season.';
      } else {
        // Combine date + time into DATETIME
        $dt = DateTime::createFromFormat('Y-m-d H:i', $date . ' ' . $time);
        if (!$dt) {
          $error = 'Invalid date/time format. Please use the provided pickers.';
        } else {
          $stmt = $pdo->prepare('INSERT INTO fixtures (season_id, sport_id, home_team_id, away_team_id, match_datetime, venue) VALUES (?,?,?,?,?,?)');
          $stmt->execute([$season['id'], $sport_id, $home_team_id, $away_team_id, $dt->format('Y-m-d H:i:s'), $venue]);
          $notice = 'Fixture scheduled successfully.';
        }
      }
      }
    }
  }

  // Update fixture time/venue
  if (isset($_POST['update_fixture'])) {
    $fx_id = (int)($_POST['fixture_id'] ?? 0);
    $date = trim($_POST['match_date'] ?? '');
    $time = trim($_POST['match_time'] ?? '');
    $venue = trim($_POST['venue'] ?? '');
    $dt = DateTime::createFromFormat('Y-m-d H:i', $date . ' ' . $time);
    if ($dt) {
      // Ensure chair is approved for this fixture's sport in the same season
      $auth = $pdo->prepare('SELECT 1 FROM fixtures f
        JOIN chair_requests cr ON cr.sport_id = f.sport_id AND cr.season_id = f.season_id
        WHERE f.id = ? AND cr.user_id = ? AND cr.status = "approved"');
      $auth->execute([$fx_id, $user['id']]);
      if ($auth->fetchColumn()) {
        $upd = $pdo->prepare('UPDATE fixtures SET match_datetime = ?, venue = ? WHERE id = ?');
        $upd->execute([$dt->format('Y-m-d H:i:s'), $venue, $fx_id]);
        if ($upd->rowCount() > 0) { $notice = 'Fixture updated.'; } else { $notice = 'No changes made.'; }
      } else {
        $error = 'You are not approved to modify this fixture.';
      }
    } else {
      $error = 'Invalid date/time format.';
    }
  }
  // Finish fixture with scores
  if (isset($_POST['finish_fixture'])) {
    $fx_id = (int)($_POST['fixture_id'] ?? 0);
    $home_score = isset($_POST['home_score']) ? max(0, (int)$_POST['home_score']) : 0;
    $away_score = isset($_POST['away_score']) ? max(0, (int)$_POST['away_score']) : 0;
    // Ensure chair is approved for this fixture's sport/season
    $auth = $pdo->prepare('SELECT f.id FROM fixtures f
      JOIN chair_requests cr ON cr.sport_id = f.sport_id AND cr.season_id = f.season_id AND cr.user_id = ? AND cr.status = "approved"
      WHERE f.id = ? AND f.status = "scheduled"');
    $auth->execute([$user['id'], $fx_id]);
    $fx_ok = $auth->fetchColumn();
    if ($fx_ok) {
      // Upsert into scores
      $sid = $pdo->prepare('SELECT id FROM scores WHERE fixture_id = ?');
      $sid->execute([$fx_id]);
      $score_id = $sid->fetchColumn();
      if ($score_id) {
        $updS = $pdo->prepare('UPDATE scores SET home_score = ?, away_score = ?, approved_by = ?, created_at = NOW() WHERE id = ?');
        $updS->execute([$home_score, $away_score, $user['id'], $score_id]);
      } else {
        $insS = $pdo->prepare('INSERT INTO scores (fixture_id, home_score, away_score, approved_by, created_at) VALUES (?,?,?,?, NOW())');
        $insS->execute([$fx_id, $home_score, $away_score, $user['id']]);
      }
      // Mark fixture completed
      $updF = $pdo->prepare('UPDATE fixtures SET status = "completed" WHERE id = ?');
      $updF->execute([$fx_id]);
      $notice = 'Result posted and fixture marked as completed.';
    } else {
      $error = 'Not authorized or fixture already finished/cancelled.';
    }
  }
}

// Fetch existing fixtures for the active season and mark edit-eligibility, include scores
$fixtures = $pdo->prepare('SELECT f.*, sh.name AS sport_name, th.name AS home_team, ta.name AS away_team,
  (cr.id IS NOT NULL) AS can_edit,
  sc.home_score, sc.away_score
  FROM fixtures f
  JOIN sports sh ON sh.id = f.sport_id
  JOIN teams th ON th.id = f.home_team_id
  JOIN teams ta ON ta.id = f.away_team_id
  LEFT JOIN chair_requests cr ON cr.sport_id = f.sport_id AND cr.season_id = f.season_id AND cr.user_id = ? AND cr.status = "approved"
  LEFT JOIN scores sc ON sc.fixture_id = f.id
  WHERE f.season_id = ?
  ORDER BY f.match_datetime DESC');
$fixtures->execute([$user['id'], $season['id']]);
$fixtures = $fixtures->fetchAll();

include __DIR__ . '/../partials/header.php';
?>

<h1 class="h4 mb-3">Events Management — Schedule Games (<?php echo htmlspecialchars($season['name']); ?>)</h1>

<?php if (!$approved): ?>
  <div class="alert alert-warning">You must request a sport assignment and wait for admin approval before scheduling fixtures.</div>
<?php endif; ?>

<div class="card mb-3"><div class="card-body">
  <h5 class="mb-2">Request Sport Assignment</h5>
  <form method="post" class="d-flex gap-2 align-items-center">
    <select name="sport_id" class="form-select" style="max-width:340px" <?php echo $approved ? 'disabled' : ''; ?>>
      <?php foreach ($allSports as $as): ?>
        <option value="<?php echo (int)$as['id']; ?>" <?php if ($approved && (int)$approved['sport_id']===(int)$as['id']) echo 'selected'; ?>><?php echo htmlspecialchars($as['name']); ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-outline-primary" name="request_sport" <?php echo $approved ? 'disabled' : ''; ?>><?php echo $approved ? 'Approved' : ($pending ? 'Resubmit Request' : 'Submit Request'); ?></button>
    <?php if ($approved): ?><span class="badge bg-success">Approved for <?php echo htmlspecialchars($approved['sport_name']); ?></span><?php endif; ?>
    <?php if (!$approved && $pending): ?><span class="badge bg-warning text-dark">Pending for <?php echo htmlspecialchars($pending['sport_name']); ?></span><?php endif; ?>
  </form>
</div></div>

<?php if (!empty($notice)): ?><div class="alert alert-success"><?php echo htmlspecialchars($notice); ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card h-100"><div class="card-body">
      <h5 class="mb-3">Create Schedule</h5>
      <form method="post" class="vstack gap-2">
        <div>
          <label class="form-label">Sport</label>
          <?php if ($approved): ?>
            <select name="sport_id" class="form-select" required>
              <option value="<?php echo (int)$approved['sport_id']; ?>"><?php echo htmlspecialchars($approved['sport_name']); ?></option>
            </select>
          <?php else: ?>
            <select name="sport_id" class="form-select" disabled>
              <option value="">Request approval first</option>
            </select>
          <?php endif; ?>
        </div>
        <div class="row g-2">
          <div class="col">
            <label class="form-label">Home Team (ID)</label>
            <select name="home_team_id" class="form-select" <?php echo $approved ? '' : 'disabled'; ?> required>
              <option value="">Select home team</option>
              <?php foreach ($teamsBySport as $sid => $list): ?>
                <optgroup label="<?php echo htmlspecialchars($sports[array_search($sid, array_column($sports, 'id'))]['name'] ?? 'Sport'); ?>">
                <?php foreach ($list as $t): ?>
                  <option value="<?php echo (int)$t['id']; ?>"><?php echo htmlspecialchars($t['name'] . ' — ' . $t['department_name']); ?></option>
                <?php endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col">
            <label class="form-label">Away Team (ID)</label>
            <select name="away_team_id" class="form-select" <?php echo $approved ? '' : 'disabled'; ?> required>
              <option value="">Select away team</option>
              <?php foreach ($teamsBySport as $sid => $list): ?>
                <optgroup label="<?php echo htmlspecialchars($sports[array_search($sid, array_column($sports, 'id'))]['name'] ?? 'Sport'); ?>">
                <?php foreach ($list as $t): ?>
                  <option value="<?php echo (int)$t['id']; ?>"><?php echo htmlspecialchars($t['name'] . ' — ' . $t['department_name']); ?></option>
                <?php endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="row g-2">
          <div class="col-sm-6">
            <label class="form-label">Match Date</label>
            <input type="date" name="match_date" class="form-control" <?php echo $approved ? '' : 'disabled'; ?> required>
          </div>
          <div class="col-sm-6">
            <label class="form-label">Match Time</label>
            <input type="time" name="match_time" class="form-control" step="60" <?php echo $approved ? '' : 'disabled'; ?> required>
            <div class="form-text">24-hour format HH:MM</div>
          </div>
        </div>
        <div>
          <label class="form-label">Venue</label>
          <input type="text" name="venue" class="form-control" placeholder="e.g., Main Field" <?php echo $approved ? '' : 'disabled'; ?> required>
        </div>
        <div>
          <button class="btn btn-primary" name="create_fixture" <?php echo $approved ? '' : 'disabled'; ?>>Schedule Game</button>
        </div>
      </form>
    </div></div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100"><div class="card-body">
      <h5 class="mb-3">Existing Schedule</h5>
      <?php if (!$fixtures): ?><div class="alert alert-light">No fixtures scheduled yet.</div><?php endif; ?>
      <?php if ($fixtures): ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead>
            <tr>
              <th>Sport</th>
              <th>Match</th>
              <th>Date</th>
              <th>Time</th>
              <th>Venue</th>
              <th>Status</th>
              <th>Result</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($fixtures as $f): ?>
              <?php $dt = new DateTime($f['match_datetime']); ?>
              <tr>
                <td><?php echo htmlspecialchars($f['sport_name']); ?></td>
                <td><?php echo htmlspecialchars($f['home_team'] . ' vs ' . $f['away_team']); ?></td>
                <td><?php echo $dt->format('Y-m-d'); ?></td>
                <td><?php echo $dt->format('H:i'); ?></td>
                <td><?php echo htmlspecialchars($f['venue']); ?></td>
                <td>
                  <?php if ($f['status']==='completed'): ?><span class="badge bg-success">Completed</span>
                  <?php elseif ($f['status']==='cancelled'): ?><span class="badge bg-danger">Cancelled</span>
                  <?php else: ?><span class="badge bg-secondary">Scheduled</span><?php endif; ?>
                </td>
                <td>
                  <?php if (isset($f['home_score'])): ?>
                    <strong><?php echo (int)$f['home_score']; ?> - <?php echo (int)$f['away_score']; ?></strong>
                    <?php
                      $winner = null;
                      if ($f['home_score'] > $f['away_score']) { $winner = $f['home_team']; }
                      elseif ($f['away_score'] > $f['home_score']) { $winner = $f['away_team']; }
                    ?>
                    <?php if ($winner): ?><div><span class="badge bg-info text-dark">Winner: <?php echo htmlspecialchars($winner); ?></span></div><?php endif; ?>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td class="text-end">
                  <?php if (!empty($f['can_edit'])): ?>
                    <form method="post" class="d-flex gap-2 align-items-center justify-content-end mb-1">
                      <input type="hidden" name="fixture_id" value="<?php echo (int)$f['id']; ?>">
                      <input type="date" name="match_date" class="form-control form-control-sm" value="<?php echo $dt->format('Y-m-d'); ?>" required>
                      <input type="time" name="match_time" class="form-control form-control-sm" step="60" value="<?php echo $dt->format('H:i'); ?>" required>
                      <input type="text" name="venue" class="form-control form-control-sm" value="<?php echo htmlspecialchars($f['venue']); ?>" placeholder="Venue" required>
                      <button class="btn btn-sm btn-outline-primary" name="update_fixture">Save</button>
                    </form>
                    <?php if ($f['status']==='scheduled'): ?>
                      <form method="post" class="d-flex gap-2 align-items-center justify-content-end">
                        <input type="hidden" name="fixture_id" value="<?php echo (int)$f['id']; ?>">
                        <input type="number" min="0" name="home_score" class="form-control form-control-sm" style="width:90px" placeholder="Home" required>
                        <input type="number" min="0" name="away_score" class="form-control form-control-sm" style="width:90px" placeholder="Away" required>
                        <button class="btn btn-sm btn-success" name="finish_fixture">Finish & Post</button>
                      </form>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="badge bg-secondary">View only</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div></div>
  </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
