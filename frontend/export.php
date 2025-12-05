<?php
require_once '../backend/config/config.php';
require_once 'pdf.php';

$exportType = isset($_GET['type']) ? $_GET['type'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$format = isset($_GET['format']) ? strtolower($_GET['format']) : 'csv';

if ($format !== 'csv' && $format !== 'pdf') {
    header('HTTP/1.1 400 Bad Request');
    echo "Invalid format. Supported formats: csv, pdf";
    exit;
}

try {
    if ($exportType === 'toprated') {
        $title = "Top cele mai apreciate entități";
        $stmt = $conn->prepare("SELECT e.id, e.name, e.category, e.description, 
                                ROUND(AVG(r.rating)::numeric, 1) as avg_rating,
                                COUNT(r.id) as review_count
                                FROM entities e
                                JOIN reviews r ON e.id = r.entity_id
                                GROUP BY e.id
                                HAVING COUNT(r.id) > 0
                                ORDER BY avg_rating DESC, review_count DESC
                                LIMIT 3");
        $stmt->execute();    } elseif ($exportType === 'disliked') {
        $title = "Top cele mai puțin apreciate entități";
        $stmt = $conn->prepare("SELECT e.id, e.name, e.category, e.description, 
                                COALESCE(ROUND(AVG(r.rating)::numeric, 1), 0) as avg_rating,
                                COUNT(r.id) as review_count
                                FROM entities e
                                LEFT JOIN reviews r ON e.id = r.entity_id
                                GROUP BY e.id
                                HAVING COALESCE(AVG(r.rating), 0) < 2.0
                                ORDER BY avg_rating ASC, review_count DESC
                                LIMIT 3");
        $stmt->execute();
    } elseif (!empty($category)) {
        $title = "Entități din categoria: " . ucfirst($category);
        $stmt = $conn->prepare("SELECT e.name, e.category, e.description, 
                                COALESCE(ROUND(AVG(r.rating)::numeric, 1), 0) as avg_rating,
                                COUNT(r.id) as review_count
                                FROM entities e
                                LEFT JOIN reviews r ON e.id = r.entity_id
                                WHERE e.category = ?
                                GROUP BY e.id
                                ORDER BY avg_rating DESC, e.name");
        $stmt->execute([$category]);
    } else {
        header('HTTP/1.1 400 Bad Request');
        echo "Invalid export type. Supported types: toprated, disliked, or specific category";
        exit;
    }
    
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($data)) {
        header('HTTP/1.1 404 Not Found');
        echo "No data available for export";
        exit;
    }
    
    foreach ($data as &$row) {
        $row['category'] = ucfirst($row['category']);
    }
    
    if ($format === 'csv') {
        exportCSV($data, $title);
    } else {
        exportPDF($data, $title);
    }
    
} catch(PDOException $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo "Error: " . $e->getMessage();
    exit;
}

function exportCSV($data, $title) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . sanitizeFilename($title) . '_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    fputcsv($output, ["# " . $title . " - Exportat la " . date('Y-m-d H:i:s')]);
    
    fputcsv($output, ['Denumire', 'Categorie', 'Descriere', 'Rating Mediu', 'Număr Evaluări']);
    
    foreach ($data as $row) {
        fputcsv($output, [
            $row['name'],
            $row['category'],
            $row['description'],
            $row['avg_rating'],
            $row['review_count']
        ]);
    }
    
    fclose($output);
    exit;
}

function exportPDF($data, $title) {
    $headers = ['Denumire', 'Categorie', 'Rating Mediu', 'Număr Evaluări'];
    
    $pdfData = [];
    foreach ($data as $row) {
        $pdfData[] = [
            $row['name'],
            $row['category'],
            $row['avg_rating'],
            $row['review_count']
        ];
    }
    
    SimplePDFGenerator::generatePDF($pdfData, $title, $headers);
}

function sanitizeFilename($filename) {
    $filename = preg_replace('/[^\w\-\.]/', '_', $filename);
    $filename = preg_replace('/_+/', '_', $filename);
    return $filename;
}
?>
