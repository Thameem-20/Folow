<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Upload Test</h2>";

// Check if uploads/moms directory exists and is writable
$upload_dir = 'uploads/moms/';
echo "<p>Upload directory: $upload_dir</p>";
echo "<p>Directory exists: " . (is_dir($upload_dir) ? 'YES' : 'NO') . "</p>";
echo "<p>Directory writable: " . (is_writable($upload_dir) ? 'YES' : 'NO') . "</p>";

// Check PHP upload settings
echo "<h3>PHP Upload Settings:</h3>";
echo "<p>upload_max_filesize: " . ini_get('upload_max_filesize') . "</p>";
echo "<p>post_max_size: " . ini_get('post_max_size') . "</p>";
echo "<p>max_file_uploads: " . ini_get('max_file_uploads') . "</p>";

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['test_file'])) {
    echo "<h3>Upload Test Results:</h3>";
    
    $file = $_FILES['test_file'];
    echo "<p>File name: " . $file['name'] . "</p>";
    echo "<p>File size: " . $file['size'] . "</p>";
    echo "<p>File type: " . $file['type'] . "</p>";
    echo "<p>Upload error: " . $file['error'] . "</p>";
    echo "<p>Temp file: " . $file['tmp_name'] . "</p>";
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $filename = time() . '_' . basename($file['name']);
        $filepath = $upload_dir . $filename;
        
        echo "<p>Target path: $filepath</p>";
        
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            echo "<p style='color: green;'>✅ Upload successful!</p>";
            echo "<p>File saved to: $filepath</p>";
        } else {
            echo "<p style='color: red;'>❌ Upload failed!</p>";
            echo "<p>Error: " . error_get_last()['message'] . "</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Upload error: " . $file['error'] . "</p>";
    }
}
?>

<form method="post" enctype="multipart/form-data">
    <input type="file" name="test_file" accept=".pdf" required>
    <button type="submit">Test Upload</button>
</form> 