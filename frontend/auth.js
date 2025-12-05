// Authentication and common utilities for IRI application

// Global variables
let currentUser = null;

// Check authentication status (optimized for speed)
function checkAuthStatus() {
    // Use a faster timeout and don't wait for slow responses
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 1000); // 1 second timeout
    
    fetch('../backend/api/auth.php?action=check', {
        signal: controller.signal
    })
        .then(response => {
            clearTimeout(timeoutId);
            return response.json();
        })
        .then(data => {
            if (data.logged_in) {
                currentUser = data.user;
                updateNavigationForLoggedIn(data.user);
            } else {
                currentUser = null;
                updateNavigationForGuest();
            }
        })
        .catch(error => {
            clearTimeout(timeoutId);
            if (error.name !== 'AbortError') {
                console.error('Auth check error:', error);
            }
            currentUser = null;
            updateNavigationForGuest();
        });
}

// Update navigation for logged in user
function updateNavigationForLoggedIn(user) {
    // Hide guest elements
    document.getElementById('login-nav').style.display = 'none';
    document.getElementById('register-nav').style.display = 'none';
    
    // Show logged in elements
    document.getElementById('profile-nav').style.display = 'block';
    document.getElementById('logout-nav').style.display = 'block';
    document.getElementById('username-display').textContent = user.username;
    
    // Show admin elements if user is admin
    if (user.is_admin) {
        document.getElementById('add-entity-nav').style.display = 'block';
        document.getElementById('admin-dropdown').style.display = 'block';
    }
}

// Update navigation for guest user
function updateNavigationForGuest() {
    // Show guest elements
    document.getElementById('login-nav').style.display = 'block';
    document.getElementById('register-nav').style.display = 'block';
    
    // Hide logged in elements
    const profileNav = document.getElementById('profile-nav');
    const logoutNav = document.getElementById('logout-nav');
    const addEntityNav = document.getElementById('add-entity-nav');
    const adminDropdown = document.getElementById('admin-dropdown');
    
    if (profileNav) profileNav.style.display = 'none';
    if (logoutNav) logoutNav.style.display = 'none';
    if (addEntityNav) addEntityNav.style.display = 'none';
    if (adminDropdown) adminDropdown.style.display = 'none';
}

// Logout function
function logout() {
    fetch('../backend/api/auth.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ action: 'logout' })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            currentUser = null;
            window.location.href = 'index.html';
        }
    })
    .catch(error => {
        console.error('Logout error:', error);
        // Force redirect even if there's an error
        window.location.href = 'index.html';
    });
}

// Check if user is logged in
function requireAuth() {
    if (!currentUser) {
        window.location.href = 'login.html';
        return false;
    }
    return true;
}

// Check if user is admin
function requireAdmin() {
    if (!currentUser || !currentUser.is_admin) {
        showError('Acces interzis. Doar administratorii pot accesa această funcționalitate.');
        return false;
    }
    return true;
}

// Utility functions
function showSuccess(message) {
    const successDiv = document.getElementById('success-message');
    const successText = document.getElementById('success-text');
    const errorDiv = document.getElementById('error-message');
    
    if (successDiv && successText) {
        successText.textContent = message;
        successDiv.style.display = 'block';
        if (errorDiv) errorDiv.style.display = 'none';
        
        // Auto-hide after 3 seconds
        setTimeout(() => {
            successDiv.style.display = 'none';
        }, 3000);
    }
}

function showError(message) {
    const errorDiv = document.getElementById('error-message');
    const errorText = document.getElementById('error-text');
    const successDiv = document.getElementById('success-message');
    
    if (errorDiv && errorText) {
        errorText.textContent = message;
        errorDiv.style.display = 'block';
        if (successDiv) successDiv.style.display = 'none';
        
        // Auto-hide after 3 seconds
        setTimeout(() => {
            errorDiv.style.display = 'none';
        }, 3000);
    }
}

function hideMessages() {
    const successDiv = document.getElementById('success-message');
    const errorDiv = document.getElementById('error-message');
    
    if (successDiv) successDiv.style.display = 'none';
    if (errorDiv) errorDiv.style.display = 'none';
}

