<?php
require_once '../../../inc/db.php';
require_once '../../../inc/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_item_id'], $_POST['meeting_id'])) {
    $action_item_id = intval($_POST['action_item_id']);
    $meeting_id = intval($_POST['meeting_id']);
    $stmt = $conn->prepare('DELETE FROM action_items WHERE id = ?');
    $stmt->bind_param('i', $action_item_id);
    $stmt->execute();
    $stmt->close();
    // Log the delete
    $log_stmt = $conn->prepare('INSERT INTO meeting_logs (meeting_id, user_id, action, details) VALUES (?, ?, ?, ?)');
    $log_action = 'Deleted Action Item';
    $log_details = 'Action Item ID: ' . $action_item_id;
    $log_stmt->bind_param('iiss', $meeting_id, $_SESSION['user_id'], $log_action, $log_details);
    $log_stmt->execute();
    $log_stmt->close();
        header('Location: ../?id=' . $meeting_id);
    exit();
} else {
    echo '<div style="margin:2rem auto;max-width:400px;padding:2rem;border-radius:1rem;background:#fff0f0;font-family:sans-serif;text-align:center;">Invalid request.</div>';
} 