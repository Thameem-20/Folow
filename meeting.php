<?php
// Enable error reporting for development
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once 'inc/db.php';
require_once 'inc/auth.php';
require_login();

$meeting_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Fetch meeting
$stmt = $conn->prepare('SELECT title, due_date, followup_status, created_at, category_id, location, meeting_no FROM meetings WHERE id = ?');
$stmt->bind_param('i', $meeting_id);
$stmt->execute();
$stmt->bind_result($title, $due_date, $status, $created_at, $category_id, $location, $meeting_no);
$stmt->fetch();
$stmt->close();

// Error handling: if no meeting found, show alert and exit
if (!$title) {
    echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
    echo "<div class='container py-5'><div class='alert alert-danger text-center'>Meeting not found or invalid ID.</div></div>";
    exit;
}

// Fetch creator name from meetings.created_by
$creator_name = '';
$stmt = $conn->prepare('SELECT u.full_name FROM users u JOIN meetings m ON u.id = m.created_by WHERE m.id = ?');
$stmt->bind_param('i', $meeting_id);
$stmt->execute();
$stmt->bind_result($creator_name);
$stmt->fetch();
$stmt->close();

// Fetch members (participants)
$stmt = $conn->prepare('SELECT u.full_name, u.email, u.id FROM participants p JOIN users u ON p.user_id = u.id WHERE p.meeting_id = ?');
$stmt->bind_param('i', $meeting_id);
$stmt->execute();
$stmt->bind_result($p_name, $p_email, $p_id);
$members = [];
$member_ids = [];
while ($stmt->fetch()) {
    $members[] = ['name' => $p_name, 'email' => $p_email, 'id' => $p_id];
    $member_ids[] = $p_id;
}
$stmt->close();
$is_meeting_member = in_array($user_id, $member_ids);

// Handle action item completion (by name match)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_action_id'])) {
    $action_id = intval($_POST['complete_action_id']);
    // Allow any meeting member to mark as completed
    if ($is_meeting_member) {
        $stmt = $conn->prepare('UPDATE action_items SET status = "Completed" WHERE id = ?');
        $stmt->bind_param('i', $action_id);
        $stmt->execute();
        $stmt->close();
    }
            header('Location: meetings/view/?id=' . $meeting_id);
    exit();
}
// Fetch action items (assignee_name as free text)
$stmt = $conn->prepare('SELECT id, task, assignee_name, assignee_email, due_date, status FROM action_items WHERE meeting_id = ?');
$stmt->bind_param('i', $meeting_id);
$stmt->execute();
$stmt->bind_result($ai_id, $ai_task, $ai_assignee_name, $ai_assignee_email, $ai_due_date, $ai_status);
$action_items = [];
while ($stmt->fetch()) {
    $action_items[] = ['id' => $ai_id, 'task' => $ai_task, 'assignee_name' => $ai_assignee_name, 'assignee_email' => $ai_assignee_email, 'due_date' => $ai_due_date, 'status' => $ai_status];
}
$stmt->close();

