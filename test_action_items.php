<?php
require_once 'inc/db.php';

echo "<h2>Testing Action Items with Email and Due Date</h2>";

// Test inserting an action item with new fields
$meeting_id = 1; // Assuming meeting ID 1 exists
$task = "Test Action Item";
$assignee_name = "John Doe";
$assignee_email = "john.doe@example.com";
$due_date = "2024-12-31";
$status = "Pending";

$stmt = $conn->prepare('INSERT INTO action_items (meeting_id, task, assignee_user_id, assignee_name, assignee_email, due_date, status) VALUES (?, ?, NULL, ?, ?, ?, ?)');
$stmt->bind_param('isssss', $meeting_id, $task, $assignee_name, $assignee_email, $due_date, $status);

if ($stmt->execute()) {
    echo "<p style='color: green;'>✅ Successfully inserted action item with email and due date</p>";
    $action_item_id = $stmt->insert_id;
    echo "<p>Action Item ID: $action_item_id</p>";
} else {
    echo "<p style='color: red;'>❌ Failed to insert action item</p>";
    echo "<p>Error: " . $stmt->error . "</p>";
}
$stmt->close();

// Test retrieving action items with new fields
echo "<h3>Retrieved Action Items:</h3>";
$stmt = $conn->prepare('SELECT id, task, assignee_name, assignee_email, due_date, status FROM action_items WHERE meeting_id = ?');
$stmt->bind_param('i', $meeting_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Task</th><th>Assignee</th><th>Email</th><th>Due Date</th><th>Status</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['task']) . "</td>";
        echo "<td>" . htmlspecialchars($row['assignee_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['assignee_email']) . "</td>";
        echo "<td>" . $row['due_date'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No action items found for meeting ID $meeting_id</p>";
}
$stmt->close();

// Test the action item reminder query
echo "<h3>Action Items Due Tomorrow:</h3>";
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$stmt = $conn->prepare("SELECT ai.id, ai.task, ai.assignee_name, ai.assignee_email, ai.due_date, ai.status, m.title as meeting_title 
                        FROM action_items ai 
                        JOIN meetings m ON ai.meeting_id = m.id 
                        WHERE ai.due_date = ? AND ai.status = 'Pending' AND ai.assignee_email IS NOT NULL AND ai.assignee_email != ''");
$stmt->bind_param('s', $tomorrow);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<p>Found " . $result->num_rows . " action items due tomorrow:</p>";
    while ($row = $result->fetch_assoc()) {
        echo "<p>• " . htmlspecialchars($row['task']) . " (Assignee: " . htmlspecialchars($row['assignee_name']) . " - " . htmlspecialchars($row['assignee_email']) . ")</p>";
    }
} else {
    echo "<p>No action items due tomorrow ($tomorrow)</p>";
}
$stmt->close();

echo "<h3>Database Schema Check:</h3>";
$result = $conn->query("DESCRIBE action_items");
if ($result) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>Failed to describe action_items table</p>";
}
?> 