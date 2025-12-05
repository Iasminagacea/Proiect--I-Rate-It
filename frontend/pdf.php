<?php
/**
 * Simple PDF Generator Class
 * 
 * This is a very basic PDF generator that creates an HTML page
 * with proper CSS for printing and provides a button to save as PDF.
 */
class SimplePDFGenerator {
    /**
     * Generate a PDF-printable HTML page
     * 
     * @param array $data The data to display in the PDF
     * @param string $title The title of the PDF
     * @param array $headers The column headers (optional)
     * @param string $filename The filename for the download (without extension)
     */
    public static function generatePDF($data, $title, $headers = [], $filename = '') {
        if (empty($filename)) {
            $filename = self::sanitizeFilename($title) . '_' . date('Y-m-d');
        }
        
        // Start output buffering
        ob_start();
        
        // Generate HTML
        echo '<!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>' . htmlspecialchars($title) . '</title>
            <style>
                body { 
                    font-family: Arial, sans-serif; 
                    margin: 20px; 
                    line-height: 1.6;
                }
                h1 { 
                    color: #2563eb; 
                    margin-bottom: 20px;
                }
                table { 
                    border-collapse: collapse; 
                    width: 100%; 
                    margin-top: 20px; 
                    margin-bottom: 20px;
                }
                th { 
                    background-color: #2563eb; 
                    color: white; 
                    font-weight: bold; 
                    text-align: left; 
                    padding: 10px; 
                }
                td { 
                    border: 1px solid #ddd; 
                    padding: 10px; 
                }
                tr:nth-child(even) { 
                    background-color: #f2f2f2; 
                }
                .footer { 
                    margin-top: 20px; 
                    font-size: 12px; 
                    color: #666; 
                    text-align: center; 
                    border-top: 1px solid #eee;
                    padding-top: 10px;
                }
                .print-btn { 
                    background-color: #2563eb; 
                    color: white; 
                    padding: 10px 15px; 
                    border: none; 
                    border-radius: 4px; 
                    cursor: pointer; 
                    font-size: 16px; 
                    margin-top: 20px;
                    display: inline-block;
                    text-decoration: none;
                }
                .print-btn:hover {
                    background-color: #1d4ed8;
                }
                .controls {
                    margin: 20px 0;
                }
                @media print {
                    .controls { display: none; }
                    body { margin: 0; }
                }            </style>
        </head>
        <body>
            <h1>' . htmlspecialchars($title) . '</h1>
            
            <div class="controls">
                <button class="print-btn" onclick="window.print()">Salvează ca PDF</button>
            </div>
            
            <table>';
        
        // Add table headers
        if (!empty($headers)) {
            echo '<tr>';
            foreach ($headers as $header) {
                echo '<th>' . htmlspecialchars($header) . '</th>';
            }
            echo '</tr>';
        }
        
        // Add data rows
        foreach ($data as $row) {
            echo '<tr>';
            foreach ($row as $cell) {
                echo '<td>' . htmlspecialchars($cell) . '</td>';
            }
            echo '</tr>';
        }
        
        // Close table and add footer
        echo '</table>
            <div class="footer">
                Exportat la ' . date('Y-m-d H:i:s') . ' din aplicația IRI - I Rate It!
            </div>
            
            <script>
                document.title = "' . htmlspecialchars($title) . '";
                // Auto-print dialog when page loads
                window.onload = function() {
                    // Uncomment this line to automatically show print dialog
                    // window.print();
                };
            </script>
        </body>
        </html>';
        
        // Get the contents
        $html = ob_get_clean();
        
        // Output HTML
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        exit;
    }
    
    /**
     * Sanitize a filename
     */
    private static function sanitizeFilename($filename) {
        $filename = preg_replace('/[^\w\-\.]/', '_', $filename);
        $filename = preg_replace('/_+/', '_', $filename);
        return $filename;
    }
}
?>
