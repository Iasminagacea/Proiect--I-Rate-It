<?php
require_once '../backend/config/config.php';
include '../backend/view/header.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: index.php');
    exit;
}

$message = '';
$error = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $importType = $_POST['import_type'] ?? '';
    $dataType = $_POST['data_type'] ?? '';
    
    // Validate import type
    if ($importType !== 'csv' && $importType !== 'json') {
        $error = "Invalid import type. Please select CSV or JSON.";
    }
    // Validate data type
    else if ($dataType !== 'entities' && $dataType !== 'reviews') {
        $error = "Invalid data type. Please select Entities or Reviews.";
    }
    // Process file upload
    else if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
        $error = "File upload failed: " . ($_FILES['import_file']['error'] ?? 'Unknown error');
    }
    else {
        $tmpFile = $_FILES['import_file']['tmp_name'];
        $fileType = $_FILES['import_file']['type'];
        
        try {
            if ($importType === 'csv') {
                if ($dataType === 'entities') {
                    importEntitiesFromCsv($tmpFile, $conn);
                } else {
                    importReviewsFromCsv($tmpFile, $conn);
                }
            } else { // json
                if ($dataType === 'entities') {
                    importEntitiesFromJson($tmpFile, $conn);
                } else {
                    importReviewsFromJson($tmpFile, $conn);
                }
            }
            $message = "Data imported successfully!";
        } catch (Exception $e) {
            $error = "Import failed: " . $e->getMessage();
        }
    }
}

function importEntitiesFromCsv($file, $conn) {
    $handle = fopen($file, 'r');
    if (!$handle) {
        throw new Exception("Could not open CSV file");
    }
    
    // Skip header row
    $header = fgetcsv($handle);
    if (!$header || count($header) < 3) {
        throw new Exception("Invalid CSV format: header row missing or incomplete");
    }
    
    $conn->beginTransaction();
    try {
        $stmt = $conn->prepare("INSERT INTO entities (name, category, description) VALUES (?, ?, ?)");
        
        while (($data = fgetcsv($handle)) !== false) {
            if (count($data) >= 3) {
                $stmt->execute([
                    trim($data[0]), // name
                    trim($data[1]), // category
                    trim($data[2])  // description
                ]);
            }
        }
        
        $conn->commit();
        fclose($handle);
    } catch (Exception $e) {
        $conn->rollBack();
        fclose($handle);
        throw $e;
    }
}

