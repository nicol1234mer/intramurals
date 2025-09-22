<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = get_db();

// Active season
$season = $pdo->query('SELECT * FROM seasons WHERE active = 1 LIMIT 1')->fetch();

// Fixtures for active season
$fixtures = [];
if ($season) {
  $fx = $pdo->prepare('SELECT f.id, f.match_datetime, f.venue, f.status, s.name AS sport_name, th.name AS home_team, ta.name AS away_team
    FROM fixtures f
    JOIN sports s ON s.id = f.sport_id
    JOIN teams th ON th.id = f.home_team_id
    JOIN teams ta ON ta.id = f.away_team_id
    WHERE f.season_id = ?
    ORDER BY f.match_datetime ASC');
  $fx->execute([$season['id']]);
  $fixtures = $fx->fetchAll();
}

// Completed results (scores and winner only)
$results = [];
if ($season) {
  $rs = $pdo->prepare('SELECT f.id, f.match_datetime, s.name AS sport_name, th.name AS home_team, ta.name AS away_team, sc.home_score, sc.away_score
    FROM fixtures f
    JOIN sports s ON s.id = f.sport_id
    JOIN teams th ON th.id = f.home_team_id
    JOIN teams ta ON ta.id = f.away_team_id
    JOIN scores sc ON sc.fixture_id = f.id
    WHERE f.season_id = ? AND f.status = "completed"
    ORDER BY f.match_datetime DESC');
  $rs->execute([$season['id']]);
  $results = $rs->fetchAll();
}

// Sports and teams (read-only)
$sports = $pdo->query('SELECT id, name FROM sports ORDER BY name')->fetchAll();
$teams = [];
if ($season) {
  $rows = $pdo->prepare('SELECT t.id, t.name, t.sport_id, d.name AS department_name FROM teams t JOIN departments d ON d.id = t.department_id WHERE t.season_id = ? ORDER BY d.name, t.name');
  $rows->execute([$season['id']]);
  foreach ($rows->fetchAll() as $r) { $teams[$r['sport_id']][] = $r; }
}

// Team lineups (approved players only)
$lineups = [];
if ($season) {
  $pls = $pdo->prepare('SELECT tp.team_id, u.name AS player_name, u.email AS player_email
    FROM team_players tp
    JOIN users u ON u.id = tp.user_id
    JOIN teams t ON t.id = tp.team_id
    WHERE t.season_id = ? AND tp.status = "approved"
    ORDER BY u.name');
  $pls->execute([$season['id']]);
  foreach ($pls->fetchAll() as $p) { $lineups[(int)$p['team_id']][] = $p; }
}

include __DIR__ . '/../partials/header.php';
?>
<h1 class="h4 mb-3">Schedule<?php if ($season): ?> — <?php echo htmlspecialchars($season['name']); ?><?php endif; ?></h1>

<?php if (!$season): ?>
  <div class="alert alert-warning">No active season. Please check back later.</div>
<?php endif; ?>

<?php if ($season): ?>
<div class="card mb-3"><div class="card-body">
  <h5 class="mb-3">All Game Schedules</h5>
  <?php if (!$fixtures): ?><div class="alert alert-light">No fixtures scheduled yet.</div><?php endif; ?>
  <?php if ($fixtures): ?>
  <div class="table-responsive">
    <table class="table table-sm align-middle">
      <thead>
        <tr>
          <th>Date</th>
          <th>Time</th>
          <th>Sport</th>
          <th>Match</th>
          <th>Venue</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($fixtures as $f): $dt = new DateTime($f['match_datetime']); ?>
          <tr>
            <td><?php echo $dt->format('Y-m-d'); ?></td>
            <td><?php echo $dt->format('H:i'); ?></td>
            <td><?php echo htmlspecialchars($f['sport_name']); ?></td>
            <td><?php echo htmlspecialchars($f['home_team'] . ' vs ' . $f['away_team']); ?></td>
            <td><?php echo htmlspecialchars($f['venue']); ?></td>
            <td>
              <?php if ($f['status']==='completed'): ?><span class="badge bg-success">Completed</span>
              <?php elseif ($f['status']==='cancelled'): ?><span class="badge bg-danger">Cancelled</span>
              <?php else: ?><span class="badge bg-secondary">Scheduled</span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div></div>
<?php endif; ?>

<?php if ($season): ?>
<div class="card mb-3"><div class="card-body">
  <h5 class="mb-3">Results (Scores and Winner)</h5>
  <?php if (!$results): ?><div class="alert alert-light">No results yet.</div><?php endif; ?>
  <?php if ($results): ?>
  <div class="table-responsive">
    <table class="table table-sm align-middle">
      <thead>
        <tr>
          <th>Date</th>
          <th>Sport</th>
          <th>Match</th>
          <th>Score</th>
          <th>Winner</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($results as $r): $dt = new DateTime($r['match_datetime']); ?>
          <?php $winner = ($r['home_score'] > $r['away_score']) ? $r['home_team'] : (($r['away_score'] > $r['home_score']) ? $r['away_team'] : null); ?>
          <tr>
            <td><?php echo $dt->format('Y-m-d'); ?></td>
            <td><?php echo htmlspecialchars($r['sport_name']); ?></td>
            <td><?php echo htmlspecialchars($r['home_team'] . ' vs ' . $r['away_team']); ?></td>
            <td><strong><?php echo (int)$r['home_score']; ?> - <?php echo (int)$r['away_score']; ?></strong></td>
            <td>
              <?php if ($winner): ?>
                <span class="badge bg-info text-dark"><?php echo htmlspecialchars($winner); ?></span>
              <?php else: ?>
                <span class="text-muted">Draw</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div></div>
<?php endif; ?>

<h2 class="h5 mb-2">Sports and Teams</h2>

<div class="row g-3">
  <?php foreach ($sports as $s): ?>
  <div class="col-md-6">
    <div class="card h-100"><div class="card-body">
      <h5 class="card-title mb-3"><?php echo htmlspecialchars(strtoupper($s['name'])); ?></h5>
      <?php if (!empty($teams[$s['id']])): ?>
      <ul class="list-group list-group-flush">
        <?php foreach ($teams[$s['id']] as $t): ?>
          <li class="list-group-item">
            <div class="fw-semibold"><?php echo htmlspecialchars(strtoupper($t['department_name'])); ?></div>
            <?php if (!empty($lineups[(int)$t['id']])): ?>
              <ul class="mb-0 ps-4">
                <?php foreach ($lineups[(int)$t['id']] as $p): ?>
                  <li><?php echo htmlspecialchars($p['player_name']); ?></li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <div class="text-muted">No approved players yet.</div>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
        <div class="text-muted">No teams yet.</div>
      <?php endif; ?>
    </div></div>
  </div>
  <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
