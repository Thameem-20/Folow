<?php
require_once 'inc/db.php';
require_once 'inc/auth.php';
require_login();

$action_item_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$meeting_id = isset($_GET['meeting_id']) ? intval($_GET['meeting_id']) : 0;

// Fetch action item
$stmt = $conn->prepare('SELECT task, assignee_name, assignee_email, due_date, status FROM action_items WHERE id = ?');
$stmt->bind_param('i', $action_item_id);
$stmt->execute();
$stmt->bind_result($task, $assignee_name, $assignee_email, $due_date, $status);
$stmt->fetch();
$stmt->close();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $task = trim($_POST['task']);
    $assignee_name = trim($_POST['assignee_name']);
    $assignee_email = trim($_POST['assignee_email']);
    $due_date = $_POST['due_date'];
    $status = $_POST['status'];
    
    if (!$task || !$assignee_name || !$assignee_email || !$due_date || !$status) {
        $errors[] = 'All fields are required.';
    } else {
        $stmt = $conn->prepare('UPDATE action_items SET task = ?, assignee_name = ?, assignee_email = ?, due_date = ?, status = ? WHERE id = ?');
        $stmt->bind_param('sssssi', $task, $assignee_name, $assignee_email, $due_date, $status, $action_item_id);
        if ($stmt->execute()) {
            // Log the edit
            $log_stmt = $conn->prepare('INSERT INTO meeting_logs (meeting_id, user_id, action, details) VALUES (?, ?, ?, ?)');
            $log_action = 'Edited Action Item';
            $log_details = 'Task: ' . $task . ', Assignee: ' . $assignee_name . ' (' . $assignee_email . '), Due Date: ' . $due_date . ', Status: ' . $status;
            $log_stmt->bind_param('iiss', $meeting_id, $_SESSION['user_id'], $log_action, $log_details);
            $log_stmt->execute();
            $log_stmt->close();
            header('Location: meetings/view/?id=' . $meeting_id);
            exit();
        } else {
            $errors[] = 'Failed to update action item.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Action Item - Folow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/custom.css" rel="stylesheet">
    <style>
        body { background: #fff; color: #181818; font-size: 15px; }
        .navbar { background: #181818; color: #fff; }
        .navbar .navbar-brand, .navbar .navbar-text, .navbar a { color: #fff !important; font-weight: 500; font-size: 1rem; }
        .navbar .avatar { background: #222; color: #fff; font-size: 1rem; }
        .card { border: none; border-radius: 0.8rem; box-shadow: 0 2px 12px rgba(0,0,0,0.06); background: #fff; }
        .btn-primary, .btn-outline-primary { border-radius: 1.5rem; font-weight: 500; font-size: 0.98rem; }
        .btn-primary { background: #181818; border: none; }
        .btn-primary:hover { background: #000; }
        .btn-outline-primary { color: #181818; border-color: #181818; }
        .btn-outline-primary:hover { background: #181818; color: #fff; }
        .form-label, .form-control, .form-select { font-size: 0.97rem; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg">
  <div class="container-fluid">
                <a class="navbar-brand d-flex align-items-center" href="dashboard/">
      <i class="bi bi-calendar2-check me-2" style="font-size:1.5rem;"></i> Folow
    </a>
    <div class="d-flex align-items-center">
      <span class="avatar me-2"><?php echo strtoupper(substr($_SESSION['full_name'],0,1)); ?></span>
      <span class="navbar-text me-3 d-none d-md-inline">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
      <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card p-4">
                <h3 class="fw-bold mb-4" style="font-size:1.15rem;"><i class="bi bi-pencil me-2"></i>Edit Action Item</h3>
                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $e) echo $e . '<br>'; ?>
                    </div>
                <?php endif; ?>
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Task</label>
                        <input type="text" class="form-control" name="task" value="<?php echo htmlspecialchars($task); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Assignee Name</label>
                        <input type="text" class="form-control" name="assignee_name" value="<?php echo htmlspecialchars($assignee_name); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Assignee Email</label>
                        <input type="email" class="form-control" name="assignee_email" value="<?php echo htmlspecialchars($assignee_email); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Due Date</label>
                        <input type="date" class="form-control" name="due_date" value="<?php echo htmlspecialchars($due_date); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" required>
                            <option value="Pending" <?php if ($status === 'Pending') echo 'selected'; ?>>Pending</option>
                            <option value="Completed" <?php if ($status === 'Completed') echo 'selected'; ?>>Completed</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-save me-1"></i>Save Changes</button>
                                            <a href="meetings/view/?id=<?php echo $meeting_id; ?>" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html> 