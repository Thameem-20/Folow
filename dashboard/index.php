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
    <title>Dashboard - Folow</title>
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
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(8px);
            color: #fff;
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
        .btn-outline-primary {
            border-radius: 1.5rem;
            font-weight: 600;
            font-size: 1.01rem;
            letter-spacing: 0.5px;
            box-shadow: 0 0 10px rgba(0, 212, 255, 0.12);
            transition: all 0.2s;
        }

        .btn-primary {
            background: linear-gradient(45deg, #00d4ff, #0099cc);
            border: none;
        }

        .btn-primary:hover {
            background: #00d4ff;
            color: #0a0a0a;
        }

        .btn-outline-primary {
            color: #00d4ff;
            border-color: #00d4ff;
            background: transparent;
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

        .table {
            font-size: 0.97rem;
            color: #fff;
        }

        .form-label,
        .form-control,
        .form-select {
            font-size: 0.97rem;
        }

        .form-control,
        .form-select {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(0, 212, 255, 0.18);
            color: #fff;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #00d4ff;
            box-shadow: 0 0 10px rgba(0, 212, 255, 0.18);
            background: rgba(255, 255, 255, 0.13);
            color: #fff;
        }

        .form-label {
            color: #b0b0b0;
        }

        .text-muted {
            color: #b0b0b0 !important;
        }

        .display-4 {
            color: #00d4ff;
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
    </style>
</head>

<body>
    <div class="animated-bg"></div>
    <div class="sidebar d-none d-md-flex">
        <div class="logo"><i class="bi bi-kanban me-2"></i>Folow</div>
        <a href="../dashboard/" class="nav-link active"><i class="bi bi-house-door me-1"></i> Dashboard</a>
        <a href="../meetings/" class="nav-link"><i class="bi bi-calendar-event me-1"></i> Meetings</a>
        <a href="../members/" class="nav-link"><i class="bi bi-people me-1"></i> Members</a>
        <a href="../logout.php" class="nav-link"><i class="bi bi-box-arrow-right me-1"></i> Logout</a>
        <div class="sidebar-footer mt-auto pt-4">
            <span class="avatar"><?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?></span>
            <?php echo htmlspecialchars($_SESSION['full_name']); ?>
        </div>
    </div>
    <div class="main-content">
        <h2 class="mb-4 fw-bold fade-in" style="font-size:1.3rem;">Dashboard</h2>
        <?php if ($role === 'admin'): ?>
            <div class="mb-4 d-flex gap-2 fade-in">
                <a href="../category/add_category/" class="btn btn-primary"><i class="bi bi-folder-plus me-1"></i> Add New Category</a>
                <a href="../members/" class="btn btn-outline-primary"><i class="bi bi-people me-1"></i> Manage Users</a>
            </div>
            <div class="row g-4">
                <?php
                $stmt = $conn->prepare('SELECT id, name FROM categories WHERE admin_id = ?');
                $stmt->bind_param('i', $user_id);
                $stmt->execute();
                $stmt->bind_result($cat_id, $cat_name);
                $has_categories = false;
                while ($stmt->fetch()): $has_categories = true; ?>
                    <div class="col-md-4 fade-in">
                        <div class="card h-100 p-3">
                            <div class="d-flex align-items-center mb-2">
                                <i class="bi bi-folder-fill text-info me-2" style="font-size:1.3rem;"></i>
                                <h5 class="card-title mb-0 flex-grow-1"><?php echo htmlspecialchars($cat_name); ?></h5>
                            </div>
                            <div class="d-flex justify-content-end gap-2">
                                <a href="../category/?id=<?php echo $cat_id; ?>" class="btn btn-outline-primary"><i class="bi bi-eye"></i> View Meetings</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile;
                $stmt->close(); ?>
                <?php if (!$has_categories): ?>
                    <div class="col-12 text-center text-muted py-5 fade-in">
                        <i class="bi bi-folder-x display-4 mb-3"></i><br>No categories found.
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <h5 class="mb-3 fade-in" style="font-size:1.08rem;">Categories</h5>
            <div class="row g-4">
                <?php
                // For members: show all categories created by their main user (admin)
                $sql = 'SELECT id, name FROM categories WHERE admin_id = (SELECT created_by FROM users WHERE id = ?)';
                $stmt = $conn->prepare($sql);
                $stmt->bind_param('i', $user_id);
                $stmt->execute();
                $stmt->bind_result($cat_id, $cat_name);
                $has_categories = false;
                while ($stmt->fetch()): $has_categories = true; ?>
                    <div class="col-md-4 fade-in">
                        <div class="card h-100 p-3">
                            <div class="d-flex align-items-center mb-2">
                                <i class="bi bi-folder-fill text-info me-2" style="font-size:1.3rem;"></i>
                                <h5 class="card-title mb-0 flex-grow-1"><?php echo htmlspecialchars($cat_name); ?></h5>
                            </div>
                            <div class="d-flex justify-content-end gap-2">
                                <a href="../category/?id=<?php echo $cat_id; ?>" class="btn btn-outline-primary"><i class="bi bi-eye"></i> View Meetings</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile;
                $stmt->close(); ?>
                <?php if (!$has_categories): ?>
                    <div class="col-12 text-center text-muted py-5 fade-in">
                        <i class="bi bi-folder-x display-4 mb-3"></i><br>No categories found.
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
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