/**
 * What the infobox drawer of a map shows for an object, area or label. Used by
 * the map block, the story block and the Preview mode of the map editor. Items
 * carry their content as `infobox_resolved`, see
 * clouansp_map_suite_resolve_infobox().
 */

import { __ } from '@wordpress/i18n';
import { escHtml, showDrawer } from './drawer';

/**
 * Whether a click opens the drawer. An item without content never opens an empty one.
 * @param item
 */
export function hasInfobox( item ) {
	const resolved = item.infobox_resolved || {};
	return !! (
		resolved.title ||
		resolved.content ||
		resolved.image_url ||
		resolved.post_url
	);
}

export function infoboxHtml( item ) {
	const resolved = item.infobox_resolved || {};
	const title = resolved.title || item.title || '';
	const excerpt = resolved.excerpt || '';
	const content = resolved.content || '';
	const imgUrl = resolved.image_url || '';
	const postUrl = resolved.post_url || '';
	const infoboxes = resolved.infoboxes || [];

	let html = '';
	if ( imgUrl ) {
		html += `<img class="clouansp-map-drawer__image" src="${ escHtml(
			encodeURI( imgUrl )
		) }" alt="" />`;
	}
	if ( title ) {
		html += `<h2 class="clouansp-map-drawer__title">${ escHtml(
			title
		) }</h2>`;
	}
	// Prefer the excerpt (plain text → escaped); fall back to the block
	// content only when there's no excerpt (e.g. manual infoboxes, whose
	// content is server-rendered block HTML sanitized before storage).
	if ( excerpt ) {
		html += `<p class="clouansp-map-drawer__excerpt">${ escHtml(
			excerpt
		) }</p>`;
	} else if ( content ) {
		html += `<div class="clouansp-map-drawer__content">${ content }</div>`;
	}
	// Wiki infoboxes: server-rendered block markup (render_block of
	// trusted admin content), one wrapper per top-level infobox.
	infoboxes.forEach( function ( ib ) {
		html += `<div class="clouansp-map-drawer__infobox">${ ib }</div>`;
	} );
	if ( postUrl ) {
		html += `<a class="clouansp-map-drawer__link" href="${ escHtml(
			encodeURI( postUrl )
		) }">${ escHtml(
			__( 'Read more', 'clouds-and-spaceships' )
		) } &rarr;</a>`;
	}

	return html;
}

// The wiki infobox collapse is normally driven by the WP Interactivity
// API at page load, which never hydrates markup injected into the drawer at
// click time. So we own it: start every infobox/group expanded (the CSS keys
// visibility off these classes), and a delegated handler on the drawer body
// toggles them when a title button is hit.
export function expandInfoboxes( container ) {
	container.querySelectorAll( '.clouansp-infobox' ).forEach( function ( el ) {
		el.classList.add( 'is-active' );
	} );
	container
		.querySelectorAll( '.clouansp-infobox-group__outer' )
		.forEach( function ( el ) {
			el.classList.add( 'is-active-group' );
		} );
}

export function handleInfoboxToggle( e ) {
	const btn = e.target.closest(
		'.clouansp-infobox__toggle, .clouansp-infobox-group__toggle'
	);
	if ( ! btn ) {
		return;
	}
	const groupTitle = btn.closest( '.clouansp-infobox-group__title' );
	if ( groupTitle && groupTitle.parentElement ) {
		groupTitle.parentElement.classList.toggle( 'is-active-group' );
		return;
	}
	const boxTitle = btn.closest( '.clouansp-infobox__title' );
	if ( boxTitle && boxTitle.parentElement ) {
		boxTitle.parentElement.classList.toggle( 'is-active' );
	}
}

/**
 * Opens the drawer of a published map or story with an item's infobox.
 * @param item
 */
export function showInfobox( item ) {
	showDrawer( infoboxHtml( item ), handleInfoboxToggle );
	expandInfoboxes( document.querySelector( '.clouansp-map-drawer__body' ) );
}
