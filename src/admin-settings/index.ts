import './index.scss';
import './settings-form';

/**
 * Confirmation prompts for destructive links on the settings screens.
 *
 * This lived in the map editor bundle, which never loads on story pages — so
 * the story overview's delete and trash links, which carry data-confirm, fired
 * without asking. It belongs with the settings chrome, where every tab gets it.
 */
document.addEventListener( 'click', ( event ) => {
	const link = (
		event.target as Element | null
	 )?.closest?.< HTMLAnchorElement >( 'a[data-confirm]' );
	if ( link && ! window.confirm( link.dataset.confirm ) ) {
		event.preventDefault();
	}
} );

/**
 * Selects that apply as soon as they change, such as the "Items per page"
 * pickers on the list tabs: they submit their form instead of waiting for a
 * button press.
 */
document.addEventListener( 'change', ( event ) => {
	const select = (
		event.target as Element | null
	 )?.closest?.< HTMLSelectElement >( 'select[data-autosubmit]' );
	select?.form?.submit();
} );

/**
 * Dropdown menus (<details class="clouansp-menu">). The browser opens and
 * closes them on its own; this adds what a menu is expected to do on top:
 * Escape closes it and returns to its button, and so does a click elsewhere.
 */
document.addEventListener( 'keydown', ( event ) => {
	if ( event.key !== 'Escape' ) {
		return;
	}
	const menu = document.querySelector< HTMLDetailsElement >(
		'details.clouansp-menu[open]'
	);
	if ( menu ) {
		menu.open = false;
		menu.querySelector( 'summary' )?.focus();
	}
} );

document.addEventListener( 'click', ( event ) => {
	document
		.querySelectorAll< HTMLDetailsElement >( 'details.clouansp-menu[open]' )
		.forEach( ( menu ) => {
			if ( ! menu.contains( event.target as Node ) ) {
				menu.open = false;
			}
		} );
} );
