import { useEffect, useState } from '@wordpress/element';
import type { ReactNode } from 'react';
import { isFreeEscape } from '../../../shared/admin/canvasKeys';
import type { MapLayers } from '../layers';
import type { CanvasPoint } from '../../types';

/** What the canvases of all item modes have in common. */
export interface ItemCanvasProps {
	/** Layers of the other modes, drawn faintly below. They take no clicks. */
	others?: MapLayers;
	/** A tool is active: the next click places an item, whatever is below it. */
	isPlacing: boolean;
	onPlace: ( point: CanvasPoint ) => void;
	/** Floats on the canvas. */
	overlay: ReactNode;
}

/** The layers of the other modes, and the switch that hides them. */
export interface OtherLayers {
	layers: MapLayers;
	isShown: boolean;
	onToggle: () => void;
}

/**
 * The tool that the next click on the canvas uses, if any. It stays active
 * until something is placed, which opens that item, or until Escape.
 *
 * @param {number|null} openId The open item.
 */
export function useAddTool< T extends string >( openId: number | null ) {
	const [ tool, setTool ] = useState< T | null >( null );

	useEffect( () => {
		if ( openId !== null ) {
			setTool( null );
		}
	}, [ openId ] );

	// Listens before fullscreen and the canvas, for which the same Escape would
	// also close the picture or the open item.
	const isActive = tool !== null;
	useEffect( () => {
		if ( ! isActive ) {
			return;
		}
		function onKeyDown( e: KeyboardEvent ) {
			if ( isFreeEscape( e ) ) {
				e.preventDefault();
				setTool( null );
			}
		}
		window.addEventListener( 'keydown', onKeyDown, true );
		return () => window.removeEventListener( 'keydown', onKeyDown, true );
	}, [ isActive ] );

	return {
		tool,
		clear: () => setTool( null ),
		/** Picking the active tool again puts it away. */
		toggle: ( next: T ) =>
			setTool( ( current ) => ( current === next ? null : next ) ),
	};
}
