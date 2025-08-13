<?php
require_once '../inc/db.php';

$token = isset($_GET['token']) ? $_GET['token'] : '';

if (empty($token)) {
    die('Invalid signing link');
}

// Fetch document details
$stmt = $conn->prepare('SELECT d.*, m.title as meeting_title FROM documents d JOIN meetings m ON d.meeting_id = m.id WHERE d.signing_link = ?');
$stmt->bind_param('s', $token);
$stmt->execute();
$document = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$document) {
    die('Document not found or link has expired');
}

// Fetch document participants
$stmt = $conn->prepare('SELECT * FROM document_participants WHERE document_id = ? ORDER BY added_at ASC');
$stmt->bind_param('i', $document['id']);
$stmt->execute();
$participants = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch existing signatures
$stmt = $conn->prepare('SELECT * FROM document_signatures WHERE document_id = ? ORDER BY signed_at ASC');
$stmt->bind_param('i', $document['id']);
$stmt->execute();
$signatures = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Handle signature submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $signer_name = trim($_POST['signer_name']);
    $signer_email = trim($_POST['signer_email']);
    $signature_data = $_POST['signature_data'];
    
    if (empty($signer_name) || empty($signer_email) || empty($signature_data)) {
        $error = 'Please fill in all fields and provide your signature';
    } else {
        // Check if already signed
        $stmt = $conn->prepare('SELECT 1 FROM document_signatures WHERE document_id = ? AND signer_email = ?');
        $stmt->bind_param('is', $document['id'], $signer_email);
        $stmt->execute();
        $already_signed = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        
        if ($already_signed) {
            $error = 'You have already signed this document';
        } else {
            // Save signature
            $stmt = $conn->prepare('INSERT INTO document_signatures (document_id, signer_name, signer_email, signature_data, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)');
            $ip_address = $_SERVER['REMOTE_ADDR'];
            $user_agent = $_SERVER['HTTP_USER_AGENT'];
            $stmt->bind_param('isssss', $document['id'], $signer_name, $signer_email, $signature_data, $ip_address, $user_agent);
            $stmt->execute();
            $stmt->close();
            
            // Update participant status if they were in the list
            $stmt = $conn->prepare('UPDATE document_participants SET has_signed = TRUE WHERE document_id = ? AND email = ?');
            $stmt->bind_param('is', $document['id'], $signer_email);
            $stmt->execute();
            $stmt->close();
            
            $success = 'Thank you! Your signature has been recorded successfully.';
            
            // Refresh signatures list
            $stmt = $conn->prepare('SELECT * FROM document_signatures WHERE document_id = ? ORDER BY signed_at ASC');
            $stmt->bind_param('i', $document['id']);
            $stmt->execute();
            $signatures = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Folow - Document Signing</title>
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



        .participant-item {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 0.5rem;
            padding: 1rem;
            margin-bottom: 0.5rem;
        }

        .signature-item {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(0, 212, 255, 0.1);
            border-radius: 0.5rem;
            padding: 1rem;
            margin-bottom: 0.5rem;
        }

        .status-signed {
            color: #10b981;
            font-weight: 600;
        }

        .status-pending {
            color: #fbbf24;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">Folow</a>
        </div>
    </nav>

    <div class="container main-content">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">
                            <i class="bi bi-file-earmark-text me-2"></i>
                            Document Signing
                        </h4>
                    </div>
                    <div class="card-body">
                        <!-- Document Information -->
                        <div class="row mb-4">
                            <div class="col-md-8">
                                <h5><?php echo htmlspecialchars($document['title']); ?></h5>
                                <p class="text-muted mb-2">Meeting: <?php echo htmlspecialchars($document['meeting_title']); ?></p>
                                <p class="text-muted mb-0">Uploaded: <?php echo date('M j, Y g:i A', strtotime($document['upload_date'])); ?></p>
                            </div>
                            <div class="col-md-4 text-end">
                                <a href="download.php?token=<?php echo $token; ?>" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-download me-1"></i>Download Document
                                </a>
                            </div>
                        </div>

                        <!-- PDF Document with Signature Fields -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5>Document Preview</h5>
                                <div class="pdf-container" style="border: 1px solid rgba(0, 212, 255, 0.3); border-radius: 0.5rem; background: white; position: relative;">
                                    <?php
                                    // Check if template exists, otherwise show original
                                    $templateFile = '../uploads/documents/template_' . $document['id'] . '.pdf';
                                    $pdfFile = file_exists($templateFile) ? $templateFile : '../' . $document['file_path'];
                                    ?>
                                    <iframe id="pdfFrame" src="<?php echo $pdfFile; ?>" width="100%" height="600" style="border: none; border-radius: 0.5rem;"></iframe>
                                    <div id="signatureMarkers"></div>
                                    <div id="clickOverlay" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; cursor: crosshair; z-index: 10;"></div>
                                </div>
                                <div class="mt-2">
                                    <small class="text-muted">
                                        <i class="bi bi-info-circle me-1"></i>
                                        Click anywhere on the document to place your signature. You can click multiple times to adjust the position.
                                        <br>
                                        <i class="bi bi-exclamation-triangle me-1"></i>
                                        Note: If the PDF uses advanced compression, a new document will be created with all signatures listed.
                                    </small>
                                </div>
                            </div>
                        </div>

                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <?php if (isset($success)): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>

                        <!-- Signing Form -->
                        <div class="row">
                            <div class="col-md-6">
                                <h5>Sign Document</h5>
                                <form id="signatureForm">
                                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                                    <div class="mb-3">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" class="form-control" name="signer_name" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" class="form-control" name="signer_email" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Digital Signature</label>
                                        <input type="text" class="form-control" name="signature_data" id="signatureData" 
                                               placeholder="Type your full name as signature" required>
                                        <small class="text-muted">This will be your digital signature on the document</small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Signature Position</label>
                                        <div class="d-flex gap-2 align-items-center">
                                            <input type="number" class="form-control" name="signature_x" id="signatureX" 
                                                   placeholder="X" value="100" min="0" step="1" style="width: 80px;">
                                            <span class="text-muted">,</span>
                                            <input type="number" class="form-control" name="signature_y" id="signatureY" 
                                                   placeholder="Y" value="100" min="0" step="1" style="width: 80px;">
                                            <span class="text-muted">(click on document to set)</span>
                                        </div>
                                        <small class="text-muted">Click anywhere on the document above to set your signature position</small>
                                    </div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-pen me-1"></i>Sign Document
                                    </button>
                                </form>
                            </div>

                            <div class="col-md-6">
                                <h5>Signing Status</h5>
                                
                                <!-- Required Signers -->
                                <div class="mb-3">
                                    <h6>Required Signers</h6>
                                    <?php foreach ($participants as $participant): ?>
                                        <?php
                                        $has_signed = false;
                                        foreach ($signatures as $signature) {
                                            if ($signature['signer_email'] === $participant['email']) {
                                                $has_signed = true;
                                                break;
                                            }
                                        }
                                        ?>
                                        <div class="participant-item">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($participant['name']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($participant['email']); ?></small>
                                                </div>
                                                <span class="<?php echo $has_signed ? 'status-signed' : 'status-pending'; ?>">
                                                    <?php echo $has_signed ? '✓ Signed' : '⏳ Pending'; ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Signatures -->
                                <?php if (!empty($signatures)): ?>
                                    <div>
                                        <h6>Signatures Received</h6>
                                        <?php foreach ($signatures as $signature): ?>
                                            <div class="signature-item">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($signature['signer_name']); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($signature['signer_email']); ?></small>
                                                    </div>
                                                    <small class="text-muted">
                                                        <?php echo date('M j, g:i A', strtotime($signature['signed_at'])); ?>
                                                    </small>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // PDF click handling
        document.addEventListener('DOMContentLoaded', function() {
            const clickOverlay = document.getElementById('clickOverlay');
            const signatureX = document.getElementById('signatureX');
            const signatureY = document.getElementById('signatureY');
            const signatureMarkers = document.getElementById('signatureMarkers');
            
            if (clickOverlay && signatureX && signatureY && signatureMarkers) {
                clickOverlay.addEventListener('click', function(e) {
                    const rect = clickOverlay.getBoundingClientRect();
                    const x = Math.round(e.clientX - rect.left);
                    const y = Math.round(e.clientY - rect.top);
                    
                    // Update form inputs
                    signatureX.value = x;
                    signatureY.value = y;
                    
                    // Show visual marker
                    showSignatureMarker(x, y);
                    
                    console.log('Signature position set to:', x, y);
                });
            }
        });
        
        function showSignatureMarker(x, y) {
            const markers = document.getElementById('signatureMarkers');
            if (!markers) return;
            
            markers.innerHTML = '';
            
            const marker = document.createElement('div');
            marker.style.position = 'absolute';
            marker.style.left = (x - 10) + 'px';
            marker.style.top = (y - 10) + 'px';
            marker.style.width = '20px';
            marker.style.height = '20px';
            marker.style.border = '2px solid #00d4ff';
            marker.style.borderRadius = '50%';
            marker.style.backgroundColor = 'rgba(0, 212, 255, 0.3)';
            marker.style.zIndex = '20';
            marker.title = `Signature will be placed at (${x}, ${y})`;
            
            markers.appendChild(marker);
        }
        
        // Form submission with AJAX
        document.getElementById('signatureForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const signatureData = document.getElementById('signatureData').value;
            if (!signatureData) {
                alert('Please provide your signature before submitting.');
                return;
            }
            
            const formData = new FormData(this);
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Processing...';
            submitBtn.disabled = true;
            
            fetch('process_signature.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                return response.text().then(text => {
                    console.log('Raw response:', text);
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error('Failed to parse JSON:', e);
                        throw new Error('Server returned invalid JSON: ' + text.substring(0, 200));
                    }
                });
            })
            .then(data => {
                if (data.success) {
                    alert('Signature added successfully! The document has been updated.');
                    location.reload(); // Refresh to show updated document
                } else {
                    alert('Error: ' + (data.message || 'Failed to add signature'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while processing your signature.');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
    </script>
</body>
</html> 