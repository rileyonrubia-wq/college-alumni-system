/*
 * layout-adjust.js
 * Ensures the header height is set as a CSS variable (--header-height) and that
 * fixed/sticky elements which rely on it are updated dynamically. Also provides
 * small helpers to ensure focused inputs are scrolled into view and to
 * temporarily lower the header z-index while native selects open (best-effort).
 */
(() => {
	const header = document.querySelector('.header');
	if (!header) return;

	const root = document.documentElement;
	const getHeaderHeight = () => Math.max(header.clientHeight, 64);

	let _lastHeaderHeight = null;
	const updateHeaderHeight = () => {
		let h = getHeaderHeight();
		// Sanity cap: prevent runaway values
		if (h > 800) h = 800;
		// Avoid performing tiny or unnecessary updates (prevents loops & flicker)
		if (_lastHeaderHeight !== null && Math.abs(h - _lastHeaderHeight) < 2) return;
		_lastHeaderHeight = h;
		root.style.setProperty('--header-height', `${h}px`);
		// Also ensure the body/main content has enough top padding
		document.body.style.paddingTop = `${h}px`;
		// Update any elements that rely on header height via inline styles
		const fixedTopElements = document.querySelectorAll('.fixed-below-header, .sticky-below-header');
		fixedTopElements.forEach(el => {
			el.style.top = `${h}px`;
		});
	};

	// Scroll a focused element into view so it is not hidden behind the header
	const ensureVisibleBelowHeader = (el) => {
		if (!el) return;
		const rect = el.getBoundingClientRect();
		const headerHeight = getHeaderHeight();
		const gap = 8; // small buffer
		if (rect.top < headerHeight + gap) {
			const scrollBy = (rect.top - headerHeight) - gap;
			window.scrollBy({ top: scrollBy, left: 0, behavior: 'smooth' });
		}
	};

	// Temporary header z-index lowering when select opens (helpful for some UIs)
	const lowerHeaderWhileControlOpen = (evt) => {
		const el = evt.target;
		const isSelectLike = el.tagName === 'SELECT' || el.hasAttribute('data-native-select');
		if (isSelectLike) {
			const prev = header.style.zIndex;
			try {
				header.style.zIndex = '0';
			} catch (e) {}
			const restore = () => { header.style.zIndex = prev || ''; el.removeEventListener('blur', restore); el.removeEventListener('change', restore); };
			el.addEventListener('blur', restore);
			el.addEventListener('change', restore);
		}
	};

	// Attach event listeners
	window.addEventListener('load', updateHeaderHeight);
	window.addEventListener('resize', updateHeaderHeight);
	document.addEventListener('DOMContentLoaded', updateHeaderHeight);

	// Observe header size changes (if a logo or title loads later)
	try {
		const ro = new ResizeObserver(updateHeaderHeight);
		ro.observe(header);
	} catch (e) {
		// ResizeObserver not available - size will be handled by load/resize fallback
	}

	// Ensure inputs/selects are visible under header on focus
	document.addEventListener('focusin', (e) => {
		const el = e.target;
		if (el.matches && (el.matches('input, textarea, select, [tabindex]'))) {
			ensureVisibleBelowHeader(el);
		}
	});

	// Lower header when select is interacted with (best-effort for native select UI)
	document.addEventListener('mousedown', lowerHeaderWhileControlOpen, { passive: true });
	document.addEventListener('touchstart', lowerHeaderWhileControlOpen, { passive: true });

	// Periodic update as a final fallback (handles dynamic content/animations)
	let tries = 0;
	const intervalId = setInterval(() => {
		updateHeaderHeight();
		tries += 1;
		if (tries > 30) clearInterval(intervalId);
	}, 300);
})();
