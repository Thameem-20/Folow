<?php
// Enable error reporting for development
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once '../../inc/db.php';
require_once '../../inc/auth.php';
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
    header('Location: ./?id=' . $meeting_id);
    exit();
}
// Fetch action items (assignee_name as free text)
$stmt = $conn->prepare('SELECT id, task, assignee_name, status FROM action_items WHERE meeting_id = ?');
$stmt->bind_param('i', $meeting_id);
$stmt->execute();
$stmt->bind_result($ai_id, $ai_task, $ai_assignee_name, $ai_status);
$action_items = [];
while ($stmt->fetch()) {
    $action_items[] = ['id' => $ai_id, 'task' => $ai_task, 'assignee_name' => $ai_assignee_name, 'status' => $ai_status];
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
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #0a0a0a;
            color: #fff;
            min-height: 100vh;
            overflow-x: hidden;
        }

        .animated-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: linear-gradient(45deg, #0a0a0a, #1a1a2e, #16213e, #0f3460);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            z-index: -2;
        }

        @keyframes gradientShift {
            0% {
                background-position: 0% 50%;
            }

            50% {
                background-position: 100% 50%;
            }

            100% {
                background-position: 0% 50%;
            }
        }

        .sidebar {
            background: rgba(24, 24, 24, 0.85);
            color: #fff;
            min-height: 100vh;
            width: 240px;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 100;
            display: flex;
            flex-direction: column;
            padding: 2rem 1rem 1rem 1rem;
            border-right: 1px solid rgba(0, 212, 255, 0.15);
            backdrop-filter: blur(10px);
            box-shadow: 2px 0 24px 0 rgba(0, 212, 255, 0.04);
        }

        .sidebar .logo {
            font-size: 1.5rem;
            font-weight: 800;
            margin-bottom: 2rem;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            background: linear-gradient(45deg, #00d4ff, #00ff88);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .sidebar .nav-link {
            color: #fff;
            font-weight: 500;
            margin-bottom: 1.2rem;
            font-size: 1.08rem;
            opacity: 0.85;
            border-radius: 0.5rem;
            padding: 0.5rem 1rem;
            transition: background 0.2s, opacity 0.2s, color 0.2s;
            position: relative;
        }

        .sidebar .nav-link.active,
        .sidebar .nav-link:hover {
            opacity: 1;
            background: rgba(0, 212, 255, 0.08);
            color: #00d4ff;
            text-decoration: none;
        }

        .sidebar .nav-link i {
            background: linear-gradient(45deg, #00d4ff, #00ff88);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .sidebar .avatar {
            background: #222;
            color: #fff;
            font-size: 1rem;
            margin-right: 0.5rem;
        }

        .sidebar .sidebar-footer {
            margin-top: auto;
            font-size: 0.95rem;
            color: #bbb;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .main-content {
            margin-left: 260px;
            padding: 2.5rem 2rem 2rem 2rem;
        }

        @media (max-width: 900px) {
            .sidebar {
                display: none;
            }

            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
        }

        .card {
            border: none;
            border-radius: 1.2rem;
            box-shadow: 0 2px 24px rgba(0, 212, 255, 0.08);
            background: rgba(24, 32, 48, 0.75);
            backdrop-filter: blur(12px);
            color: #fff;
        }

        /* Force all meeting details and action items text to white */
        .card,
        .card * {
            color: #fff !important;
        }

        .table,
        .table th,
        .table td,
        .table thead,
        .table tbody,
        .table tr {
            color: #fff !important;
        }

        .text-muted,
        .small {
            color: #e0e0e0 !important;
        }

        .card-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #00d4ff;
            background: linear-gradient(45deg, #00d4ff, #00ff88);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .badge-status {
            border-radius: 1rem;
            padding: 0.3em 0.9em;
            font-size: 0.92em;
            font-weight: 500;
        }

        .badge-status.Upcoming {
            background: #222;
            color: #fff;
        }

        .badge-status.Overdue {
            background: #e11d48;
            color: #fff;
        }

        .badge-status.Completed {
            background: #16a34a;
            color: #fff;
        }

        .btn-primary,
        .btn-outline-primary,
        .btn-outline-secondary,
        .btn-outline-danger,
        .btn-outline-success {
            border-radius: 1.5rem;
            font-weight: 600;
            font-size: 1.01rem;
            letter-spacing: 0.5px;
            box-shadow: 0 0 10px rgba(0, 212, 255, 0.12);
            transition: all 0.2s;
            padding: 0.5rem 1.2rem;
        }

        .btn-primary {
            background: linear-gradient(45deg, #00d4ff, #0099cc);
            border: none;
            color: #fff !important;
            text-shadow: 0 1px 8px rgba(0, 0, 0, 0.25);
        }

        .btn-primary:hover {
            background: #00d4ff;
            color: #0a0a0a;
            transform: translateY(-2px);
        }

        .btn-outline-primary {
            color: #00d4ff;
            border-color: #00d4ff;
            background: transparent;
        }

        .btn-outline-primary:hover {
            background: #00d4ff;
            color: #0a0a0a;
            transform: translateY(-2px);
        }

        .btn-outline-secondary {
            color: #b0b0b0;
            border-color: #b0b0b0;
            background: transparent;
        }

        .btn-outline-secondary:hover {
            background: #b0b0b0;
            color: #0a0a0a;
            transform: translateY(-2px);
        }

        .btn-outline-danger {
            color: #e11d48;
            border-color: #e11d48;
            background: transparent;
        }

        .btn-outline-danger:hover {
            background: #e11d48;
            color: #fff;
            transform: translateY(-2px);
        }

        .btn-outline-success {
            color: #16a34a;
            border-color: #16a34a;
            background: transparent;
        }

        .btn-outline-success:hover {
            background: #16a34a;
            color: #fff;
            transform: translateY(-2px);
        }

        .avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2rem;
            height: 2rem;
            border-radius: 50%;
            background: #181818;
            color: #00d4ff;
            font-weight: 700;
            font-size: 1.1rem;
            margin-right: 0.5rem;
            border: 1.5px solid #00d4ff;
        }

        .table {
            font-size: 0.97rem;
            color: #fff;
            background: rgba(10, 20, 40, 0.85) !important;
            border-radius: 1.2rem;
            margin-bottom: 0;
            overflow: hidden;
        }

        .table th,
        .table td {
            border: none;
            vertical-align: middle;
            background: transparent !important;
        }

        .table thead th {
            color: #00d4ff;
            font-weight: 700;
            font-size: 1.05rem;
            background: rgba(0, 212, 255, 0.1);
            border-bottom: 1.5px solid rgba(0, 212, 255, 0.2);
        }

        .form-label,
        .form-control,
        .form-select {
            font-size: 0.97rem;
        }

        .meeting-section-title {
            font-size: 1.08rem;
            font-weight: 600;
            color: #00d4ff;
            background: linear-gradient(45deg, #00d4ff, #00ff88);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
        }

        .fade-in {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.6s ease;
        }

        .fade-in.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Modal Styling */
        .modal-content {
            background: rgba(24, 24, 24, 0.95);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 1.2rem;
            backdrop-filter: blur(15px);
            color: #fff;
        }

        .modal-header {
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            background: linear-gradient(45deg, #00d4ff, #00ff88);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .modal-title {
            font-weight: 700;
            font-size: 1.1rem;
        }

        .btn-close {
            filter: invert(1);
        }

        .modal-body {
            padding: 1.5rem;
        }

        .modal-footer {
            border-top: 1px solid rgba(0, 212, 255, 0.2);
            padding: 1rem 1.5rem;
        }

        /* Modal Form Controls */
        .modal .form-label {
            color: #00d4ff;
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 0.5rem;
        }

        .modal .form-control,
        .modal .form-select {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 0.8rem;
            color: #fff;
            font-size: 0.97rem;
            padding: 0.75rem 1rem;
            transition: all 0.2s;
        }

        .modal .form-control:focus,
        .modal .form-select:focus {
            background: rgba(255, 255, 255, 0.12);
            border-color: #00d4ff;
            box-shadow: 0 0 0 0.2rem rgba(0, 212, 255, 0.25);
            color: #fff;
        }

        .modal .form-control::placeholder {
            color: #b0b0b0;
        }

        .modal .form-select option {
            background: #1a1a2e;
            color: #fff;
        }

        /* Logs Section */
        .logs-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .logs-list li {
            background: rgba(10, 20, 40, 0.7);
            border-radius: 0.7rem;
            margin-bottom: 0.7rem;
            padding: 0.8rem 1.2rem;
            color: #b0eaff;
            font-size: 0.98rem;
            box-shadow: 0 2px 8px rgba(0, 212, 255, 0.04);
            border-left: 3px solid #00d4ff;
            position: relative;
        }

        .logs-list li:last-child {
            margin-bottom: 0;
        }

        .logs-list .float-end {
            color: #b0b0b0;
            font-size: 0.93rem;
        }
    </style>
</head>

<body>
    <div class="animated-bg"></div>
    <div class="sidebar d-none d-md-flex">
        <div class="logo"><i class="bi bi-kanban me-2"></i>Folow</div>
        <a href="../../dashboard/" class="nav-link"><i class="bi bi-house-door me-1"></i> Dashboard</a>
        <a href="../../meetings/" class="nav-link active"><i class="bi bi-calendar-event me-1"></i> Meetings</a>
        <a href="../../members/" class="nav-link"><i class="bi bi-people me-1"></i> Members</a>
        <a href="../../logout.php" class="nav-link"><i class="bi bi-box-arrow-right me-1"></i> Logout</a>
        <div class="sidebar-footer mt-auto pt-4">
            <span class="avatar"><?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?></span>
            <?php echo htmlspecialchars($_SESSION['full_name']); ?>
        </div>
    </div>
    <div class="main-content">
        <div class="row g-4">
            <div class="col-lg-5 meeting-details-col fade-in">
                <div class="card p-4 mb-4">
                    <div class="d-flex align-items-center mb-3">
                        <i class="bi bi-calendar-event text-info me-2" style="font-size:1.3rem;"></i>
                        <h3 class="fw-bold mb-0 flex-grow-1" style="font-size:1.15rem;">Meeting: <?php echo htmlspecialchars($title); ?></h3>
                        <span class="badge badge-status <?php echo htmlspecialchars($status); ?> ms-2"><?php echo htmlspecialchars($status); ?></span>
                        <a href="../../meetings/edit/?id=<?php echo $meeting_id; ?>" class="btn btn-outline-secondary btn-sm ms-2" title="Edit Meeting"><i class="bi bi-pencil"></i></a>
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
                                <li class="mb-1"><span class="avatar"><?php echo strtoupper(substr($m['name'], 0, 1)); ?></span> <?php echo htmlspecialchars($m['name']); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <a href="../../category/?id=<?php echo $category_id; ?>" class="btn btn-outline-secondary mt-3"><i class="bi bi-arrow-left"></i> Back to Meetings</a>
                </div>
            </div>
            <div class="col-lg-7 action-items-col fade-in">
                <div class="card p-4 mb-4">
                    <div class="meeting-section-title d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-list-check me-1"></i>Action Items</span>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addActionItemModal"><i class="bi bi-plus-circle me-1"></i>Add Action Item</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Task</th>
                                    <th>Assignee</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($action_items as $ai): ?>
                                    <?php
                                    $assignee = $ai['assignee_name'] ?? '';
                                    $assignee_display = $assignee ? htmlspecialchars($assignee) : '<span class="text-muted">Unassigned</span>';
                                    $avatar = $assignee ? strtoupper(substr($assignee, 0, 1)) : '?';
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($ai['task']); ?></td>
                                        <td><span class="avatar"><?php echo $avatar; ?></span> <?php echo $assignee_display; ?></td>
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
                                            <a href="./edit_action_item/?id=<?php echo $ai['id']; ?>&meeting_id=<?php echo $meeting_id; ?>" class="btn btn-outline-secondary btn-sm" title="Edit"><i class="bi bi-pencil"></i></a>
                                            <form method="post" action="./delete_action_item/" style="display:inline;">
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
            <div class="col-lg-12 fade-in">
                <div class="card p-4 mb-4">
                    <h5 class="mb-3" style="font-size:1.02rem;"><i class="bi bi-clock-history me-1"></i>Logs</h5>
                    <?php if ($logs): ?>
                        <ul class="logs-list">
                            <?php foreach ($logs as $log): ?>
                                <li>
                                    <b style="color:#00d4ff;"><?php echo htmlspecialchars($log['user']); ?></b> <?php echo htmlspecialchars($log['action']); ?>
                                    <?php if ($log['details']) echo ' - <span style=\'color:#fff;\'>' . htmlspecialchars($log['details']) . '</span>'; ?>
                                    <span class="float-end"><?php echo date('Y-m-d H:i', strtotime($log['created_at'])); ?></span>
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
                <form method="post" action="./add_action_item/">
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
    <script>
        // Scroll animations
        function handleScrollAnimations() {
            const elements = document.querySelectorAll('.fade-in');
            elements.forEach(element => {
                const elementTop = element.getBoundingClientRect().top;
                const elementVisible = 150;
                if (elementTop < window.innerHeight - elementVisible) {
                    element.classList.add('visible');
                }
            });
        }
        document.addEventListener('DOMContentLoaded', function() {
            handleScrollAnimations();
            window.addEventListener('scroll', handleScrollAnimations);
        });
    </script>
</body>

</html>