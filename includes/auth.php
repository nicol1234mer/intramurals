<?php
require_once __DIR__ . '/db.php';

function find_user_by_email(string $email) {
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT u.*, r.name AS role_name, d.name AS department_name FROM users u
        LEFT JOIN roles r ON r.id = u.role_id
        LEFT JOIN departments d ON d.id = u.department_id
        WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    return $stmt->fetch();
}

function find_user_by_id(int $id) {
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT u.*, r.name AS role_name, d.name AS department_name FROM users u
        LEFT JOIN roles r ON r.id = u.role_id
        LEFT JOIN departments d ON d.id = u.department_id
        WHERE u.id = ? LIMIT 1');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function login_user(string $email, string $password): bool {
    $user = find_user_by_email($email);
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        return true;
    }
    return false;
}

function register_student(string $name, string $email, string $password, ?int $department_id = null): array {
    $pdo = get_db();
    // default role = student
    $roleStmt = $pdo->prepare('SELECT id FROM roles WHERE name = ? LIMIT 1');
    $roleStmt->execute(['student']);
    $role = $roleStmt->fetch();
    if (!$role) {
        return [false, 'Roles not seeded yet. Please run migration.'];
    }

    // check existing
    $exists = find_user_by_email($email);
    if ($exists) {
        return [false, 'Email already exists'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role_id, department_id, created_at) VALUES (?,?,?,?,?,NOW())');
    $stmt->execute([$name, $email, $hash, $role['id'], $department_id]);
    return [true, 'Registered successfully'];
}

function current_user() {
    if (!empty($_SESSION['user_id'])) {
        return find_user_by_id((int)$_SESSION['user_id']);
    }
    return null;
}

function require_login() {
    if (!current_user()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function require_role(array $roles) {
    $user = current_user();
    if (!$user || !in_array($user['role_name'], $roles, true)) {
        http_response_code(403);
        echo 'Forbidden: insufficient permissions';
        exit;
    }
}

function logout_user() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}
