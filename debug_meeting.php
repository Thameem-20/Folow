<?php
require_once 'inc/db.php';
require_once 'inc/auth.php';
require_login();

echo "<h2>Debug: Meeting Participants</h2>";

// Get the most recent meeting
$sql = "SELECT m.id, m.title, m.created_by, c.admin_id, u.full_name as creator_name, admin.full_name as admin_name
        FROM meetings m 
        JOIN categories c ON m.category_id = c.id 
        JOIN users u ON m.created_by = u.id
        JOIN users admin ON c.admin_id = admin.id
        ORDER BY m.id DESC LIMIT 1";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $meeting = $result->fetch_assoc();
    echo "<h3>Latest Meeting:</h3>";
    echo "<p><strong>ID:</strong> " . $meeting['id'] . "</p>";
    echo "<p><strong>Title:</strong> " . htmlspecialchars($meeting['title']) . "</p>";
    echo "<p><strong>Created by:</strong> " . htmlspecialchars($meeting['creator_name']) . " (ID: " . $meeting['created_by'] . ")</p>";
    echo "<p><strong>Category Admin:</strong> " . htmlspecialchars($meeting['admin_name']) . " (ID: " . $meeting['admin_id'] . ")</p>";
    
    // Get participants for this meeting
    $sql = "SELECT p.user_id, u.full_name, u.role 
            FROM participants p 
            JOIN users u ON p.user_id = u.id 
            WHERE p.meeting_id = " . $meeting['id'];
    $participants_result = $conn->query($sql);
    
    echo "<h3>Participants:</h3>";
    if ($participants_result && $participants_result->num_rows > 0) {
        echo "<ul>";
        while ($participant = $participants_result->fetch_assoc()) {
            echo "<li>" . htmlspecialchars($participant['full_name']) . " (ID: " . $participant['user_id'] . ", Role: " . $participant['role'] . ")</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>No participants found!</p>";
    }
} else {
    echo "<p>No meetings found in database.</p>";
}

echo "<h3>Current User:</h3>";
echo "<p><strong>ID:</strong> " . $_SESSION['user_id'] . "</p>";
echo "<p><strong>Name:</strong> " . htmlspecialchars($_SESSION['full_name']) . "</p>";
echo "<p><strong>Role:</strong> " . $_SESSION['role'] . "</p>";
?> 