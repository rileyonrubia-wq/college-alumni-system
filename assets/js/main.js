// Main JavaScript functionality
document.addEventListener('DOMContentLoaded', function() {
    // User type change handler for login page
    const userTypeSelect = document.getElementById('user_type');
    const emailLabel = document.querySelector('label[for="email"]');
    
    if (userTypeSelect) {
        userTypeSelect.addEventListener('change', function() {
            if (this.value === 'admin') {
                emailLabel.textContent = 'Username *';
            } else {
                emailLabel.textContent = 'Email Address *';
            }
        });
    }

    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.remove();
            }, 500);
        }, 5000);
    });

    // Form validation enhancement
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let valid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    valid = false;
                    field.style.borderColor = 'red';
                } else {
                    field.style.borderColor = '';
                }
            });

            if (!valid) {
                e.preventDefault();
                alert('Please fill in all required fields.');
            }
        });
    });

    // Search filter functionality
    const searchForms = document.querySelectorAll('.search-form');
    searchForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            // Add loading state
            const btn = this.querySelector('button[type="submit"]');
            const originalText = btn.textContent;
            btn.textContent = 'Searching...';
            btn.disabled = true;

            // Submit form after short delay to show loading state
            setTimeout(() => {
                this.submit();
            }, 500);
        });
    });

    // Image preview for profile photo upload
    const photoInput = document.getElementById('photo');
    const photoPreview = document.getElementById('photo-preview');
    
    if (photoInput && photoPreview) {
        photoInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    photoPreview.src = e.target.result;
                    photoPreview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        });
    }

    // Batch year range filter
    const yearFrom = document.getElementById('year_from');
    const yearTo = document.getElementById('year_to');
    
    if (yearFrom && yearTo) {
        yearFrom.addEventListener('change', function() {
            yearTo.min = this.value;
            if (parseInt(yearTo.value) < parseInt(this.value)) {
                yearTo.value = this.value;
            }
        });
    }

    // Mobile menu toggle
    const createMobileMenu = () => {
        const navbar = document.querySelector('.navbar');
        const navMenu = document.querySelector('.nav-menu');
        
        if (window.innerWidth <= 768) {
            if (!document.querySelector('.menu-toggle')) {
                const menuToggle = document.createElement('button');
                menuToggle.className = 'menu-toggle';
                menuToggle.innerHTML = '☰';
                menuToggle.style.background = 'var(--dlsu-green)';
                menuToggle.style.color = 'white';
                menuToggle.style.border = 'none';
                menuToggle.style.padding = '0.5rem 1rem';
                menuToggle.style.borderRadius = '5px';
                menuToggle.style.cursor = 'pointer';
                
                menuToggle.addEventListener('click', function() {
                    navMenu.style.display = navMenu.style.display === 'flex' ? 'none' : 'flex';
                });
                
                navbar.querySelector('.container').insertBefore(menuToggle, navMenu);
                
                // Initially hide menu on mobile
                navMenu.style.display = 'none';
                navMenu.style.flexDirection = 'column';
                navMenu.style.width = '100%';
            }
        } else {
            const menuToggle = document.querySelector('.menu-toggle');
            if (menuToggle) {
                menuToggle.remove();
            }
            if (navMenu) {
                navMenu.style.display = 'flex';
                navMenu.style.flexDirection = '';
            }
        }
    };

    // Initialize mobile menu
    createMobileMenu();
    window.addEventListener('resize', createMobileMenu);
});

// Utility functions
const utils = {
    // Format date
    formatDate: (dateString) => {
        const options = { year: 'numeric', month: 'long', day: 'numeric' };
        return new Date(dateString).toLocaleDateString(undefined, options);
    },

    // Debounce function for search
    debounce: (func, wait) => {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },

    // Show loading spinner
    showLoading: (element) => {
        element.innerHTML = '<div style="text-align: center; padding: 2rem;">Loading...</div>';
    },

    // Hide loading spinner
    hideLoading: (element, content) => {
        element.innerHTML = content;
    }
};

/**
 * Set inline styles on an element and return a Promise so callers can await it.
 * Accepts an Element or CSS selector string and an object of camelCased styles.
 * Example: await setElementStyles(el, { width: '100%', height: '100%', objectFit: 'cover' })
 */
const setElementStyles = async (elementOrSelector, styles = {}) => {
    return new Promise((resolve, reject) => {
        try {
            let el = elementOrSelector;
            if (typeof elementOrSelector === 'string') {
                el = document.querySelector(elementOrSelector);
            }
            if (!el) return resolve(null);
            Object.entries(styles).forEach(([prop, value]) => {
                // Use the style property directly (camelCase) for JS compatibility
                try {
                    el.style[prop] = value;
                } catch (e) {
                    // If prop fails, fall back to setProperty (kebab-case)
                    const kebab = prop.replace(/([A-Z])/g, '-$1').toLowerCase();
                    el.style.setProperty(kebab, value);
                }
            });
            resolve(el);
        } catch (e) {
            reject(e);
        }
    });
};

// Expose helper on utils and window global for quick DevTools use: await setElementStyles($0, {...})
utils.setElementStyles = setElementStyles;
window.setElementStyles = setElementStyles;

// Ensure all known avatar-like images get correct inline styles in addition to CSS
document.addEventListener('DOMContentLoaded', function() {
    const avatarSelectors = ['.alumni-photo img', '.posted-by img', '.job-footer img', 'img[alt="Profile Photo"]'];
    avatarSelectors.forEach(sel => {
        document.querySelectorAll(sel).forEach(img => {
            // Ensure the element exists and apply the safe styles
            setElementStyles(img, {
                width: '100%',
                height: '100%',
                objectFit: 'cover',
                borderRadius: '50%'
            }).catch(() => {});
        });
    });
});