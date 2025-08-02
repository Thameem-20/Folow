<?php
require_once 'inc/db.php';
require_once 'inc/auth.php';
require_login();

$meeting_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch meeting
$stmt = $conn->prepare('SELECT title, due_date, followup_status FROM meetings WHERE id = ?');
$stmt->bind_param('i', $meeting_id);
$stmt->execute();
$stmt->bind_result($title, $due_date, $status);
$stmt->fetch();
$stmt->close();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $due_date = $_POST['due_date'];
    $status = $_POST['status'];
    if (!$title || !$due_date || !$status) {
        $errors[] = 'All fields are required.';
    } else {
        $stmt = $conn->prepare('UPDATE meetings SET title = ?, due_date = ?, followup_status = ? WHERE id = ?');
        $stmt->bind_param('sssi', $title, $due_date, $status, $meeting_id);
        if ($stmt->execute()) {
            // Log the edit
            $log_stmt = $conn->prepare('INSERT INTO meeting_logs (meeting_id, user_id, action, details) VALUES (?, ?, ?, ?)');
            $log_action = 'Edited Meeting';
            $log_details = 'Title: ' . $title . ', Due Date: ' . $due_date . ', Status: ' . $status;
            $log_stmt->bind_param('iiss', $meeting_id, $_SESSION['user_id'], $log_action, $log_details);
            $log_stmt->execute();
            $log_stmt->close();
            header('Location: meetings/view/?id=' . $meeting_id);
            exit();
        } else {
            $errors[] = 'Failed to update meeting.';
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
    <title>Edit Meeting - Folow</title>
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
                <h3 class="fw-bold mb-4" style="font-size:1.15rem;"><i class="bi bi-pencil-square me-2"></i>Edit Meeting</h3>
                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $e) echo $e . '<br>'; ?>
                    </div>
                <?php endif; ?>
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Meeting Title</label>
                        <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($title); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Due Date</label>
                        <input type="date" class="form-control" name="due_date" value="<?php echo htmlspecialchars($due_date); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" required>
                            <option value="Upcoming" <?php if ($status === 'Upcoming') echo 'selected'; ?>>Upcoming</option>
                            <option value="Overdue" <?php if ($status === 'Overdue') echo 'selected'; ?>>Overdue</option>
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