<?php
require_once __DIR__ . '/../includes/db.php';
$pdo = get_db();

function exec_sql($sql) {
    global $pdo;
    $pdo->exec($sql);
}

try {
    exec_sql('CREATE TABLE IF NOT EXISTS roles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL UNIQUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    exec_sql('CREATE TABLE IF NOT EXISTS departments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    exec_sql('CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role_id INT NOT NULL,
        department_id INT NULL,
        created_at DATETIME NOT NULL,
        FOREIGN KEY (role_id) REFERENCES roles(id),
        FOREIGN KEY (department_id) REFERENCES departments(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    exec_sql('CREATE TABLE IF NOT EXISTS sports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        min_players INT NOT NULL DEFAULT 5
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    // Ensure min_players exists for existing databases
    $hasCol = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sports' AND COLUMN_NAME = 'min_players'")->fetchColumn();
    if ((int)$hasCol === 0) {
        exec_sql('ALTER TABLE sports ADD COLUMN min_players INT NOT NULL DEFAULT 5');
    }

    exec_sql('CREATE TABLE IF NOT EXISTS seasons (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        active TINYINT(1) NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    exec_sql('CREATE TABLE IF NOT EXISTS teams (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        department_id INT NOT NULL,
        sport_id INT NOT NULL,
        season_id INT NOT NULL,
        FOREIGN KEY (department_id) REFERENCES departments(id),
        FOREIGN KEY (sport_id) REFERENCES sports(id),
        FOREIGN KEY (season_id) REFERENCES seasons(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    // Chairperson assignment requests per season and sport
    exec_sql('CREATE TABLE IF NOT EXISTS chair_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        sport_id INT NOT NULL,
        season_id INT NOT NULL,
        status ENUM("pending","approved","rejected") NOT NULL DEFAULT "pending",
        notes TEXT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        decided_at DATETIME NULL,
        decided_by INT NULL,
        UNIQUE KEY uniq_request (user_id, sport_id, season_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (sport_id) REFERENCES sports(id) ON DELETE CASCADE,
        FOREIGN KEY (season_id) REFERENCES seasons(id) ON DELETE CASCADE,
        FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    // Coach assignment requests per season and sport (submitted by deans)
    exec_sql('CREATE TABLE IF NOT EXISTS coach_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        coach_id INT NOT NULL,
        sport_id INT NOT NULL,
        season_id INT NOT NULL,
        requested_by INT NOT NULL, -- dean user id
        status ENUM("pending","approved","rejected") NOT NULL DEFAULT "pending",
        notes TEXT NULL,
        coach_consent ENUM("pending","accepted","declined") NOT NULL DEFAULT "pending",
        coach_consented_at DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        decided_at DATETIME NULL,
        decided_by INT NULL,
        UNIQUE KEY uniq_coach_request (coach_id, sport_id, season_id),
        FOREIGN KEY (coach_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (sport_id) REFERENCES sports(id) ON DELETE CASCADE,
        FOREIGN KEY (season_id) REFERENCES seasons(id) ON DELETE CASCADE,
        FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    // Ensure consent columns exist for existing databases
    $colConsent = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'coach_requests' AND COLUMN_NAME = 'coach_consent'")->fetchColumn();
    if ((int)$colConsent === 0) {
        exec_sql('ALTER TABLE coach_requests ADD COLUMN coach_consent ENUM("pending","accepted","declined") NOT NULL DEFAULT "pending" AFTER notes');
    }
    $colConsentAt = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'coach_requests' AND COLUMN_NAME = 'coach_consented_at'")->fetchColumn();
    if ((int)$colConsentAt === 0) {
        exec_sql('ALTER TABLE coach_requests ADD COLUMN coach_consented_at DATETIME NULL AFTER coach_consent');
    }

    exec_sql('CREATE TABLE IF NOT EXISTS participants (
        id INT AUTO_INCREMENT PRIMARY KEY,
        team_id INT NOT NULL,
        user_id INT NOT NULL,
        role VARCHAR(50) NULL,
        UNIQUE KEY uniq_team_user (team_id, user_id),
        FOREIGN KEY (team_id) REFERENCES teams(id),
        FOREIGN KEY (user_id) REFERENCES users(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    exec_sql('CREATE TABLE IF NOT EXISTS team_players (
        id INT AUTO_INCREMENT PRIMARY KEY,
        team_id INT NOT NULL,
        user_id INT NOT NULL,
        status ENUM("pending","approved","rejected") NOT NULL DEFAULT "pending",
        added_by INT NOT NULL,
        added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        reviewed_by INT NULL,
        reviewed_at TIMESTAMP NULL,
        notes TEXT NULL,
        UNIQUE KEY uniq_team_user_status (team_id, user_id, status),
        FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    exec_sql('CREATE TABLE IF NOT EXISTS fixtures (
        id INT AUTO_INCREMENT PRIMARY KEY,
        season_id INT NOT NULL,
        sport_id INT NOT NULL,
        home_team_id INT NOT NULL,
        away_team_id INT NOT NULL,
        match_datetime DATETIME NOT NULL,
        venue VARCHAR(150) NULL,
        status ENUM("scheduled","completed","cancelled") NOT NULL DEFAULT "scheduled",
        FOREIGN KEY (season_id) REFERENCES seasons(id),
        FOREIGN KEY (sport_id) REFERENCES sports(id),
        FOREIGN KEY (home_team_id) REFERENCES teams(id),
        FOREIGN KEY (away_team_id) REFERENCES teams(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    exec_sql('CREATE TABLE IF NOT EXISTS scores (
        id INT AUTO_INCREMENT PRIMARY KEY,
        fixture_id INT NOT NULL,
        home_score INT NOT NULL DEFAULT 0,
        away_score INT NOT NULL DEFAULT 0,
        approved_by INT NULL,
        created_at DATETIME NOT NULL,
        FOREIGN KEY (fixture_id) REFERENCES fixtures(id),
        FOREIGN KEY (approved_by) REFERENCES users(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    exec_sql('CREATE TABLE IF NOT EXISTS password_reset_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token VARCHAR(255) NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        used TINYINT(1) DEFAULT 0,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_token (token)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    // Seed roles
    $roles = ['admin','dean','chairperson','coach','student'];
    $stmt = $pdo->query('SELECT name FROM roles');
    $existing = array_column($stmt->fetchAll(), 'name');
    $ins = $pdo->prepare('INSERT INTO roles (name) VALUES (?)');
    foreach ($roles as $r) {
        if (!in_array($r, $existing, true)) {
            $ins->execute([$r]);
        }
    }

    // Insert specified departments
    $pdo->exec('INSERT IGNORE INTO departments (name) VALUES 
      ("CCS"),
      ("BSBA"),
      ("BSCRIM"),
      ("BSHM"),
      ("BTVTED"),
      ("BSSW"),
      ("BSAGRI"),
      ("BSM")');

    // Seed default admin
    $email = 'admin123@gmail.com';
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if (!$stmt->fetch()) {
        $name = 'Administrator';
        $hash = password_hash('admin123', PASSWORD_DEFAULT);
        // find admin role id
        $rid = $pdo->query("SELECT id FROM roles WHERE name='admin' LIMIT 1")->fetchColumn();
        $ins = $pdo->prepare('INSERT INTO users (name, email, password_hash, role_id, department_id, created_at) VALUES (?,?,?,?,?,NOW())');
        $ins->execute([$name, $email, $hash, $rid, null]);
    }

    echo "Migration completed. Default admin: admin@example.com / Admin123!";
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Migration error: ' . htmlspecialchars($e->getMessage());
}
