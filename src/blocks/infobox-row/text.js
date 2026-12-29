import { create, toHTMLString } from '@wordpress/rich-text';

/**
 * The text of a row (`<dd>`) is stored as plain text in `ddText`. Only a text
 * with data variables needs markup. It is stored in `ddHtml` on top, and
 * `ddText` then holds the same text without markup.
 */

/**
 * The text of a row as HTML, for the editable field.
 *
 * @param {Object} item Row of the block.
 */
export function getRowHtml( item ) {
	return (
		item.ddHtml ||
		// Escapes the text. A line break stays as it is, not as `<br>`.
		toHTMLString( {
			value: create( { text: item.ddText ?? '' } ),
			preserveWhiteSpace: true,
		} )
	);
}

/**
 * What to store for a text from the editable field.
 *
 * @param {string} html
 */
export function setRowHtml( html ) {
	const { body } = new window.DOMParser().parseFromString(
		String( html ),
		'text/html'
	);
	return {
		ddText: body.textContent,
		// An undefined attribute is not saved.
		ddHtml: body.querySelector( '[data-clouansp-variable]' )
			? String( html )
			: undefined,
	};
}