function importReviewsFromCsv($file, $conn) {
    $handle = fopen($file, 'r');
    if (!$handle) {
        throw new Exception("Could not open CSV file");
    }
    
    // Skip header row
    $header = fgetcsv($handle);
    if (!$header || count($header) < 6) {
        throw new Exception("Invalid CSV format: header row missing or incomplete");
    }
    
    $conn->beginTransaction();
    try {
        $stmt = $conn->prepare("INSERT INTO reviews (entity_id, reviewer_name, rating, review_text, pros, cons) 
                               VALUES (?, ?, ?, ?, ?, ?)");
        
        while (($data = fgetcsv($handle)) !== false) {
            if (count($data) >= 6) {
                // Validate entity exists
                $checkStmt = $conn->prepare("SELECT COUNT(*) FROM entities WHERE id = ?");
                $checkStmt->execute([trim($data[0])]);
                if ($checkStmt->fetchColumn() == 0) {
                    throw new Exception("Entity with ID {$data[0]} does not exist");
                }
                
                // Validate rating
                $rating = intval(trim($data[2]));
                if ($rating < 1 || $rating > 5) {
                    throw new Exception("Invalid rating value: {$rating}. Must be between 1 and 5.");
                }
                
                $stmt->execute([
                    trim($data[0]), // entity_id
                    trim($data[1]), // reviewer_name
                    $rating,        // rating
                    trim($data[3]), // review_text
                    trim($data[4]), // pros
                    trim($data[5])  // cons
                ]);
            }
        }
        
        $conn->commit();
        fclose($handle);
    } catch (Exception $e) {
        $conn->rollBack();
        fclose($handle);
        throw $e;
    }
}

function importEntitiesFromJson($file, $conn) {
    $json = file_get_contents($file);
    if (!$json) {
        throw new Exception("Could not read JSON file");
    }
    
    $data = json_decode($json, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Invalid JSON format: " . json_last_error_msg());
    }
    
    if (!is_array($data)) {
        throw new Exception("Invalid JSON format: root element must be an array");
    }
    
    $conn->beginTransaction();
    try {
        $stmt = $conn->prepare("INSERT INTO entities (name, category, description) VALUES (?, ?, ?)");
        
        foreach ($data as $entity) {
            if (!isset($entity['name']) || !isset($entity['category'])) {
                throw new Exception("Invalid entity data: name and category are required");
            }
            
            $stmt->execute([
                $entity['name'],
                $entity['category'],
                $entity['description'] ?? ''
            ]);
        }
        
        $conn->commit();
    } catch (Exception $e) {
        $conn->rollBack();
        throw $e;
    }
}

function importReviewsFromJson($file, $conn) {
    $json = file_get_contents($file);
    if (!$json) {
        throw new Exception("Could not read JSON file");
    }
    
    $data = json_decode($json, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Invalid JSON format: " . json_last_error_msg());
    }
    
    if (!is_array($data)) {
        throw new Exception("Invalid JSON format: root element must be an array");
    }
    
    $conn->beginTransaction();
    try {
        $stmt = $conn->prepare("INSERT INTO reviews (entity_id, reviewer_name, rating, review_text, pros, cons) 
                               VALUES (?, ?, ?, ?, ?, ?)");
        
        foreach ($data as $review) {
            if (!isset($review['entity_id']) || !isset($review['reviewer_name']) || !isset($review['rating'])) {
                throw new Exception("Invalid review data: entity_id, reviewer_name, and rating are required");
            }
            
            // Validate entity exists
            $checkStmt = $conn->prepare("SELECT COUNT(*) FROM entities WHERE id = ?");
            $checkStmt->execute([$review['entity_id']]);
            if ($checkStmt->fetchColumn() == 0) {
                throw new Exception("Entity with ID {$review['entity_id']} does not exist");
            }
            
            // Validate rating
            $rating = intval($review['rating']);
            if ($rating < 1 || $rating > 5) {
                throw new Exception("Invalid rating value: {$rating}. Must be between 1 and 5.");
            }
            
            $stmt->execute([
                $review['entity_id'],
                $review['reviewer_name'],
                $rating,
                $review['review_text'] ?? '',
                $review['pros'] ?? '',
                $review['cons'] ?? ''
            ]);
        }
        
        $conn->commit();
    } catch (Exception $e) {
        $conn->rollBack();
        throw $e;
    }
}
?>

<div class="container">
    <h1>Import Data</h1>
    
    <?php if (!empty($message)): ?>
        <div class="success-message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="error-message"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <div class="import-section">
        <h2>Import Data from CSV or JSON</h2>
        
        <form action="import.php" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="import_type">Import Format:</label>
                <select name="import_type" id="import_type" required>
                    <option value="">Select format</option>
                    <option value="csv">CSV</option>
                    <option value="json">JSON</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="data_type">Data Type:</label>
                <select name="data_type" id="data_type" required>
                    <option value="">Select data type</option>
                    <option value="entities">Entities</option>
                    <option value="reviews">Reviews</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="import_file">File to Import:</label>
                <input type="file" name="import_file" id="import_file" required>
            </div>
            
            <div class="form-group">
                <input type="submit" value="Import" class="btn">
            </div>
        </form>
    </div>
    
    <div class="template-section">
        <h2>Download Templates</h2>
        <p>Download template files to see the expected format:</p>
        
        <div class="template-links">
            <h3>Entity Templates:</h3>
            <ul>
                <li><a href="templates/entities_template.csv" download>Entity CSV Template</a></li>
                <li><a href="templates/entities_template.json" download>Entity JSON Template</a></li>
            </ul>
            
            <h3>Review Templates:</h3>
            <ul>
                <li><a href="templates/reviews_template.csv" download>Review CSV Template</a></li>
                <li><a href="templates/reviews_template.json" download>Review JSON Template</a></li>
            </ul>
        </div>
    </div>
</div>

<style>
    .container {
        max-width: 800px;
        margin: 0 auto;
        padding: 20px;
    }
    
    .success-message {
        padding: 10px;
        background-color: #dff0d8;
        border: 1px solid #d6e9c6;
        color: #3c763d;
        margin-bottom: 20px;
        border-radius: 4px;
    }
    
    .error-message {
        padding: 10px;
        background-color: #f2dede;
        border: 1px solid #ebccd1;
        color: #a94442;
        margin-bottom: 20px;
        border-radius: 4px;
    }
    
    .form-group {
        margin-bottom: 15px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: bold;
    }
    
    .form-group select,
    .form-group input[type="file"] {
        width: 100%;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
    }
    
    .btn {
        padding: 10px 15px;
        background-color: #4CAF50;
        color: white;
        border: none;
        border-radius: 4px;
        cursor: pointer;
    }
    
    .btn:hover {
        background-color: #45a049;
    }
    
    .import-section,
    .template-section {
        margin-bottom: 30px;
        padding: 20px;
        border: 1px solid #ddd;
        border-radius: 4px;
    }
    
    .template-links ul {
        list-style-type: none;
        padding-left: 0;
    }
    
    .template-links ul li {
        margin-bottom: 10px;
    }
    
    .template-links a {
        color: #337ab7;
        text-decoration: none;
    }
    
    .template-links a:hover {
        text-decoration: underline;
    }
</style>

<?php include '../backend/view/footer.php'; ?>
