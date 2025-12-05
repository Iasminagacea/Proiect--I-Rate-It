<?php
require_once '../backend/config/config.php';

$feedType = isset($_GET['type']) ? $_GET['type'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$download = isset($_GET['download']) ? (bool)$_GET['download'] : false;

try {    if ($feedType === 'toprated') {
        $title = "IRI - Top cele mai apreciate entități";
        $description = "Cele mai apreciate entități evaluate de utilizatorii IRI - I Rate It!";
        $stmt = $conn->prepare("SELECT e.id, e.name, e.category, e.description, 
                                ROUND(AVG(r.rating)::numeric, 1) as avg_rating,
                                COUNT(r.id) as review_count,
                                MAX(r.review_date) as last_review_date
                                FROM entities e
                                JOIN reviews r ON e.id = r.entity_id
                                GROUP BY e.id
                                HAVING COUNT(r.id) > 0
                                ORDER BY avg_rating DESC, review_count DESC
                                LIMIT 3");
        $stmt->execute();} elseif ($feedType === 'disliked') {
        $title = "IRI - Top cele mai puțin apreciate entități";
        $description = "Cele mai puțin apreciate entități evaluate de utilizatorii IRI - I Rate It!";
        $stmt = $conn->prepare("SELECT e.id, e.name, e.category, e.description, 
                                COALESCE(ROUND(AVG(r.rating)::numeric, 1), 0) as avg_rating,
                                COUNT(r.id) as review_count,
                                MAX(r.review_date) as last_review_date
                                FROM entities e
                                LEFT JOIN reviews r ON e.id = r.entity_id
                                GROUP BY e.id
                                HAVING COALESCE(AVG(r.rating), 0) < 2.0
                                ORDER BY avg_rating ASC, review_count DESC
                                LIMIT 3");
        $stmt->execute();
    } elseif (!empty($category)) {
        $title = "IRI - Entități din categoria: " . ucfirst($category);
        $description = "Entități din categoria " . ucfirst($category) . " evaluate de utilizatorii IRI - I Rate It!";
        $stmt = $conn->prepare("SELECT e.id, e.name, e.category, e.description, 
                                COALESCE(ROUND(AVG(r.rating)::numeric, 1), 0) as avg_rating,
                                COUNT(r.id) as review_count,
                                MAX(r.review_date) as last_review_date
                                FROM entities e
                                LEFT JOIN reviews r ON e.id = r.entity_id
                                WHERE e.category = ?
                                GROUP BY e.id
                                ORDER BY avg_rating DESC, e.name
                                LIMIT 20");
        $stmt->execute([$category]);
    } else {
        $title = "IRI - Cele mai recente entități evaluate";
        $description = "Cele mai recente entități evaluate de utilizatorii IRI - I Rate It!";
        $stmt = $conn->prepare("SELECT e.id, e.name, e.category, e.description, 
                                COALESCE(ROUND(AVG(r.rating)::numeric, 1), 0) as avg_rating,
                                COUNT(r.id) as review_count,
                                MAX(r.review_date) as last_review_date
                                FROM entities e
                                LEFT JOIN reviews r ON e.id = r.entity_id
                                GROUP BY e.id
                                ORDER BY last_review_date DESC NULLS LAST
                                LIMIT 20");
        $stmt->execute();
    }
      $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($download) {
        $filename = '';
        if ($feedType === 'toprated') {
            $filename = 'top-cele-mai-apreciate-entitati';
        } elseif ($feedType === 'disliked') {
            $filename = 'top-cele-mai-putin-apreciate-entitati';
        } elseif (!empty($category)) {
            $filename = 'entitati-din-categoria-' . $category;
        } else {
            $filename = 'cele-mai-recente-entitati';
        }
        $filename .= '-' . date('Ymd') . '.txt';
        
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
    } else {
        header('Content-Type: application/rss+xml; charset=utf-8');
    }
     if ($download) {
        $output = $title . "\n";
        $output .= str_repeat("=", strlen($title)) . "\n\n";
        $output .= $description . "\n";
        $output .= "Data publicării: " . date('d M Y H:i:s') . "\n\n";
        
        foreach ($items as $item) {
            $output .= htmlspecialchars($item['name']) . " (" . number_format($item['avg_rating'], 1) . "/5)\n";
            $output .= "-----------------------------------------------\n";
            $output .= "Categorie: " . ucfirst(htmlspecialchars($item['category'])) . "\n";
            $output .= "Rating: " . number_format($item['avg_rating'], 1) . "/5 (" . $item['review_count'] . " evaluări)\n";
            $output .= "Descriere: " . htmlspecialchars($item['description']) . "\n";
            $pubDate = !empty($item['last_review_date']) ? date('d M Y H:i:s', strtotime($item['last_review_date'])) : date('d M Y H:i:s');
            $output .= "Publicat: " . $pubDate . "\n\n";
        }
        
        echo $output;
    } else {
        $rss = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $rss .= '<rss version="2.0">' . "\n";
        $rss .= '<channel>' . "\n";
        $rss .= '<title>' . htmlspecialchars($title) . '</title>' . "\n";
        $rss .= '<link>http://' . $_SERVER['HTTP_HOST'] . '</link>' . "\n";
        $rss .= '<description>' . htmlspecialchars($description) . '</description>' . "\n";
        $rss .= '<language>ro-ro</language>' . "\n";
        $rss .= '<pubDate>' . date('r') . '</pubDate>' . "\n";
        
        foreach ($items as $item) {
            $itemTitle = htmlspecialchars($item['name']) . ' (' . number_format($item['avg_rating'], 1) . '/5)';
            $itemLink = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/entity-detail.php?id=' . $item['id'];
            $itemDescription = 'Categorie: ' . ucfirst(htmlspecialchars($item['category'])) . '<br>';
            $itemDescription .= 'Rating: ' . number_format($item['avg_rating'], 1) . '/5 (' . $item['review_count'] . ' evaluări)<br>';
            $itemDescription .= 'Descriere: ' . htmlspecialchars($item['description']);
            
            $pubDate = !empty($item['last_review_date']) ? date('r', strtotime($item['last_review_date'])) : date('r');
            
            $rss .= '<item>' . "\n";
            $rss .= '<title>' . $itemTitle . '</title>' . "\n";
            $rss .= '<link>' . $itemLink . '</link>' . "\n";
            $rss .= '<description><![CDATA[' . $itemDescription . ']]></description>' . "\n";
            $rss .= '<pubDate>' . $pubDate . '</pubDate>' . "\n";
            $rss .= '<guid>' . $itemLink . '</guid>' . "\n";
            $rss .= '</item>' . "\n";
        }
        
        $rss .= '</channel>' . "\n";
        $rss .= '</rss>';
        
        echo $rss;
    }
    
} catch(PDOException $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo "Error: " . $e->getMessage();
    exit;
}
?>
