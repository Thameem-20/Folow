<?php
require_once '../inc/db.php';
require_once '../inc/auth.php';
require_login();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Meetings - Folow</title>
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

        .table-responsive {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 1.2rem;
            box-shadow: 0 2px 24px rgba(0, 212, 255, 0.08);
            backdrop-filter: blur(8px);
            padding: 1.5rem 1rem;
        }

        .table {
            width: 100%;
            background: rgba(10, 20, 40, 0.85) !important;
            color: #fff;
            border-radius: 1.2rem;
            margin-bottom: 0;
            overflow: hidden;
        }

        .table th,
        .table td,
        .table thead,
        .table tbody,
        .table tr {
            background: transparent !important;
        }

        .table th,
        .table td {
            background: transparent !important;
            color: #fff;
            border: none;
            vertical-align: middle;
        }

        .table thead th {
            color: #00d4ff;
            font-weight: 700;
            font-size: 1.05rem;
            background: rgba(0, 212, 255, 0.1);
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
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

        .btn-outline-primary {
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

        .btn-outline-primary:hover {
            background: #00d4ff;
            color: #0a0a0a;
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

        .fw-bold {
            font-weight: 800 !important;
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

        .text-muted {
            color: #b0b0b0 !important;
        }
    </style>
</head>

<body>
    <div class="animated-bg"></div>
    <div class="sidebar d-none d-md-flex">
        <div class="logo"><i class="bi bi-kanban me-2"></i>Folow</div>
        <a href="../dashboard/" class="nav-link"><i class="bi bi-house-door me-1"></i> Dashboard</a>
        <a href="../meetings/" class="nav-link active"><i class="bi bi-calendar-event me-1"></i> Meetings</a>
        <a href="../members/" class="nav-link"><i class="bi bi-people me-1"></i> Members</a>
        <a href="../logout.php" class="nav-link"><i class="bi bi-box-arrow-right me-1"></i> Logout</a>
        <div class="sidebar-footer mt-auto pt-4">
            <span class="avatar"><?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?></span>
            <?php echo htmlspecialchars($_SESSION['full_name']); ?>
        </div>
    </div>
    <div class="main-content">
        <h2 class="mb-4 fw-bold fade-in" style="font-size:1.3rem;">All Meetings</h2>
        <?php if ($role === 'admin'): ?>
            <div class="mb-3 text-end">
                <a href="./add/" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i> Add Meeting</a>
            </div>
        <?php endif; ?>
        <div class="table-responsive fade-in">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Meeting No</th>
                        <th>Title</th>
                        <th>Created By</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <?php if ($role === 'admin'): ?><th>Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT DISTINCT m.id, m.meeting_no, m.title, m.due_date, m.followup_status, 
                        COALESCE(creator.full_name, admin.full_name) as creator_name
                        FROM meetings m
                        JOIN categories c ON m.category_id = c.id
                        JOIN users admin ON c.admin_id = admin.id
                        LEFT JOIN users creator ON m.created_by = creator.id
                        LEFT JOIN participants p ON m.id = p.meeting_id
                        WHERE c.admin_id = '" . $conn->real_escape_string($user_id) . "' OR p.user_id = '" . $conn->real_escape_string($user_id) . "'
                        ORDER BY m.id DESC";
                    $result = $conn->query($sql);
                    if ($result && $result->num_rows > 0):
                        while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['meeting_no']); ?></td>
                                <td><?php echo htmlspecialchars($row['title']); ?></td>
                                <td><?php echo htmlspecialchars($row['creator_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['due_date']); ?></td>
                                <td><span class="badge badge-status <?php echo htmlspecialchars($row['followup_status']); ?>"><?php echo htmlspecialchars($row['followup_status']); ?></span></td>
                                <?php if ($role === 'admin'): ?>
                                    <td><a href="./view/?id=<?php echo $row['id']; ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-eye"></i> View</a></td>
                                <?php endif; ?>
                            </tr>
                        <?php endwhile;
                    else: ?>
                        <tr>
                            <td colspan="<?php echo $role === 'admin' ? '6' : '5'; ?>" class="text-center text-muted">No meetings found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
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