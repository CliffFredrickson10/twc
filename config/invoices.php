<?php
/**
 * Invoice helpers for The Wedding Collective.
 *
 * Stores generated invoices in the `invoices` table and renders the HTML
 * invoice used both for the email body and the on-screen view.
 */

require_once __DIR__ . '/database.php';

if (!defined('INVOICE_VAT_RATE')) {
    define('INVOICE_VAT_RATE', 0.15); // 15% SA VAT
}
if (!defined('INVOICE_COMPANY_NAME')) {
    define('INVOICE_COMPANY_NAME', 'THE WEDDING COLLECTIVE (PTY) LTD');
}
if (!defined('INVOICE_COMPANY_VAT')) {
    define('INVOICE_COMPANY_VAT', '4930321437');
}
if (!defined('INVOICE_COMPANY_ADDRESS')) {
    define('INVOICE_COMPANY_ADDRESS', "16 7th Street\nMenlo park\nPretoria\nGauteng\n0081");
}
if (!defined('INVOICE_BANK_DETAILS')) {
    define('INVOICE_BANK_DETAILS', "Bank: FNB\nAccount Type: Cheque Account\nAccount Number: 6258 6821 970\nBranch Code: 252 042");
}

function ensureInvoicesTable(mysqli $conn): void {
    $conn->query("CREATE TABLE IF NOT EXISTS invoices (
        id INT PRIMARY KEY AUTO_INCREMENT,
        booking_id INT NOT NULL,
        invoice_number VARCHAR(32) NOT NULL UNIQUE,
        reference VARCHAR(64) DEFAULT NULL,
        issue_date DATE NOT NULL,
        due_date DATE DEFAULT NULL,
        sales_rep VARCHAR(120) DEFAULT NULL,
        description VARCHAR(255) NOT NULL,
        quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
        unit_price_incl DECIMAL(12,2) NOT NULL,
        discount_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
        vat_pct DECIMAL(5,2) NOT NULL DEFAULT 15,
        total_excl DECIMAL(12,2) NOT NULL,
        total_vat DECIMAL(12,2) NOT NULL,
        total_incl DECIMAL(12,2) NOT NULL,
        balance_due DECIMAL(12,2) NOT NULL DEFAULT 0,
        status VARCHAR(32) NOT NULL DEFAULT 'issued',
        last_sent_at TIMESTAMP NULL DEFAULT NULL,
        last_sent_to VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
        INDEX idx_invoice_booking (booking_id),
        INDEX idx_invoice_issue (issue_date)
    )");
}

function generateInvoiceNumber(mysqli $conn): string {
    $row = $conn->query("SELECT invoice_number FROM invoices ORDER BY id DESC LIMIT 1")->fetch_assoc();
    $next = 1;
    if ($row && preg_match('/(\d+)$/', $row['invoice_number'], $m)) {
        $next = ((int)$m[1]) + 1;
    }
    return 'INV' . str_pad((string)$next, 7, '0', STR_PAD_LEFT);
}

/**
 * Create an invoice row for the given booking (idempotent: returns the
 * existing invoice if one already exists for that booking).
 */
