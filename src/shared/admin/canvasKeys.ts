/**
 * Which key presses belong to the canvas. Its shortcuts must not act while a
 * button, a field or a menu has the focus: arrow keys there move something
 * else, and Delete on a focused button would delete the selected item.
 */

/** Marks what has the focus while the canvas, or nothing in particular, is in use. */
const KEY_TARGET = 'data-clouansp-canvas-keys';

/** Spread onto the canvas surface. */
export const canvasSurfaceProps = { [ KEY_TARGET ]: 'canvas' };

/**
 * Spread onto the heading of the details panel. It only gets the focus when
 * an item is opened, so a key press there still means that item.
 */
export const itemHeadingProps = { [ KEY_TARGET ]: 'item' };

/** Whether the focus is on the canvas itself. */
export function isOnCanvas(): boolean {
	return (
		document.activeElement?.getAttribute( KEY_TARGET ) ===
		canvasSurfaceProps[ KEY_TARGET ]
	);
}

/** Whether nothing has the focus, for example because it was just removed. */
export function isFocusLost(): boolean {
	return ! document.activeElement || document.activeElement === document.body;
}

/** Whether shortcuts of the canvas may act. */
export function areCanvasKeysActive(): boolean {
	return (
		isFocusLost() || !! document.activeElement?.hasAttribute( KEY_TARGET )
	);
}

/**
 * Whether an Escape press is still free. Open dialogs and menus close with it
 * and say so by preventing the default.
 *
 * @param {KeyboardEvent} e
 */
export function isFreeEscape( e: KeyboardEvent ): boolean {
	return (
		e.key === 'Escape' &&
		! e.defaultPrevented &&
		! document.querySelector( '.components-modal__screen-overlay' )
	);
}
