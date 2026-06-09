<?php
require_once '../config/database.php';
require_once 'auth.php';

requireAdminLogin();
requireAdminPermission('manage_permissions');

$conn = getDBConnection();
$message = '';
$messageType = '';

$permissionRows = [];
$permissionMap = [];
$permissionQuery = $conn->query("SELECT id, permission_key, permission_name FROM admin_permissions WHERE is_active = 1 ORDER BY display_order ASC, permission_name ASC");
while ($permissionQuery && $row = $permissionQuery->fetch_assoc()) {
    $permissionRows[] = $row;
    $permissionMap[$row['permission_key']] = (int)$row['id'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_user') {
        $username = trim($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $selectedPermissions = isset($_POST['permissions']) && is_array($_POST['permissions']) ? $_POST['permissions'] : [];

        if ($username === '' || strlen($username) < 3) {
            $message = 'Username must be at least 3 characters long.';
            $messageType = 'error';
        } elseif ($password === '' || strlen($password) < 8) {
            $message = 'Password must be at least 8 characters long.';
            $messageType = 'error';
        } else {
            $stmt = $conn->prepare('SELECT id FROM admin_users WHERE username = ? LIMIT 1');
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $exists = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($exists) {
                $message = 'That username already exists.';
                $messageType = 'error';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $insertUser = $conn->prepare('INSERT INTO admin_users (username, password_hash, is_active) VALUES (?, ?, 1)');
                $insertUser->bind_param('ss', $username, $passwordHash);

                if ($insertUser->execute()) {
                    $newUserId = (int)$insertUser->insert_id;
                    $insertUser->close();

                    if (!empty($selectedPermissions)) {
                        $insertPerm = $conn->prepare('INSERT INTO admin_user_permissions (user_id, permission_id, is_allowed) VALUES (?, ?, 1)');
                        foreach ($selectedPermissions as $permissionKey) {
                            if (!isset($permissionMap[$permissionKey])) {
                                continue;
                            }
                            $permissionId = $permissionMap[$permissionKey];
                            $insertPerm->bind_param('ii', $newUserId, $permissionId);
                            $insertPerm->execute();
                        }
                        $insertPerm->close();
                    }

                    $message = 'Admin user created successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Failed to create admin user.';
                    $messageType = 'error';
                }
            }
        }
    }

    if ($action === 'update_permissions') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $selectedPermissions = isset($_POST['permissions']) && is_array($_POST['permissions']) ? $_POST['permissions'] : [];
        $currentUserId = (int)($_SESSION['admin_user_id'] ?? 0);

        if ($userId <= 0) {
            $message = 'Invalid user selected.';
            $messageType = 'error';
        } elseif ($currentUserId > 0 && $userId === $currentUserId && !in_array('manage_permissions', $selectedPermissions, true)) {
            $message = 'You cannot remove your own Manage User Permissions access.';
            $messageType = 'error';
        } else {
            $conn->begin_transaction();
            try {
                $deletePerms = $conn->prepare('DELETE FROM admin_user_permissions WHERE user_id = ?');
                $deletePerms->bind_param('i', $userId);
                $deletePerms->execute();
                $deletePerms->close();

                if (!empty($selectedPermissions)) {
                    $insertPerm = $conn->prepare('INSERT INTO admin_user_permissions (user_id, permission_id, is_allowed) VALUES (?, ?, 1)');
                    foreach ($selectedPermissions as $permissionKey) {
                        if (!isset($permissionMap[$permissionKey])) {
                            continue;
                        }
                        $permissionId = $permissionMap[$permissionKey];
                        $insertPerm->bind_param('ii', $userId, $permissionId);
                        $insertPerm->execute();
                    }
                    $insertPerm->close();
                }

                $conn->commit();
                $message = 'Permissions updated successfully.';
                $messageType = 'success';
            } catch (Throwable $e) {
                $conn->rollback();
                $message = 'Failed to update permissions.';
                $messageType = 'error';
            }
        }
    }

    if ($action === 'toggle_user_status') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $newStatus = (int)($_POST['new_status'] ?? 0);
        $currentUserId = (int)($_SESSION['admin_user_id'] ?? 0);

        if ($userId <= 0) {
            $message = 'Invalid user selected.';
            $messageType = 'error';
        } elseif ($currentUserId > 0 && $userId === $currentUserId && $newStatus === 0) {
            $message = 'You cannot deactivate your own account.';
            $messageType = 'error';
        } else {
            $updateStatus = $conn->prepare('UPDATE admin_users SET is_active = ? WHERE id = ?');
            $updateStatus->bind_param('ii', $newStatus, $userId);
            if ($updateStatus->execute()) {
                $message = 'User status updated.';
                $messageType = 'success';
            } else {
                $message = 'Failed to update user status.';
                $messageType = 'error';
            }
            $updateStatus->close();
        }
    }
}

