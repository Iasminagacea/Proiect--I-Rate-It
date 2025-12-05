<?php
$host = 'localhost';
$port = '5432';
$dbname = 'EntityManagement';
$user = 'postgres';
$password = '123456';

$dsn = "pgsql:host=$host;port=$port;dbname=$dbname;user=$user;password=$password";

try {
    $conn = new PDO($dsn);
    
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $sql = "CREATE TABLE IF NOT EXISTS entities (
        id SERIAL PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        category VARCHAR(50) NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    
    $sql = "CREATE TABLE IF NOT EXISTS reviews (
        id SERIAL PRIMARY KEY,
        entity_id INTEGER NOT NULL,
        reviewer_name VARCHAR(100) NOT NULL,
        rating INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
        review_text TEXT,
        pros TEXT,
        cons TEXT,
        review_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (entity_id) REFERENCES entities (id) ON DELETE CASCADE
    )";
    $conn->exec($sql);
    
    $result = $conn->query("SELECT COUNT(*) FROM entities");
    $count = $result->fetchColumn();
    
    if ($count == 0) {
        $entities = [
            ['Spitalul Județean Cluj', 'institutie', 'Spital public cu multiple specialități medicale, oferind servicii de îngrijire medicală de calitate pentru comunitatea din Cluj-Napoca și împrejurimi.'],
            ['Dr. Popescu Maria', 'profesie', 'Medic primar cardiologie'],
            ['iPhone 14 Pro', 'produs', 'Smartphone Apple cu cameră avansată']
        ];
        
        $stmt = $conn->prepare("INSERT INTO entities (name, category, description) VALUES (?, ?, ?)");
        
        foreach ($entities as $entity) {
            $stmt->execute($entity);
            $entityId = $conn->lastInsertId();
            
            if ($entityId == 1) {
                $reviews = [
                    [$entityId, 'Ioan Popescu', 5, 'Servicii medicale excelente, personal foarte atent și profesionist. Recomand cu încredere.', 'Personal calificat, echipamente moderne', 'Timpi de așteptare lungi'],
                    [$entityId, 'Maria Ionescu', 3, 'Calitate bună a serviciilor, dar ar putea fi îmbunătățite condițiile de spitalizare.', 'Medici buni', 'Condiții de spitalizare']
                ];
                
                $reviewStmt = $conn->prepare("INSERT INTO reviews (entity_id, reviewer_name, rating, review_text, pros, cons) VALUES (?, ?, ?, ?, ?, ?)");
                
                foreach ($reviews as $review) {
                    $reviewStmt->execute($review);
                }
            }
        }
    }
    
    echo "Database setup completed successfully.<br>";
    
} catch(PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
?>
