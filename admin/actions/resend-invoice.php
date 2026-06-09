<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/invoices.php';

requireAdminLogin();
requireAdminPermission('manage_invoices');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$invoiceId = (int)($_POST['invoice_id'] ?? 0);
$override = trim((string)($_POST['recipient'] ?? ''));
$redirect = $_POST['redirect'] ?? (SITE_URL . '/admin/invoices.php');

if ($invoiceId <= 0) {
    $_SESSION['invoice_flash'] = ['type' => 'error', 'message' => 'Invalid invoice ID.'];
    header('Location: ' . $redirect);
    exit;
}

$sent = sendInvoiceEmail($invoiceId, $override !== '' ? $override : null);
$_SESSION['invoice_flash'] = [
    'type' => $sent ? 'success' : 'error',
    'message' => $sent ? 'Invoice email sent successfully.' : 'Failed to send invoice email. Check server mail configuration.'
];

header('Location: ' . $redirect);
exit;