$users = [];
$userQuery = $conn->query("SELECT u.id, u.username, u.is_active, u.created_at,
    GROUP_CONCAT(p.permission_key ORDER BY p.display_order SEPARATOR ',') AS permission_keys
    FROM admin_users u
    LEFT JOIN admin_user_permissions up ON up.user_id = u.id AND up.is_allowed = 1
    LEFT JOIN admin_permissions p ON p.id = up.permission_id AND p.is_active = 1
    GROUP BY u.id, u.username, u.is_active, u.created_at
    ORDER BY u.username ASC");

while ($userQuery && $row = $userQuery->fetch_assoc()) {
    $row['permission_keys'] = $row['permission_keys'] ? explode(',', $row['permission_keys']) : [];
    $users[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Permissions - The Wedding Collective Admin</title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/admin.css">
    <style>
        .permission-page-grid {
            display: grid;
            gap: 1.5rem;
        }
        .permission-checklist {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 0.5rem 1rem;
            margin-top: 0.75rem;
        }
        .permission-checklist label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.92rem;
            color: #24303d;
        }
        .permission-card {
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            padding: 1.25rem;
        }
        .permission-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-top: 1rem;
        }
        .admin-message {
            padding: 0.85rem 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            font-size: 0.95rem;
        }
        .admin-message.success {
            background: #d4edda;
            color: #155724;
        }
        .admin-message.error {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <?php include 'includes/admin-header.php'; ?>

    <div class="admin-container">
        <aside class="admin-sidebar">
            <?php include 'includes/admin-nav.php'; ?>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1>User Permissions</h1>
                <p>Manage access per admin menu item.</p>
            </div>

            <?php if ($message): ?>
                <div class="admin-message <?php echo htmlspecialchars($messageType); ?>"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <div class="permission-page-grid">
                <section class="permission-card">
                    <h2>Create Admin User</h2>
                    <form method="post">
                        <input type="hidden" name="action" value="create_user">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="new_username">Username</label>
                                <input type="text" id="new_username" name="username" required minlength="3">
                            </div>
                            <div class="form-group">
                                <label for="new_password">Password</label>
                                <input type="password" id="new_password" name="password" required minlength="8">
                            </div>
                        </div>
                        <p style="margin: 0.5rem 0 0; color: #4b5563;">Permissions:</p>
                        <div class="permission-checklist">
                            <?php foreach ($permissionRows as $permission): ?>
                                <label>
                                    <input type="checkbox" name="permissions[]" value="<?php echo htmlspecialchars($permission['permission_key']); ?>">
                                    <?php echo htmlspecialchars($permission['permission_name']); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <div class="permission-actions">
                            <button type="submit" class="btn btn-primary">Create User</button>
                        </div>
                    </form>
                </section>

                <section class="permission-card">
                    <h2>Existing Admin Users</h2>
                    <?php if (empty($users)): ?>
                        <p>No admin users found.</p>
                    <?php endif; ?>
                    <?php foreach ($users as $user): ?>
                        <?php $isCurrentUser = (int)($_SESSION['admin_user_id'] ?? 0) === (int)$user['id']; ?>
                        <div style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 1rem; margin-top: 1rem; background: #fafafa;">
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                                <div>
                                    <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                    <?php if ($isCurrentUser): ?><span style="margin-left: 0.35rem; color: #6b7280;">(you)</span><?php endif; ?>
                                    <div style="margin-top: 0.35rem;">
                                        <span class="status-badge <?php echo (int)$user['is_active'] === 1 ? 'status-active' : 'status-inactive'; ?>">
                                            <?php echo (int)$user['is_active'] === 1 ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </div>
                                </div>
                                <small style="color: #6b7280;">Created <?php echo date('M j, Y', strtotime($user['created_at'])); ?></small>
                            </div>

                            <form method="post" style="margin-top: 0.8rem;">
                                <input type="hidden" name="action" value="update_permissions">
                                <input type="hidden" name="user_id" value="<?php echo (int)$user['id']; ?>">
                                <div class="permission-checklist">
                                    <?php foreach ($permissionRows as $permission): ?>
                                        <?php $hasPermission = in_array($permission['permission_key'], $user['permission_keys'], true); ?>
                                        <label>
                                            <input type="checkbox" name="permissions[]" value="<?php echo htmlspecialchars($permission['permission_key']); ?>" <?php echo $hasPermission ? 'checked' : ''; ?>>
                                            <?php echo htmlspecialchars($permission['permission_name']); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <div class="permission-actions">
                                    <button type="submit" class="btn btn-primary btn-sm">Save Permissions</button>
                                </div>
                            </form>

                            <form method="post" style="margin-top: 0.5rem;">
                                <input type="hidden" name="action" value="toggle_user_status">
                                <input type="hidden" name="user_id" value="<?php echo (int)$user['id']; ?>">
                                <input type="hidden" name="new_status" value="<?php echo (int)$user['is_active'] === 1 ? 0 : 1; ?>">
                                <button type="submit" class="btn btn-secondary btn-sm">
                                    <?php echo (int)$user['is_active'] === 1 ? 'Deactivate User' : 'Reactivate User'; ?>
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </section>
            </div>
        </main>
    </div>

    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>
