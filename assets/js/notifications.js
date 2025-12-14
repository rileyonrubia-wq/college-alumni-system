// Fixed notification system - allows normal form input safely

// Use a debounced function for performance-heavy operations
function debounce(fn, delay) {
    let timeoutId;
    return function (...args) {
        if (timeoutId) clearTimeout(timeoutId);
        timeoutId = setTimeout(() => fn.apply(this, args), delay);
    };
}

document.addEventListener('DOMContentLoaded', function () {
    // === SAFE FORM DETECTION ===
    // Disable notifications only on full-page form screens (e.g., login/register)
    const hasMajorForm = document.querySelector('main form, .auth-form, #registerForm, #loginForm');

    if (hasMajorForm) {
        const notifElements = document.querySelectorAll('#notifToggle, #notifDropdown, #notifModal, .header-notif');
        notifElements.forEach(el => {
            if (!el) return;
            el.style.display = 'none';
            el.style.pointerEvents = 'none'; // ensure they cannot eat clicks
        });

        console.log('[notifications] Disabled on form-heavy page');
        return; // exit early for login/register pages
    }

    const toggle = document.getElementById('notifToggle');
    const dropdown = document.getElementById('notifDropdown');
    const modal = document.getElementById('notifModal');
    const modalTitle = document.getElementById('notifModalTitle');
    const modalContent = document.getElementById('notifModalContent');
    const modalClose = document.getElementById('notifModalClose');
    const badge = document.querySelector('.notif-badge');

    // If required elements don't exist, exit early
    if (!toggle || !dropdown || !modal) {
        console.log('[notifications] Required elements not found');
        return;
    }

    // Move the dropdown out of header and into body so it's not clipped by header overflow
    try {
        if (dropdown.parentElement !== document.body) {
            document.body.appendChild(dropdown);
        }
        dropdown.style.pointerEvents = 'auto';
    } catch (e) { console.warn('[notifications] failed to move dropdown to body', e); }

    // === Prevent notif bell from stealing focus when typing ===
    let lastInputFocused = null;

    // Remove accidental autofocus from the toggle if present
    if (toggle && toggle.hasAttribute('autofocus')) {
        toggle.removeAttribute('autofocus');
    }

    // Track focused input-like elements
    document.addEventListener('focusin', function (e) {
        const t = e.target;
        if (!t) return;
        try {
            if (t.matches && t.matches('input, textarea, select, [contenteditable], [role="textbox"]')) {
                lastInputFocused = t;
                return;
            }
        } catch (err) {}
        // If notif toggle gains focus while input is active, restore input focus
        if (t === toggle && lastInputFocused) {
            e.preventDefault();
            setTimeout(() => {
                try { lastInputFocused.focus(); } catch (err) {}
            }, 0);
        }
    });

    // Clear stored input when focus leaves form fields
    document.addEventListener('focusout', function (e) {
        const t = e.target;
        if (!t) return;
        if (t.matches && t.matches('input, textarea, select, [contenteditable], [role="textbox"]')) {
            setTimeout(() => {
                if (document.activeElement && document.activeElement.matches &&
                    document.activeElement.matches('input, textarea, select, [contenteditable], [role="textbox"]')) {
                    return; // still inside a form element
                }
                lastInputFocused = null;
            }, 50);
        }
    });

    console.log('[notifications] Initialized successfully');

    // Initialize dropdown state
    dropdown.style.display = 'none';
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-controls', 'notifDropdown');
    
    // Set modal initial state
    modal.setAttribute('aria-hidden', 'true');
    modal.style.display = 'none';

    // Store last focused element before opening dropdown
    let lastFocusedElement = null;

    // Read/unread state stored in localStorage
    const STORAGE_KEY = 'notif_read_ids';
    
    function loadReadSet() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            return raw ? JSON.parse(raw) : {};
        } catch (e) {
            return {};
        }
    }
    
    function saveReadSet(set) {
        try { 
            localStorage.setItem(STORAGE_KEY, JSON.stringify(set)); 
        } catch (e) {
            console.error('[notifications] Failed to save read state');
        }
    }

    const readSet = loadReadSet();

    function isReadKey(type, id) {
        return type + '-' + id;
    }

    function markItemReadEl(el) {
        if (!el) return;
        el.classList.add('notif-read');
        const key = isReadKey(el.dataset.type, el.dataset.id);
        readSet[key] = true;
        saveReadSet(readSet);
        updateBadge();
    }

    function updateBadge() {
        const items = Array.from(document.querySelectorAll('.notif-item'));
        let unread = 0;
        
        items.forEach(function(it){
            const key = isReadKey(it.dataset.type, it.dataset.id);
            if (!readSet[key]) unread++;
        });
        
        if (badge) {
            if (unread > 0) {
                badge.textContent = unread;
                badge.style.display = '';
            } else {
                badge.style.display = 'none';
            }
        }
    }

    function showDropdown() {
        lastFocusedElement = document.activeElement;
        dropdown.style.display = 'block';
        toggle.setAttribute('aria-expanded', 'true');
        toggle.classList.add('active');
        adjustDropdown();
    }

    function hideDropdown() {
        dropdown.style.display = 'none';
        toggle.setAttribute('aria-expanded', 'false');
        toggle.classList.remove('active');
        
        if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
            lastFocusedElement.focus();
        }
    }

    // Toggle notification dropdown
    toggle.addEventListener('click', function (e) {
        e.stopPropagation();
        
        if (dropdown.style.display === 'block') {
            hideDropdown();
        } else {
            showDropdown();
        }
    });

    // Optimized click handler with early returns
    document.addEventListener('click', function (e) {
        if (dropdown.style.display !== 'block') return; // dropdown not visible
        if (toggle.contains(e.target) || dropdown.contains(e.target)) return; // clicking inside notif area
        hideDropdown();
    });

    // Batch DOM operations for better performance
    const notifItems = document.querySelectorAll('.notif-item');
    if (notifItems.length) {
        requestAnimationFrame(() => {
            notifItems.forEach(function (el) {
                const key = isReadKey(el.dataset.type, el.dataset.id);
                if (readSet[key]) el.classList.add('notif-read');
            });
        });
    }

    // UTF-8 safe base64 decode
    function b64DecodeUnicode(str) {
        try {
            return decodeURIComponent(Array.prototype.map.call(atob(str), function (c) {
                return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2);
            }).join(''));
        } catch (e) {
            try { 
                return atob(str); 
            } catch (ee) { 
                return ''; 
            }
        }
    }

    // Utility to open notification modal from a .notif-item element
    function openNotifModalFromElement(el, originatingEvent) {
        if (!el) return;
        if (originatingEvent && originatingEvent.preventDefault) originatingEvent.preventDefault();
        if (originatingEvent && originatingEvent.stopPropagation) originatingEvent.stopPropagation();

        console.log('[notifications] Item clicked:', el.dataset.title);
        const title = el.dataset.title || 'Notification';
        const encoded = el.dataset.content || '';
        let content = '';
        try { content = encoded ? b64DecodeUnicode(encoded) : 'No content available.'; } catch (err) { content = 'Error loading content.'; }

        // Escape HTML to prevent injection
        function escapeHtml(unsafe) {
            return String(unsafe)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        if (!content || content.trim() === '') {
            content = 'No content available for this notification.';
        }

        // Mark as read
        markItemReadEl(el);

        // Set modal content
        if (modalTitle) modalTitle.textContent = title;
        if (modalContent) modalContent.innerHTML = escapeHtml(content).replace(/\n/g, '<br>');

        // Show modal
        modal.style.display = 'flex';
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('notif-modal-open');
    }

    // Handle notification item clicks inside dropdown
    dropdown.addEventListener('click', function (evt) {
        const el = evt.target.closest('.notif-item');
        if (!el) return;
        openNotifModalFromElement(el, evt);
        hideDropdown();
    });

    // Handle notification item clicks globally (e.g., event cards on index)
    document.addEventListener('click', function (evt) {
        const el = evt.target.closest('.notif-item');
        if (!el) return; // nothing to do
        // If inside dropdown we already handled via dropdown listener
        if (dropdown.contains(el)) return;
        openNotifModalFromElement(el, evt);
    });

    // Close modal helper
    function closeModal() {
        modal.setAttribute('aria-hidden', 'true');
        modal.style.display = 'none';
        document.body.classList.remove('notif-modal-open');
    }

    // Update badge on load
    updateBadge();

    // Close modal button
    if (modalClose) {
        modalClose.addEventListener('click', function () { 
            closeModal(); 
        });
    }

    // Close modal when clicking overlay
    modal.addEventListener('click', function (e) {
        if (e.target === modal) {
            closeModal();
        }
    });

    // Handle Escape key ONLY for modal/dropdown, not for forms
    document.addEventListener('keydown', function (e) {
        // Don't interfere with any keyboard input
        if (e.target.matches('input, select, textarea, [contenteditable]')) {
            return; // Let the input work normally
        }

        // Only handle Escape key for closing modal/dropdown
        if (e.key === 'Escape') {
            if (modal.style.display === 'flex') { 
                closeModal();
                e.preventDefault();
            } else if (dropdown.style.display === 'block') {
                hideDropdown();
                e.preventDefault();
            }
        }
    });

    // Position dropdown function
    function adjustDropdown() {
        const rect = toggle.getBoundingClientRect();
        const ddRect = dropdown.getBoundingClientRect();

        // Align dropdown right edge with toggle right edge
        let left = rect.right - ddRect.width;
        if (left < 8) left = 8;
        if (left + ddRect.width > window.innerWidth - 8) {
            left = Math.max(8, window.innerWidth - ddRect.width - 8);
        }

        // Position below toggle, or above if not enough space
        let top = rect.bottom + 8;
        if (top + ddRect.height > window.innerHeight - 8) {
            top = rect.top - ddRect.height - 8;
            if (top < 8) top = 8;
        }

        dropdown.style.left = Math.round(left) + 'px';
        dropdown.style.top = Math.round(top) + 'px';
    }

    // Optimized resize/scroll handlers with debouncing
    const debouncedAdjust = debounce(() => {
        if (dropdown.style.display === 'block') {
            requestAnimationFrame(adjustDropdown);
        }
    }, 16); // ~1 frame at 60fps

    window.addEventListener('resize', debouncedAdjust);
    window.addEventListener('scroll', debouncedAdjust, { passive: true });
});
