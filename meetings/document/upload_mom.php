<?php
require_once '../../inc/db.php';
require_once '../../inc/auth.php';
require_login();

$meeting_id = isset($_GET['meeting_id']) ? intval($_GET['meeting_id']) : 0;

if (!$meeting_id) {
    header('Location: ../../dashboard/');
    exit();
}

// Fetch meeting details and check access
$stmt = $conn->prepare('SELECT m.*, c.name as category_name FROM meetings m JOIN categories c ON m.category_id = c.id JOIN participants p ON m.id = p.meeting_id WHERE m.id = ? AND p.user_id = ?');
$stmt->bind_param('ii', $meeting_id, $_SESSION['user_id']);
$stmt->execute();
$meeting = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$meeting) {
    header('Location: ../../dashboard/');
    exit();
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['mom_pdf'])) {
    $upload_dir = __DIR__ . '/../../uploads/moms/';
    
    // Create directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $file = $_FILES['mom_pdf'];
    
    // Debug information
    if ($file['error'] !== UPLOAD_ERR_OK) {
        switch ($file['error']) {
            case UPLOAD_ERR_INI_SIZE:
                $error = "File too large (exceeds upload_max_filesize)";
                break;
            case UPLOAD_ERR_FORM_SIZE:
                $error = "File too large (exceeds MAX_FILE_SIZE)";
                break;
            case UPLOAD_ERR_PARTIAL:
                $error = "File upload was incomplete";
                break;
            case UPLOAD_ERR_NO_FILE:
                $error = "No file was uploaded";
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $error = "Missing temporary folder";
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $error = "Failed to write file to disk";
                break;
            case UPLOAD_ERR_EXTENSION:
                $error = "File upload stopped by extension";
                break;
            default:
                $error = "Unknown upload error: " . $file['error'];
        }
                    } else {
            $filename = time() . '_' . basename($file['name']);
            $filepath = $upload_dir . $filename;
            
            // Debug information
            error_log("Upload attempt - Temp file: " . $file['tmp_name']);
            error_log("Upload attempt - Target path: " . $filepath);
            error_log("Upload attempt - Directory writable: " . (is_writable($upload_dir) ? 'YES' : 'NO'));
            error_log("Upload attempt - Directory exists: " . (is_dir($upload_dir) ? 'YES' : 'NO'));
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Save to documents table - store relative path for web access
                $relative_path = 'uploads/moms/' . $filename;
                $stmt = $conn->prepare('INSERT INTO documents (meeting_id, title, file_path, original_filename, uploaded_by, status, signing_link) VALUES (?, ?, ?, ?, ?, "pending", ?)');
                $title = $_POST['title'] ?? 'Meeting Minutes';
                $signing_link = bin2hex(random_bytes(16)); // Generate unique token
                $stmt->bind_param('isssss', $meeting_id, $title, $relative_path, $file['name'], $_SESSION['user_id'], $signing_link);
            
            if ($stmt->execute()) {
                $document_id = $stmt->insert_id;
                $stmt->close();
                
                // Redirect to signature field assignment
                header('Location: assign_signature_fields.php?doc_id=' . $document_id);
                exit();
            } else {
                $error = "Failed to save document to database: " . $stmt->error;
            }
        } else {
            $error = "Failed to move uploaded file. Check directory permissions.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload MOM - Folow</title>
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

        .form-control {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(0, 212, 255, 0.3);
            color: #fff;
            border-radius: 0.5rem;
        }

        .form-control:focus {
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

        .file-upload-area {
            border: 2px dashed rgba(0, 212, 255, 0.3);
            border-radius: 1rem;
            padding: 3rem;
            text-align: center;
            background: rgba(255, 255, 255, 0.02);
            transition: all 0.3s ease;
        }

        .file-upload-area:hover {
            border-color: #00d4ff;
            background: rgba(255, 255, 255, 0.05);
        }

        .file-upload-area.dragover {
            border-color: #00d4ff;
            background: rgba(0, 212, 255, 0.1);
        }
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
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">
                            <i class="bi bi-file-earmark-text me-2"></i>
                            Upload Minutes of Meeting (MOM)
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <h5><?php echo htmlspecialchars($meeting['title']); ?></h5>
                            <p class="text-muted mb-2">Category: <?php echo htmlspecialchars($meeting['category_name']); ?></p>
                            <p class="text-muted mb-0">Date: <?php echo date('M j, Y', strtotime($meeting['meeting_date'])); ?></p>
                        </div>

                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i>
                                Form submitted. POST data: <?php echo count($_POST); ?> fields, Files: <?php echo isset($_FILES['mom_pdf']) ? 'Yes' : 'No'; ?>
                                <?php if (isset($_FILES['mom_pdf'])): ?>
                                    <br>File error: <?php echo $_FILES['mom_pdf']['error']; ?>
                                    <br>File name: <?php echo $_FILES['mom_pdf']['name']; ?>
                                    <br>File size: <?php echo $_FILES['mom_pdf']['size']; ?> bytes
                                    <br>Temp file: <?php echo $_FILES['mom_pdf']['tmp_name']; ?>
                                    <br>Upload directory: uploads/moms/
                                    <br>Directory writable: <?php echo is_writable('uploads/moms/') ? 'YES' : 'NO'; ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <form action="" method="post" enctype="multipart/form-data" id="uploadForm">
                            <div class="mb-4">
                                <label class="form-label">Document Title</label>
                                <input type="text" class="form-control" name="title" 
                                       placeholder="e.g., Minutes of Meeting - Project Review" 
                                       value="Minutes of Meeting - <?php echo htmlspecialchars($meeting['title']); ?>" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Upload PDF Document</label>
                                <div class="file-upload-area" id="uploadArea">
                                    <i class="bi bi-cloud-upload" style="font-size: 3rem; color: #00d4ff;"></i>
                                    <h5 class="mt-3">Drag & Drop PDF here</h5>
                                    <p class="text-muted">or click to browse</p>
                                    <input type="file" name="mom_pdf" id="fileInput" accept=".pdf" style="display: none;" required>
                                    <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('fileInput').click()">
                                        Choose File
                                    </button>
                                </div>
                                <div id="fileInfo" class="mt-2" style="display: none;">
                                    <small class="text-success">
                                        <i class="bi bi-check-circle me-1"></i>
                                        <span id="fileName"></span> selected
                                    </small>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="index.php?meeting_id=<?php echo $meeting_id; ?>" class="btn btn-outline-secondary">
                                    <i class="bi bi-arrow-left me-1"></i>Back to Meeting
                                </a>
                                <button type="submit" class="btn btn-primary" id="submitBtn">
                                    <i class="bi bi-upload me-1"></i>Upload & Create Signature Fields
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const uploadArea = document.getElementById('uploadArea');
            const fileInput = document.getElementById('fileInput');
            const fileInfo = document.getElementById('fileInfo');
            const fileName = document.getElementById('fileName');
            const submitBtn = document.getElementById('submitBtn');

            // File input change
            fileInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    fileName.textContent = file.name;
                    fileInfo.style.display = 'block';
                    uploadArea.classList.add('dragover');
                    setTimeout(() => uploadArea.classList.remove('dragover'), 200);
                }
            });

            // Drag and drop
            uploadArea.addEventListener('dragover', function(e) {
                e.preventDefault();
                uploadArea.classList.add('dragover');
            });

            uploadArea.addEventListener('dragleave', function(e) {
                e.preventDefault();
                uploadArea.classList.remove('dragover');
            });

            uploadArea.addEventListener('drop', function(e) {
                e.preventDefault();
                uploadArea.classList.remove('dragover');
                
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    fileInput.files = files;
                    const file = files[0];
                    fileName.textContent = file.name;
                    fileInfo.style.display = 'block';
                }
            });

            // Click to upload
            uploadArea.addEventListener('click', function() {
                fileInput.click();
            });

            // Form submission
            document.getElementById('uploadForm').addEventListener('submit', function() {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Uploading...';
            });
        });
    </script>
</body>
</html> 