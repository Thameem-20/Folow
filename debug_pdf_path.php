<?php
require_once 'inc/db.php';

// Get document ID from URL
$doc_id = isset($_GET['doc_id']) ? intval($_GET['doc_id']) : 0;

if (!$doc_id) {
    echo "No document ID provided";
    exit();
}

// Fetch document details
$stmt = $conn->prepare('SELECT * FROM documents WHERE id = ?');
$stmt->bind_param('i', $doc_id);
$stmt->execute();
$document = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$document) {
    echo "Document not found";
    exit();
}

echo "<h2>Document Debug Info</h2>";
echo "<p><strong>Document ID:</strong> " . $document['id'] . "</p>";
echo "<p><strong>Title:</strong> " . $document['title'] . "</p>";
echo "<p><strong>File Path:</strong> " . $document['file_path'] . "</p>";

// Check file existence
$full_path = __DIR__ . '/' . $document['file_path'];
echo "<p><strong>Full Path:</strong> " . $full_path . "</p>";
echo "<p><strong>File Exists:</strong> " . (file_exists($full_path) ? 'YES' : 'NO') . "</p>";

if (file_exists($full_path)) {
    echo "<p><strong>File Size:</strong> " . filesize($full_path) . " bytes</p>";
    echo "<p><strong>File Permissions:</strong> " . substr(sprintf('%o', fileperms($full_path)), -4) . "</p>";
}

// Check relative path for web access
$web_path = $document['file_path'];
echo "<p><strong>Web Path:</strong> " . $web_path . "</p>";

// Test if file is accessible via web
$test_url = 'http://' . $_SERVER['HTTP_HOST'] . '/remeetfinal/' . $web_path;
echo "<p><strong>Test URL:</strong> <a href='$test_url' target='_blank'>$test_url</a></p>";

// Show directory contents
$dir = dirname($full_path);
echo "<h3>Directory Contents:</h3>";
echo "<p><strong>Directory:</strong> $dir</p>";
if (is_dir($dir)) {
    $files = scandir($dir);
    echo "<ul>";
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            $file_path = $dir . '/' . $file;
            $size = is_file($file_path) ? filesize($file_path) : 'DIR';
            echo "<li>$file ($size)</li>";
        }
    }
    echo "</ul>";
} else {
    echo "<p>Directory does not exist</p>";
}
?> 