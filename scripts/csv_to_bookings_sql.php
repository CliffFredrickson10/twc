<?php
$input = __DIR__ . '/../datadata.csv';
$output = __DIR__ . '/../bookings_inserts.sql';

$in = fopen($input, 'r');
if (!$in) {
    fwrite(STDERR, "Failed to open $input\n");
    exit(1);
}

$header = fgetcsv($in, 0, ',', '"', '\\');
if (!$header) {
    fwrite(STDERR, "CSV appears empty\n");
    exit(1);
}

if (isset($header[0])) {
    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
}

$wanted = [
    'studio_id',
    'customer_name',
    'customer_email',
    'customer_phone',
    'customer_location',
    'booking_date',
    'wedding_date',
    'booking_time',
    'duration',
    'price',
    'payment_method',
    'payment_status',
    'payment_reference',
    'status',
    'notes',
    'number_of_guests',
    'standard_dress_size',
    'tried_on_dresses_before',
    'how_did_you_hear',
    'budget',
    'created_at',
    'updated_at'
];

$idx = [];
foreach ($header as $i => $col) {
    $idx[trim($col)] = $i;
}

foreach ($wanted as $col) {
    if (!array_key_exists($col, $idx)) {
        fwrite(STDERR, "Missing expected column: $col\n");
        exit(1);
    }
}

function esc_sql_str(string $v): string
{
    return str_replace(["\\", "'"], ["\\\\", "\\'"], $v);
}

function parse_date(?string $v): ?string
{
    if ($v === null) {
        return null;
    }

    $v = trim($v);
    if ($v === '' || strtoupper($v) === 'NULL') {
        return null;
    }

    foreach (['d-m-Y', 'j/n/y', 'd/m/y', 'j/n/Y', 'd/m/Y', 'Y-m-d'] as $fmt) {
        $dt = DateTime::createFromFormat($fmt, $v);
        if ($dt instanceof DateTime) {
            return $dt->format('Y-m-d');
        }
    }

    $ts = strtotime($v);
    return $ts !== false ? date('Y-m-d', $ts) : null;
}

function parse_datetime(?string $v): ?string
{
    if ($v === null) {
        return null;
    }

    $v = trim($v);
    if ($v === '' || strtoupper($v) === 'NULL') {
        return null;
    }

    foreach (['d-m-Y H:i', 'j/n/y G:i', 'j/n/y H:i', 'd/m/y H:i', 'Y-m-d H:i:s', 'Y-m-d H:i'] as $fmt) {
        $dt = DateTime::createFromFormat($fmt, $v);
        if ($dt instanceof DateTime) {
            return $dt->format('Y-m-d H:i:s');
        }
    }

    $ts = strtotime($v);
    return $ts !== false ? date('Y-m-d H:i:s', $ts) : null;
}

function to_sql_nullable_string(?string $v): string
{
    if ($v === null) {
        return 'NULL';
    }

    $v = trim($v);
    if ($v === '' || strtoupper($v) === 'NULL') {
        return 'NULL';
    }

    return "'" . esc_sql_str($v) . "'";
}

function to_sql_required_string(?string $v): string
{
    return "'" . esc_sql_str(trim($v ?? '')) . "'";
}

function to_sql_int(?string $v, int $default = 0): string
{
    if ($v === null) {
        return (string)$default;
    }

    $v = trim($v);
    if ($v === '' || strtoupper($v) === 'NULL') {
        return (string)$default;
    }

    return (string)intval($v);
}

function to_sql_decimal(?string $v, string $default = '0.00'): string
{
    if ($v === null) {
        return $default;
    }

    $v = trim($v);
    if ($v === '' || strtoupper($v) === 'NULL') {
        return $default;
    }

    $num = preg_replace('/[^0-9.\-]/', '', $v);
    if ($num === '' || !is_numeric($num)) {
        return $default;
    }

    return number_format((float)$num, 2, '.', '');
}

