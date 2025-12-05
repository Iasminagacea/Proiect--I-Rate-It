<?php
require_once '../config/config.php';
include '../view/header.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ../../frontend/index.php');
    exit;
}

$message = '';
$error = '';

// Handle entity deletion
if (isset($_POST['delete_entity']) && isset($_POST['entity_id'])) {
    $entityId = intval($_POST['entity_id']);
    
    try {
        // Begin transaction
        $conn->beginTransaction();
        
        // Delete reviews first due to foreign key constraints
        $stmt = $conn->prepare("DELETE FROM reviews WHERE entity_id = ?");
        $stmt->execute([$entityId]);
        
        // Then delete the entity
        $stmt = $conn->prepare("DELETE FROM entities WHERE id = ?");
        $stmt->execute([$entityId]);
        
        // Commit transaction
        $conn->commit();
        
        $message = "Entity and associated reviews deleted successfully!";
    } catch(PDOException $e) {
        // Rollback transaction on error
        $conn->rollBack();
        $error = "Failed to delete entity: " . $e->getMessage();
    }
}

// Get all entities with average rating
try {
    $stmt = $conn->prepare("SELECT e.id, e.name, e.category, e.description, 
                            COALESCE(ROUND(AVG(r.rating)::numeric, 1), 0) as avg_rating,
                            COUNT(r.id) as review_count
                            FROM entities e
                            LEFT JOIN reviews r ON e.id = r.entity_id
                            GROUP BY e.id
                            ORDER BY e.name");
    $stmt->execute();
    $entities = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "Error fetching entities: " . $e->getMessage();
    $entities = [];
}

// Get categories for filtering
try {
    $stmt = $conn->prepare("SELECT DISTINCT category FROM entities ORDER BY category");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch(PDOException $e) {
    $categories = [];
}
?>

<div class="container">
    <h1>Admin - Manage Entities</h1>
    
    <?php if (!empty($message)): ?>
        <div class="success-message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="error-message"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <div class="admin-controls">
        <a href="../../frontend/add-entity.html" class="btn add-btn">Add New Entity</a>
        <a href="../../frontend/import.php" class="btn import-btn">Import Entities</a>
    </div>
    
    <div class="filter-section">
        <h3>Filter Entities</h3>
        <div class="filter-controls">
            <div class="filter-group">
                <label for="filter-category">Category:</label>
                <select id="filter-category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= htmlspecialchars($category) ?>"><?= htmlspecialchars($category) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <label for="filter-name">Name:</label>
                <input type="text" id="filter-name" placeholder="Search by name...">
            </div>
            
            <div class="filter-group">
                <label for="filter-rating">Min Rating:</label>
                <select id="filter-rating">
                    <option value="">Any Rating</option>
                    <option value="4">4+ Stars</option>
                    <option value="3">3+ Stars</option>
                    <option value="2">2+ Stars</option>
                    <option value="1">1+ Stars</option>
                </select>
            </div>
        </div>
    </div>
    
    <div class="entities-table-container">
        <table class="entities-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th>Avg. Rating</th>
                    <th>Reviews</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($entities)): ?>
                    <tr>
                        <td colspan="7" class="no-data">No entities found</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($entities as $entity): ?>
                        <tr data-category="<?= htmlspecialchars($entity['category']) ?>" data-rating="<?= htmlspecialchars($entity['avg_rating']) ?>">
                            <td><?= htmlspecialchars($entity['id']) ?></td>
                            <td><?= htmlspecialchars($entity['name']) ?></td>
                            <td><?= htmlspecialchars($entity['category']) ?></td>
                            <td class="description-cell">
                                <?= htmlspecialchars(substr($entity['description'], 0, 100)) ?>
                                <?= strlen($entity['description']) > 100 ? '...' : '' ?>
                            </td>
                            <td>
                                <?php if ($entity['avg_rating'] > 0): ?>
                                    <div class="star-rating">
                                        <?= htmlspecialchars($entity['avg_rating']) ?>
                                        <span class="stars">★</span>
                                    </div>
                                <?php else: ?>
                                    <span class="no-rating">No ratings</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($entity['review_count']) ?></td>
                            <td class="actions-cell">
                                <a href="../../frontend/entity-detail.php?id=<?= htmlspecialchars($entity['id']) ?>" class="btn view-btn" title="View">👁️</a>
                                <form method="post" class="delete-form" onsubmit="return confirm('Are you sure you want to delete this entity? This will also delete all associated reviews.');">
                                    <input type="hidden" name="entity_id" value="<?= htmlspecialchars($entity['id']) ?>">
                                    <button type="submit" name="delete_entity" class="btn delete-btn" title="Delete">🗑️</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterCategory = document.getElementById('filter-category');
    const filterName = document.getElementById('filter-name');
    const filterRating = document.getElementById('filter-rating');
    const tableRows = document.querySelectorAll('.entities-table tbody tr:not(.no-data)');
    
    function applyFilters() {
        const categoryValue = filterCategory.value.toLowerCase();
        const nameValue = filterName.value.toLowerCase();
        const ratingValue = parseFloat(filterRating.value) || 0;
        
        tableRows.forEach(row => {
            const category = row.getAttribute('data-category').toLowerCase();
            const name = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
            const rating = parseFloat(row.getAttribute('data-rating')) || 0;
            
            const categoryMatch = !categoryValue || category === categoryValue;
            const nameMatch = !nameValue || name.includes(nameValue);
            const ratingMatch = rating >= ratingValue;
            
            if (categoryMatch && nameMatch && ratingMatch) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    
    filterCategory.addEventListener('change', applyFilters);
    filterName.addEventListener('input', applyFilters);
    filterRating.addEventListener('change', applyFilters);
});
</script>

<style>
    .container {
        max-width: 1200px;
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
    
    .admin-controls {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }
    
    .btn {
        padding: 8px 15px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        text-decoration: none;
        font-size: 14px;
        display: inline-block;
    }
    
    .add-btn {
        background-color: #4CAF50;
        color: white;
    }
    
    .import-btn {
        background-color: #2196F3;
        color: white;
    }
    
    .export-btn {
        background-color: #ff9800;
        color: white;
    }
    
    .view-btn, .edit-btn, .delete-btn {
        padding: 5px;
        margin: 0 2px;
    }
    
    .delete-form {
        display: inline;
    }
    
    .filter-section {
        margin-bottom: 20px;
        padding: 15px;
        border: 1px solid #ddd;
        border-radius: 4px;
        background-color: #f9f9f9;
    }
    
    .filter-controls {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
    }
    
    .filter-group {
        flex: 1;
        min-width: 200px;
    }
    
    .filter-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: bold;
    }
    
    .filter-group select,
    .filter-group input {
        width: 100%;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
    }
    
    .entities-table-container {
        overflow-x: auto;
    }
    
    .entities-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .entities-table th,
    .entities-table td {
        padding: 10px;
        border: 1px solid #ddd;
        text-align: left;
    }
    
    .entities-table th {
        background-color: #f2f2f2;
        font-weight: bold;
    }
    
    .entities-table tr:nth-child(even) {
        background-color: #f9f9f9;
    }
    
    .entities-table tr:hover {
        background-color: #f1f1f1;
    }
    
    .description-cell {
        max-width: 300px;
    }
    
    .no-data {
        text-align: center;
        padding: 20px;
        font-style: italic;
        color: #777;
    }
    
    .star-rating {
        display: flex;
        align-items: center;
    }
    
    .stars {
        color: gold;
        margin-left: 5px;
    }
    
    .no-rating {
        color: #999;
        font-style: italic;
    }
    
    .actions-cell {
        white-space: nowrap;
    }
    
    /* Responsive styles */
    @media (max-width: 768px) {
        .filter-group {
            min-width: 100%;
        }
        
        .description-cell {
            max-width: 150px;
        }
        
        .entities-table th:nth-child(4),
        .entities-table td:nth-child(4) {
            display: none;
        }
    }
</style>

<?php include '../view/footer.php'; ?>