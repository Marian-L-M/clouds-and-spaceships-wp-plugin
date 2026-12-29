import { useEffect, useRef } from '@wordpress/element';
import { areCanvasKeysActive, isFreeEscape, isOnCanvas } from './canvasKeys';

/**
 * Shortcuts of the canvases. Each mode has those it hands a function in for:
 *
 *   Ctrl/⌘+C / V      copy and paste (each mode keeps its own clipboard)
 *   Ctrl/⌘+D          duplicate the open item
 *   Delete/Backspace  delete the open item (after asking)
 *   Arrow keys        nudge (Shift = 10 px)
 *   Tab / Shift+Tab   step through parts of the open item, e.g. area nodes
 *   Enter             act on the selected item, e.g. edit it
 *
 *   Escape            leave the tool or the item
 *
 * Where Enter picks an item up, both stay in the canvas component with the
 * drag state.
 *
 * They act while the canvas or nothing has the focus (see canvasKeys.ts), Tab
 * only while the canvas itself has it, Escape everywhere. A handler returns true when it acted;
 * only then is the browser's own reaction suppressed, so the arrow keys still
 * scroll while nothing is open, and Tab moves on after the last part.
 */
export interface CanvasKeyboardHandlers {
	copy?: () => boolean;
	paste?: () => boolean;
	duplicate?: () => boolean;
	remove?: () => boolean;
	nudge?: ( dx: number, dy: number ) => boolean;
	tab?: ( backwards: boolean ) => boolean;
	enter?: () => boolean;
	escape?: () => void;
}

const ARROWS: Record< string, [ number, number ] > = {
	ArrowUp: [ 0, -1 ],
	ArrowDown: [ 0, 1 ],
	ArrowLeft: [ -1, 0 ],
	ArrowRight: [ 1, 0 ],
};

export function useCanvasKeyboard( handlers: CanvasKeyboardHandlers ): void {
	const ref = useRef( handlers );
	ref.current = handlers;

	useEffect( () => {
		function act( e: KeyboardEvent ): boolean | undefined {
			const h = ref.current;
			if ( e.metaKey || e.ctrlKey ) {
				switch ( e.key.toLowerCase() ) {
					case 'c':
						// Leave real text-selection copies alone.
						return window.getSelection()?.toString()
							? false
							: h.copy?.();
					case 'v':
						return h.paste?.();
					case 'd':
						return h.duplicate?.();
				}
				return false;
			}
			if ( e.key === 'Delete' || e.key === 'Backspace' ) {
				return h.remove?.();
			}
			if ( e.key === 'Tab' && ! e.altKey ) {
				return isOnCanvas() && h.tab?.( e.shiftKey );
			}
			if ( e.key === 'Enter' ) {
				return h.enter?.();
			}
			if ( ARROWS[ e.key ] ) {
				const [ dx, dy ] = ARROWS[ e.key ];
				const step = e.shiftKey ? 10 : 1;
				return h.nudge?.( dx * step, dy * step );
			}
			return false;
		}

		function onKeyDown( e: KeyboardEvent ) {
			if ( isFreeEscape( e ) ) {
				ref.current.escape?.();
				return;
			}
			if (
				! e.defaultPrevented &&
				areCanvasKeysActive() &&
				act( e )
			) {
				e.preventDefault();
			}
		}

		document.addEventListener( 'keydown', onKeyDown );
		return () => document.removeEventListener( 'keydown', onKeyDown );
	}, [] );
}
