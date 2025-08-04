<?php
require_once '../../../inc/db.php';
require_once '../../../inc/auth.php';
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
            header('Location: ../?id=' . $meeting_id);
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

        .navbar {
            background: rgba(24, 24, 24, 0.85);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            padding: 1rem 0;
        }

        .navbar-brand {
            color: #00d4ff !important;
            font-weight: 700;
            font-size: 1.5rem;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .navbar-brand:hover {
            color: #00ff88 !important;
            text-shadow: 0 0 20px rgba(0, 255, 136, 0.5);
        }

        .navbar-brand i {
            background: linear-gradient(45deg, #00d4ff, #00ff88);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .navbar .avatar {
            background: #222;
            color: #00d4ff;
            font-weight: 700;
            font-size: 1.1rem;
            border: 1.5px solid #00d4ff;
        }

        .navbar-text {
            color: #b0b0b0 !important;
        }

        .btn-outline-light {
            color: #00d4ff;
            border-color: #00d4ff;
            background: transparent;
            border-radius: 1.5rem;
            font-weight: 600;
            font-size: 1.01rem;
            letter-spacing: 0.5px;
            box-shadow: 0 0 10px rgba(0, 212, 255, 0.12);
            transition: all 0.2s;
        }

        .btn-outline-light:hover {
            background: #00d4ff;
            color: #0a0a0a;
        }

        .main-content {
            padding: 2.5rem 2rem 2rem 2rem;
        }

        .edit-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 1.2rem;
            padding: 2.5rem;
            backdrop-filter: blur(10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
            max-width: 600px;
            margin: 0 auto;
        }

        .edit-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, #00d4ff, #00ff88);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .edit-card:hover::before {
            transform: scaleX(1);
        }

        .edit-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .edit-header h3 {
            background: linear-gradient(45deg, #00d4ff, #00ff88);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 800;
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .edit-header i {
            font-size: 2rem;
            background: linear-gradient(45deg, #00d4ff, #00ff88);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
            display: block;
        }

        .form-floating {
            margin-bottom: 1.5rem;
        }

        .form-control,
        .form-select {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 10px;
            color: #ffffff;
            padding: 1rem 1rem;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus,
        .form-select:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: #00d4ff;
            box-shadow: 0 0 20px rgba(0, 212, 255, 0.3);
            color: #ffffff;
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .form-floating label,
        .form-label {
            color: #b0b0b0;
            font-weight: 500;
        }

        .form-floating>.form-control:focus~label,
        .form-floating>.form-control:not(:placeholder-shown)~label {
            color: #00d4ff;
            transform: scale(0.85) translateY(-0.5rem) translateX(0.15rem);
        }

        .form-select option {
            background: #1a1a2e;
            color: #ffffff;
        }

        .btn-primary {
            background: linear-gradient(45deg, #00d4ff, #0099cc);
            border: none;
            color: #fff !important;
            padding: 1rem 2rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-radius: 50px;
            width: 100%;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            box-shadow: 0 0 20px rgba(0, 212, 255, 0.3);
            position: relative;
            overflow: hidden;
            text-shadow: 0 1px 8px rgba(0, 0, 0, 0.25);
        }

        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .btn-primary:hover::before {
            left: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0, 212, 255, 0.5);
        }

        .btn-outline-secondary {
            background: transparent;
            border: 2px solid #6c757d;
            color: #6c757d;
            padding: 1rem 2rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-radius: 50px;
            width: 100%;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            margin-top: 1rem;
        }

        .btn-outline-secondary:hover {
            background: #6c757d;
            color: #fff;
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(108, 117, 125, 0.3);
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.2);
            border: 1px solid rgba(220, 53, 69, 0.5);
            color: #ff6b6b;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            backdrop-filter: blur(10px);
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

        @media (max-width: 768px) {
            .edit-card {
                margin: 1rem;
                padding: 2rem;
            }

            .edit-header h3 {
                font-size: 1.3rem;
            }
        }
    </style>
</head>

<body>
    <div class="animated-bg"></div>

    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="../../../dashboard/">
                <i class="bi bi-calendar2-check me-2"></i> Folow
            </a>
            <div class="d-flex align-items-center">
                <span class="avatar me-2"><?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?></span>
                <span class="navbar-text me-3 d-none d-md-inline">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                <a href="../../../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="main-content">
        <div class="edit-card fade-in">
            <div class="edit-header">
                <i class="bi bi-pencil-square"></i>
                <h3>Edit Action Item</h3>
                <p style="color: #b0b0b0; margin: 0;">Update the action item details</p>
            </div>

            <?php if ($errors): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $e) echo $e . '<br>'; ?>
                </div>
            <?php endif; ?>

            <form method="post">
                <div class="form-floating">
                    <input type="text" class="form-control" id="task" name="task" placeholder="Task" value="<?php echo htmlspecialchars($task); ?>" required>
                    <label for="task">Task</label>
                </div>
                <div class="form-floating">
                    <input type="text" class="form-control" id="assignee_name" name="assignee_name" placeholder="Assignee Name" value="<?php echo htmlspecialchars($assignee_name); ?>" required>
                    <label for="assignee_name">Assignee Name</label>
                </div>
                <div class="form-floating">
                    <input type="email" class="form-control" id="assignee_email" name="assignee_email" placeholder="Assignee Email" value="<?php echo htmlspecialchars($assignee_email); ?>" required>
                    <label for="assignee_email">Assignee Email</label>
                </div>
                <div class="form-floating">
                    <input type="date" class="form-control" id="due_date" name="due_date" value="<?php echo htmlspecialchars($due_date); ?>" required>
                    <label for="due_date">Due Date</label>
                </div>
                <div class="form-floating">
                    <select class="form-select" id="status" name="status" required>
                        <option value="Pending" <?php if ($status === 'Pending') echo 'selected'; ?>>Pending</option>
                        <option value="Completed" <?php if ($status === 'Completed') echo 'selected'; ?>>Completed</option>
                    </select>
                    <label for="status">Status</label>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-2"></i>Save Changes
                </button>
                <a href="../?id=<?php echo $meeting_id; ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-2"></i>Cancel
                </a>
            </form>
        </div>
    </div>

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