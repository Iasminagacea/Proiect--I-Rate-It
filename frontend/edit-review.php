<?php
require_once '../backend/config/config.php';
require_once 'language_filter.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

$review_id = $_GET['id'] ?? null;

if (!$review_id || !is_numeric($review_id)) {
    header('Location: profile.html');
    exit;
}

// Check if review belongs to user
try {
    $stmt = $conn->prepare("SELECT entity_id FROM reviews WHERE id = ? AND user_id = ?");
    $stmt->execute([$review_id, $_SESSION['user_id']]);
    $review = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$review) {
        $_SESSION['error_message'] = 'Nu puteți edita această recenzie.';
        header('Location: profile.html');
        exit;
    }
    
    // Review belongs to user, continue with edit form
    
} catch(PDOException $e) {
    $_SESSION['error_message'] = 'Eroare la verificarea recenziei.';
    header('Location: profile.html');
    exit;
}

$user_id = $_SESSION['user_id'];
$formSubmitted = false;
$formError = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
    $review_text = isset($_POST['review']) ? trim($_POST['review']) : '';
    $pros = isset($_POST['pros']) ? trim($_POST['pros']) : '';
    $cons = isset($_POST['cons']) ? trim($_POST['cons']) : '';
    
    // Check for inappropriate language
    $checkReviewText = checkInappropriateLanguage($review_text);
    $checkPros = checkInappropriateLanguage($pros);
    $checkCons = checkInappropriateLanguage($cons);
    
    $hasInappropriateLanguage = $checkReviewText['contains_inappropriate'] || 
                                $checkPros['contains_inappropriate'] || 
                                $checkCons['contains_inappropriate'];
    
    if ($rating < 1 || $rating > 5) {
        $formError = 'Vă rugăm să selectați un rating valid (1-5).';
    } elseif (empty($review_text)) {
        $formError = 'Vă rugăm să introduceți o recenzie.';
    } elseif (empty($pros)) {
        $formError = 'Vă rugăm să menționați cel puțin un punct forte.';
    } elseif (empty($cons)) {
        $formError = 'Vă rugăm să menționați cel puțin un punct slab.';
    } elseif ($hasInappropriateLanguage) {
        $formError = 'Recenzia conține limbaj nepotrivit sau ofensator. Vă rugăm să reformulați.';
    } else {
        try {
            $stmt = $conn->prepare("UPDATE reviews SET rating = ?, review_text = ?, pros = ?, cons = ? 
                                    WHERE id = ? AND user_id = ?");
            $stmt->execute([$rating, $review_text, $pros, $cons, $review_id, $user_id]);
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['success_message'] = 'Recenzia a fost actualizată cu succes!';
                header('Location: profile.php');
                exit;
            } else {
                $formError = 'Nu s-a putut actualiza recenzia.';
            }
        } catch(PDOException $e) {
            $formError = "Eroare la actualizarea recenziei: " . $e->getMessage();
        }
    }
}

try {
    // Get review data with entity information
    $stmt = $conn->prepare("SELECT r.*, e.name as entity_name, e.category as entity_category 
                            FROM reviews r 
                            JOIN entities e ON r.entity_id = e.id 
                            WHERE r.id = ? AND r.user_id = ?");
    $stmt->execute([$review_id, $user_id]);
    $review = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$review) {
        header('Location: profile.php');
        exit;
    }
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
    exit;
}

include '../backend/view/header.php';
?>
    <link rel="stylesheet" href="styles/edit-review.css">
</head>
<body>
    <main class="edit-review-container">
        <div class="edit-review-header">
            <h1>Editează recenzia</h1>
            <div class="entity-info">
                <h2>
                    <a href="entity-detail.php?id=<?php echo $review['entity_id']; ?>">
                        <?php echo htmlspecialchars($review['entity_name']); ?>
                    </a>
                </h2>
                <span class="entity-category">
                    <?php echo ucfirst(htmlspecialchars($review['entity_category'])); ?>
                </span>
            </div>
        </div>

        <?php if (!empty($formError)): ?>
            <div class="error-message">
                <p><?php echo $formError; ?></p>
            </div>
        <?php endif; ?>

        <form class="edit-review-form" method="post" action="">
            <div class="form-group">
                <label>Rating:</label>
                <div class="star-rating">
                    <?php for($i = 1; $i <= 5; $i++): ?>
                        <span data-rating="<?php echo $i; ?>" 
                              class="<?php echo $i <= $review['rating'] ? 'active' : ''; ?>">★</span>
                    <?php endfor; ?>
                </div>
                <input type="hidden" name="rating" id="rating" value="<?php echo $review['rating']; ?>">
            </div>

            <div class="form-group">
                <label for="review">Recenzie:</label>
                <textarea id="review" name="review" rows="6" required><?php echo htmlspecialchars($review['review_text']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="pros">Puncte forte:</label>
                <input type="text" id="pros" name="pros" value="<?php echo htmlspecialchars($review['pros']); ?>" required>
            </div>

            <div class="form-group">
                <label for="cons">Puncte slabe:</label>
                <input type="text" id="cons" name="cons" value="<?php echo htmlspecialchars($review['cons']); ?>" required>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">Actualizează recenzia</button>
                <a href="profile.php" class="btn-secondary">Anulează</a>
            </div>
        </form>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const starRating = document.querySelector('.star-rating');
        const stars = starRating.querySelectorAll('span');
        const ratingInput = document.getElementById('rating');
        let selectedRating = parseInt(ratingInput.value);

        stars.forEach(star => {
            star.addEventListener('mouseover', function() {
                const rating = parseInt(this.getAttribute('data-rating'));
                updateStars(stars, rating);
            });

            star.addEventListener('mouseout', function() {
                updateStars(stars, selectedRating);
            });

            star.addEventListener('click', function() {
                selectedRating = parseInt(this.getAttribute('data-rating'));
                ratingInput.value = selectedRating;
                updateStars(stars, selectedRating);
            });
        });

        function updateStars(stars, rating) {
            stars.forEach(star => {
                const starRating = parseInt(star.getAttribute('data-rating'));
                if (starRating <= rating) {
                    star.classList.add('active');
                } else {
                    star.classList.remove('active');
                }
            });
        }
    });
    </script>

<?php include '../backend/view/footer.php'; ?>
</body>
</html>
