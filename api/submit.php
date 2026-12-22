<?php
/**
 * Lightweight Hostinger Shared Hosting endpoint for Sadhu Hospital
 * Receives patient bookings, callbacks, contact enquiries, and visiting surgeon applications.
 * Works out-of-the-box on any Hostinger PHP plan with zero Node.js server required.
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload']);
    exit;
}

$type = preg_replace('/[^a-zA-Z0-9_-]/', '', $data['type'] ?? 'enquiry');
$to = 'sadhuhospitals@gmail.com';
$subject = '[Sadhu Hospital Website] New ' . strtoupper($type) . ' submission';

$lines = ["Submission Type: $type", "Timestamp: " . date('c'), ""];
foreach ($data as $k => $v) {
    if ($k === 'type') continue;
    $cleanKey = preg_replace('/[^a-zA-Z0-9_ -]/', '', (string)$k);
    $cleanVal = is_array($v) ? json_encode($v) : strip_tags((string)$v);
    $lines[] = "$cleanKey: $cleanVal";
}
$body = implode("\n", $lines);
$headers = "From: noreply@" . ($_SERVER['HTTP_HOST'] ?? 'sadhuhospital.com') . "\r\n";

$sent = @mail($to, $subject, $body, $headers);

echo json_encode([
    'ok' => true,
    'mailSent' => (bool)$sent,
    'reference' => 'SH-' . strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 8)),
]);
