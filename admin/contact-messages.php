<?php
require_once '../config/database.php';
require_once 'auth.php';

requireAdminLogin();
requireAdminPermission('view_dashboard');

$conn = getDBConnection();

$conn->query("CREATE TABLE IF NOT EXISTS contact_messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(255),
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'replied') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$statusFilter = trim($_GET['status'] ?? 'all');
if (!in_array($statusFilter, ['all', 'new', 'read', 'replied'], true)) {
    $statusFilter = 'all';
}

$flashMessage = '';
$flashType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim($_POST['action'] ?? '');

    if ($action === 'mark_status') {
        $messageId = intval($_POST['message_id'] ?? 0);
        $newStatus = trim($_POST['new_status'] ?? '');

        if ($messageId <= 0 || !in_array($newStatus, ['new', 'read', 'replied'], true)) {
            $flashMessage = 'Invalid inbox update request.';
            $flashType = 'error';
        } else {
            $updateStmt = $conn->prepare('UPDATE contact_messages SET status = ? WHERE id = ?');
            $updateStmt->bind_param('si', $newStatus, $messageId);

            if ($updateStmt->execute()) {
                $flashMessage = 'Message updated successfully.';
                $flashType = 'success';
            } else {
                $flashMessage = 'Unable to update message status.';
                $flashType = 'error';
            }

            $updateStmt->close();
        }
    }

    if ($action === 'mark_all_read') {
        if ($conn->query("UPDATE contact_messages SET status = 'read' WHERE status = 'new'")) {
            $flashMessage = 'All new queries marked as read.';
            $flashType = 'success';
        } else {
            $flashMessage = 'Unable to mark all as read.';
            $flashType = 'error';
        }
    }
}

$counts = ['new' => 0, 'read' => 0, 'replied' => 0, 'all' => 0];
$countRes = $conn->query("SELECT status, COUNT(*) AS cnt FROM contact_messages GROUP BY status");
while ($countRes && $row = $countRes->fetch_assoc()) {
    $status = $row['status'];
    $value = (int)($row['cnt'] ?? 0);
    if (isset($counts[$status])) {
        $counts[$status] = $value;
    }
}
$counts['all'] = $counts['new'] + $counts['read'] + $counts['replied'];

$whereSql = '';
$types = '';
$params = [];
if ($statusFilter !== 'all') {
    $whereSql = 'WHERE status = ?';
    $types = 's';
    $params[] = $statusFilter;
}

$sql = "SELECT id, name, email, phone, subject, message, status, created_at
    FROM contact_messages
    $whereSql
    ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($result && $row = $result->fetch_assoc()) {
    $messages[] = $row;
}

$stmt->close();
$conn->close();

