<?php
// Disable error output to prevent HTML in JSON response
error_reporting(0);
ini_set('display_errors', 0);

// Log errors to file instead
ini_set('log_errors', 1);
ini_set('error_log', '../logs/signature_errors.log');

require_once '../inc/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$token = $_POST['token'] ?? '';
$field_name = trim($_POST['field_name'] ?? '');
$signature_data = $_POST['signature_data'] ?? '';

if (empty($token) || empty($field_name) || empty($signature_data)) {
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

// Check if this field is already signed
$stmt = $conn->prepare('SELECT 1 FROM document_signatures WHERE document_id = ? AND field_name = ?');
$stmt->bind_param('is', $document['id'], $field_name);
$stmt->execute();
$already_signed = $stmt->get_result()->num_rows > 0;
$stmt->close();

if ($already_signed) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'This field is already signed']);
    exit;
}

try {
    // Save signature to database
    $stmt = $conn->prepare('INSERT INTO document_signatures (document_id, signer_name, signature_data, field_name, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)');
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    $stmt->bind_param('isssss', $document['id'], $field_name, $signature_data, $field_name, $ip_address, $user_agent);

    if (!$stmt->execute()) {
        throw new Exception('Database error: ' . $stmt->error);
    }

    $signature_id = $stmt->insert_id;
    $stmt->close();

    // Check if all fields have been signed
    $stmt = $conn->prepare('SELECT COUNT(*) as total_fields FROM document_signature_fields WHERE document_id = ?');
    $stmt->bind_param('i', $document['id']);
    $stmt->execute();
    $total_fields = $stmt->get_result()->fetch_assoc()['total_fields'];
    $stmt->close();

    $stmt = $conn->prepare('SELECT COUNT(*) as signed_count FROM document_signatures WHERE document_id = ?');
    $stmt->bind_param('i', $document['id']);
    $stmt->execute();
    $signed_count = $stmt->get_result()->fetch_assoc()['signed_count'];
    $stmt->close();

    // If all fields have been signed, update document status
    if ($signed_count >= $total_fields) {
        $stmt = $conn->prepare('UPDATE documents SET status = "completed" WHERE id = ?');
        $stmt->bind_param('i', $document['id']);
        $stmt->execute();
        $stmt->close();
    }

    echo json_encode([
        'success' => true, 
        'message' => 'Document signed successfully!',
        'signed_count' => $signed_count,
        'total_fields' => $total_fields
    ]);

} catch (Exception $e) {
    error_log("Signature processing error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred while processing your signature']);
}
?> 