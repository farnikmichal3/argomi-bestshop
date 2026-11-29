import './shared.js';

const menuToggle = document.querySelector('[data-front-menu-toggle]');
const mobileMenu = document.getElementById('front-mobile-menu');

if (menuToggle instanceof HTMLButtonElement && mobileMenu instanceof HTMLElement) {
	const closeMenu = (restoreFocus = false) => {
		mobileMenu.hidden = true;
		menuToggle.setAttribute('aria-expanded', 'false');
		menuToggle.setAttribute('aria-label', menuToggle.dataset.labelOpen ?? '');

		if (restoreFocus) {
			menuToggle.focus();
		}
	};

	menuToggle.addEventListener('click', () => {
		const isExpanded = menuToggle.getAttribute('aria-expanded') === 'true';

		if (isExpanded) {
			closeMenu();
			return;
		}

		mobileMenu.hidden = false;
		menuToggle.setAttribute('aria-expanded', 'true');
		menuToggle.setAttribute('aria-label', menuToggle.dataset.labelClose ?? '');
		mobileMenu.querySelector('a')?.focus();
	});

	mobileMenu.querySelectorAll('a').forEach((link) => {
		link.addEventListener('click', () => closeMenu());
	});

	document.addEventListener('keydown', (event) => {
		if (event.key === 'Escape' && !mobileMenu.hidden) {
			closeMenu(true);
		}
	});
}
