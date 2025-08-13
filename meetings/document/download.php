<?php
require_once '../../inc/db.php';
require_once '../../inc/auth.php';
require_login();

$doc_id = isset($_GET['doc_id']) ? intval($_GET['doc_id']) : 0;

if (!$doc_id) {
    header('Location: ../../dashboard/');
    exit();
}

// Fetch document details and check access
$stmt = $conn->prepare('SELECT d.* FROM documents d JOIN participants p ON d.meeting_id = p.meeting_id WHERE d.id = ? AND p.user_id = ?');
$stmt->bind_param('ii', $doc_id, $_SESSION['user_id']);
$stmt->execute();
$document = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$document) {
    header('Location: ../../dashboard/');
    exit();
}

$file_path = $document['file_path'];
$original_filename = $document['original_filename'];

// Convert relative path to absolute
$absolute_path = dirname(__FILE__) . '/../../' . $file_path;
if (!file_exists($absolute_path)) {
    die('File not found on server: ' . $absolute_path);
}
$file_path = $absolute_path;

// Set headers for file download
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $original_filename . '"');
header('Content-Length: ' . filesize($file_path));
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');

// Output file
readfile($file_path);
exit();
?> 