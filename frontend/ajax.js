// Enhanced AJAX functionality for IRI application
class IRIApiClient {
    constructor(baseUrl = '../backend/api') {
        this.baseUrl = baseUrl;
    }

    async request(method, endpoint, data = null) {
        const url = `${this.baseUrl}/${endpoint}`;
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
            },
            credentials: 'same-origin' // Include session cookies
        };

        if (data) {
            options.body = JSON.stringify(data);
        }

        try {
            const response = await fetch(url, options);
            const result = await response.json();
            
            if (!response.ok) {
                throw new Error(result.error || `HTTP error! status: ${response.status}`);
            }
            
            return result;
        } catch (error) {
            console.error('API request failed:', error);
            throw error;
        }
    }

    // Dashboard API
    async getDashboardData() {
        return this.request('GET', 'dashboard.php');
    }

    // Entities API
    async getEntities(searchParams = {}) {
        const params = new URLSearchParams(searchParams);
        const endpoint = params.toString() ? `entities.php?${params}` : 'entities.php';
        return this.request('GET', endpoint);
    }

    async getEntity(id) {
        return this.request('GET', `entities.php?id=${id}`);
    }

    async createEntity(entityData) {
        return this.request('POST', 'entities.php', entityData);
    }

    async updateEntity(entityData) {
        return this.request('PUT', 'entities.php', entityData);
    }

    async deleteEntity(id) {
        return this.request('DELETE', 'entities.php', { id });
    }

    // Reviews API
    async getReviews(params = {}) {
        const searchParams = new URLSearchParams(params);
        const endpoint = searchParams.toString() ? `reviews.php?${searchParams}` : 'reviews.php';
        return this.request('GET', endpoint);
    }

    async createReview(reviewData) {
        return this.request('POST', 'reviews.php', reviewData);
    }

    async updateReview(reviewData) {
        return this.request('PUT', 'reviews.php', reviewData);
    }

    async deleteReview(id) {
        return this.request('DELETE', 'reviews.php', { id });
    }

    // Profile API
    async getProfile() {
        return this.request('GET', 'profile.php');
    }

    async deleteReviewFromProfile(reviewId) {
        return this.request('GET', `profile.php?delete_review=${reviewId}`);
    }

    // Auth API
    async login(username, password) {
        return this.request('POST', 'auth.php', { 
            action: 'login',
            username, 
            password 
        });
    }

    async register(userData) {
        return this.request('POST', 'auth.php', { 
            action: 'register',
            ...userData 
        });
    }

    async logout() {
        return this.request('POST', 'auth.php', { action: 'logout' });
    }
}

// Initialize API client
const iriApi = new IRIApiClient();

