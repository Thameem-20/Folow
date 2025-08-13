<?php
require_once '../inc/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$token = $_POST['token'] ?? '';
$signer_name = trim($_POST['signer_name'] ?? '');
$signer_email = trim($_POST['signer_email'] ?? '');
$signature_text = $_POST['signature_text'] ?? '';
$click_x = intval($_POST['click_x'] ?? 100);
$click_y = intval($_POST['click_y'] ?? 100);
$page_number = intval($_POST['page_number'] ?? 1);

if (empty($token) || empty($signer_name) || empty($signer_email) || empty($signature_text)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Fetch document details
$stmt = $conn->prepare('SELECT * FROM documents WHERE signing_link = ?');
$stmt->bind_param('s', $token);
$stmt->execute();
$document = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$document) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Document not found']);
    exit;
}

// Check if already signed
$stmt = $conn->prepare('SELECT 1 FROM document_signatures WHERE document_id = ? AND signer_email = ?');
$stmt->bind_param('is', $document['id'], $signer_email);
$stmt->execute();
$already_signed = $stmt->get_result()->num_rows > 0;
$stmt->close();

if ($already_signed) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'Already signed']);
    exit;
}

// Save signature
$stmt = $conn->prepare('INSERT INTO document_signatures (document_id, signer_name, signer_email, signature_data, click_x, click_y, page_number, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
$ip_address = $_SERVER['REMOTE_ADDR'];
$user_agent = $_SERVER['HTTP_USER_AGENT'];
$stmt->bind_param('isssiiiss', $document['id'], $signer_name, $signer_email, $signature_text, $click_x, $click_y, $page_number, $ip_address, $user_agent);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

$signature_id = $stmt->insert_id;
$stmt->close();

// Return success response
echo json_encode([
    'success' => true,
    'message' => 'Signature added successfully',
    'signature_id' => $signature_id,
    'position' => ['x' => $click_x, 'y' => $click_y]
]);
?> 