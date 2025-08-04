<?php
require_once '../../../inc/db.php';
require_once '../../../inc/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['meeting_id'], $_POST['task'], $_POST['assignee_name'], $_POST['assignee_email'], $_POST['due_date'], $_POST['status'])) {
    $meeting_id = intval($_POST['meeting_id']);
    $task = trim($_POST['task']);
    $assignee_name = trim($_POST['assignee_name']);
    $assignee_email = trim($_POST['assignee_email']);
    $due_date = $_POST['due_date'];
    $status = $_POST['status'];
    
    if ($task && $assignee_name && $assignee_email && $due_date && $status) {
        $stmt = $conn->prepare('INSERT INTO action_items (meeting_id, task, assignee_user_id, assignee_name, assignee_email, due_date, status) VALUES (?, ?, NULL, ?, ?, ?, ?)');
        $stmt->bind_param('isssss', $meeting_id, $task, $assignee_name, $assignee_email, $due_date, $status);
        $stmt->execute();
        $stmt->close();
        
        // Log the addition
        $log_stmt = $conn->prepare('INSERT INTO meeting_logs (meeting_id, user_id, action, details) VALUES (?, ?, ?, ?)');
        $log_action = 'Added Action Item';
        $log_details = 'Task: ' . $task . ', Assignee: ' . $assignee_name . ' (' . $assignee_email . '), Due Date: ' . $due_date . ', Status: ' . $status;
        $log_stmt->bind_param('iiss', $meeting_id, $_SESSION['user_id'], $log_action, $log_details);
        $log_stmt->execute();
        $log_stmt->close();
    }
    header('Location: ../?id=' . $meeting_id);
    exit();
} else {
    echo '<div style="margin:2rem auto;max-width:400px;padding:2rem;border-radius:1rem;background:#fff0f0;font-family:sans-serif;text-align:center;">Invalid request.</div>';
} 