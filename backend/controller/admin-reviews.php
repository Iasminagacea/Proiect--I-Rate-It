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



// Get all reviews with entity information
try {
    $stmt = $conn->prepare("SELECT r.id, r.entity_id, e.name as entity_name, r.reviewer_name, 
                           r.rating, r.review_text, r.pros, r.cons, r.review_date, 
                           u.username as user_username
                           FROM reviews r
                           JOIN entities e ON r.entity_id = e.id
                           LEFT JOIN users u ON r.user_id = u.id
                           ORDER BY r.review_date DESC");
    $stmt->execute();
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "Error fetching reviews: " . $e->getMessage();
    $reviews = [];
}

// Get entities for filtering
try {
    $stmt = $conn->prepare("SELECT id, name FROM entities ORDER BY name");
    $stmt->execute();
    $entities = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $entities = [];
}
?>

<div class="container">
    <h1>Admin - Manage Reviews</h1>
    
    <?php if (!empty($message)): ?>
        <div class="success-message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="error-message"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <div class="admin-controls">
        <a href="../../frontend/import.php" class="btn import-btn">Import Reviews</a>
    </div>
    
    <div class="filter-section">
        <h3>Filter Reviews</h3>
        <div class="filter-controls">
            <div class="filter-group">
                <label for="filter-entity">Entity:</label>
                <select id="filter-entity">
                    <option value="">All Entities</option>
                    <?php foreach ($entities as $entity): ?>
                        <option value="<?= htmlspecialchars($entity['id']) ?>"><?= htmlspecialchars($entity['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <label for="filter-rating">Rating:</label>
                <select id="filter-rating">
                    <option value="">Any Rating</option>
                    <option value="5">5 Stars</option>
                    <option value="4">4 Stars</option>
                    <option value="3">3 Stars</option>
                    <option value="2">2 Stars</option>
                    <option value="1">1 Star</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label for="filter-reviewer">Reviewer:</label>
                <input type="text" id="filter-reviewer" placeholder="Search by reviewer name...">
            </div>
        </div>
    </div>
    
    <div class="reviews-table-container">
        <table class="reviews-table">
            <thead>                <tr>
                    <th>ID</th>
                    <th>Entity</th>
                    <th>Reviewer</th>
                    <th>Rating</th>
                    <th>Review Text</th>
                    <th>Pros/Cons</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reviews)): ?>
                    <tr>
                        <td colspan="7" class="no-data">No reviews found</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($reviews as $review): ?>
                        <tr data-entity-id="<?= htmlspecialchars($review['entity_id']) ?>" data-rating="<?= htmlspecialchars($review['rating']) ?>">
                            <td><?= htmlspecialchars($review['id']) ?></td>
                            <td>
                                <a href="../../frontend/entity-detail.php?id=<?= htmlspecialchars($review['entity_id']) ?>">
                                    <?= htmlspecialchars($review['entity_name']) ?>
                                </a>
                            </td>
                            <td>
                                <?php if (!empty($review['user_username'])): ?>
                                    <span title="Registered User"><?= htmlspecialchars($review['user_username']) ?></span>
                                <?php else: ?>
                                    <?= htmlspecialchars($review['reviewer_name']) ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="star-rating">
                                    <?= htmlspecialchars($review['rating']) ?>
                                    <span class="stars"><?= str_repeat('★', intval($review['rating'])) ?></span>
                                </div>
                            </td>
                            <td class="review-text-cell">
                                <?= htmlspecialchars(substr($review['review_text'], 0, 100)) ?>
                                <?= strlen($review['review_text']) > 100 ? '...' : '' ?>
                            </td>
                            <td class="pros-cons-cell">
                                <?php if (!empty($review['pros'])): ?>
                                    <div class="pros"><strong>Pros:</strong> <?= htmlspecialchars(substr($review['pros'], 0, 50)) ?><?= strlen($review['pros']) > 50 ? '...' : '' ?></div>
                                <?php endif; ?>
                                <?php if (!empty($review['cons'])): ?>
                                    <div class="cons"><strong>Cons:</strong> <?= htmlspecialchars(substr($review['cons'], 0, 50)) ?><?= strlen($review['cons']) > 50 ? '...' : '' ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars(date('Y-m-d', strtotime($review['review_date']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterEntity = document.getElementById('filter-entity');
    const filterRating = document.getElementById('filter-rating');
    const filterReviewer = document.getElementById('filter-reviewer');
    const tableRows = document.querySelectorAll('.reviews-table tbody tr:not(.no-data)');
    
    function applyFilters() {
        const entityValue = filterEntity.value;
        const ratingValue = filterRating.value;
        const reviewerValue = filterReviewer.value.toLowerCase();
        
        tableRows.forEach(row => {
            const entityId = row.getAttribute('data-entity-id');
            const rating = row.getAttribute('data-rating');
            const reviewer = row.querySelector('td:nth-child(3)').textContent.toLowerCase();
            
            const entityMatch = !entityValue || entityId === entityValue;
            const ratingMatch = !ratingValue || rating === ratingValue;
            const reviewerMatch = !reviewerValue || reviewer.includes(reviewerValue);
            
            if (entityMatch && ratingMatch && reviewerMatch) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    
    filterEntity.addEventListener('change', applyFilters);
    filterRating.addEventListener('change', applyFilters);
    filterReviewer.addEventListener('input', applyFilters);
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
    
    .import-btn {
        background-color: #2196F3;
        color: white;
    }
    
    .export-btn {
        background-color: #ff9800;
        color: white;
    }
    
    .edit-btn, .delete-btn {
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
    
    .reviews-table-container {
        overflow-x: auto;
    }
    
    .reviews-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .reviews-table th,
    .reviews-table td {
        padding: 10px;
        border: 1px solid #ddd;
        text-align: left;
    }
    
    .reviews-table th {
        background-color: #f2f2f2;
        font-weight: bold;
    }
    
    .reviews-table tr:nth-child(even) {
        background-color: #f9f9f9;
    }
    
    .reviews-table tr:hover {
        background-color: #f1f1f1;
    }
    
    .review-text-cell {
        max-width: 250px;
    }
    
    .pros-cons-cell {
        max-width: 200px;
    }
    
    .pros {
        color: #4CAF50;
        margin-bottom: 5px;
    }
    
    .cons {
        color: #f44336;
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
    
    .actions-cell {
        white-space: nowrap;
    }
    
    /* Responsive styles */
    @media (max-width: 768px) {
        .filter-group {
            min-width: 100%;
        }
        
        .reviews-table th:nth-child(5),
        .reviews-table td:nth-child(5),
        .reviews-table th:nth-child(6),
        .reviews-table td:nth-child(6) {
            display: none;
        }
    }
</style>

<?php include '../view/footer.php'; ?>