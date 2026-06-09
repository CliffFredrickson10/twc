<?php
// Admin authentication + permission helper
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function getAdminPermissionCatalog() {
    return [
        'view_dashboard' => 'Dashboard',
        'manage_bookings' => 'Bookings',
        'manage_invoices' => 'Invoices',
        'manage_contacts' => 'Inbox',
        'manage_brands' => 'Brands',
        'manage_dresses' => 'Dresses',
        'manage_testimonials' => 'Testimonials',
        'manage_social_posts' => 'Social Posts',
        'manage_blog' => 'Blog',
        'manage_permissions' => 'Manage User Permissions',
    ];
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function getCurrentAdminPermissions() {
    if (!empty($_SESSION['admin_is_legacy'])) {
        return array_fill_keys(array_keys(getAdminPermissionCatalog()), true);
    }

    $permissions = $_SESSION['admin_permissions'] ?? [];
    return is_array($permissions) ? $permissions : [];
}

function hasAdminPermission($permissionKey) {
    if (!isAdminLoggedIn()) {
        return false;
    }

    if (!empty($_SESSION['admin_is_legacy'])) {
        return true;
    }

    if ($permissionKey === '' || $permissionKey === null) {
        return true;
    }

    $permissions = getCurrentAdminPermissions();
    return !empty($permissions[$permissionKey]);
}

function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: ' . SITE_URL . '/admin/login.php');
        exit;
    }
}

function requireAdminPermission($permissionKey, $jsonResponse = false) {
    requireAdminLogin();

    if (hasAdminPermission($permissionKey)) {
        return;
    }

    http_response_code(403);

    if ($jsonResponse) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Permission denied']);
        exit;
    }

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Access Denied</title></head><body style="font-family:Arial,sans-serif;padding:2rem;">';
    echo '<h1>Access denied</h1>';
    echo '<p>You do not have permission to access this section.</p>';
    echo '<p><a href="' . htmlspecialchars(SITE_URL . '/admin/index.php') . '">Return to dashboard</a></p>';
    echo '</body></html>';
    exit;
}

function adminTableExists($conn, $tableName) {
    $stmt = $conn->prepare('SHOW TABLES LIKE ?');
    $stmt->bind_param('s', $tableName);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result && $result->num_rows > 0;
    $stmt->close();
    return $exists;
}

function getNewContactMessageCount() {
    static $count = null;

    if ($count !== null) {
        return $count;
    }

    $count = 0;

    try {
        $conn = getDBConnection();

        if (!adminTableExists($conn, 'contact_messages')) {
            $conn->close();
            return $count;
        }

        $result = $conn->query("SELECT COUNT(*) AS cnt FROM contact_messages WHERE status = 'new'");
        if ($result && $row = $result->fetch_assoc()) {
            $count = (int)($row['cnt'] ?? 0);
        }

        $conn->close();
    } catch (Throwable $e) {
        $count = 0;
    }

    return $count;
}

function adminLogin($username, $password) {
    $username = trim((string)$username);

    if ($username === '') {
        return false;
    }

    try {
        $conn = getDBConnection();

        if (adminTableExists($conn, 'admin_users') && adminTableExists($conn, 'admin_permissions') && adminTableExists($conn, 'admin_user_permissions')) {
            $stmt = $conn->prepare('SELECT id, username, password_hash, is_active FROM admin_users WHERE username = ? LIMIT 1');
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            if ($user && (int)$user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
                $permissionStmt = $conn->prepare('SELECT p.permission_key
                    FROM admin_user_permissions up
                    INNER JOIN admin_permissions p ON p.id = up.permission_id
                    WHERE up.user_id = ? AND up.is_allowed = 1 AND p.is_active = 1');
                $userId = (int)$user['id'];
                $permissionStmt->bind_param('i', $userId);
                $permissionStmt->execute();
                $permissionResult = $permissionStmt->get_result();

                $permissions = [];
                while ($permissionResult && $perm = $permissionResult->fetch_assoc()) {
                    $permissions[$perm['permission_key']] = true;
                }
                $permissionStmt->close();

                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_user_id'] = $userId;
                $_SESSION['admin_username'] = $user['username'];
                $_SESSION['admin_permissions'] = $permissions;
                $_SESSION['admin_is_legacy'] = false;

                $conn->close();
                return true;
            }
        }

        $conn->close();
    } catch (Throwable $e) {
        // Fall back to legacy login below if DB-backed auth is not available.
    }

    // Legacy fallback: admin / admin123
    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user_id'] = null;
        $_SESSION['admin_username'] = $username;
        $_SESSION['admin_permissions'] = array_fill_keys(array_keys(getAdminPermissionCatalog()), true);
        $_SESSION['admin_is_legacy'] = true;
        return true;
    }

    return false;
}

function adminLogout() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: ' . SITE_URL . '/admin/login.php');
    exit;
}
?>
