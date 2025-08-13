<?php
require_once '../inc/db.php';

$token = $_GET['token'] ?? '';

if (empty($token)) {
    http_response_code(404);
    echo "Invalid signing link";
    exit();
}

// Fetch document details
$stmt = $conn->prepare('SELECT d.*, m.title as meeting_title FROM documents d JOIN meetings m ON d.meeting_id = m.id WHERE d.signing_link = ?');
$stmt->bind_param('s', $token);
$stmt->execute();
$document = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$document) {
    http_response_code(404);
    echo "Document not found";
    exit();
}

// Fetch signature fields for this document
$stmt = $conn->prepare('SELECT * FROM document_signature_fields WHERE document_id = ? ORDER BY page_number, y_position');
$stmt->bind_param('i', $document['id']);
$stmt->execute();
$signature_fields = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch existing signatures
$stmt = $conn->prepare('SELECT * FROM document_signatures WHERE document_id = ? ORDER BY signed_at ASC');
$stmt->bind_param('i', $document['id']);
$stmt->execute();
$signatures = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Document - Folow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
    <style>
        body {
            background: #f8f9fa;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        .signing-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .document-header {
            background: white;
            border-radius: 8px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .pdf-viewer {
            border: 1px solid #ddd;
            border-radius: 8px;
            background: white;
            position: relative;
            overflow: hidden;
            margin-bottom: 20px;
        }
        
        .pdf-viewer iframe {
            width: 100%;
            height: 700px;
            border: none;
        }
        
        .signature-field {
            position: absolute;
            border: 2px dashed #007bff;
            background: rgba(0, 123, 255, 0.1);
            cursor: pointer;
            z-index: 10;
            transition: all 0.3s ease;
        }
        
        .signature-field:hover {
            border-color: #0056b3;
            background: rgba(0, 123, 255, 0.2);
        }
        
        .signature-field.signed {
            border-color: #28a745;
            background: rgba(40, 167, 69, 0.1);
        }
        
        .signature-field.signed::after {
            content: '✓';
            position: absolute;
            top: -10px;
            right: -10px;
            background: #28a745;
            color: white;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }
        
        .field-label {
            position: absolute;
            top: -25px;
            left: 0;
            background: #007bff;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .signature-pad-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .signature-pad-container {
            background: white;
            border-radius: 8px;
            padding: 24px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .signature-pad {
            border: 1px solid #ddd;
            border-radius: 4px;
            background: white;
        }
        
        .signatures-list {
            background: white;
            border-radius: 8px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .signature-item {
            padding: 12px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .signature-item:last-child {
            border-bottom: none;
        }
        
        .btn-sign {
            background: #007bff;
            border: none;
            color: white;
            padding: 8px 16px;
            border-radius: 4px;
            font-size: 12px;
            cursor: pointer;
        }
        
        .btn-sign:hover {
            background: #0056b3;
        }
        
        .btn-sign:disabled {
            background: #6c757d;
            cursor: not-allowed;
        }
        
        .progress-bar {
            background: #e9ecef;
            border-radius: 4px;
            height: 8px;
            margin: 10px 0;
        }
        
        .progress-fill {
            background: #28a745;
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s ease;
        }
    </style>
</head>
<body>
    <div class="signing-container">
        <div class="document-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2><?php echo htmlspecialchars($document['title']); ?></h2>
                    <p class="text-muted mb-0">Meeting: <?php echo htmlspecialchars($document['meeting_title']); ?></p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="progress-bar">
                        <?php
                        $total_fields = count($signature_fields);
                        $signed_fields = count($signatures);
                        $progress = $total_fields > 0 ? ($signed_fields / $total_fields) * 100 : 0;
                        ?>
                        <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
                    </div>
                    <small class="text-muted"><?php echo $signed_fields; ?> of <?php echo $total_fields; ?> signatures</small>
                </div>
            </div>
        </div>

        <div class="pdf-viewer">
            <iframe src="../<?php echo $document['file_path']; ?>" id="pdfIframe"></iframe>
            <div id="signatureFields"></div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="signatures-list">
                    <h5>Signature Fields</h5>
                    <?php if (!empty($signature_fields)): ?>
                        <?php foreach ($signature_fields as $field): ?>
                            <?php
                            $is_signed = false;
                            $signature_data = null;
                            foreach ($signatures as $signature) {
                                if ($signature['field_name'] === $field['field_name']) {
                                    $is_signed = true;
                                    $signature_data = $signature;
                                    break;
                                }
                            }
                            ?>
                            <div class="signature-item">
                                <div>
                                    <strong><?php echo htmlspecialchars($field['field_name']); ?></strong>
                                    <br>
                                    <small class="text-muted">Page <?php echo $field['page_number']; ?></small>
                                </div>
                                <div>
                                    <?php if ($is_signed): ?>
                                        <span class="badge bg-success">Signed</span>
                                        <br>
                                        <small class="text-muted">
                                            <?php echo date('M j, g:i A', strtotime($signature_data['signed_at'])); ?>
                                        </small>
                                    <?php else: ?>
                                        <button class="btn-sign" onclick="openSignaturePad('<?php echo htmlspecialchars($field['field_name']); ?>', <?php echo $field['id']; ?>)">
                                            Sign Here
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">No signature fields assigned to this document.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="signatures-list">
                    <h5>Recent Signatures</h5>
                    <?php if (!empty($signatures)): ?>
                        <?php foreach (array_slice($signatures, -5) as $signature): ?>
                            <div class="signature-item">
                                <div>
                                    <strong><?php echo htmlspecialchars($signature['field_name']); ?></strong>
                                    <br>
                                    <small class="text-muted">Signed by: <?php echo htmlspecialchars($signature['signer_name']); ?></small>
                                </div>
                                <small class="text-muted">
                                    <?php echo date('M j, g:i A', strtotime($signature['signed_at'])); ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">No signatures yet</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Signature Pad Modal -->
    <div class="signature-pad-modal" id="signatureModal">
        <div class="signature-pad-container">
            <h4 id="modalTitle">Sign Document</h4>
            <form id="signatureForm">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                <input type="hidden" name="field_id" id="fieldId">
                <input type="hidden" name="field_name" id="fieldName">
                
                <div class="mb-3">
                    <label class="form-label">Your Name</label>
                    <input type="text" class="form-control" name="signer_name" id="signerName" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Signature</label>
                    <canvas id="signaturePad" class="signature-pad" width="400" height="200"></canvas>
                    <div class="mt-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearSignature()">Clear</button>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary" onclick="closeSignaturePad()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Sign Document</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let signaturePad;
        let currentFieldId = null;
        let currentFieldName = '';
        
        // Initialize signature fields on PDF
        document.addEventListener('DOMContentLoaded', function() {
            const fieldsContainer = document.getElementById('signatureFields');
            
            <?php foreach ($signature_fields as $field): ?>
                <?php
                $is_signed = false;
                foreach ($signatures as $signature) {
                    if ($signature['field_name'] === $field['field_name']) {
                        $is_signed = true;
                        break;
                    }
                }
                ?>
                
                const field<?php echo $field['id']; ?> = document.createElement('div');
                field<?php echo $field['id']; ?>.className = 'signature-field<?php echo $is_signed ? ' signed' : ''; ?>';
                field<?php echo $field['id']; ?>.style.left = '<?php echo $field['x_position']; ?>px';
                field<?php echo $field['id']; ?>.style.top = '<?php echo $field['y_position']; ?>px';
                field<?php echo $field['id']; ?>.style.width = '<?php echo $field['width']; ?>px';
                field<?php echo $field['id']; ?>.style.height = '<?php echo $field['height']; ?>px';
                field<?php echo $field['id']; ?>.dataset.fieldId = '<?php echo $field['id']; ?>';
                field<?php echo $field['id']; ?>.dataset.fieldName = '<?php echo htmlspecialchars($field['field_name']); ?>';
                
                <?php if (!$is_signed): ?>
                field<?php echo $field['id']; ?>.addEventListener('click', function() {
                    openSignaturePad('<?php echo htmlspecialchars($field['field_name']); ?>', <?php echo $field['id']; ?>);
                });
                <?php endif; ?>
                
                const label<?php echo $field['id']; ?> = document.createElement('div');
                label<?php echo $field['id']; ?>.className = 'field-label';
                label<?php echo $field['id']; ?>.textContent = '<?php echo htmlspecialchars($field['field_name']); ?>';
                field<?php echo $field['id']; ?>.appendChild(label<?php echo $field['id']; ?>);
                
                fieldsContainer.appendChild(field<?php echo $field['id']; ?>);
            <?php endforeach; ?>
        });
        
        function openSignaturePad(fieldName, fieldId) {
            currentFieldId = fieldId;
            currentFieldName = fieldName;
            
            document.getElementById('modalTitle').textContent = 'Sign for ' + fieldName;
            document.getElementById('fieldId').value = fieldId;
            document.getElementById('fieldName').value = fieldName;
            document.getElementById('signerName').value = '';
            
            document.getElementById('signatureModal').style.display = 'flex';
            
            // Initialize signature pad
            const canvas = document.getElementById('signaturePad');
            signaturePad = new SignaturePad(canvas, {
                backgroundColor: 'rgb(255, 255, 255)'
            });
        }
        
        function closeSignaturePad() {
            document.getElementById('signatureModal').style.display = 'none';
            if (signaturePad) {
                signaturePad.clear();
            }
        }
        
        function clearSignature() {
            if (signaturePad) {
                signaturePad.clear();
            }
        }
        
        // Handle form submission
        document.getElementById('signatureForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (signaturePad.isEmpty()) {
                alert('Please provide your signature');
                return;
            }
            
            const formData = new FormData(this);
            formData.append('signature_data', signaturePad.toDataURL());
            
            fetch('process_simple_signature.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Document signed successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while signing the document');
            });
        });
        
        // Close modal when clicking outside
        document.getElementById('signatureModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeSignaturePad();
            }
        });
    </script>
</body>
</html> 