// Fetch logs for this meeting
$logs = [];
$stmt = $conn->prepare('SELECT l.action, l.details, l.created_at, u.full_name FROM meeting_logs l JOIN users u ON l.user_id = u.id WHERE l.meeting_id = ? ORDER BY l.created_at DESC');
$stmt->bind_param('i', $meeting_id);
$stmt->execute();
$stmt->bind_result($action, $details, $log_time, $user_name);
while ($stmt->fetch()) {
    $logs[] = ['action' => $action, 'details' => $details, 'created_at' => $log_time, 'user' => $user_name];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meeting Details - Folow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/custom.css" rel="stylesheet">
    <style>
        body { background: #fff; color: #181818; font-size: 15px; }
        .navbar { background: #181818; color: #fff; }
        .navbar .navbar-brand, .navbar .navbar-text, .navbar a { color: #fff !important; font-weight: 500; font-size: 1rem; }
        .navbar .avatar { background: #222; color: #fff; font-size: 1rem; }
        .card { border: none; border-radius: 0.8rem; box-shadow: 0 2px 12px rgba(0,0,0,0.06); background: #fff; }
        .card-title { font-size: 1.05rem; font-weight: 600; color: #181818; }
        .badge-status { border-radius: 1rem; padding: 0.3em 0.9em; font-size: 0.92em; font-weight: 500; }
        .badge-status.Upcoming { background: #222; color: #fff; }
        .badge-status.Overdue { background: #e11d48; color: #fff; }
        .badge-status.Completed { background: #16a34a; color: #fff; }
        .btn-primary, .btn-outline-primary { border-radius: 1.5rem; font-weight: 500; font-size: 0.98rem; }
        .btn-primary { background: #181818; border: none; }
        .btn-primary:hover { background: #000; }
        .btn-outline-primary { color: #181818; border-color: #181818; }
        .btn-outline-primary:hover { background: #181818; color: #fff; }
        .avatar { display: inline-flex; align-items: center; justify-content: center; width: 2rem; height: 2rem; border-radius: 50%; background: #181818; color: #fff; font-weight: 600; font-size: 1rem; margin-right: 0.5rem; }
        .table { font-size: 0.97rem; }
        .form-label, .form-control, .form-select { font-size: 0.97rem; }
        .meeting-section-title { font-size: 1.08rem; font-weight: 600; color: #181818; margin-bottom: 1rem; }
        @media (max-width: 900px) {
            .meeting-details-col, .action-items-col { flex: 0 0 100%; max-width: 100%; }
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg">
  <div class="container-fluid">
                <a class="navbar-brand d-flex align-items-center" href="dashboard/">
      <i class="bi bi-kanban" style="font-size:1.5rem;"></i> &nbsp;Folow
    </a>
    <div class="d-flex align-items-center">
      <span class="avatar me-2"><?php echo strtoupper(substr($_SESSION['full_name'],0,1)); ?></span>
      <span class="navbar-text me-3 d-none d-md-inline">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
      <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>
<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-5 meeting-details-col">
            <div class="card p-4 mb-4">
                <div class="d-flex align-items-center mb-3">
                    <i class="bi bi-calendar-event text-dark me-2" style="font-size:1.3rem;"></i>
                    <h3 class="fw-bold mb-0 flex-grow-1" style="font-size:1.15rem;">Meeting: <?php echo htmlspecialchars($title); ?></h3>
                    <span class="badge badge-status <?php echo htmlspecialchars($status); ?> ms-2"><?php echo htmlspecialchars($status); ?></span>
                                            <a href="meetings/edit/?id=<?php echo $meeting_id; ?>" class="btn btn-outline-secondary btn-sm ms-2" title="Edit Meeting"><i class="bi bi-pencil"></i></a>
                </div>
                <?php if ($creator_name): ?>
                    <div class="text-muted small ms-4 mb-2">Created by <?php echo htmlspecialchars($creator_name); ?></div>
                <?php endif; ?>
                <?php if ($meeting_no): ?>
                    <div class="text-muted small ms-4 mb-1">Meeting No: <?php echo htmlspecialchars($meeting_no); ?><?php if ($location) echo ' | Location: ' . htmlspecialchars($location); ?></div>
                <?php endif; ?>
                <div class="d-flex align-items-center ms-4 mb-2" style="gap:1.5rem;">
                    <span class="text-muted small"><i class="bi bi-calendar-plus me-1"></i>Created: <?php echo date('Y-m-d H:i', strtotime($created_at)); ?></span>
                </div>
                <div class="mb-3"><i class="bi bi-clock me-1"></i> <strong>Due Date:</strong> <?php echo htmlspecialchars($due_date); ?></div>
                <div class="mb-4">
                    <div class="meeting-section-title"><i class="bi bi-people me-1"></i>Members</div>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($members as $m): ?>
                            <li class="mb-1"><span class="avatar"><?php echo strtoupper(substr($m['name'],0,1)); ?></span> <?php echo htmlspecialchars($m['name']) ; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <a href="dashboard/" class="btn btn-outline-secondary mt-3"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
            </div>
        </div>
        <div class="col-lg-7 action-items-col">
            <div class="card p-4 mb-4">
                <div class="meeting-section-title d-flex align-items-center justify-content-between">
                    <span><i class="bi bi-list-check me-1"></i>Action Items</span>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addActionItemModal"><i class="bi bi-plus-circle me-1"></i>Add Action Item</button>
                </div>
                <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr><th>Task</th><th>Assignee</th><th>Email</th><th>Due Date</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($action_items as $ai): ?>
                            <?php
                            $assignee = $ai['assignee_name'] ?? '';
                            $assignee_display = $assignee ? htmlspecialchars($assignee) : '<span class="text-muted">Unassigned</span>';
                            $avatar = $assignee ? strtoupper(substr($assignee,0,1)) : '?';
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ai['task']); ?></td>
                                <td><span class="avatar"><?php echo $avatar; ?></span> <?php echo $assignee_display; ?></td>
                                <td><?php echo htmlspecialchars($ai['assignee_email'] ?? ''); ?></td>
                                <td><?php echo $ai['due_date'] ? date('M j, Y', strtotime($ai['due_date'])) : '-'; ?></td>
                                <td>
                                    <?php if ($ai['status'] === 'Completed'): ?>
                                        <span class="text-success" title="Completed"><i class="bi bi-check-circle-fill"></i></span>
                                    <?php elseif ($is_meeting_member): ?>
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="complete_action_id" value="<?php echo $ai['id']; ?>">
                                            <button type="submit" class="btn btn-outline-success btn-sm" title="Mark as Completed"><i class="bi bi-square"></i></button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted"><i class="bi bi-square"></i></span>
                                    <?php endif; ?>
                                </td>
                                <td class="d-flex gap-2">
                                    <a href="meetings/view/edit_action_item/?id=<?php echo $ai['id']; ?>&meeting_id=<?php echo $meeting_id; ?>" class="btn btn-outline-secondary btn-sm" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <form method="post" action="meetings/view/delete_action_item/" style="display:inline;">
                                        <input type="hidden" name="action_item_id" value="<?php echo $ai['id']; ?>">
                                        <input type="hidden" name="meeting_id" value="<?php echo $meeting_id; ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete" onclick="return confirm('Are you sure you want to delete this action item?');"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
    <div class="row justify-content-center">
        <div class="col-lg-12">
            <div class="card p-4 mb-4">
                <h5 class="mb-3" style="font-size:1.02rem;"><i class="bi bi-clock-history me-1"></i>Logs</h5>
                <?php if ($logs): ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($logs as $log): ?>
                            <li class="list-group-item small">
                                <b><?php echo htmlspecialchars($log['user']); ?></b> <?php echo htmlspecialchars($log['action']); ?>
                                <?php if ($log['details']) echo ' - ' . htmlspecialchars($log['details']); ?>
                                <span class="text-muted float-end"><?php echo date('Y-m-d H:i', strtotime($log['created_at'])); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="text-muted small">No logs yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<!-- Add Action Item Modal -->
<div class="modal fade" id="addActionItemModal" tabindex="-1" aria-labelledby="addActionItemModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
                              <form method="post" action="meetings/view/add_action_item/">
        <div class="modal-header">
          <h5 class="modal-title" id="addActionItemModalLabel">Add Action Item</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="meeting_id" value="<?php echo $meeting_id; ?>">
          <div class="mb-3">
            <label class="form-label">Task</label>
            <input type="text" class="form-control" name="task" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Assignee Name</label>
            <input type="text" class="form-control" name="assignee_name" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Assignee Email</label>
            <input type="email" class="form-control" name="assignee_email" placeholder="email@example.com" required>
            <small class="text-muted">Email reminders will be sent 1 day before the due date</small>
          </div>
          <div class="mb-3">
            <label class="form-label">Due Date</label>
            <input type="date" class="form-control" name="due_date" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Status</label>
            <select class="form-select" name="status" required>
              <option value="Pending">Pending</option>
              <option value="Completed">Completed</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Add</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 