function normalize_enum(?string $v, array $allowed, ?string $default = null): ?string
{
    if ($v === null) {
        return $default;
    }

    $val = strtolower(trim($v));
    if ($val === '' || strtoupper($val) === 'NULL') {
        return $default;
    }

    return in_array($val, $allowed, true) ? $val : $default;
}

$out = fopen($output, 'w');
if (!$out) {
    fwrite(STDERR, "Failed to write $output\n");
    exit(1);
}

fwrite($out, "-- Generated from datadata.csv on " . date('Y-m-d H:i:s') . "\n");
fwrite($out, "START TRANSACTION;\n\n");

$rowCount = 0;
$skipped = 0;

while (($row = fgetcsv($in, 0, ',', '"', '\\')) !== false) {
    if (count($row) < count($header)) {
        $skipped++;
        continue;
    }

    $get = function (string $col) use ($row, $idx): ?string {
        $i = $idx[$col];
        return array_key_exists($i, $row) ? $row[$i] : null;
    };

    $bookingDate = parse_date($get('booking_date'));
    if ($bookingDate === null) {
        $skipped++;
        continue;
    }

    $weddingDate = parse_date($get('wedding_date'));
    $createdAt = parse_datetime($get('created_at'));
    $updatedAt = parse_datetime($get('updated_at'));

    $paymentMethod = normalize_enum($get('payment_method'), ['payfast', 'cash', 'paypal'], 'payfast');
    $paymentStatus = normalize_enum($get('payment_status'), ['pending', 'paid', 'failed'], 'pending');
    $status = normalize_enum($get('status'), ['pending', 'confirmed', 'cancelled'], 'pending');
    $tried = normalize_enum($get('tried_on_dresses_before'), ['yes', 'no'], null);

    $phone = ltrim(trim((string)$get('customer_phone')), "' ");

    $values = [
        to_sql_int($get('studio_id'), 0),
        to_sql_required_string($get('customer_name')),
        to_sql_required_string($get('customer_email')),
        to_sql_required_string($phone),
        to_sql_nullable_string($get('customer_location')),
        to_sql_required_string($bookingDate),
        $weddingDate !== null ? to_sql_required_string($weddingDate) : 'NULL',
        to_sql_required_string(trim((string)$get('booking_time'))),
        to_sql_int($get('duration'), 90),
        to_sql_decimal($get('price'), '500.00'),
        to_sql_required_string($paymentMethod ?? 'payfast'),
        $paymentStatus !== null ? to_sql_required_string($paymentStatus) : 'NULL',
        to_sql_nullable_string($get('payment_reference')),
        $status !== null ? to_sql_required_string($status) : 'NULL',
        to_sql_nullable_string($get('notes')),
        to_sql_int($get('number_of_guests'), 0),
        to_sql_nullable_string($get('standard_dress_size')),
        $tried !== null ? to_sql_required_string($tried) : 'NULL',
        to_sql_nullable_string($get('how_did_you_hear')),
        to_sql_nullable_string($get('budget')),
        $createdAt !== null ? to_sql_required_string($createdAt) : 'NULL',
        $updatedAt !== null ? to_sql_required_string($updatedAt) : 'NULL',
    ];

    $sql = "INSERT INTO bookings (\n"
        . "    studio_id, customer_name, customer_email, customer_phone, customer_location,\n"
        . "    booking_date, wedding_date, booking_time, duration, price,\n"
        . "    payment_method, payment_status, payment_reference, status, notes,\n"
        . "    number_of_guests, standard_dress_size, tried_on_dresses_before, how_did_you_hear, budget,\n"
        . "    created_at, updated_at\n"
        . ") VALUES (" . implode(', ', $values) . ");\n";

    fwrite($out, $sql);
    $rowCount++;
}

fwrite($out, "\nCOMMIT;\n");

fclose($in);
fclose($out);

echo "Generated $output with $rowCount inserts; skipped $skipped rows\n";
