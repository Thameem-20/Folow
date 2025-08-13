<?php
require_once '../inc/db.php';

$token = isset($_GET['token']) ? $_GET['token'] : '';

if (empty($token)) {
    die('Invalid download link');
}

// Fetch document details
$stmt = $conn->prepare('SELECT * FROM documents WHERE signing_link = ?');
$stmt->bind_param('s', $token);
$stmt->execute();
$document = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$document) {
    die('Document not found or link has expired');
}

$file_path = $document['file_path'];
$original_filename = $document['original_filename'];

// Convert relative path to absolute
$absolute_path = dirname(__FILE__) . '/../' . $file_path;
if (!file_exists($absolute_path)) {
    die('File not found on server: ' . $absolute_path);
}
$file_path = $absolute_path;

// Set headers for file download
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $original_filename . '"');
header('Content-Length: ' . filesize($file_path));
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');

// Output file
readfile($file_path);
exit();
?> 