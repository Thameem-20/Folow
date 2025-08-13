<?php
require_once '../../inc/db.php';
require_once '../../inc/auth.php';
require_login();

$meeting_id = isset($_GET['meeting_id']) ? intval($_GET['meeting_id']) : 0;

if (!$meeting_id) {
    header('Location: ../../dashboard/');
    exit();
}

// Fetch meeting details
$stmt = $conn->prepare('SELECT m.*, c.name as category_name FROM meetings m JOIN categories c ON m.category_id = c.id WHERE m.id = ?');
$stmt->bind_param('i', $meeting_id);
$stmt->execute();
$result = $stmt->get_result();
$meeting = $result->fetch_assoc();
$stmt->close();

if (!$meeting) {
    header('Location: ../../dashboard/');
    exit();
}

// Check if user has access to this meeting
$stmt = $conn->prepare('SELECT 1 FROM participants p WHERE p.meeting_id = ? AND p.user_id = ?');
$stmt->bind_param('ii', $meeting_id, $_SESSION['user_id']);
$stmt->execute();
$has_access = $stmt->get_result()->num_rows > 0;
$stmt->close();

if (!$has_access) {
    header('Location: ../../dashboard/');
    exit();
}

// Fetch existing document if any
$stmt = $conn->prepare('SELECT * FROM documents WHERE meeting_id = ? ORDER BY upload_date DESC LIMIT 1');
$stmt->bind_param('i', $meeting_id);
$stmt->execute();
$existing_document = $stmt->get_result()->fetch_assoc();
$stmt->close();

