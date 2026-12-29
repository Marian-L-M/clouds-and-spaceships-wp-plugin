import { useRef, useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import CanvasZoomWrap from '../../../../shared/admin/CanvasZoomWrap';
import { usePickupDrag } from './usePickupDrag';
import { paintMap } from '../../canvas';
import { drawDimmedLayers } from '../../layers';
import { drawObjectMarker, findObjectAtPoint } from '../../objects';
import type { ItemCanvasProps } from '../useAddTool';
import type { DrawState, MapObject } from '../../../types';

interface ObjectDrag {
	id: number;
}

interface Props extends ItemCanvasProps {
	drawState: DrawState;
	objects: MapObject[];
	selectedObjectId: number | null;
	/** Whether it is selected now. */
	onSelect: ( id: number ) => boolean;
	onDeselect: () => void;
	onPositionUpdate: ( id: number, x: number, y: number ) => void;
}

interface CanvasState {
	objects: MapObject[];
	selectedObjectId: number | null;
}

export default function ObjectsCanvas( {
	drawState,
	objects,
	selectedObjectId,
	onSelect,
	onDeselect,
	onPositionUpdate,
	others,
	isPlacing,
	onPlace,
	overlay,
}: Props ) {
	const stateRef = useRef< CanvasState >( {
		objects: [],
		selectedObjectId: null,
	} );
	stateRef.current = { objects, selectedObjectId };

	function redraw() {
		const canvas = canvasRef.current;
		if ( ! canvas ) {
			return;
		}
		const { objects: objs, selectedObjectId: selId } = stateRef.current;
		const drag = dragRef.current;
		void paintMap( canvas, drawState, async ( ctx ) => {
			await drawDimmedLayers( ctx, others ?? {} );
			for ( const object of objs ) {
				const isCarried =
					drag?.payload.id === object.id && drag.cursor !== null;
				await drawObjectMarker(
					ctx,
					isCarried ? { ...object, ...drag.cursor } : object,
					isCarried || object.id === selId
				);
			}
		} );
	}

	const { canvasRef, dragRef } = usePickupDrag< ObjectDrag >( {
		hitTest: ( ctx, x, y ) => {
			const hit = findObjectAtPoint(
				ctx,
				x,
				y,
				stateRef.current.objects
			);
			return hit ? { id: hit.id } : null;
		},
		onPickup: ( drag ) => onSelect( drag.id ),
		onDrop: ( drag, cursor ) => {
			if ( cursor ) {
				onPositionUpdate(
					drag.id,
					Math.round( cursor.x ),
					Math.round( cursor.y )
				);
			}
		},
		dragFromSelection: () =>
			stateRef.current.selectedObjectId
				? { id: stateRef.current.selectedObjectId }
				: null,
		onEmptyClick: ( coords ) => {
			if ( stateRef.current.selectedObjectId ) {
				onDeselect();
			} else {
				onPlace( coords );
			}
		},
		isPlacing,
		onPlace,
		onEscapeIdle: () => {
			if ( stateRef.current.selectedObjectId ) {
				onDeselect();
			}
		},
		redraw,
	} );

	useEffect( () => {
		redraw();
	} ); // run after every render

	return (
		<CanvasZoomWrap
			label={ __( 'Map with its objects', 'clouds-and-spaceships' ) }
			hasKeys
			overlay={ overlay }
		>
			<canvas ref={ canvasRef } />
		</CanvasZoomWrap>
	);
}
