<?php
require_once '../../inc/db.php';
require_once '../../inc/auth.php';
require_once '../../inc/PDFHandler.php';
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

// Check if document is completed
if ($document['status'] !== 'completed') {
    header('Location: index.php?meeting_id=' . $document['meeting_id'] . '&error=not_completed');
    exit();
}

// Fetch all signatures for this document
$stmt = $conn->prepare('SELECT * FROM document_signatures WHERE document_id = ? ORDER BY signed_at ASC');
$stmt->bind_param('i', $doc_id);
$stmt->execute();
$signatures = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch signature fields
$stmt = $conn->prepare('SELECT * FROM document_signature_fields WHERE document_id = ? ORDER BY page_number, y_position');
$stmt->bind_param('i', $doc_id);
$stmt->execute();
$signature_fields = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

try {
    $pdfHandler = new PDFHandler();
    
    // Initialize PDF with the original document
    $result = $pdfHandler->initPDF($document['file_path']);
    
    if (!$result) {
        throw new Exception("Failed to initialize PDF");
    }
    
    // Add all signatures to the PDF
    foreach ($signatures as $signature) {
        // Find the corresponding signature field
        $field = null;
        foreach ($signature_fields as $sf) {
            if ($sf['field_name'] === $signature['field_name']) {
                $field = $sf;
                break;
            }
        }
        
        if ($field) {
            $pdfHandler->addSignature(
                $signature['signer_name'],
                $signature['signature_data'],
                $field['x_position'],
                $field['y_position'],
                $field['page_number']
            );
        }
    }
    
    // Generate the signed PDF
    $signed_pdf_path = 'uploads/documents/final_signed_' . basename($document['file_path']);
    $result = $pdfHandler->save($signed_pdf_path);
    
    if ($result) {
        // Set headers for PDF download
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="signed_' . basename($document['original_filename']) . '"');
        header('Content-Length: ' . filesize($signed_pdf_path));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');

        // Output the PDF file
        readfile($signed_pdf_path);
        exit();
    } else {
        throw new Exception("Failed to save signed PDF");
    }
    
} catch (Exception $e) {
    error_log("PDF generation error: " . $e->getMessage());
    header('Location: index.php?meeting_id=' . $document['meeting_id'] . '&error=pdf_generation_failed');
    exit();
}
?> 