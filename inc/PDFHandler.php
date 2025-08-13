<?php
require_once __DIR__ . '/../vendor/autoload.php';

use setasign\Fpdi\Fpdi;

class PDFHandler {
    private $pdf;
    private $originalFile;
    private $outputFile;
    
    public function __construct($originalFile = null) {
        $this->originalFile = $originalFile;
    }
    
    /**
     * Add signature field to PDF
     */
    public function addSignatureField($page, $x, $y, $width = 100, $height = 50, $fieldName = '') {
        if (!$this->pdf) {
            $this->initPDF();
        }
        
        $this->pdf->SetPage($page);
        $this->pdf->SetFont('Arial', '', 10);
        
        // Draw signature field border
        $this->pdf->SetDrawColor(0, 212, 255);
        $this->pdf->SetLineWidth(1);
        $this->pdf->Rect($x, $y, $width, $height);
        
        // Add field label
        $this->pdf->SetTextColor(0, 212, 255);
        $this->pdf->SetXY($x, $y - 5);
        $this->pdf->Cell($width, 5, $fieldName, 0, 0, 'C');
        
        // Add placeholder text
        $this->pdf->SetTextColor(128, 128, 128);
        $this->pdf->SetXY($x + 2, $y + 2);
        $this->pdf->Cell($width - 4, $height - 4, 'Click to sign', 0, 0, 'C');
    }
    
    /**
     * Add signature to PDF
     */
    public function addSignature($signerName, $signatureData, $x = 100, $y = 100, $page = 1) {
        try {
            if (!$this->pdf) {
                throw new Exception("PDF not initialized");
            }
            
            // Set the page
            $this->pdf->SetPage($page);
            
            // Set position
            $this->pdf->SetXY($x, $y);
            
            // Set font for signature
            $this->pdf->SetFont('Arial', 'B', 14);
            $this->pdf->SetTextColor(0, 0, 0);
            
            // Add signature text with a line above it
            $this->pdf->Line($x, $y - 2, $x + 80, $y - 2);
            $this->pdf->Cell(0, 10, $signatureData, 0, 1);
            
            // Add signer name below signature
            $this->pdf->SetFont('Arial', '', 10);
            $this->pdf->SetXY($x, $y + 15);
            $this->pdf->Cell(0, 10, $signerName, 0, 1);
            
            return true;
        } catch (Exception $e) {
            error_log("PDFHandler::addSignature error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Initialize PDF with original file
     */
    public function initPDF($filePath = null) {
        try {
            $this->pdf = new Fpdi();
            
            $fileToUse = $filePath ?: $this->originalFile;
            
            if ($fileToUse && file_exists($fileToUse)) {
                // Try to set source file
                try {
                    $pageCount = $this->pdf->setSourceFile($fileToUse);
                    
                    for ($i = 1; $i <= $pageCount; $i++) {
                        $template = $this->pdf->importPage($i);
                        $this->pdf->AddPage();
                        $this->pdf->useTemplate($template);
                    }
                    
                    return true;
                } catch (Exception $e) {
                    // If PDF parsing fails, create a new PDF with text overlay
                    $this->createSimplePDF();
                    return false;
                }
            } else {
                // Create a new PDF if no original file
                $this->createSimplePDF();
                return false;
            }
        } catch (Exception $e) {
            error_log("PDFHandler::initPDF error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create a simple PDF when original can't be parsed
     */
    private function createSimplePDF() {
        $this->pdf = new Fpdi();
        $this->pdf->AddPage();
        $this->pdf->SetFont('Arial', '', 12);
        $this->pdf->Cell(0, 10, 'Document with signatures', 0, 1, 'C');
        $this->pdf->Cell(0, 10, 'Original PDF could not be processed due to compression.', 0, 1, 'C');
        $this->pdf->Cell(0, 10, 'Signatures will be added below:', 0, 1, 'C');
        $this->pdf->Ln(20);
    }
    
    /**
     * Save PDF to file
     */
    public function save($outputFile) {
        if ($this->pdf) {
            try {
                $this->pdf->Output('F', $outputFile);
                return true;
            } catch (Exception $e) {
                throw new Exception('PDF save failed: ' . $e->getMessage());
            }
        }
        return false;
    }
    
    /**
     * Get PDF as string
     */
    public function getPDFString() {
        if ($this->pdf) {
            return $this->pdf->Output('S');
        }
        return null;
    }
    
    /**
     * Create signature field template
     */
    public function createSignatureTemplate($originalFile, $signatureFields, $outputFile) {
        $this->originalFile = $originalFile;
        $this->initPDF();
        
        // Add signature fields
        foreach ($signatureFields as $field) {
            $this->addSignatureField(
                $field['page'],
                $field['x'],
                $field['y'],
                $field['width'],
                $field['height'],
                $field['name']
            );
        }
        
        return $this->save($outputFile);
    }
    
    /**
     * Add signatures to template
     */
    public function addSignaturesToTemplate($templateFile, $signatures, $outputFile) {
        try {
            $this->originalFile = $templateFile;
            $this->initPDF();
            
            // Add signatures
            foreach ($signatures as $signature) {
                $this->addSignature(
                    $signature['page'],
                    $signature['x'],
                    $signature['y'],
                    $signature['width'],
                    $signature['height'],
                    $signature['text'],
                    $signature['name']
                );
            }
            
            return $this->save($outputFile);
        } catch (Exception $e) {
            throw new Exception('Failed to add signatures to template: ' . $e->getMessage());
        }
    }
    
    /**
     * Create a new PDF with signatures (fallback method)
     */
    public function createSignedPDF($signatures, $outputFile) {
        try {
            $this->pdf = new Fpdi();
            $this->pdf->AddPage();
            $this->pdf->SetFont('Arial', 'B', 16);
            $this->pdf->Cell(0, 10, 'Signed Document', 0, 1, 'C');
            $this->pdf->Ln(10);
            
            $this->pdf->SetFont('Arial', '', 12);
            $this->pdf->Cell(0, 10, 'Document signatures:', 0, 1, 'L');
            $this->pdf->Ln(5);
            
            $y = 50;
            foreach ($signatures as $signature) {
                $this->pdf->SetFont('Arial', 'B', 12);
                $this->pdf->Cell(0, 8, $signature['text'], 0, 1, 'L');
                $this->pdf->SetFont('Arial', '', 10);
                $this->pdf->Cell(0, 6, 'Signed by: ' . $signature['name'], 0, 1, 'L');
                $this->pdf->Cell(0, 6, 'Position: (' . $signature['x'] . ', ' . $signature['y'] . ')', 0, 1, 'L');
                $this->pdf->Ln(5);
                $y += 30;
            }
            
            return $this->save($outputFile);
        } catch (Exception $e) {
            throw new Exception('Failed to create signed PDF: ' . $e->getMessage());
        }
    }
}
?> 