// No need to fetch participants in simplified system
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Folow - Document Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0a0a0a, #1a1a1a);
            color: #fff;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .navbar {
            background: rgba(0, 0, 0, 0.8) !important;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
        }

        .navbar-brand {
            color: #00d4ff !important;
            font-weight: 700;
            font-size: 1.5rem;
        }

        .main-content {
            padding: 2rem 0;
        }

        .card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 1rem;
            backdrop-filter: blur(10px);
        }

        .card-header {
            background: rgba(0, 212, 255, 0.1);
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 1rem 1rem 0 0 !important;
        }

        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(0, 212, 255, 0.3);
            color: #fff;
            border-radius: 0.5rem;
        }

        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: #00d4ff;
            color: #fff;
            box-shadow: 0 0 0 0.2rem rgba(0, 212, 255, 0.25);
        }

        .form-control::placeholder {
            color: #b0b0b0;
        }

        .btn-primary {
            background: linear-gradient(45deg, #00d4ff, #0099cc);
            border: none;
            border-radius: 0.5rem;
            font-weight: 600;
        }

        .btn-primary:hover {
            background: #00d4ff;
            transform: translateY(-2px);
        }

        .btn-outline-secondary {
            color: #b0b0b0;
            border-color: #b0b0b0;
            border-radius: 0.5rem;
        }

        .btn-outline-secondary:hover {
            background: #b0b0b0;
            color: #0a0a0a;
        }



        .signing-link {
            background: rgba(0, 212, 255, 0.1);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 0.5rem;
            padding: 1rem;
            word-break: break-all;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .status-pending { background: #fbbf24; color: #000; }
        .status-signed { background: #10b981; color: #fff; }
        .status-completed { background: #3b82f6; color: #fff; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../../dashboard/">Folow</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../../dashboard/">Dashboard</a>
                <a class="nav-link" href="../../logout/">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container main-content">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">
                            <i class="bi bi-file-earmark-text me-2"></i>
                            Document Management - <?php echo htmlspecialchars($meeting['title']); ?>
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_GET['error'])): ?>
                            <div class="alert alert-danger">
                                <?php
                                $error = $_GET['error'];
                                $details = isset($_GET['details']) ? $_GET['details'] : '';
                                
                                switch ($error) {
                                    case 'upload_failed':
                                        echo 'Upload failed. ' . htmlspecialchars($details);
                                        break;
                                    case 'no_file':
                                        echo 'No file was selected for upload.';
                                        break;
                                    case 'invalid_type':
                                        echo 'Only PDF files are allowed.';
                                        break;
                                    case 'file_too_large':
                                        echo 'File size exceeds the 10MB limit.';
                                        break;
                                    case 'directory_creation_failed':
                                        echo 'Failed to create upload directory.';
                                        break;
                                    case 'directory_not_writable':
                                        echo 'Upload directory is not writable.';
                                        break;
                                    case 'move_failed':
                                        echo 'Failed to save uploaded file. ' . htmlspecialchars($details);
                                        break;
                                    case 'db_prepare_failed':
                                        echo 'Database error: Failed to prepare statement.';
                                        break;
                                    case 'db_insert_failed':
                                        echo 'Database error: Failed to save document record.';
                                        break;
                                    case 'no_fields':
                                        echo 'No signature fields were provided.';
                                        break;
                                    case 'invalid_fields':
                                        echo 'Invalid signature fields data.';
                                        break;
                                    case 'save_failed':
                                        echo 'Failed to save signature fields. ' . htmlspecialchars($details);
                                        break;
                                    default:
                                        echo 'An error occurred: ' . htmlspecialchars($error);
                                }
                                ?>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_GET['success'])): ?>
                            <div class="alert alert-success">
                                <?php
                                $success = $_GET['success'];
                                switch ($success) {
                                    case 'uploaded':
                                        echo 'Document uploaded successfully! You can now share the signing link with participants.';
                                        break;
                                    default:
                                        echo 'Operation completed successfully.';
                                }
                                ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($existing_document): ?>
                            <!-- Existing Document Section -->
                            <div class="row mb-4">
                                <div class="col-md-8">
                                    <h5>Current Document</h5>
                                    <div class="participant-item">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?php echo htmlspecialchars($existing_document['title']); ?></strong>
                                                <br>
                                                <small class="text-muted">
                                                    Uploaded: <?php echo date('M j, Y g:i A', strtotime($existing_document['upload_date'])); ?>
                                                </small>
                                            </div>
                                            <span class="status-badge status-<?php echo $existing_document['status']; ?>">
                                                <?php echo ucfirst($existing_document['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <?php if ($existing_document['status'] === 'completed'): ?>
                                        <a href="download_final.php?doc_id=<?php echo $existing_document['id']; ?>" class="btn btn-success w-100 mb-2">
                                            <i class="bi bi-download me-1"></i>Download Final Signed PDF
                                        </a>
                                    <?php else: ?>
                                        <a href="download.php?doc_id=<?php echo $existing_document['id']; ?>" class="btn btn-primary w-100 mb-2">
                                            <i class="bi bi-download me-1"></i>Download Original
                                        </a>
                                    <?php endif; ?>

                                    <a href="assign_signature_fields.php?doc_id=<?php echo $existing_document['id']; ?>" class="btn btn-outline-secondary w-100 mb-2">
                                        <i class="bi bi-pencil-square me-1"></i>Edit Signature Fields
                                    </a>
                                </div>
                            </div>

                            <!-- Signing Link Section -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <h5>Signing Link</h5>
                                    <div class="signing-link">
                                        <strong>Public Signing Link:</strong><br>
                                        <a href="../../sign/sign_document.php?token=<?php echo $existing_document['signing_link']; ?>" target="_blank">
                                            <?php echo $_SERVER['HTTP_HOST'] . '/sign/sign_document.php?token=' . $existing_document['signing_link']; ?>
                                        </a>
                                        <button class="btn btn-sm btn-outline-secondary ms-2" onclick="copyToClipboard(this)">
                                            <i class="bi bi-clipboard"></i> Copy
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Upload MOM Button -->
                        <div class="mb-4">
                            <a href="upload_mom.php?meeting_id=<?php echo $meeting_id; ?>" class="btn btn-primary">
                                <i class="bi bi-file-earmark-text me-2"></i>Upload Minutes of Meeting (MOM)
                            </a>
                            <small class="text-muted d-block mt-2">
                                <i class="bi bi-info-circle me-1"></i>
                                Upload a PDF and assign signature fields to participants
                            </small>
                        </div>

                        <!-- Simple Upload Section -->
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            <strong>How it works:</strong><br>
                            1. Upload your PDF document<br>
                            2. Create signature fields for each person<br>
                            3. Share the signing link with participants<br>
                            4. Download the final signed PDF when complete
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function copyToClipboard(button) {
            const link = button.previousElementSibling.href;
            navigator.clipboard.writeText(link).then(() => {
                const originalText = button.innerHTML;
                button.innerHTML = '<i class="bi bi-check"></i> Copied!';
                setTimeout(() => {
                    button.innerHTML = originalText;
                }, 2000);
            });
        }
    </script>
</body>
</html> 