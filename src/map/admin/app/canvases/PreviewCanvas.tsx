import { useRef, useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';
import CanvasZoomWrap from '../../../../shared/admin/CanvasZoomWrap';
import { hasInfobox } from '../../../../shared/frontend/map-infobox';
import { findAreaAtPoint } from '../../areas';
import { getCanvasCoords, paintMap } from '../../canvas';
import { findLabelPartAtPoint } from '../../labels';
import { drawLayers, type MapLayers } from '../../layers';
import { findObjectAtPoint } from '../../objects';
import type { DrawState } from '../../../types';

/** An item that was clicked: its layer and its ID. */
export interface PreviewItem {
	layer: keyof MapLayers;
	id: number;
}

interface Props {
	drawState: DrawState;
	/** The visible layers, with the infobox content of their items. */
	layers: MapLayers;
	/** Receives null after a click on something without an infobox. */
	onOpen: ( item: PreviewItem | null ) => void;
	/** Floats on the canvas. */
	overlay: ReactNode;
}

/**
 * The map as visitors see it. Clicks find the same items as on the map page
 * (src/blocks/map/view.js).
 *
 * @param {Object}    props
 * @param {Object}    props.drawState
 * @param {Object}    props.layers
 * @param {Function}  props.onOpen
 * @param {ReactNode} props.overlay
 */
export default function PreviewCanvas( {
	drawState,
	layers,
	onOpen,
	overlay,
}: Props ) {
	const canvasRef = useRef< HTMLCanvasElement >( null );

	useEffect( () => {
		if ( canvasRef.current ) {
			void paintMap( canvasRef.current, drawState, ( ctx ) =>
				drawLayers( ctx, layers )
			);
		}
	} );

	function itemAt(
		e: React.MouseEvent< HTMLCanvasElement >
	): PreviewItem | null {
		const canvas = e.currentTarget;
		const ctx = canvas.getContext( '2d' )!;
		const { x, y } = getCanvasCoords( canvas, e.nativeEvent );
		const { areas = [], objects = [], labels = [] } = layers;

		// Labels are drawn on top of objects, and objects on top of areas.
		const label = findLabelPartAtPoint(
			ctx,
			x,
			y,
			labels.filter( hasInfobox )
		);
		if ( label ) {
			return { layer: 'labels', id: label.label.id };
		}
		const object = findObjectAtPoint(
			ctx,
			x,
			y,
			objects.filter( hasInfobox )
		);
		if ( object ) {
			return { layer: 'objects', id: object.id };
		}
		const area = findAreaAtPoint(
			ctx,
			x,
			y,
			areas.filter( hasInfobox ),
			canvas.width,
			canvas.height
		);
		return area ? { layer: 'areas', id: area.id } : null;
	}

	return (
		<CanvasZoomWrap
			label={ __( 'Preview of the map', 'clouds-and-spaceships' ) }
			overlay={ overlay }
		>
			<canvas
				ref={ canvasRef }
				onClick={ ( e ) => onOpen( itemAt( e ) ) }
				onMouseMove={ ( e ) => {
					e.currentTarget.style.cursor = itemAt( e ) ? 'pointer' : '';
				} }
			/>
		</CanvasZoomWrap>
	);
}
