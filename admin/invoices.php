<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/invoices.php';

requireAdminLogin();
requireAdminPermission('manage_invoices');

$conn = getDBConnection();
ensureInvoicesTable($conn);

$flash = $_SESSION['invoice_flash'] ?? null;
unset($_SESSION['invoice_flash']);

$search = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$where = [];
$params = [];
$types = '';
if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(i.invoice_number LIKE ? OR i.reference LIKE ? OR b.customer_name LIKE ? OR b.customer_email LIKE ?)';
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}
if ($statusFilter !== '') {
    $where[] = 'i.status = ?';
    $params[] = $statusFilter;
    $types .= 's';
}
$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT i.id, i.invoice_number, i.reference, i.issue_date, i.due_date,
               i.total_incl, i.status, i.last_sent_at, i.last_sent_to,
               b.id AS booking_id, b.customer_name, b.customer_email, b.payment_status,
               s.name AS studio_name, l.city AS location_city
        FROM invoices i
        JOIN bookings b ON b.id = i.booking_id
        JOIN studios s ON s.id = b.studio_id
        JOIN locations l ON l.id = s.location_id
        $whereClause
        ORDER BY i.issue_date DESC, i.id DESC";

if ($params) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}

$invoices = [];
while ($row = $result->fetch_assoc()) {
    $invoices[] = $row;
}
if (isset($stmt)) {
    $stmt->close();
}

// Aggregate stats
$stats = $conn->query("SELECT COUNT(*) AS total, COALESCE(SUM(total_incl),0) AS revenue,
    SUM(CASE WHEN last_sent_at IS NOT NULL THEN 1 ELSE 0 END) AS sent_count
    FROM invoices")->fetch_assoc();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoices - Admin</title>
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
                <h1>🧾 Invoices</h1>
                <p>View, resend and manage all generated invoices.</p>
            </div>

            <?php if ($flash): ?>
                <div class="admin-flash <?php echo htmlspecialchars($flash['type']); ?>">
                    <?php echo htmlspecialchars($flash['message']); ?>
                </div>
            <?php endif; ?>

            <div class="admin-stats" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(180px,1fr));gap:1rem;margin-bottom:1.5rem;">
                <div class="stat-card"><div class="stat-label">Total Invoices</div><div class="stat-value"><?php echo (int)$stats['total']; ?></div></div>
                <div class="stat-card"><div class="stat-label">Total Revenue (incl.)</div><div class="stat-value">R<?php echo number_format((float)$stats['revenue'], 2); ?></div></div>
                <div class="stat-card"><div class="stat-label">Emails Sent</div><div class="stat-value"><?php echo (int)$stats['sent_count']; ?></div></div>
            </div>

            <form method="get" class="admin-filter-bar" style="display:flex;gap:0.75rem;flex-wrap:wrap;align-items:end;margin-bottom:1rem;">
                <div class="form-group" style="flex:1;min-width:220px;">
                    <label for="q">Search</label>
                    <input type="text" id="q" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Invoice no, reference, client name or email">
                </div>
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All</option>
                        <?php foreach (['issued','paid','void'] as $s): ?>
                            <option value="<?php echo $s; ?>" <?php echo $statusFilter === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Filter</button>
                <?php if ($search !== '' || $statusFilter !== ''): ?>
                    <a href="<?php echo SITE_URL; ?>/admin/invoices.php" class="btn btn-secondary">Clear</a>
                <?php endif; ?>
            </form>

            <div class="admin-card" style="overflow:auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Reference</th>
                            <th>Date</th>
                            <th>Client</th>
                            <th>Studio</th>
                            <th class="num">Total</th>
                            <th>Status</th>
                            <th>Last Sent</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($invoices)): ?>
                            <tr><td colspan="9" style="text-align:center;color:#888;padding:2rem;">No invoices yet.</td></tr>
                        <?php else: foreach ($invoices as $inv): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($inv['invoice_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($inv['reference'] ?? ''); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($inv['issue_date'])); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($inv['customer_name']); ?><br>
                                    <small style="color:#888;"><?php echo htmlspecialchars($inv['customer_email']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($inv['studio_name']); ?><br><small style="color:#888;"><?php echo htmlspecialchars($inv['location_city']); ?></small></td>
                                <td class="num">R<?php echo number_format((float)$inv['total_incl'], 2); ?></td>
                                <td><span class="badge badge-<?php echo htmlspecialchars($inv['status']); ?>"><?php echo strtoupper(htmlspecialchars($inv['status'])); ?></span></td>
                                <td>
                                    <?php if ($inv['last_sent_at']): ?>
                                        <?php echo date('d/m/Y H:i', strtotime($inv['last_sent_at'])); ?><br>
                                        <small style="color:#888;"><?php echo htmlspecialchars($inv['last_sent_to'] ?? ''); ?></small>
                                    <?php else: ?>
                                        <span style="color:#aaa;">Never</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <a class="btn btn-sm btn-secondary" href="<?php echo SITE_URL; ?>/admin/invoice-view.php?id=<?php echo (int)$inv['id']; ?>" target="_blank">View</a>
                                    <form method="post" action="<?php echo SITE_URL; ?>/admin/actions/resend-invoice.php" style="display:inline;" onsubmit="return confirm('Resend invoice <?php echo htmlspecialchars($inv['invoice_number']); ?> to <?php echo htmlspecialchars($inv['customer_email']); ?>?');">
                                        <input type="hidden" name="invoice_id" value="<?php echo (int)$inv['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-primary">Resend</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>
