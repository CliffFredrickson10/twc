<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/invoices.php';

requireAdminLogin();
requireAdminPermission('manage_invoices');

$invoiceId = (int)($_GET['id'] ?? 0);
if ($invoiceId <= 0) {
    http_response_code(400);
    exit('Invalid invoice');
}

$inv = getInvoiceWithBooking($invoiceId);
if (!$inv) {
    http_response_code(404);
    exit('Invoice not found');
}

$mode = $_GET['mode'] ?? 'view'; // 'view' or 'print'

// Render the invoice HTML; in 'view' mode wrap with admin chrome buttons.
$invoiceHtml = renderInvoiceHtml($inv);

if ($mode === 'print') {
    echo $invoiceHtml;
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice <?php echo htmlspecialchars($inv['invoice_number']); ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/admin.css">
    <style>
        body { margin: 0; background: #f5f5f5; }
        .invoice-toolbar { position: sticky; top: 0; background: #1a1a2e; color: #fff; padding: 12px 24px; display:flex; gap:0.75rem; align-items:center; justify-content:space-between; z-index:10; }
        .invoice-toolbar h2 { margin: 0; font-size: 1rem; color: #d4af37; }
        .invoice-toolbar .actions form { display:inline; margin-left:0.5rem; }
        .invoice-frame { padding: 24px; }
        @media print { .invoice-toolbar { display: none; } .invoice-frame { padding: 0; } body { background: #fff; } }
    </style>
</head>
<body>
    <div class="invoice-toolbar">
        <h2>Invoice <?php echo htmlspecialchars($inv['invoice_number']); ?> &mdash; <?php echo htmlspecialchars($inv['customer_name']); ?></h2>
        <div class="actions">
            <a class="btn btn-sm btn-secondary" href="<?php echo SITE_URL; ?>/admin/invoices.php">&larr; Back</a>
            <a class="btn btn-sm btn-secondary" href="<?php echo SITE_URL; ?>/admin/invoice-view.php?id=<?php echo (int)$inv['id']; ?>&mode=print" target="_blank">Print / Save PDF</a>
            <form method="post" action="<?php echo SITE_URL; ?>/admin/actions/resend-invoice.php" onsubmit="return confirm('Resend this invoice to <?php echo htmlspecialchars($inv['customer_email']); ?>?');">
                <input type="hidden" name="invoice_id" value="<?php echo (int)$inv['id']; ?>">
                <button type="submit" class="btn btn-sm btn-primary">Resend Email</button>
            </form>
        </div>
    </div>
    <div class="invoice-frame">
        <?php echo $invoiceHtml; ?>
    </div>
</body>
</html>