// Format date utility
function formatDate(dateString) {
    const date = new Date(dateString);
    const options = { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return date.toLocaleDateString('ro-RO', options);
}

// Format date short utility
function formatDateShort(dateString) {
    const date = new Date(dateString);
    const options = { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric'
    };
    return date.toLocaleDateString('ro-RO', options);
}

// Generate stars utility
function generateStars(rating) {
    const fullStars = Math.floor(rating);
    const halfStar = (rating - fullStars) >= 0.5;
    const emptyStars = 5 - fullStars - (halfStar ? 1 : 0);
    
    let stars = '★'.repeat(fullStars);
    if (halfStar) stars += '★';
    stars += '☆'.repeat(emptyStars);
    
    return stars;
}

// Escape HTML utility
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Get URL parameter utility
function getUrlParameter(name) {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(name);
}

// Simplified mobile menu functionality
document.addEventListener('DOMContentLoaded', function() {
    const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
    const navMenu = document.querySelector('nav ul');
    const overlay = document.querySelector('.mobile-nav-overlay');
    
    if (mobileMenuToggle && navMenu && overlay) {
        // Simple toggle functionality
        mobileMenuToggle.addEventListener('click', function() {
            this.classList.toggle('active');
            navMenu.classList.toggle('active');
            overlay.classList.toggle('active');
        });
        
        // Close when clicking on overlay
        overlay.addEventListener('click', function() {
            mobileMenuToggle.classList.remove('active');
            navMenu.classList.remove('active');
            this.classList.remove('active');
        });
    }
});

// Optimized navigation update function
function updateNavigation() {
    // Use the same optimized fetch with timeout as checkAuthStatus
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 500); // Even faster timeout
    
    fetch('../backend/api/header.php', { signal: controller.signal })
        .then(response => {
            clearTimeout(timeoutId);
            return response.json();
        })
        .then(data => {
            if (data.success) {
                if (data.isLoggedIn) {
                    // Show logged-in elements
                    const profileNav = document.getElementById('profile-nav');
                    const logoutNav = document.getElementById('logout-nav');
                    const usernameDisplay = document.getElementById('username-display');
                    const loginNav = document.getElementById('login-nav');
                    const registerNav = document.getElementById('register-nav');
                    
                    if (profileNav) profileNav.style.display = 'block';
                    if (logoutNav) logoutNav.style.display = 'block';
                    if (usernameDisplay) usernameDisplay.textContent = data.username;
                    if (loginNav) loginNav.style.display = 'none';
                    if (registerNav) registerNav.style.display = 'none';
                    
                    if (data.isAdmin) {
                        const addEntityNav = document.getElementById('add-entity-nav');
                        const adminDropdown = document.getElementById('admin-dropdown');
                        if (addEntityNav) addEntityNav.style.display = 'block';
                        if (adminDropdown) adminDropdown.style.display = 'block';
                    }
                } else {
                    // Show guest elements, hide logged-in elements
                    const elements = {
                        'login-nav': 'block',
                        'register-nav': 'block',
                        'profile-nav': 'none',
                        'logout-nav': 'none',
                        'add-entity-nav': 'none',
                        'admin-dropdown': 'none'
                    };
                    
                    Object.entries(elements).forEach(([id, display]) => {
                        const element = document.getElementById(id);
                        if (element) element.style.display = display;
                    });
                }
            }
        })
        .catch(error => {
            clearTimeout(timeoutId);
            if (error.name !== 'AbortError') {
                console.error('Error updating navigation:', error);
            }
        });
}

// Show footer when page is ready
function showFooterWhenReady() {
    // Wait for DOM and any async operations
    setTimeout(() => {
        document.body.classList.add('loaded');
    }, 150);
}

// Export functions for global use
window.checkAuthStatus = checkAuthStatus;
window.logout = logout;
window.requireAuth = requireAuth;
window.requireAdmin = requireAdmin;
window.showSuccess = showSuccess;
window.showError = showError;
window.hideMessages = hideMessages;
window.formatDate = formatDate;
window.formatDateShort = formatDateShort;
window.generateStars = generateStars;
window.escapeHtml = escapeHtml;
window.getUrlParameter = getUrlParameter;
window.updateNavigation = updateNavigation;
window.showFooterWhenReady = showFooterWhenReady; 