function createInvoiceForBooking(int $bookingId): ?array {
    $conn = getDBConnection();
    ensureInvoicesTable($conn);

    $existing = $conn->prepare('SELECT * FROM invoices WHERE booking_id = ? LIMIT 1');
    $existing->bind_param('i', $bookingId);
    $existing->execute();
    $existingRow = $existing->get_result()->fetch_assoc();
    $existing->close();
    if ($existingRow) {
        $conn->close();
        return $existingRow;
    }

    $stmt = $conn->prepare("
        SELECT b.*, s.name AS studio_name,
               l.name AS location_name, l.address AS location_address, l.city AS location_city
        FROM bookings b
        JOIN studios  s ON s.id = b.studio_id
        JOIN locations l ON l.id = s.location_id
        WHERE b.id = ?
    ");
    $stmt->bind_param('i', $bookingId);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$booking) {
        $conn->close();
        return null;
    }

    $invoiceNumber = generateInvoiceNumber($conn);
    $reference = 'TWC' . str_pad((string)$bookingId, 4, '0', STR_PAD_LEFT) . '-' . date('d/m/Y', strtotime($booking['booking_date']));
    $issueDate = date('Y-m-d');
    $dueDate = $issueDate;
    $description = sprintf('Bridal Appointment - %s (%s)', $booking['studio_name'], date('d/m/Y H:i', strtotime($booking['booking_date'] . ' ' . $booking['booking_time'])));
    $quantity = 1.0;
    $totalIncl = (float)$booking['price'];
    $vatPct = INVOICE_VAT_RATE * 100;
    $totalExcl = round($totalIncl / (1 + INVOICE_VAT_RATE), 2);
    $totalVat = round($totalIncl - $totalExcl, 2);
    $unitPriceIncl = $totalIncl;
    $balanceDue = 0.0; // paid in full at booking
    $status = $booking['payment_status'] === 'paid' ? 'paid' : 'issued';

    $insert = $conn->prepare('INSERT INTO invoices
        (booking_id, invoice_number, reference, issue_date, due_date, sales_rep, description,
         quantity, unit_price_incl, discount_pct, vat_pct, total_excl, total_vat, total_incl,
         balance_due, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?)');
    $salesRep = 'Consultations';
    $insert->bind_param(
        'issssssddddddds',
        $bookingId,
        $invoiceNumber,
        $reference,
        $issueDate,
        $dueDate,
        $salesRep,
        $description,
        $quantity,
        $unitPriceIncl,
        $vatPct,
        $totalExcl,
        $totalVat,
        $totalIncl,
        $balanceDue,
        $status
    );
    $insert->execute();
    $invoiceId = $conn->insert_id;
    $insert->close();

    $fetch = $conn->prepare('SELECT * FROM invoices WHERE id = ?');
    $fetch->bind_param('i', $invoiceId);
    $fetch->execute();
    $row = $fetch->get_result()->fetch_assoc();
    $fetch->close();
    $conn->close();
    return $row;
}

/**
 * Fetch an invoice + booking + studio joined.
 */
function getInvoiceWithBooking(int $invoiceId): ?array {
    $conn = getDBConnection();
    ensureInvoicesTable($conn);
    $stmt = $conn->prepare("
        SELECT i.*, b.customer_name, b.customer_email, b.customer_phone, b.customer_location,
               b.booking_date, b.booking_time, b.payment_method, b.payment_status, b.payment_reference,
               s.name AS studio_name, l.name AS location_name, l.address AS location_address, l.city AS location_city
        FROM invoices i
        JOIN bookings b ON b.id = i.booking_id
        JOIN studios s ON s.id = b.studio_id
        JOIN locations l ON l.id = s.location_id
        WHERE i.id = ?
    ");
    $stmt->bind_param('i', $invoiceId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $row ?: null;
}

function renderInvoiceHtml(array $inv): string {
    $companyName = INVOICE_COMPANY_NAME;
    $companyVat = INVOICE_COMPANY_VAT;
    $companyAddr = nl2br(htmlspecialchars(INVOICE_COMPANY_ADDRESS));
    $bank = nl2br(htmlspecialchars(INVOICE_BANK_DETAILS));
    $logoUrl = (defined('SITE_URL') ? SITE_URL : '') . '/assets/images/logo.png';
    $invNo = htmlspecialchars($inv['invoice_number']);
    $reference = htmlspecialchars($inv['reference'] ?? '');
    $issueDate = date('d/m/Y', strtotime($inv['issue_date']));
    $dueDate = $inv['due_date'] ? date('d/m/Y', strtotime($inv['due_date'])) : '';
    $salesRep = htmlspecialchars($inv['sales_rep'] ?? '');
    $customer = htmlspecialchars($inv['customer_name'] ?? '');
    $custLoc = htmlspecialchars(($inv['customer_location'] ?? '') ?: ($inv['location_city'] ?? ''));
    $desc = htmlspecialchars($inv['description']);
    $qty = number_format((float)$inv['quantity'], 1);
    $unit = 'R' . number_format((float)$inv['unit_price_incl'], 2);
    $discPct = number_format((float)$inv['discount_pct'], 2) . '%';
    $vatPct = number_format((float)$inv['vat_pct'], 2) . '%';
    $totExcl = 'R' . number_format((float)$inv['total_excl'], 2);
    $totVat = 'R' . number_format((float)$inv['total_vat'], 2);
    $totIncl = 'R' . number_format((float)$inv['total_incl'], 2);
    $balance = 'R' . number_format((float)$inv['balance_due'], 2);
    $status = strtoupper(htmlspecialchars($inv['status']));

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Tax Invoice {$invNo}</title>
<style>
  body { font-family: Arial, Helvetica, sans-serif; color: #1a1a1a; margin: 0; padding: 24px; background: #fff; }
  .invoice-wrap { max-width: 760px; margin: 0 auto; }
  h1 { font-size: 1.4rem; letter-spacing: 0.1em; margin: 0 0 0.5rem; }
  .badge { display:inline-block; padding:4px 10px; background:#1a1a2e; color:#d4af37; font-size:0.7rem; letter-spacing:0.1em; border-radius:4px; }
  table { width: 100%; border-collapse: collapse; }
  .meta td { padding: 4px 8px; font-size: 0.85rem; }
  .meta td.label { color:#888; text-transform:uppercase; letter-spacing:0.06em; }
  .meta td.val { font-weight: 600; }
  .parties { margin: 18px 0; }
  .parties td { vertical-align: top; padding: 8px 12px; width: 50%; border:1px solid #e5e7eb; background:#fafaf5; }
  .parties h3 { margin: 0 0 6px; font-size: 0.78rem; letter-spacing:0.08em; color:#888; text-transform:uppercase; }
  .lines { margin-top: 12px; }
  .lines th, .lines td { border:1px solid #e5e7eb; padding:8px 10px; font-size:0.85rem; text-align:left; }
  .lines th { background:#1a1a2e; color:#fff; font-weight:600; letter-spacing:0.04em; }
  .lines td.num { text-align:right; }
  .totals { margin-top: 10px; }
  .totals td { padding:6px 10px; font-size:0.9rem; }
  .totals td.label { text-align:right; color:#444; }
  .totals td.val { text-align:right; font-weight:600; min-width: 140px; }
  .totals tr.grand td { border-top:2px solid #1a1a2e; padding-top:8px; font-size:1rem; }
  .bank { margin-top: 18px; padding:12px 14px; background:#f7f3e6; border:1px solid #e8e0cc; font-size:0.85rem; }
  .balance { margin-top:16px; padding:16px; background:#1a1a2e; color:#d4af37; text-align:center; }
  .balance .lbl { font-size:0.8rem; letter-spacing:0.1em; }
  .balance .amt { font-size:1.4rem; font-weight:bold; margin-top:4px; }
  .footer-note { margin-top:24px; font-size:0.75rem; color:#888; text-align:center; }
</style>
</head>
<body>
<div class="invoice-wrap">
  <table style="width:100%;margin-bottom:16px;">
    <tr>
      <td>
        <img src="{$logoUrl}" alt="The Wedding Collective" style="max-height:70px;margin-bottom:10px;">
        <div><span class="badge">{$status} TAX INVOICE</span></div>
        <h1 style="margin-top:8px;">{$companyName}</h1>
        <div style="font-size:0.85rem;color:#555;">VAT NO: {$companyVat}</div>
      </td>
      <td style="text-align:right;">
        <table class="meta" style="display:inline-table;">
          <tr><td class="label">Invoice Number</td><td class="val">{$invNo}</td></tr>
          <tr><td class="label">Reference</td><td class="val">{$reference}</td></tr>
          <tr><td class="label">Date</td><td class="val">{$issueDate}</td></tr>
          <tr><td class="label">Due Date</td><td class="val">{$dueDate}</td></tr>
          <tr><td class="label">Sales Rep</td><td class="val">{$salesRep}</td></tr>
        </table>
      </td>
    </tr>
  </table>

  <table class="parties">
    <tr>
      <td>
        <h3>From</h3>
        <div style="font-weight:600;">{$companyName}</div>
        <div style="font-size:0.85rem;color:#555;margin-top:6px;">{$companyAddr}</div>
      </td>
      <td>
        <h3>To</h3>
        <div style="font-weight:600;">{$customer}</div>
        <div style="font-size:0.85rem;color:#555;margin-top:6px;">{$custLoc}</div>
      </td>
    </tr>
  </table>

  <table class="lines">
    <thead>
      <tr>
        <th>Description</th>
        <th class="num">Quantity</th>
        <th class="num">Incl. Price</th>
        <th class="num">Disc %</th>
        <th class="num">VAT %</th>
        <th class="num">Excl. Total</th>
        <th class="num">Incl. Total</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>{$desc}</td>
        <td class="num">{$qty}</td>
        <td class="num">{$unit}</td>
        <td class="num">{$discPct}</td>
        <td class="num">{$vatPct}</td>
        <td class="num">{$totExcl}</td>
        <td class="num">{$totIncl}</td>
      </tr>
    </tbody>
  </table>

  <table class="totals" style="float:right;">
    <tr><td class="label">Total Exclusive:</td><td class="val">{$totExcl}</td></tr>
    <tr><td class="label">Total VAT:</td><td class="val">{$totVat}</td></tr>
    <tr><td class="label">Sub Total:</td><td class="val">{$totIncl}</td></tr>
    <tr class="grand"><td class="label">Grand Total:</td><td class="val">{$totIncl}</td></tr>
  </table>
  <div style="clear:both;"></div>

  <div class="bank">
    <strong>Banking Details</strong><br>
    {$bank}
  </div>

  <div class="balance">
    <div class="lbl">BALANCE DUE</div>
    <div class="amt">{$balance}</div>
  </div>

  <div class="footer-note">
    Thank you for booking with The Wedding Collective.
  </div>
</div>
</body>
</html>
HTML;
}

/**
 * Email the invoice HTML to the booking's client. Records last_sent_at.
 * Returns true on mail() success.
 */
function sendInvoiceEmail(int $invoiceId, ?string $overrideRecipient = null): bool {
    $inv = getInvoiceWithBooking($invoiceId);
    if (!$inv) {
        return false;
    }

    $to = $overrideRecipient ?: $inv['customer_email'];
    if (!$to) {
        return false;
    }

    $subject = sprintf('Tax Invoice %s - The Wedding Collective', $inv['invoice_number']);
    $html = renderInvoiceHtml($inv);

    $fromName    = defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : 'The Wedding Collective';
    $fromAddress = defined('MAIL_FROM') ? MAIL_FROM : 'noreply@theweddingcollective.co.za';
    $headers = implode("\r\n", [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        "From: {$fromName} <{$fromAddress}>",
        "Reply-To: {$fromAddress}",
        'X-Mailer: PHP/' . PHP_VERSION,
    ]);

    $sent = @mail($to, $subject, $html, $headers);

    // Record last_sent_at regardless (so admin can see attempts).
    $conn = getDBConnection();
    $upd = $conn->prepare('UPDATE invoices SET last_sent_at = NOW(), last_sent_to = ? WHERE id = ?');
    $upd->bind_param('si', $to, $invoiceId);
    $upd->execute();
    $upd->close();
    $conn->close();

    return (bool)$sent;
}
