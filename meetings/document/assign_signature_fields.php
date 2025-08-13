<?php
require_once '../../inc/db.php';
require_once '../../inc/auth.php';
require_login();

$doc_id = isset($_GET['doc_id']) ? intval($_GET['doc_id']) : 0;

if (!$doc_id) {
    header('Location: ../../dashboard/');
    exit();
}

// Fetch document details and check access
$stmt = $conn->prepare('SELECT d.*, m.title as meeting_title FROM documents d JOIN meetings m ON d.meeting_id = m.id JOIN participants p ON d.meeting_id = p.meeting_id WHERE d.id = ? AND p.user_id = ?');
$stmt->bind_param('ii', $doc_id, $_SESSION['user_id']);
$stmt->execute();
$document = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$document) {
    header('Location: ../../dashboard/');
    exit();
}

// Handle signature field assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("POST request received for signature fields");
    error_log("POST data: " . print_r($_POST, true));
    
    if (!isset($_POST['signature_fields'])) {
        error_log("No signature_fields in POST data");
        header('Location: index.php?meeting_id=' . $document['meeting_id'] . '&error=no_fields');
        exit();
    }
    
    $fields = json_decode($_POST['signature_fields'], true);
    error_log("Decoded fields: " . print_r($fields, true));
    
    if ($fields && is_array($fields)) {
        try {
            // Clear existing fields
            $stmt = $conn->prepare('DELETE FROM document_signature_fields WHERE document_id = ?');
            $stmt->bind_param('i', $doc_id);
            $stmt->execute();
            $stmt->close();
            
            // Insert new fields
            $stmt = $conn->prepare('INSERT INTO document_signature_fields (document_id, page_number, x_position, y_position, width, field_name) VALUES (?, ?, ?, ?, ?, ?)');
            
            foreach ($fields as $field) {
                $stmt->bind_param('idddds',
                    $doc_id, 
                    $field['page'], 
                    $field['x'], 
                    $field['y'], 
                    $field['width'], 
                    $field['name']
                );
                if (!$stmt->execute()) {
                    throw new Exception("Failed to insert field: " . $stmt->error);
                }
            }
            $stmt->close();
            
            error_log("Successfully saved " . count($fields) . " signature fields");
            
            // Redirect to document management
            header('Location: index.php?meeting_id=' . $document['meeting_id'] . '&success=fields_assigned');
            exit();
        } catch (Exception $e) {
            error_log("Error saving signature fields: " . $e->getMessage());
            header('Location: index.php?meeting_id=' . $document['meeting_id'] . '&error=save_failed&details=' . urlencode($e->getMessage()));
            exit();
        }
    } else {
        error_log("Invalid fields data: " . json_last_error_msg());
        header('Location: index.php?meeting_id=' . $document['meeting_id'] . '&error=invalid_fields');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Signature Fields - Folow</title>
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

        .pdf-container {
            position: relative;
            background: white;
            border-radius: 0.5rem;
            overflow: hidden;
            margin-bottom: 1rem;
            display: inline-block;
            width: 100%;
        }

        .pdf-viewer {
            width: 100%;
            height: 600px;
            border: none;
            display: block;
            position: relative;
            z-index: 1;
        }

        #signatureFields {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: auto;
            z-index: 1000;
        }

        .signature-field {
            position: absolute;
            border: 2px dashed #00d4ff;
            background: rgba(0, 212, 255, 0.1);
            cursor: move;
            z-index: 101;
            min-width: 100px;
            min-height: 50px;
            pointer-events: auto;
        }

        .signature-field:hover {
            border-color: #fff;
            background: rgba(0, 212, 255, 0.2);
        }

        .signature-field.selected {
            border-color: #fff;
            background: rgba(0, 212, 255, 0.3);
        }

        .field-label {
            position: absolute;
            top: -25px;
            left: 0;
            background: #00d4ff;
            color: #000;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .controls-panel {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 0.5rem;
            padding: 1rem;
            margin-bottom: 1rem;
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

        .page-controls {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(0, 212, 255, 0.2);
            border-radius: 0.5rem;
            padding: 1rem;
            margin-bottom: 1rem;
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
        <div class="row">
            <div class="col-lg-9">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">
                            <i class="bi bi-pencil-square me-2"></i>
                            Create Signature Fields
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <h5><?php echo htmlspecialchars($document['title']); ?></h5>
                            <p class="text-muted mb-0">Meeting: <?php echo htmlspecialchars($document['meeting_title']); ?></p>
                        </div>

                        <div class="page-controls">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <label class="form-label">Current Page</label>
                                    <select class="form-select" id="pageSelect">
                                        <option value="1">Page 1</option>
                                        <option value="2">Page 2</option>
                                        <option value="3">Page 3</option>
                                        <option value="4">Page 4</option>
                                        <option value="5">Page 5</option>
                                    </select>
                                </div>
                                <div class="col-md-6 text-end">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearFields()">
                                        <i class="bi bi-trash me-1"></i>Clear All Fields
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="pdf-container" id="pdfContainer">
                            <div id="pdfViewer" style="position: relative; overflow: auto; height: 600px; border: 1px solid #ddd; background: white;">
                                <canvas id="pdfCanvas"></canvas>
                                <div id="signatureFields" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; pointer-events: auto; z-index: 1000;">
                                    <!-- Signature fields will be added here -->
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="index.php?meeting_id=<?php echo $document['meeting_id']; ?>" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-1"></i>Back to Document
                            </a>
                            <button type="button" class="btn btn-primary" onclick="saveFields()">
                                <i class="bi bi-check-circle me-1"></i>Save & Generate Link
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3">
                <div class="controls-panel">
                    <h6>Add Signature Field</h6>
                    <div class="mb-3">
                        <label class="form-label">Person Name</label>
                        <input type="text" class="form-control" id="personName" placeholder="e.g., John Doe">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Width</label>
                        <input type="number" class="form-control" id="fieldWidth" value="150" min="50" max="300">
                    </div>
                    <button type="button" class="btn btn-primary btn-sm w-100" onclick="addField()">
                        <i class="bi bi-plus-circle me-1"></i>Add Field
                    </button>
                    <button type="button" class="btn btn-warning btn-sm w-100 mt-2" onclick="testCreateField()">
                        <i class="bi bi-bug me-1"></i>Test Create Field
                    </button>
                </div>

                <div class="controls-panel">
                    <h6>Field Properties</h6>
                    <button type="button" class="btn btn-outline-secondary btn-sm w-100" onclick="deleteSelectedField()">
                        <i class="bi bi-trash me-1"></i>Delete Selected
                    </button>
                </div>

                <div class="controls-panel">
                    <h6>Instructions</h6>
                    <p class="text-muted small">
                        1. Enter a person's name<br>
                        2. Click "Add Field"<br>
                        3. Click on the PDF where you want their signature<br>
                        4. Drag to reposition if needed<br>
                        5. Repeat for all participants
                    </p>
                </div>
            </div>
        </div>
    </div>

    <form id="saveForm" method="post" style="display: none;">
        <input type="hidden" name="signature_fields" id="signatureFieldsData">
    </form>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script>pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';</script>
    <script>
        let selectedField = null;
        let fields = [];
        let fieldCounter = 0;
        let isAddingField = false;
        let currentFieldData = null;

        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM loaded, initializing PDF.js and setting up click handlers');
            
            const pdfPath = '../../<?php echo $document['file_path']; ?>';
            const canvas = document.getElementById('pdfCanvas');
            const container = document.getElementById('pdfViewer');
            
            console.log('Loading PDF from:', pdfPath);
            
            // Load and render PDF
            pdfjsLib.getDocument(pdfPath).promise.then(function(pdf) {
                console.log('PDF loaded, pages:', pdf.numPages);
                
                // Update page select options based on actual PDF pages
                const pageSelect = document.getElementById('pageSelect');
                pageSelect.innerHTML = '';
                for (let i = 1; i <= pdf.numPages; i++) {
                    const option = document.createElement('option');
                    option.value = i;
                    option.textContent = 'Page ' + i;
                    pageSelect.appendChild(option);
                }
                
                // Render first page
                return pdf.getPage(1);
            }).then(function(page) {
                const viewport = page.getViewport({scale: 1.5});
                canvas.height = viewport.height;
                canvas.width = viewport.width;
                
                // Update container size
                container.style.width = viewport.width + 'px';
                container.style.height = viewport.height + 'px';
                
                const renderContext = {
                    canvasContext: canvas.getContext('2d'),
                    viewport: viewport
                };
                
                return page.render(renderContext);
            }).then(function() {
                console.log('PDF rendered successfully');
                
                // Now set up click handlers
                setupClickHandlers();
            }).catch(function(error) {
                console.error('Error loading PDF:', error);
                document.getElementById('pdfViewer').innerHTML = '<div style="padding: 20px; text-align: center; color: red;">Error loading PDF: ' + error.message + '</div>';
            });
        });
        
        function setupClickHandlers() {
            console.log('Setting up click handlers...');
            const signatureFieldsContainer = document.getElementById('signatureFields');
            console.log('Signature fields container found:', signatureFieldsContainer);
            
            // Add click handler to the signature fields container
            signatureFieldsContainer.addEventListener('click', function(e) {
                console.log('Signature fields container clicked!', e.target);
                console.log('isAddingField:', isAddingField);
                console.log('Click coordinates:', e.clientX, e.clientY);
                
                if (!isAddingField) {
                    console.log('Not adding field, returning');
                    return;
                }
                
                if (e.target.classList.contains('signature-field') || e.target.classList.contains('field-label')) {
                    console.log('Clicked on existing field, returning');
                    return; // Don't create field if clicking on existing field
                }

                const rect = this.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                const page = parseInt(document.getElementById('pageSelect').value);
                const width = parseInt(document.getElementById('fieldWidth').value);

                console.log('Creating field at:', x, y, 'for page:', page);
                console.log('Container rect:', rect);
                console.log('Click position:', e.clientX, e.clientY);
                
                createSignatureField(x, y, width, page, currentFieldData);
                
                // Reset adding state
                isAddingField = false;
                currentFieldData = null;
                document.getElementById('personName').value = '';
                
                // Reset visual feedback
                const signatureFieldsContainer = document.getElementById('signatureFields');
                signatureFieldsContainer.style.cursor = 'default';
                signatureFieldsContainer.style.border = 'none';
                signatureFieldsContainer.style.background = 'transparent';
            });

            // Field selection
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('signature-field')) {
                    document.querySelectorAll('.signature-field').forEach(f => f.classList.remove('selected'));
                    e.target.classList.add('selected');
                    selectedField = e.target;
                } else if (!e.target.classList.contains('field-label')) {
                    document.querySelectorAll('.signature-field').forEach(f => f.classList.remove('selected'));
                    selectedField = null;
                }
            });
        }

        function addField() {
            const name = document.getElementById('personName').value.trim();
            if (!name) {
                alert('Please enter a person name');
                return;
            }

            const width = parseInt(document.getElementById('fieldWidth').value);

            currentFieldData = {
                name: name,
                width: width
            };

            isAddingField = true;
            
            // Visual feedback
            const signatureFieldsContainer = document.getElementById('signatureFields');
            signatureFieldsContainer.style.cursor = 'crosshair';
            signatureFieldsContainer.style.border = '2px solid #00d4ff';
            signatureFieldsContainer.style.background = 'rgba(0, 212, 255, 0.1)';
            
            console.log('Field mode activated for:', name, 'with width:', width);
            console.log('isAddingField set to:', isAddingField);
            console.log('currentFieldData:', currentFieldData);
            alert('Now click on the PDF where you want to place the signature field for ' + name);
        }

        function createSignatureField(x, y, width, page, fieldData) {
            console.log('Creating signature field:', {x, y, width, page, fieldData});
            
            const field = document.createElement('div');
            field.className = 'signature-field';
            field.style.left = x + 'px';
            field.style.top = y + 'px';
            field.style.width = width + 'px';
            field.style.height = '60px'; // Default height
            field.dataset.fieldId = ++fieldCounter;
            field.dataset.page = page;

            const label = document.createElement('div');
            label.className = 'field-label';
            label.textContent = fieldData.name;
            field.appendChild(label);

            // Make field draggable
            makeDraggable(field);

            // Make field resizable
            makeResizable(field);

            const signatureFieldsContainer = document.getElementById('signatureFields');
            signatureFieldsContainer.appendChild(field);
            
            console.log('Field created and added to DOM. Total fields:', fields.length + 1);

            // Add to fields array
            fields.push({
                id: fieldCounter,
                name: fieldData.name,
                page: page,
                x: x,
                y: y,
                width: width
            });
        }

        function makeDraggable(element) {
            let isDragging = false;
            let currentX;
            let currentY;
            let initialX;
            let initialY;

            element.addEventListener('mousedown', function(e) {
                if (e.target.classList.contains('field-label')) return;
                
                isDragging = true;
                element.style.cursor = 'grabbing';
                
                initialX = e.clientX - element.offsetLeft;
                initialY = e.clientY - element.offsetTop;
            });

            document.addEventListener('mousemove', function(e) {
                if (!isDragging) return;

                e.preventDefault();
                currentX = e.clientX - initialX;
                currentY = e.clientY - initialY;

                element.style.left = currentX + 'px';
                element.style.top = currentY + 'px';
            });

            document.addEventListener('mouseup', function() {
                if (isDragging) {
                    isDragging = false;
                    element.style.cursor = 'move';
                    
                    // Update field data
                    const fieldId = parseInt(element.dataset.fieldId);
                    const fieldIndex = fields.findIndex(f => f.id === fieldId);
                    if (fieldIndex !== -1) {
                        fields[fieldIndex].x = currentX;
                        fields[fieldIndex].y = currentY;
                    }
                }
            });
        }

        function makeResizable(element) {
            const resizer = document.createElement('div');
            resizer.style.position = 'absolute';
            resizer.style.right = '0';
            resizer.style.bottom = '0';
            resizer.style.width = '10px';
            resizer.style.height = '10px';
            resizer.style.cursor = 'se-resize';
            resizer.style.background = 'rgba(0, 212, 255, 0.5)';
            resizer.style.borderRadius = '0 0 4px 0';
            element.appendChild(resizer);

            let isResizing = false;
            let startWidth, startHeight, startX, startY;

            resizer.addEventListener('mousedown', function(e) {
                isResizing = true;
                startWidth = element.offsetWidth;
                startHeight = element.offsetHeight;
                startX = e.clientX;
                startY = e.clientY;
                e.stopPropagation();
            });

            document.addEventListener('mousemove', function(e) {
                if (!isResizing) return;

                const width = startWidth + (e.clientX - startX);
                const height = startHeight + (e.clientY - startY);

                if (width > 50 && height > 30) {
                    element.style.width = width + 'px';
                    element.style.height = height + 'px';
                    
                    // Update field data
                    const fieldId = parseInt(element.dataset.fieldId);
                    const fieldIndex = fields.findIndex(f => f.id === fieldId);
                    if (fieldIndex !== -1) {
                        fields[fieldIndex].width = width;
                        fields[fieldIndex].height = height;
                    }
                }
            });

            document.addEventListener('mouseup', function() {
                isResizing = false;
            });
        }

        function deleteSelectedField() {
            if (!selectedField) {
                alert('Please select a field to delete');
                return;
            }

            const fieldId = parseInt(selectedField.dataset.fieldId);
            const fieldIndex = fields.findIndex(f => f.id === fieldId);
            
            if (fieldIndex !== -1) {
                fields.splice(fieldIndex, 1);
            }
            
            selectedField.remove();
            selectedField = null;
        }

        function clearFields() {
            if (confirm('Are you sure you want to clear all signature fields?')) {
                document.getElementById('signatureFields').innerHTML = '';
                fields = [];
                fieldCounter = 0;
            }
        }

        function testCreateField() {
            console.log('Testing field creation...');
            const testData = {
                name: 'Test Person',
                width: 150
            };
            createSignatureField(100, 100, 150, 1, testData);
        }

        function saveFields() {
            console.log('Saving fields...', fields);
            
            if (fields.length === 0) {
                alert('Please add at least one signature field');
                return;
            }

            const fieldsData = JSON.stringify(fields);
            console.log('Fields data to save:', fieldsData);
            
            document.getElementById('signatureFieldsData').value = fieldsData;
            
            // Show loading state
            const saveButton = document.querySelector('button[onclick="saveFields()"]');
            const originalText = saveButton.innerHTML;
            saveButton.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Saving...';
            saveButton.disabled = true;
            
            // Submit form
            document.getElementById('saveForm').submit();
        }

        // Page change handler
        document.getElementById('pageSelect').addEventListener('change', function() {
            const page = parseInt(this.value);
            const pdfPath = '../../<?php echo $document['file_path']; ?>';
            const canvas = document.getElementById('pdfCanvas');
            
            // Render the selected page
            pdfjsLib.getDocument(pdfPath).promise.then(function(pdf) {
                return pdf.getPage(page);
            }).then(function(page) {
                const viewport = page.getViewport({scale: 1.5});
                canvas.height = viewport.height;
                canvas.width = viewport.width;
                
                const renderContext = {
                    canvasContext: canvas.getContext('2d'),
                    viewport: viewport
                };
                
                return page.render(renderContext);
            }).then(function() {
                console.log('Page ' + page + ' rendered successfully');
                
                // Show/hide signature fields for this page
                document.querySelectorAll('.signature-field').forEach(field => {
                    if (parseInt(field.dataset.page) === page) {
                        field.style.display = 'block';
                    } else {
                        field.style.display = 'none';
                    }
                });
            }).catch(function(error) {
                console.error('Error rendering page:', error);
            });
        });
    </script>
</body>
</html> 
