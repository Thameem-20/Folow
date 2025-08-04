<?php
require_once '../../inc/db.php';
require_once '../../inc/auth.php';
require_login();


$category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
// Fetch category type and admin_id
$stmt = $conn->prepare('SELECT type, admin_id FROM categories WHERE id = ?');
$stmt->bind_param('i', $category_id);
$stmt->execute();
$stmt->bind_result($category_type, $admin_id);
$stmt->fetch();
$stmt->close();
$locations = ['DXB', 'BLR', 'JED', 'DMM', 'RUH', 'BAH', 'KWT', 'OMN', 'QAT', 'USA', 'LHR', 'SZN', 'IND', 'ILO'];
// Fetch main admin info
$stmt = $conn->prepare('SELECT id, full_name, email FROM users WHERE id = ?');
$stmt->bind_param('i', $admin_id);
$stmt->execute();
$stmt->bind_result($main_admin_id, $main_admin_name, $main_admin_email);
$stmt->fetch();
$stmt->close();

// Fetch members created by the category's admin
$stmt = $conn->prepare('SELECT id, full_name, email FROM users WHERE role = "member" AND created_by = ?');
$stmt->bind_param('i', $admin_id);
$stmt->execute();
$stmt->bind_result($member_id, $member_name, $member_email);
$members = [];
while ($stmt->fetch()) {
    $members[] = ['id' => $member_id, 'name' => $member_name, 'email' => $member_email];
}
$stmt->close();
// Fetch main admin id for this category
$stmt = $conn->prepare('SELECT admin_id FROM categories WHERE id = ?');
$stmt->bind_param('i', $category_id);
$stmt->execute();
$stmt->bind_result($main_admin_id);
$stmt->fetch();
$stmt->close();
// Fetch all categories for multi-select (exclude main category)
$all_categories = [];
$stmt = $conn->prepare('SELECT id, name FROM categories WHERE admin_id = ? AND id != ?');
$stmt->bind_param('ii', $main_admin_id, $category_id);
$stmt->execute();
$stmt->bind_result($cat_id, $cat_name);
while ($stmt->fetch()) {
    $all_categories[] = ['id' => $cat_id, 'name' => $cat_name];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Meeting - Folow</title>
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

        .form-label {
            color: #00d4ff;
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 0.5rem;
        }

        .form-control,
        .form-select {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 0.8rem;
            color: #fff;
            font-size: 0.97rem;
            padding: 0.75rem 1rem;
            transition: all 0.2s;
        }

        .form-control:focus,
        .form-select:focus {
            background: rgba(255, 255, 255, 0.12);
            border-color: #00d4ff;
            box-shadow: 0 0 0 0.2rem rgba(0, 212, 255, 0.25);
            color: #fff;
        }

        .form-control::placeholder {
            color: #b0b0b0;
        }

        .form-select option {
            background: #1a1a2e;
            color: #fff;
        }

        .btn-primary,
        .btn-outline-primary,
        .btn-outline-secondary,
        .btn-danger {
            border-radius: 1.5rem;
            font-weight: 600;
            font-size: 1.01rem;
            letter-spacing: 0.5px;
            box-shadow: 0 0 10px rgba(0, 212, 255, 0.12);
            transition: all 0.2s;
            padding: 0.75rem 1.5rem;
        }

        .btn-primary {
            background: linear-gradient(45deg, #00d4ff, #0099cc);
            border: none;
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

        .btn-danger {
            background: linear-gradient(45deg, #e11d48, #dc2626);
            border: none;
            color: #fff;
            padding: 0.5rem 0.75rem;
            font-size: 0.9rem;
        }

        .btn-danger:hover {
            background: #e11d48;
            color: #fff;
            transform: translateY(-2px);
        }

        .text-muted {
            color: #b0b0b0 !important;
            font-size: 0.85rem;
        }

        .alert-info {
            background: rgba(0, 212, 255, 0.1) !important;
            border: 1px solid rgba(0, 212, 255, 0.3) !important;
            color: #00d4ff !important;
            border-radius: 0.8rem !important;
            padding: 0.75rem !important;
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
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="card p-4 fade-in">
                    <h3 class="fw-bold mb-4" style="font-size:1.15rem;"><i class="bi bi-calendar-plus me-2"></i>Add New Meeting</h3>
                    <form method="post" action="./save_meeting.php">
                        <input type="hidden" name="category_id" value="<?php echo $category_id; ?>">
                        <div class="mb-3">
                            <label class="form-label">Meeting Title</label>
                            <input type="text" class="form-control" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <select class="form-select" name="location" required>
                                <option value="">Select Location</option>
                                <?php foreach ($locations as $loc): ?>
                                    <option value="<?php echo $loc; ?>"><?php echo $loc; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Also include in categories</label>
                            <select class="form-select" name="extra_categories[]" multiple>
                                <?php foreach ($all_categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Hold Ctrl (Cmd on Mac) to select multiple</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Due Date</label>
                            <input type="date" class="form-control" name="due_date" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Members</label>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i>
                                <strong><?php echo htmlspecialchars($main_admin_name); ?></strong> (Main Admin) and the meeting creator will be automatically added to all meetings.
                            </div>
                            <select class="form-select" name="participants[]" multiple>
                                <?php foreach ($members as $m): ?>
                                    <option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['name']) . ' (' . htmlspecialchars($m['email']) . ')'; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Hold Ctrl (Cmd on Mac) to select multiple. Main admin and meeting creator are automatically included.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Action Items</label>
                            <div id="action-items"></div>
                            <button type="button" class="btn btn-outline-primary mt-2" onclick="addActionItemRow()"><i class="bi bi-plus-circle me-1"></i> Add Action Item</button>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-save me-1"></i>Save Meeting</button>
                        <a href="../../category/?id=<?php echo $category_id; ?>" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script>
        function addActionItemRow() {
            const container = document.getElementById('action-items');
            const row = document.createElement('div');
            row.className = 'row g-2 mb-2';
            row.innerHTML = `
                <div class="col-md-4">
                    <input type="text" class="form-control" name="action_task[]" placeholder="Action Item" required>
                </div>
                <div class="col-md-3">
                    <input type="text" class="form-control" name="action_assignee[]" placeholder="Assignee Name" required>
                </div>
                <div class="col-md-3">
                    <input type="email" class="form-control" name="action_assignee_email[]" placeholder="Assignee Email" required>
                </div>
                <div class="col-md-2">
                    <input type="date" class="form-control" name="action_due_date[]" required>
                </div>
                <div class="col-md-12 mt-2">
                    <button type="button" class="btn btn-danger btn-sm" onclick="this.parentNode.parentNode.remove()"><i class="bi bi-x"></i> Remove</button>
                </div>
            `;
            container.appendChild(row);
        }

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