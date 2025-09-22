<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_role(['admin']);
$pdo = get_db();

// Simple management for departments, sports, seasons
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_department'])) {
        $name = trim($_POST['name']);
        $stmt = $pdo->prepare('INSERT INTO departments (name) VALUES (?)');
        $stmt->execute([$name]);
    }
    if (isset($_POST['add_sport'])) {
        $name = trim($_POST['name']);
        $min_players = isset($_POST['min_players']) ? (int)$_POST['min_players'] : 5;
        $stmt = $pdo->prepare('INSERT INTO sports (name, min_players) VALUES (?, ?)');
        $stmt->execute([$name, $min_players]);
    }
    if (isset($_POST['update_sport_min'])) {
        $sport_id = (int)$_POST['sport_id'];
        $min_players = max(1, (int)$_POST['min_players']);
        $stmt = $pdo->prepare('UPDATE sports SET min_players = ? WHERE id = ?');
        $stmt->execute([$min_players, $sport_id]);
    }
    if (isset($_POST['add_season'])) {
        $name = trim($_POST['name']);
        $stmt = $pdo->prepare('INSERT INTO seasons (name, active) VALUES (?, 0)');
        $stmt->execute([$name]);
    }
    if (isset($_POST['activate_season'])) {
        $id = (int)$_POST['season_id'];
        $pdo->exec('UPDATE seasons SET active = 0');
        $stmt = $pdo->prepare('UPDATE seasons SET active = 1 WHERE id = ?');
        $stmt->execute([$id]);
    }
    if (isset($_POST['decide_chair_req'])) {
        $req_id = (int)$_POST['req_id'];
        $action = $_POST['action'] === 'approve' ? 'approved' : 'rejected';
        $notes = trim($_POST['notes'] ?? '');
        $admin = current_user();
        $upd = $pdo->prepare('UPDATE chair_requests SET status = ?, notes = ?, decided_at = NOW(), decided_by = ? WHERE id = ? AND status = "pending"');
        $upd->execute([$action, $notes, $admin['id'], $req_id]);
        if ($upd->rowCount() > 0) { $notice = 'Decision saved.'; } else { $error = 'Unable to update request. It may have been already reviewed.'; }
    }
    if (isset($_POST['decide_coach_req'])) {
        $req_id = (int)$_POST['req_id'];
        $action = $_POST['action'] === 'approve' ? 'approved' : 'rejected';
        $notes = trim($_POST['notes'] ?? '');
        $admin = current_user();
        if ($action === 'approved') {
            // enforce coach consent is accepted before approval
            $ok = $pdo->prepare('SELECT 1 FROM coach_requests WHERE id = ? AND status = "pending" AND coach_consent = "accepted"');
            $ok->execute([$req_id]);
            if (!$ok->fetchColumn()) {
                $error = 'Coach must accept the assignment before approval.';
            } else {
                $upd = $pdo->prepare('UPDATE coach_requests SET status = ?, notes = ?, decided_at = NOW(), decided_by = ? WHERE id = ? AND status = "pending"');
                $upd->execute([$action, $notes, $admin['id'], $req_id]);
                if ($upd->rowCount() > 0) { $notice = 'Decision saved.'; } else { $error = 'Unable to update request. It may have been already reviewed.'; }
            }
        } else {
            $upd = $pdo->prepare('UPDATE coach_requests SET status = ?, notes = ?, decided_at = NOW(), decided_by = ? WHERE id = ? AND status = "pending"');
            $upd->execute([$action, $notes, $admin['id'], $req_id]);
            if ($upd->rowCount() > 0) { $notice = 'Decision saved.'; } else { $error = 'Unable to update request. It may have been already reviewed.'; }
        }
    }
}
$departments = $pdo->query('SELECT * FROM departments ORDER BY name')->fetchAll();
$sports = $pdo->query('SELECT * FROM sports ORDER BY name')->fetchAll();
$seasons = $pdo->query('SELECT * FROM seasons ORDER BY id DESC')->fetchAll();
// Chairperson assignment requests
$pending_reqs = $pdo->query('SELECT cr.id, u.name AS chair_name, s.name AS sport_name, se.name AS season_name, cr.created_at
  FROM chair_requests cr
  JOIN users u ON u.id = cr.user_id
  JOIN sports s ON s.id = cr.sport_id
  JOIN seasons se ON se.id = cr.season_id
  WHERE cr.status = "pending"
  ORDER BY cr.created_at ASC')->fetchAll();
$recent_reqs = $pdo->query('SELECT cr.id, cr.status, cr.decided_at, cr.notes, u.name AS chair_name, s.name AS sport_name, se.name AS season_name
  FROM chair_requests cr
  JOIN users u ON u.id = cr.user_id
  JOIN sports s ON s.id = cr.sport_id
  JOIN seasons se ON se.id = cr.season_id
  WHERE cr.status IN ("approved","rejected")
  ORDER BY cr.decided_at DESC
  LIMIT 20')->fetchAll();
// Coach assignment requests (dean-submitted)
$pending_coach_reqs = $pdo->query('SELECT cr.id, u.name AS coach_name, sp.name AS sport_name, se.name AS season_name, duser.name AS requested_by_name, cr.created_at, cr.coach_consent
  FROM coach_requests cr
  JOIN users u ON u.id = cr.coach_id
  JOIN sports sp ON sp.id = cr.sport_id
  JOIN seasons se ON se.id = cr.season_id
  JOIN users duser ON duser.id = cr.requested_by
  WHERE cr.status = "pending"
  ORDER BY cr.created_at ASC')->fetchAll();
$recent_coach_reqs = $pdo->query('SELECT cr.id, cr.status, cr.decided_at, cr.notes, u.name AS coach_name, sp.name AS sport_name, se.name AS season_name, duser.name AS requested_by_name
  FROM coach_requests cr
  JOIN users u ON u.id = cr.coach_id
  JOIN sports sp ON sp.id = cr.sport_id
  JOIN seasons se ON se.id = cr.season_id
  JOIN users duser ON duser.id = cr.requested_by
  WHERE cr.status IN ("approved","rejected")
  ORDER BY cr.decided_at DESC
  LIMIT 20')->fetchAll();
include __DIR__ . '/../partials/header.php';
?>
<h1 class="h4 mb-3">Setup</h1>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card h-100"><div class="card-body">
      <h5>Departments</h5>
      <form method="post" class="d-flex gap-2 mb-2">
        <input type="text" name="name" class="form-control" placeholder="New department" required>
        <button class="btn btn-primary" name="add_department">Add</button>
      </form>
      <ul class="list-group list-group-flush">
        <?php foreach ($departments as $d): ?><li class="list-group-item"><?php echo htmlspecialchars($d['name']); ?></li><?php endforeach; ?>
      </ul>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card h-100"><div class="card-body">
      <h5>Sports</h5>
      <form method="post" class="d-flex gap-2 mb-2">
        <input type="text" name="name" class="form-control" placeholder="New sport" required>
        <input type="number" name="min_players" min="1" class="form-control" style="width: 90px;" value="5">
        <button class="btn btn-primary" name="add_sport">Add</button>
      </form>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead>
            <tr>
              <th>Sport</th>
              <th class="text-center">Min Players</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($sports as $s): ?>
            <tr>
              <td><?php echo htmlspecialchars($s['name']); ?></td>
              <td class="text-center" style="width: 180px;">
                <form method="post" class="d-flex justify-content-center gap-2">
                  <input type="hidden" name="update_sport_min" value="1">
                  <input type="hidden" name="sport_id" value="<?php echo (int)$s['id']; ?>">
                  <input type="number" name="min_players" min="1" class="form-control form-control-sm" style="width: 90px;" value="<?php echo (int)$s['min_players']; ?>">
              </td>
              <td class="text-end" style="width: 110px;">
                  <button class="btn btn-sm btn-outline-primary">Save</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card h-100"><div class="card-body">
      <h5>Seasons</h5>
      <form method="post" class="d-flex gap-2 mb-2">
        <input type="text" name="name" class="form-control" placeholder="Season name (e.g., Intramurals 2025)" required>
        <button class="btn btn-primary" name="add_season">Add</button>
      </form>
      <div class="list-group">
        <?php foreach ($seasons as $s): ?>
          <div class="list-group-item d-flex justify-content-between align-items-center">
            <div>
              <?php echo htmlspecialchars($s['name']); ?>
              <?php if ($s['active']): ?><span class="badge bg-success ms-2">Active</span><?php endif; ?>
            </div>
            <form method="post">
              <input type="hidden" name="season_id" value="<?php echo (int)$s['id']; ?>">
              <button class="btn btn-sm btn-outline-success" name="activate_season" <?php if ($s['active']) echo 'disabled'; ?>>Activate</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    </div></div>
  </div>
</div>
<div class="row g-3 mt-1">
  <div class="col-md-7">
    <div class="card h-100"><div class="card-body">
      <h5>Coach Assignment Requests (Pending)</h5>
      <?php if (!$pending_coach_reqs): ?><div class="alert alert-light">No pending coach requests.</div><?php endif; ?>
      <?php if ($pending_coach_reqs): ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead><tr><th>Coach</th><th>Sport</th><th>Season</th><th>Requested By</th><th>Coach Consent</th><th class="text-end">Action</th></tr></thead>
          <tbody>
            <?php foreach ($pending_coach_reqs as $r): ?>
              <tr>
                <td><?php echo htmlspecialchars($r['coach_name']); ?></td>
                <td><?php echo htmlspecialchars($r['sport_name']); ?></td>
                <td><?php echo htmlspecialchars($r['season_name']); ?></td>
                <td><?php echo htmlspecialchars($r['requested_by_name']); ?></td>
                <td>
                  <span class="badge <?php echo $r['coach_consent']==='accepted' ? 'bg-success' : ($r['coach_consent']==='declined' ? 'bg-danger' : 'bg-secondary'); ?>"><?php echo ucfirst($r['coach_consent']); ?></span>
                </td>
                <td class="text-end">
                  <form method="post" class="d-flex gap-2 justify-content-end">
                    <input type="hidden" name="req_id" value="<?php echo (int)$r['id']; ?>">
                    <input type="hidden" name="decide_coach_req" value="1">
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Notes (optional)" style="max-width: 220px;">
                    <button class="btn btn-sm btn-outline-danger" name="action" value="reject">Reject</button>
                    <button class="btn btn-sm btn-success" name="action" value="approve" <?php echo $r['coach_consent']==='accepted' ? '' : 'disabled'; ?>>Approve</button>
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
  <div class="col-md-5">
    <div class="card h-100"><div class="card-body">
      <h5>Coach Assignment Decisions</h5>
      <?php if (!$recent_coach_reqs): ?><div class="alert alert-light">No recent items.</div><?php endif; ?>
      <?php if ($recent_coach_reqs): ?>
      <ul class="list-group list-group-flush">
        <?php foreach ($recent_coach_reqs as $r): ?>
          <li class="list-group-item d-flex justify-content-between align-items-start">
            <div>
              <div><strong><?php echo htmlspecialchars($r['coach_name']); ?></strong> — <?php echo htmlspecialchars($r['sport_name']); ?> (<?php echo htmlspecialchars($r['season_name']); ?>)</div>
              <div class="small text-muted">Requested by: <?php echo htmlspecialchars($r['requested_by_name']); ?> • <?php echo htmlspecialchars($r['decided_at']); ?><?php if (!empty($r['notes'])): ?> • Notes: <?php echo htmlspecialchars($r['notes']); ?><?php endif; ?></div>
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
  <div class="col-md-7">
    <div class="card h-100"><div class="card-body">
      <h5>Chairperson Sport Requests (Pending)</h5>
      <?php if (!$pending_reqs): ?><div class="alert alert-light">No pending requests.</div><?php endif; ?>
      <?php if ($pending_reqs): ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead><tr><th>Chairperson</th><th>Sport</th><th>Season</th><th class="text-end">Action</th></tr></thead>
          <tbody>
            <?php foreach ($pending_reqs as $r): ?>
              <tr>
                <td><?php echo htmlspecialchars($r['chair_name']); ?></td>
                <td><?php echo htmlspecialchars($r['sport_name']); ?></td>
                <td><?php echo htmlspecialchars($r['season_name']); ?></td>
                <td class="text-end">
                  <form method="post" class="d-flex gap-2 justify-content-end">
                    <input type="hidden" name="req_id" value="<?php echo (int)$r['id']; ?>">
                    <input type="hidden" name="decide_chair_req" value="1">
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Notes (optional)" style="max-width: 220px;">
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
  <div class="col-md-5">
    <div class="card h-100"><div class="card-body">
      <h5>Chairperson Assignment Decisions</h5>
      <?php if (!$recent_reqs): ?><div class="alert alert-light">No recent items.</div><?php endif; ?>
      <?php if ($recent_reqs): ?>
      <ul class="list-group list-group-flush">
        <?php foreach ($recent_reqs as $r): ?>
          <li class="list-group-item d-flex justify-content-between align-items-start">
            <div>
              <div><strong><?php echo htmlspecialchars($r['chair_name']); ?></strong> — <?php echo htmlspecialchars($r['sport_name']); ?> (<?php echo htmlspecialchars($r['season_name']); ?>)</div>
              <div class="small text-muted"><?php echo htmlspecialchars($r['decided_at']); ?><?php if (!empty($r['notes'])): ?> • Notes: <?php echo htmlspecialchars($r['notes']); ?><?php endif; ?></div>
            </div>
            <span class="badge <?php echo $r['status']==='approved' ? 'bg-success' : 'bg-danger'; ?>"><?php echo ucfirst($r['status']); ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div></div>
  </div>
</div>
<?php include __DIR__ . '/../partials/footer.php'; ?>
