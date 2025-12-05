document.addEventListener('DOMContentLoaded', function() {
    const starRating = document.querySelector('.star-rating');
    if (starRating) {
        const stars = starRating.querySelectorAll('span');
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
                const ratingInput = document.getElementById('rating');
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

    const searchInput = document.getElementById('searchInput');
    const categoryFilter = document.getElementById('categoryFilter');
    const entityCards = document.querySelectorAll('.entity-card');

    if (searchInput && categoryFilter) {
        function filterEntities() {
            const searchTerm = searchInput.value.toLowerCase();
            const selectedCategory = categoryFilter.value.toLowerCase();

            entityCards.forEach(card => {
                const title = card.querySelector('h3').textContent.toLowerCase();
                const description = card.querySelector('.entity-description').textContent.toLowerCase();
                const category = card.querySelector('.category').textContent.toLowerCase();

                const matchesSearch = title.includes(searchTerm) || description.includes(searchTerm);
                const matchesCategory = !selectedCategory || category === selectedCategory || 
                                       (category.includes(selectedCategory) || selectedCategory.includes(category));

                card.style.display = matchesSearch && matchesCategory ? 'block' : 'none';
            });
        }

        searchInput.addEventListener('input', filterEntities);
        categoryFilter.addEventListener('change', filterEntities);
    }    // Rating form validation and submission
    const ratingForm = document.getElementById('ratingForm');
    if (ratingForm && ratingForm.dataset.jsSubmit === 'true') {
        ratingForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const ratingInput = document.getElementById('rating');
            const rating = ratingInput ? ratingInput.value : 
                           document.querySelector('.star-rating .active')?.getAttribute('data-rating');
            
            const reviewerName = document.getElementById('reviewer_name')?.value;
            const review = document.getElementById('review')?.value;
            const pros = document.getElementById('pros')?.value;
            const cons = document.getElementById('cons')?.value;

            if (!rating || rating === '0') {
                alert('Vă rugăm să selectați un rating!');
                return;
            }

            if (!reviewerName) {
                alert('Vă rugăm să introduceți numele dvs.!');
                return;
            }

            this.submit();
        });
    }
    
    // Removed unnecessary animations for better performance
});