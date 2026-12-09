<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

date_default_timezone_set('Europe/London');

// Get the order ID from the request
$order_id = $_REQUEST['order_id'] ?? '';

if (empty($order_id)) {
    die('Order ID is required');
}

// Include the necessary files
require_once 'includes/init.php';

// Capture the HTML content from pdf-format.php
ob_start();
include 'pdf-format.php';
$html = ob_get_clean();

// Method 1: Try using a simpler approach with wkhtmltopdf if available
function generatePDFWithWkhtmltopdf($html, $filename = 'invoice.pdf') {
    // Create temporary HTML file
    $tempHtmlFile = tempnam(sys_get_temp_dir(), 'pdf_') . '.html';
    file_put_contents($tempHtmlFile, $html);
    
    // Try to find wkhtmltopdf
    $wkhtmltopdfPaths = [
        'wkhtmltopdf',
        '/usr/bin/wkhtmltopdf',
        '/usr/local/bin/wkhtmltopdf',
        'C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltopdf.exe',
        'C:\\wkhtmltopdf\\bin\\wkhtmltopdf.exe'
    ];
    
    $wkhtmltopdfPath = null;
    foreach ($wkhtmltopdfPaths as $path) {
        if (is_executable($path) || file_exists($path)) {
            $wkhtmltopdfPath = $path;
            break;
        }
    }
    
    if ($wkhtmltopdfPath) {
        $tempPdfFile = tempnam(sys_get_temp_dir(), 'pdf_') . '.pdf';
        $command = "\"{$wkhtmltopdfPath}\" --page-size A4 --orientation Portrait --margin-top 10mm --margin-right 10mm --margin-bottom 10mm --margin-left 10mm \"{$tempHtmlFile}\" \"{$tempPdfFile}\" 2>&1";
        
        exec($command, $output, $returnCode);
        
        if ($returnCode === 0 && file_exists($tempPdfFile)) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
            
            readfile($tempPdfFile);
            
            // Clean up temporary files
            unlink($tempHtmlFile);
            unlink($tempPdfFile);
            exit;
        }
    }
    
    // Clean up temporary HTML file
    unlink($tempHtmlFile);
    return false;
}

// Method 2: Try using a fixed DomPDF approach
function generatePDFWithDomPDF($html, $filename = 'invoice.pdf') {
    try {
        // Try to include DomPDF with error handling
        if (file_exists('dompdf/autoload.inc.php')) {
            require_once 'dompdf/autoload.inc.php';
            
            // Use a simpler configuration
            $dompdf = new Dompdf\Dompdf([
                'enable_remote' => true,
                'enable_css_float' => false,
                'enable_html5_parser' => false, // Disable HTML5 parser to avoid the error
                'enable_font_subsetting' => false,
                'dpi' => 96,
                'defaultFont' => 'Helvetica'
            ]);
            
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->loadHtml($html);
            $dompdf->render();
            
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
            
            $dompdf->stream($filename, ['Attachment' => 0]);
            exit;
        }
    } catch (Exception $e) {
        // Log error but continue to fallback method
        error_log('DomPDF Error: ' . $e->getMessage());
    }
    
    return false;
}

// Method 3: Fallback to HTML display with print dialog
function displayAsPrintableHTML($html) {
    // Clean up the HTML for better printing
    $html = str_replace('href="https://fleurdelisflorist.co.uk/florist-admin/print/receipt_new.css"', 'href="https://fleurdelisflorist.co.uk/florist-admin/print/receipt_new.css" media="print"', $html);
    
    // Add print dialog script
    $printScript = '<script>
        window.onload = function() {
            if (confirm("Would you like to print this invoice?")) {
                window.print();
            }
        };
    </script>';
    
    $html = str_replace('</body>', $printScript . '</body>', $html);
    
    echo $html;
    exit;
}

// Try methods in order of preference
if (!generatePDFWithWkhtmltopdf($html)) {
    if (!generatePDFWithDomPDF($html)) {
        // Fallback to printable HTML
        displayAsPrintableHTML($html);
    }
}
?>
