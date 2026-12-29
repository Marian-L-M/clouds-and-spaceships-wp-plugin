import { useState, useRef, useEffect } from '@wordpress/element';
import { Button } from '@wordpress/components';
import {
	fullscreen as fullscreenIcon,
	close,
	plus,
	reset,
} from '@wordpress/icons';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';
import { canvasSurfaceProps, isFreeEscape } from './canvasKeys';
import { HINT_ID } from './ModeLayout';

/**
 * Zoom wrapper shared by all editor canvases. Zoom scales the canvas's
 * *display* size inside a scrollable viewport — the canvas backing store and
 * its pixel coordinate system are untouched, so every hit test and drag
 * keeps working: getCanvasCoords() already normalizes clicks by
 * boundingClientRect ÷ canvas.width.
 *
 * +/− buttons sit at the top right, outside the scroll area so they stay
 * put while panning. Zoom changes keep the viewport centered on the same
 * map point. The level survives mode switches. It is kept on the window: the
 * Stories mode of the map editor is a bundle with its own copy of this file.
 *
 * The scroll area is also what keyboard users focus: its arrow keys scroll,
 * and with `hasKeys` the shortcuts of the mode act while it has the focus.
 *
 * Fullscreen turns the whole zoom wrap into a fixed dark overlay, with zooming
 * and panning still available. Esc exits.
 */
const MIN_ZOOM = 1;
const MAX_ZOOM = 4;
const ZOOM_STEP = 0.1;

declare global {
	interface Window {
		clouanspCanvasZoom?: number;
	}
}

interface Props {
	children: ReactNode;
	/** Accessible name of the canvas. */
	label: string;
	/** Whether the canvas has shortcuts of its own, not only scrolling. */
	hasKeys?: boolean;
	/** Floats on the canvas, in fullscreen too: the toolbar, a remark. */
	overlay?: ReactNode;
}

export default function CanvasZoomWrap( {
	children,
	label,
	hasKeys = false,
	overlay,
}: Props ) {
	const [ zoom, setZoom ] = useState( window.clouanspCanvasZoom ?? 1 );
	const [ fullscreen, setFullscreen ] = useState( false );
	const scrollRef = useRef< HTMLDivElement >( null );

	function changeZoom( delta: number ) {
		const next = Math.min(
			MAX_ZOOM,
			Math.max( MIN_ZOOM, Math.round( ( zoom + delta ) * 10 ) / 10 )
		);
		if ( next === zoom ) {
			return;
		}
		window.clouanspCanvasZoom = next;
		const scroll = scrollRef.current;
		// Map point currently at the viewport center, in zoom-1 units.
		const cx = scroll
			? ( scroll.scrollLeft + scroll.clientWidth / 2 ) / zoom
			: 0;
		const cy = scroll
			? ( scroll.scrollTop + scroll.clientHeight / 2 ) / zoom
			: 0;
		setZoom( next );
		// After the re-render resized the canvas, restore that center point.
		requestAnimationFrame( () => {
			if ( ! scroll ) {
				return;
			}
			scroll.scrollLeft = cx * next - scroll.clientWidth / 2;
			scroll.scrollTop = cy * next - scroll.clientHeight / 2;
		} );
	}

	// Fullscreen: lock body scroll, Esc exits. Listens before the canvases,
	// for which the same Esc would also close the open item, but leaves it to
	// a popover or dialog that has the focus.
	useEffect( () => {
		if ( ! fullscreen ) {
			return;
		}
		function onKeyDown( e: KeyboardEvent ) {
			if (
				isFreeEscape( e ) &&
				! ( e.target as Element ).closest( '.components-popover' )
			) {
				e.preventDefault();
				setFullscreen( false );
			}
		}
		document.addEventListener( 'keydown', onKeyDown, true );
		document.body.classList.add( 'clouansp-canvas-fullscreen-open' );
		return () => {
			document.removeEventListener( 'keydown', onKeyDown, true );
			document.body.classList.remove( 'clouansp-canvas-fullscreen-open' );
		};
	}, [ fullscreen ] );

	const rootClass =
		'clouansp-canvas-zoom' +
		( zoom > 1 ? ' clouansp-canvas-zoom--zoomed' : '' ) +
		( fullscreen ? ' is-fullscreen' : '' );

	return (
		<div className={ rootClass }>
			<div className="clouansp-canvas-zoom__controls">
				<Button
					size="compact"
					icon={ fullscreen ? close : fullscreenIcon }
					label={
						fullscreen
							? __( 'Exit fullscreen', 'clouds-and-spaceships' )
							: __( 'View fullscreen', 'clouds-and-spaceships' )
					}
					onClick={ () => setFullscreen( ( f ) => ! f ) }
				/>
				<Button
					size="compact"
					icon={ plus }
					label={ __( 'Zoom in', 'clouds-and-spaceships' ) }
					onClick={ () => changeZoom( ZOOM_STEP ) }
					disabled={ zoom >= MAX_ZOOM }
				/>
				<span className="clouansp-canvas-zoom__value">
					{ Math.round( zoom * 100 ) }%
				</span>
				<Button
					size="compact"
					icon={ reset }
					label={ __( 'Zoom out', 'clouds-and-spaceships' ) }
					onClick={ () => changeZoom( -ZOOM_STEP ) }
					disabled={ zoom <= MIN_ZOOM }
				/>
			</div>
			{ /* eslint-disable jsx-a11y/no-noninteractive-tabindex -- Scrolls, and with hasKeys takes the shortcuts. */ }
			<div
				className="clouansp-canvas-zoom__scroll"
				ref={ scrollRef }
				role={ hasKeys ? 'application' : 'group' }
				aria-label={ label }
				aria-describedby={ hasKeys ? HINT_ID : undefined }
				tabIndex={ 0 }
				{ ...( hasKeys ? canvasSurfaceProps : {} ) }
			>
				<div
					className="clouansp-canvas-zoom__inner"
					style={
						zoom > 1 ? { width: `${ zoom * 100 }%` } : undefined
					}
				>
					{ children }
				</div>
			</div>
			{ /* eslint-enable jsx-a11y/no-noninteractive-tabindex */ }
			{ overlay }
		</div>
	);
}