// Utility functions
function generateStarsHTML(rating) {
    const fullStars = Math.floor(rating);
    const halfStar = (rating - fullStars) >= 0.5;
    const emptyStars = 5 - fullStars - (halfStar ? 1 : 0);
    
    let stars = '★'.repeat(fullStars);
    stars += halfStar ? '☆' : '';
    stars += '☆'.repeat(emptyStars);
    
    return stars;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('ro-RO', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function showMessage(message, type = 'info') {
    // Remove existing messages
    const existingMessages = document.querySelectorAll('.message');
    existingMessages.forEach(msg => msg.remove());

    const messageElement = document.createElement('div');
    messageElement.className = `message ${type}-message`;
    messageElement.innerHTML = `<p>${escapeHtml(message)}</p>`;

    // Insert at the top of main content
    const main = document.querySelector('main');
    if (main) {
        main.insertBefore(messageElement, main.firstChild);
    }

    // Auto-remove after 5 seconds
    setTimeout(() => {
        messageElement.remove();
    }, 5000);
}

// Dashboard functions
async function loadDashboardData() {
    try {
        const data = await iriApi.getDashboardData();
        if (data.success) {
            updateDashboardStats(data.stats);
            updateCategoryChart(data.category_counts);
            updateRecentReviews(data.recent_reviews);
            updateTopEntities(data.top_rated_entities);
        }
    } catch (error) {
        console.error('Failed to load dashboard data:', error);
        showMessage('Eroare la încărcarea datelor dashboard-ului', 'error');
    }
}

function updateDashboardStats(stats) {
    const statsCards = document.querySelectorAll('.stat-card .stat-value');
    if (statsCards.length >= 4) {
        statsCards[0].textContent = stats.total_entities;
        statsCards[1].textContent = stats.total_reviews;
        statsCards[2].textContent = Number(stats.avg_rating).toFixed(1);
        statsCards[3].textContent = Number(stats.reviews_per_entity).toFixed(1);
        
        // Update stars for average rating
        const starRatingDiv = document.querySelector('.stat-card .star-rating');
        if (starRatingDiv) {
            starRatingDiv.innerHTML = generateStarsHTML(stats.avg_rating);
        }
    }
}

function updateCategoryChart(categoryCounts) {
    const chartContainer = document.querySelector('.categories-chart');
    if (!chartContainer) return;
    
    chartContainer.innerHTML = '';
    
    if (categoryCounts.length === 0) {
        chartContainer.innerHTML = '<p>Nu există categorii disponibile.</p>';
        return;
    }
    
    const maxCount = Math.max(...categoryCounts.map(cat => cat.count));
    
    categoryCounts.forEach(category => {
        const percentage = (category.count / maxCount) * 100;
        const categoryBar = document.createElement('div');
        categoryBar.className = 'category-bar';
        categoryBar.innerHTML = `
            <div class="category-name">${category.category.charAt(0).toUpperCase() + category.category.slice(1)}</div>
            <div class="category-progress">
                <div class="category-progress-value" style="width: ${percentage}%"></div>
            </div>
            <div class="category-count">${category.count}</div>
        `;
        chartContainer.appendChild(categoryBar);
    });
}

function updateRecentReviews(reviews) {
    const reviewsList = document.querySelector('.dashboard-section .reviews-list');
    if (!reviewsList) return;
    
    reviewsList.innerHTML = '';
    
    if (reviews.length === 0) {
        reviewsList.innerHTML = '<p>Nu există recenzii încă.</p>';
        return;
    }
    
    reviews.forEach(review => {
        const reviewItem = document.createElement('div');
        reviewItem.className = 'review-item';
        reviewItem.innerHTML = `
            <div class="review-meta">
                <div class="review-entity">
                    <a href="entity-detail.html?id=${review.entity_id}">
                        ${escapeHtml(review.entity_name)}
                    </a>
                </div>
                <div class="review-date">${formatDate(review.review_date)}</div>
            </div>
            <div class="review-rating">
                ${generateStarsHTML(review.rating)}
            </div>
            <div class="review-content">
                ${escapeHtml(review.review_text.substring(0, 150))}${review.review_text.length > 150 ? '...' : ''}
            </div>
        `;
        reviewsList.appendChild(reviewItem);
    });
}

function updateTopEntities(entities) {
    const entitiesList = document.querySelector('.dashboard-section .entities-list');
    if (!entitiesList) return;
    
    entitiesList.innerHTML = '';
    
    if (entities.length === 0) {
        entitiesList.innerHTML = '<p>Nu există entități evaluate încă.</p>';
        return;
    }
    
    entities.forEach(entity => {
        const entityItem = document.createElement('div');
        entityItem.className = 'entity-item';
        entityItem.innerHTML = `
            <div class="entity-name">
                <a href="entity-detail.html?id=${entity.id}">
                    ${escapeHtml(entity.name)}
                </a>
            </div>
            <div class="entity-rating">
                <div class="entity-stars">
                    ${generateStarsHTML(entity.avg_rating)}
                </div>
                <div class="entity-count">
                    ${entity.avg_rating} (${entity.review_count} evaluări)
                </div>
            </div>
        `;
        entitiesList.appendChild(entityItem);
    });
}

// Entity listing functions
async function loadEntities(searchParams = {}) {
    try {
        const data = await iriApi.getEntities(searchParams);
        if (data.success) {
            displayEntities(data.entities);
            updateCategoryFilter(data.categories);
        }
    } catch (error) {
        console.error('Failed to load entities:', error);
        showMessage('Eroare la încărcarea entităților', 'error');
    }
}

function displayEntities(entities) {
    const container = document.querySelector('.entities-grid');
    if (!container) return;

    container.innerHTML = '';
    
    if (entities.length === 0) {
        container.innerHTML = '<p class="no-results">Nu au fost găsite entități care să corespundă criteriilor de căutare.</p>';
        return;
    }

    entities.forEach(entity => {
        const entityCard = createEntityCard(entity);
        container.appendChild(entityCard);
    });
}

function createEntityCard(entity) {
    const card = document.createElement('article');
    card.className = 'entity-card';
    
    card.innerHTML = `
        <h3>${escapeHtml(entity.name)}</h3>
        <div class="entity-info">
            <span class="category">${entity.category.charAt(0).toUpperCase() + entity.category.slice(1)}</span>
            <div class="rating">
                <span class="stars">${generateStarsHTML(entity.avg_rating)}</span>
                <span class="rating-value">${Number(entity.avg_rating).toFixed(1)}</span>
            </div>
        </div>
        <p class="entity-description">${escapeHtml(entity.description.substring(0, 100))}${entity.description.length > 100 ? '...' : ''}</p>
        <a href="entity-detail.html?id=${entity.id}" class="view-details">Vezi detalii</a>
    `;
    
    return card;
}

function updateCategoryFilter(categories) {
    const categorySelect = document.getElementById('categoryFilter');
    if (!categorySelect) return;
    
    // Clear existing options except the first one
    while (categorySelect.children.length > 1) {
        categorySelect.removeChild(categorySelect.lastChild);
    }
    
    categories.forEach(category => {
        const option = document.createElement('option');
        option.value = category;
        option.textContent = category.charAt(0).toUpperCase() + category.slice(1);
        categorySelect.appendChild(option);
    });
}

// Entity detail functions
async function loadEntityDetail(entityId) {
    try {
        const data = await iriApi.getEntity(entityId);
        if (data.success) {
            displayEntityDetail(data.entity);
            displayEntityStats(data.stats);
            displayEntityReviews(data.reviews);
        }
    } catch (error) {
        console.error('Failed to load entity detail:', error);
        showMessage('Eroare la încărcarea detaliilor entității', 'error');
    }
}

function displayEntityDetail(entity) {
    const nameElement = document.querySelector('.entity-header h2');
    const categoryElement = document.querySelector('.entity-meta .category');
    const ratingElements = document.querySelector('.entity-meta .rating');
    const descriptionElement = document.querySelector('.entity-description p');
    
    if (nameElement) nameElement.textContent = entity.name;
    if (categoryElement) categoryElement.textContent = entity.category.charAt(0).toUpperCase() + entity.category.slice(1);
    if (descriptionElement) descriptionElement.textContent = entity.description;
    
    if (ratingElements) {
        const stars = ratingElements.querySelector('.stars');
        const ratingValue = ratingElements.querySelector('.rating-value');
        const totalRatings = ratingElements.querySelector('.total-ratings');
        
        if (stars) stars.innerHTML = generateStarsHTML(entity.avg_rating || 0);
        if (ratingValue) ratingValue.textContent = Number(entity.avg_rating || 0).toFixed(1);
        if (totalRatings) totalRatings.textContent = `(${entity.review_count || 0} evaluări)`;
    }
}

function displayEntityStats(stats) {
    // Update any statistics display if present
    console.log('Entity stats:', stats);
}

function displayEntityReviews(reviews) {
    const reviewsContainer = document.querySelector('.reviews');
    if (!reviewsContainer) return;
    
    const reviewsCount = document.querySelector('.reviews h3');
    if (reviewsCount) {
        reviewsCount.textContent = `Recenzii ${reviews.length > 0 ? '(' + reviews.length + ')' : ''}`;
    }
    
    // Find or create reviews list
    let reviewsList = reviewsContainer.querySelector('.reviews-list');
    if (!reviewsList) {
        reviewsList = document.createElement('div');
        reviewsList.className = 'reviews-list';
        reviewsContainer.appendChild(reviewsList);
    }
    
    reviewsList.innerHTML = '';
    
    if (reviews.length === 0) {
        reviewsList.innerHTML = '<p>Nu există recenzii pentru această entitate. Fiți primul care adaugă o recenzie!</p>';
        return;
    }
    
    reviews.forEach(review => {
        const reviewCard = createReviewCard(review);
        reviewsList.appendChild(reviewCard);
    });
}

function createReviewCard(review) {
    const card = document.createElement('div');
    card.className = 'review-card';
    
    card.innerHTML = `
        <div class="review-header">
            <span class="reviewer">${escapeHtml(review.username || 'Utilizator anonim')}</span>
            <span class="review-date">${formatDate(review.review_date)}</span>
        </div>
        <div class="review-rating">
            <span class="stars">${generateStarsHTML(review.rating)}</span>
        </div>
        <p class="review-text">${escapeHtml(review.review_text).replace(/\n/g, '<br>')}</p>
        <div class="review-pros-cons">
            <p><strong>Puncte forte:</strong> ${escapeHtml(review.pros)}</p>
            <p><strong>Puncte slabe:</strong> ${escapeHtml(review.cons)}</p>
        </div>
    `;
    
    return card;
}

// Profile functions
async function loadProfile() {
    try {
        const data = await iriApi.getProfile();
        if (data.success) {
            displayUserProfile(data.user);
            displayUserStats(data.stats);
            displayUserReviews(data.reviews);
        }
    } catch (error) {
        console.error('Failed to load profile:', error);
        showMessage('Eroare la încărcarea profilului', 'error');
    }
}

function displayUserProfile(user) {
    const usernameElement = document.querySelector('.profile-details h1');
    const emailElement = document.querySelector('.profile-email');
    const joinDateElement = document.querySelector('.profile-join-date');
    const avatarElement = document.querySelector('.avatar-letter');
    const adminBadge = document.querySelector('.admin-badge');
    
    if (usernameElement) usernameElement.textContent = user.username;
    if (emailElement) emailElement.textContent = user.email;
    if (joinDateElement) joinDateElement.textContent = `Membru din: ${formatDate(user.created_at)}`;
    if (avatarElement) avatarElement.textContent = user.username.charAt(0).toUpperCase();
    
    if (adminBadge) {
        adminBadge.style.display = user.is_admin ? 'inline' : 'none';
    }
}

function displayUserStats(stats) {
    const statCards = document.querySelectorAll('.profile-stats .stat-card .stat-value');
    if (statCards.length >= 3) {
        statCards[0].textContent = stats.total_reviews;
        statCards[1].textContent = stats.avg_rating ? Number(stats.avg_rating).toFixed(1) : '0';
        statCards[2].textContent = stats.first_review_date ? formatDate(stats.first_review_date) : 'N/A';
    }
}

function displayUserReviews(reviews) {
    const reviewsSection = document.querySelector('.user-reviews');
    if (!reviewsSection) return;
    
    let reviewsGrid = reviewsSection.querySelector('.reviews-grid');
    let noReviews = reviewsSection.querySelector('.no-reviews');
    
    if (reviews.length === 0) {
        if (reviewsGrid) reviewsGrid.style.display = 'none';
        if (!noReviews) {
            noReviews = document.createElement('div');
            noReviews.className = 'no-reviews';
            noReviews.innerHTML = `
                <p>Nu aveți încă nicio recenzie.</p>
                <a href="index.html" class="btn-primary">Explorează entitățile</a>
            `;
            reviewsSection.appendChild(noReviews);
        }
        return;
    }
    
    if (noReviews) noReviews.style.display = 'none';
    
    if (!reviewsGrid) {
        reviewsGrid = document.createElement('div');
        reviewsGrid.className = 'reviews-grid';
        reviewsSection.appendChild(reviewsGrid);
    }
    
    reviewsGrid.innerHTML = '';
    
    reviews.forEach(review => {
        const reviewCard = createUserReviewCard(review);
        reviewsGrid.appendChild(reviewCard);
    });
}

function createUserReviewCard(review) {
    const card = document.createElement('div');
    card.className = 'review-card';
    
    card.innerHTML = `
        <div class="review-header">
            <div class="review-entity-info">
                <h3>
                    <a href="entity-detail.html?id=${review.entity_id}">
                        ${escapeHtml(review.entity_name)}
                    </a>
                </h3>
                <span class="entity-category">
                    ${review.entity_category.charAt(0).toUpperCase() + review.entity_category.slice(1)}
                </span>
            </div>
            <div class="review-date">
                ${formatDate(review.review_date)}
            </div>
        </div>
        
        <div class="review-rating">
            <span class="stars">${generateStarsHTML(review.rating)}</span>
            <span class="rating-value">${review.rating}/5</span>
        </div>
        
        <div class="review-content">
            <p class="review-text">${escapeHtml(review.review_text).replace(/\n/g, '<br>')}</p>
            <div class="review-pros-cons">
                <div class="pros">
                    <strong>Puncte forte:</strong> ${escapeHtml(review.pros)}
                </div>
                <div class="cons">
                    <strong>Puncte slabe:</strong> ${escapeHtml(review.cons)}
                </div>
            </div>
        </div>
        
        <div class="review-actions">
            <a href="edit-review.php?id=${review.id}" class="btn-edit">
                Editează
            </a>
            <button type="button" class="btn-delete" onclick="deleteReviewAjax(${review.id})">
                Șterge
            </button>
        </div>
    `;
    
    return card;
}

// Form handling functions
async function handleReviewForm(form, entityId) {
    const formData = new FormData(form);
    const reviewData = {
        entity_id: parseInt(entityId),
        rating: parseInt(formData.get('rating')),
        review_text: formData.get('review'),
        pros: formData.get('pros'),
        cons: formData.get('cons')
    };

    try {
        const submitButton = form.querySelector('button[type="submit"]');
        const originalText = submitButton.textContent;
        submitButton.textContent = 'Se trimite...';
        submitButton.disabled = true;

        const result = await iriApi.createReview(reviewData);
        
        if (result.success) {
            showMessage('Recenzia a fost adăugată cu succes!', 'success');
            form.reset();
            // Refresh the page to show the new review
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        }
        
        submitButton.textContent = originalText;
        submitButton.disabled = false;
    } catch (error) {
        showMessage(error.message, 'error');
        const submitButton = form.querySelector('button[type="submit"]');
        submitButton.textContent = 'Trimite evaluarea';
        submitButton.disabled = false;
    }
}

async function deleteReviewAjax(reviewId) {
    if (!confirm('Sigur doriți să ștergeți această recenzie?')) {
        return;
    }
    
    try {
        const result = await iriApi.deleteReviewFromProfile(reviewId);
        if (result.success) {
            showMessage('Recenzia a fost ștearsă cu succes!', 'success');
            // Reload profile to refresh the reviews list
            setTimeout(() => {
                loadProfile();
            }, 1000);
        }
    } catch (error) {
        showMessage(error.message, 'error');
    }
}

// Initialize page-specific functionality
document.addEventListener('DOMContentLoaded', function() {
    const currentPage = window.location.pathname.split('/').pop();
    
    // Initialize search functionality (only for non-index pages)
    if (currentPage !== 'index.html') {
        const searchInput = document.getElementById('searchInput');
        const categoryFilter = document.getElementById('categoryFilter');
        
        if (searchInput || categoryFilter) {
            const performSearch = debounce(() => {
                const searchParams = {};
                if (searchInput && searchInput.value) {
                    searchParams.search = searchInput.value;
                }
                if (categoryFilter && categoryFilter.value) {
                    searchParams.category = categoryFilter.value;
                }
                loadEntities(searchParams);
            }, 300);

            if (searchInput) {
                searchInput.addEventListener('input', performSearch);
            }
            if (categoryFilter) {
                categoryFilter.addEventListener('change', performSearch);
            }
        }
    }
    
    // Initialize star rating functionality
    const starRating = document.querySelector('.star-rating');
    if (starRating) {
        initializeStarRating(starRating);
    }
    
    // Initialize form handlers
    const reviewForm = document.getElementById('ratingForm');
    if (reviewForm) {
        reviewForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const entityId = new URLSearchParams(window.location.search).get('id');
            if (entityId) {
                handleReviewForm(this, entityId);
            }
        });
    }
    
    // Page-specific initialization
    switch (currentPage) {
        case 'dashboard.html':
            loadDashboardData();
            break;
        case 'categories.html':
        case 'top-rated.html':
            loadEntities();
            break;
        case 'entity-detail.html':
            const entityId = new URLSearchParams(window.location.search).get('id');
            if (entityId) {
                loadEntityDetail(entityId);
            }
            break;
        case 'profile.html':
            loadProfile();
            break;
    }
});

function initializeStarRating(starRating) {
    const stars = starRating.querySelectorAll('span');
    const ratingInput = document.getElementById('rating');
    let selectedRating = 0;

    stars.forEach(star => {
        star.addEventListener('mouseover', function() {
            const rating = this.getAttribute('data-rating');
            updateStars(stars, rating);
        });

        star.addEventListener('mouseout', function() {
            updateStars(stars, selectedRating);
        });

        star.addEventListener('click', function() {
            selectedRating = this.getAttribute('data-rating');
            if (ratingInput) {
                ratingInput.value = selectedRating;
            }
            updateStars(stars, selectedRating);
        });
    });

    function updateStars(stars, rating) {
        stars.forEach(star => {
            const starRating = star.getAttribute('data-rating');
            if (starRating <= rating) {
                star.classList.add('active');
            } else {
                star.classList.remove('active');
            }
        });
    }
}
