<?php
// Enable error reporting for development
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once '../../inc/db.php';
require_once '../../inc/auth.php';
require_login();
// require_admin(); // Allow both admins and members to create meetings

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = intval($_POST['category_id']);
    $title = trim($_POST['title']);
    $location = $_POST['location'];
    $due_date = $_POST['due_date'];
    $participants = $_POST['participants']; // array of user ids
    $action_tasks = isset($_POST['action_task']) ? $_POST['action_task'] : [];
    $action_assignees = isset($_POST['action_assignee']) ? $_POST['action_assignee'] : [];
    $action_assignee_emails = isset($_POST['action_assignee_email']) ? $_POST['action_assignee_email'] : [];
    $action_due_dates = isset($_POST['action_due_date']) ? $_POST['action_due_date'] : [];
    $extra_categories = isset($_POST['extra_categories']) ? $_POST['extra_categories'] : [];

    // Fetch category type and admin_id
    $stmt = $conn->prepare('SELECT type, admin_id FROM categories WHERE id = ?');
    $stmt->bind_param('i', $category_id);
    $stmt->execute();
    $stmt->bind_result($category_type, $admin_id);
    $stmt->fetch();
    $stmt->close();
    // Debug: Check if category_type is missing
    if (empty($category_type)) {
        die('Error: Main category type is missing for category_id ' . $category_id);
    }

    // Insert meeting (without meeting_no)
    $stmt = $conn->prepare('INSERT INTO meetings (category_id, title, due_date, location, created_by) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('isssi', $category_id, $title, $due_date, $location, $_SESSION['user_id']);
    if ($stmt->execute()) {
        $meeting_id = $stmt->insert_id;
        $stmt->close();
        // Generate meeting_no as CLI-<Location>-<Type>-<ID> using main category type
        $meeting_no = 'CLI-' . $location . '-' . $category_type . '-' . $meeting_id;
        $stmt = $conn->prepare('UPDATE meetings SET meeting_no = ? WHERE id = ?');
        $stmt->bind_param('si', $meeting_no, $meeting_id);
        $stmt->execute();
        $stmt->close();
        // Link meeting to categories (main + extra)
        $stmt = $conn->prepare('INSERT INTO meeting_categories (meeting_id, category_id) VALUES (?, ?)');
        $stmt->bind_param('ii', $meeting_id, $category_id);
        $stmt->execute();
        foreach ($extra_categories as $cat_id) {
            $stmt->bind_param('ii', $meeting_id, $cat_id);
            $stmt->execute();
        }
        $stmt->close();
        // Add participants (including the main admin and meeting creator automatically)
        $stmt = $conn->prepare('INSERT INTO participants (meeting_id, user_id) VALUES (?, ?)');
        
        // First, add the main admin automatically
        $stmt->bind_param('ii', $meeting_id, $admin_id);
        $stmt->execute();
        
        // Then add the meeting creator (if different from admin)
        $meeting_creator_id = $_SESSION['user_id'];
        if ($meeting_creator_id != $admin_id) {
            $stmt->bind_param('ii', $meeting_id, $meeting_creator_id);
            $stmt->execute();
        }
        
        // Then add the selected participants (avoid duplicates)
        if (!empty($participants) && is_array($participants)) {
            foreach ($participants as $user_id) {
                if ($user_id != $admin_id && $user_id != $meeting_creator_id) { // Don't add admin or creator twice
                    $stmt->bind_param('ii', $meeting_id, $user_id);
                    $stmt->execute();
                }
            }
        }
        $stmt->close();
        // Add action items with email and due date - only if action items exist
        if (!empty($action_tasks) && !empty($action_assignees)) {
            $stmt = $conn->prepare('INSERT INTO action_items (meeting_id, task, assignee_user_id, assignee_name, assignee_email, due_date) VALUES (?, ?, NULL, ?, ?, ?)');
            for ($i = 0; $i < count($action_tasks); $i++) {
                $task = trim($action_tasks[$i]);
                $assignee_name = trim($action_assignees[$i]);
                $assignee_email = trim($action_assignee_emails[$i] ?? '');
                $due_date = $action_due_dates[$i] ?? '';
                // Only insert if task, assignee, email, and due date are not empty
                if (!empty($task) && !empty($assignee_name) && !empty($assignee_email) && !empty($due_date)) {
                    $stmt->bind_param('issss', $meeting_id, $task, $assignee_name, $assignee_email, $due_date);
                    $stmt->execute();
                }
            }
            $stmt->close();
        }
        header('Location: ../../category/?id=' . $category_id);
        exit();
    } else {
        die('Failed to create meeting.');
    }
}