function messageStatusClass(string $status): string {
    if ($status === 'new') {
        return 'inbox-status inbox-status-new';
    }
    if ($status === 'replied') {
        return 'inbox-status inbox-status-replied';
    }
    return 'inbox-status inbox-status-read';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Inbox - The Wedding Collective Admin</title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/admin.css">
</head>
<body>
    <?php include 'includes/admin-header.php'; ?>

    <div class="admin-container">
        <aside class="admin-sidebar">
            <?php include 'includes/admin-nav.php'; ?>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1>Contact Inbox</h1>
                <p><?php echo $counts['new']; ?> new query<?php echo $counts['new'] === 1 ? '' : 'ies'; ?></p>
            </div>

            <?php if ($flashMessage): ?>
                <div class="admin-message <?php echo htmlspecialchars($flashType === 'success' ? 'success' : 'error'); ?>">
                    <?php echo htmlspecialchars($flashMessage); ?>
                </div>
            <?php endif; ?>

            <section class="analytics-card">
                <div class="inbox-toolbar">
                    <form method="get" class="inbox-filter-form">
                        <label for="status">Filter:</label>
                        <select name="status" id="status" onchange="this.form.submit()">
                            <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All (<?php echo $counts['all']; ?>)</option>
                            <option value="new" <?php echo $statusFilter === 'new' ? 'selected' : ''; ?>>New (<?php echo $counts['new']; ?>)</option>
                            <option value="read" <?php echo $statusFilter === 'read' ? 'selected' : ''; ?>>Read (<?php echo $counts['read']; ?>)</option>
                            <option value="replied" <?php echo $statusFilter === 'replied' ? 'selected' : ''; ?>>Replied (<?php echo $counts['replied']; ?>)</option>
                        </select>
                    </form>

                    <?php if ($counts['new'] > 0): ?>
                        <form method="post">
                            <input type="hidden" name="action" value="mark_all_read">
                            <button type="submit" class="btn btn-secondary btn-sm">Mark all new as read</button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="analytics-table-wrap">
                    <table class="analytics-table">
                        <thead>
                            <tr>
                                <th>Received</th>
                                <th>From</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($messages)): ?>
                                <tr>
                                    <td colspan="6">No queries found for this filter.</td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($messages as $message): ?>
                                <?php $isNew = $message['status'] === 'new'; ?>
                                <tr class="inbox-message-row inbox-message-clickable <?php echo $isNew ? 'is-new' : ''; ?>" data-message-id="<?php echo (int)$message['id']; ?>">
                                    <td><?php echo date('M j, Y g:i A', strtotime($message['created_at'])); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($message['name']); ?></strong><br>
                                        <a href="mailto:<?php echo htmlspecialchars($message['email']); ?>"><?php echo htmlspecialchars($message['email']); ?></a>
                                        <?php if (!empty($message['phone'])): ?>
                                            <br><small><?php echo htmlspecialchars($message['phone']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($message['subject'] ?: 'General Query'); ?></td>
                                    <td>
                                        <div class="inbox-message-preview" title="<?php echo htmlspecialchars($message['message']); ?>">
                                            <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="<?php echo messageStatusClass((string)$message['status']); ?>">
                                            <?php echo htmlspecialchars(ucfirst((string)$message['status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="inbox-actions">
                                            <?php if ($message['status'] !== 'read'): ?>
                                                <form method="post">
                                                    <input type="hidden" name="action" value="mark_status">
                                                    <input type="hidden" name="message_id" value="<?php echo (int)$message['id']; ?>">
                                                    <input type="hidden" name="new_status" value="read">
                                                    <button type="submit" class="btn btn-secondary btn-sm">Mark read</button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if ($message['status'] !== 'replied'): ?>
                                                <form method="post">
                                                    <input type="hidden" name="action" value="mark_status">
                                                    <input type="hidden" name="message_id" value="<?php echo (int)$message['id']; ?>">
                                                    <input type="hidden" name="new_status" value="replied">
                                                    <button type="submit" class="btn btn-primary btn-sm">Mark replied</button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if ($message['status'] !== 'new'): ?>
                                                <form method="post">
                                                    <input type="hidden" name="action" value="mark_status">
                                                    <input type="hidden" name="message_id" value="<?php echo (int)$message['id']; ?>">
                                                    <input type="hidden" name="new_status" value="new">
                                                    <button type="submit" class="btn btn-secondary btn-sm">Mark new</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <div id="inboxMessageModal" class="modal" aria-hidden="true">
        <div class="modal-content modal-large">
            <span class="close" id="closeInboxMessageModal">&times;</span>
            <h2>Query Details</h2>
            <div class="inbox-modal-details">
                <div class="inbox-modal-meta-grid">
                    <div><strong>Received:</strong> <span id="modalReceivedAt">-</span></div>
                    <div><strong>Status:</strong> <span id="modalStatus">-</span></div>
                    <div><strong>Name:</strong> <span id="modalName">-</span></div>
                    <div><strong>Email:</strong> <a id="modalEmail" href="#">-</a></div>
                    <div><strong>Phone:</strong> <span id="modalPhone">-</span></div>
                    <div><strong>Subject:</strong> <span id="modalSubject">-</span></div>
                </div>
                <div class="inbox-modal-message-wrap">
                    <h3>Message</h3>
                    <p id="modalMessageBody" class="inbox-modal-message-body"></p>
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-primary" id="closeInboxMessageModalBtn">Close</button>
            </div>
        </div>
    </div>

    <script>
        window.contactInboxMessages = <?php echo json_encode($messages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

        (function () {
            const messages = Array.isArray(window.contactInboxMessages) ? window.contactInboxMessages : [];
            const messageMap = {};
            messages.forEach((message) => {
                if (message && message.id !== undefined) {
                    messageMap[String(message.id)] = message;
                }
            });

            const modal = document.getElementById('inboxMessageModal');
            const closeModalIcon = document.getElementById('closeInboxMessageModal');
            const closeModalBtn = document.getElementById('closeInboxMessageModalBtn');
            const receivedAt = document.getElementById('modalReceivedAt');
            const status = document.getElementById('modalStatus');
            const name = document.getElementById('modalName');
            const email = document.getElementById('modalEmail');
            const phone = document.getElementById('modalPhone');
            const subject = document.getElementById('modalSubject');
            const messageBody = document.getElementById('modalMessageBody');

            function setText(el, value) {
                if (!el) {
                    return;
                }
                el.textContent = value;
            }

            function openModalForMessage(message) {
                if (!message || !modal) {
                    return;
                }

                setText(receivedAt, message.created_at || '-');
                setText(status, message.status ? String(message.status).charAt(0).toUpperCase() + String(message.status).slice(1) : '-');
                setText(name, message.name || '-');
                setText(phone, message.phone || 'Not provided');
                setText(subject, message.subject || 'General Query');
                setText(messageBody, message.message || '-');

                if (email) {
                    const emailValue = message.email || '';
                    email.textContent = emailValue || '-';
                    email.href = emailValue ? `mailto:${emailValue}` : '#';
                }

                modal.style.display = 'block';
                modal.setAttribute('aria-hidden', 'false');
            }

            function closeModal() {
                if (!modal) {
                    return;
                }
                modal.style.display = 'none';
                modal.setAttribute('aria-hidden', 'true');
            }

            document.querySelectorAll('.inbox-message-clickable').forEach((row) => {
                row.addEventListener('click', function (event) {
                    if (event.target.closest('.inbox-actions, form, button')) {
                        return;
                    }

                    const messageId = this.getAttribute('data-message-id');
                    const message = messageMap[String(messageId || '')];
                    if (message) {
                        openModalForMessage(message);
                    }
                });
            });

            if (closeModalIcon) {
                closeModalIcon.addEventListener('click', closeModal);
            }

            if (closeModalBtn) {
                closeModalBtn.addEventListener('click', closeModal);
            }

            window.addEventListener('click', function (event) {
                if (event.target === modal) {
                    closeModal();
                }
            });
        })();
    </script>

    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>
