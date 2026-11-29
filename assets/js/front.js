import './shared.js';

const menuToggle = document.querySelector('[data-front-menu-toggle]');
const mobileMenu = document.getElementById('front-mobile-menu');

if (menuToggle instanceof HTMLButtonElement && mobileMenu instanceof HTMLElement) {
	menuToggle.addEventListener('click', () => {
		const isExpanded = menuToggle.getAttribute('aria-expanded') === 'true';

		menuToggle.setAttribute('aria-expanded', String(!isExpanded));
		menuToggle.setAttribute(
			'aria-label',
			isExpanded ? menuToggle.dataset.labelOpen ?? '' : menuToggle.dataset.labelClose ?? '',
		);
		mobileMenu.hidden = isExpanded;
	});

	mobileMenu.querySelectorAll('a').forEach((link) => {
		link.addEventListener('click', () => {
			mobileMenu.hidden = true;
			menuToggle.setAttribute('aria-expanded', 'false');
		});
	});
}
