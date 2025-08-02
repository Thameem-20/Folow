<?php
require_once '../inc/db.php';
require_once '../inc/auth.php';
require_login();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Determine the admin_id based on user role
if ($role === 'admin') {
    $admin_id = $user_id;
} else {
    // For members, get their admin's ID
    $stmt = $conn->prepare('SELECT created_by FROM users WHERE id = ?');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $stmt->bind_result($admin_id);
    $stmt->fetch();
    $stmt->close();
}
$errors = [];
$success = '';

// Only allow admins to add members
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'admin') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    if (!$full_name || !$email || !$password) {
        $errors[] = 'All fields are required.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = 'Email already registered.';
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'member';
            $stmt = $conn->prepare('INSERT INTO users (full_name, email, password_hash, role, created_by) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssi', $full_name, $email, $password_hash, $role, $admin_id);
            if ($stmt->execute()) {
                $success = 'Member added successfully!';
            } else {
                $errors[] = 'Failed to add member.';
            }
        }
        $stmt->close();
    }
}
// Fetch all members created by this admin
$stmt = $conn->prepare('SELECT id, full_name, email FROM users WHERE role = "member" AND created_by = ?');
$stmt->bind_param('i', $admin_id);
$stmt->execute();
$stmt->bind_result($id, $full_name, $email);
$members = [];
while ($stmt->fetch()) {
    $members[] = ['id' => $id, 'full_name' => $full_name, 'email' => $email];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?php echo $role === 'admin' ? 'Manage Users' : 'View Members'; ?> - Folow</title>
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

        .card-title,
        .fw-bold {
            font-size: 1.1rem;
            font-weight: 700 !important;
            color: #00d4ff;
            background: linear-gradient(45deg, #00d4ff, #00ff88);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .section-title {
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 1.2rem;
            background: linear-gradient(45deg, #00d4ff, #00ff88);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .form-section {
            background: rgba(255, 255, 255, 0.07);
            border-radius: 1.2rem;
            box-shadow: 0 2px 24px rgba(0, 212, 255, 0.08);
            backdrop-filter: blur(8px);
            padding: 2rem 1.5rem 1.5rem 1.5rem;
            margin-bottom: 2.5rem;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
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

        .btn-outline-secondary {
            border-radius: 1.5rem;
            font-weight: 600;
            font-size: 1.01rem;
            letter-spacing: 0.5px;
            color: #b0b0b0;
            border-color: #b0b0b0;
            background: transparent;
            transition: all 0.2s;
        }

        .btn-outline-secondary:hover {
            background: #b0b0b0;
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

        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid #00ff88;
            color: #00ff88;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            backdrop-filter: blur(10px);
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
    </style>
</head>

<body>
    <div class="animated-bg"></div>
    <div class="sidebar d-none d-md-flex">
        <div class="logo"><i class="bi bi-kanban me-2"></i>Folow</div>
        <a href="../dashboard/" class="nav-link"><i class="bi bi-house-door me-1"></i> Dashboard</a>
        <a href="../meetings/" class="nav-link"><i class="bi bi-calendar-event me-1"></i> Meetings</a>
        <a href="../members/" class="nav-link active"><i class="bi bi-people me-1"></i> Members</a>
        <a href="../logout.php" class="nav-link"><i class="bi bi-box-arrow-right me-1"></i> Logout</a>
        <div class="sidebar-footer mt-auto pt-4">
            <span class="avatar"><?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?></span>
            <?php echo htmlspecialchars($_SESSION['full_name']); ?>
        </div>
    </div>
    <div class="main-content">
        <?php if ($role === 'admin'): ?>
            <div class="form-section fade-in">
                <div class="section-title mb-3"><i class="bi bi-person-plus me-2"></i>Add Member</div>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $e) echo $e . '<br>'; ?>
                    </div>
                <?php endif; ?>
                <form method="post">
                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" placeholder="Full Name" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" placeholder="Email" required>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-person-plus me-2"></i>Add Member</button>
                </form>
            </div>
        <?php endif; ?>
        <div class="card p-4 fade-in">
            <h5 class="mb-3"><i class="bi bi-people me-1"></i><?php echo $role === 'admin' ? 'Current Members' : 'Team Members'; ?></h5>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Avatar</th>
                            <th>Name</th>
                            <th>Email</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $m): ?>
                            <tr>
                                <td><span class="avatar"><?php echo strtoupper(substr($m['full_name'], 0, 1)); ?></span></td>
                                <td><?php echo htmlspecialchars($m['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($m['email']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <a href="../dashboard/" class="btn btn-outline-secondary mt-3"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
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