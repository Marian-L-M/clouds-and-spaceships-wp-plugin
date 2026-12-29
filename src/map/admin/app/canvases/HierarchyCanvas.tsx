import { useRef, useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { canRemoveAreaNode, drawNodeHandle, findNodeAtPoint, getLiveNodes, moveAreaNode } from '../../areas';
import { getCanvasCoords, paintMap } from '../../canvas';
import { hasRegionCard, RegionCardOnCanvas } from '../shared/RegionCard';
import type { ItemCanvasProps } from '../useAddTool';
import { areCanvasKeysActive, isFreeEscape } from '../../../../shared/admin/canvasKeys';
import { buildAreaPathFromNodes, drawShapeLabel, regionLabelText } from '../../../../shared/map-geometry';
import type { DrawState, HierarchyRegion, Node, CanvasPoint, HierarchyCanvasStyles, ShapeType } from '../../../types';
import CanvasZoomWrap from '../../../../shared/admin/CanvasZoomWrap';

interface Props extends Omit<ItemCanvasProps, 'others'> {
	drawState: DrawState;
	regions: HierarchyRegion[];
	selectedRegionId: number | null;
	onSelect: ( id: number ) => void;
	onDeselect: () => void;
	onNodesChange: ( regionId: number, nodes: Node[] ) => void;
	/** A region whose card shows without pointing at it on the canvas. */
	peekRegionId: number | null;
	onPeekEnd: () => void;
}

interface CanvasState {
	regions: HierarchyRegion[];
	selectedRegionId: number | null;
	onNodesChange: ( regionId: number, nodes: Node[] ) => void;
	onDeselect: () => void;
	onPeekEnd: () => void;
	repoNodeIdx: number | null;
	repoCursor: CanvasPoint | null;
}


function minNodesFor( shapeType: ShapeType ): number {
	return shapeType === 'CIRCLE' ? 2 : 3;
}

function drawRegion(
	ctx: CanvasRenderingContext2D,
	region: HierarchyRegion,
	W: number,
	H: number,
	isSelected: boolean,
	repoNodeIdx: number | null,
	repoCursor: CanvasPoint | null,
): void {
	const nodes     = region.nodes || [];
	if ( ! nodes.length ) return;
	const shapeType = region.shape_type || 'POLYGON';

	// Apply live cursor position for the node being dragged, honoring the
	// shape's constraints (rectangle corners, circle center+edge).
	const liveNodes = isSelected
		? getLiveNodes( nodes, shapeType, repoNodeIdx, repoCursor, W, H )
		: nodes;

	if ( liveNodes.length >= minNodesFor( shapeType ) ) {
		const styles: HierarchyCanvasStyles = region.canvas_styles || {};
		const fill        = styles.fill        || '#e8a02040';
		const stroke      = styles.stroke      || '#e8a020';
		const strokeWidth = styles.strokeWidth || 2;

		buildAreaPathFromNodes( ctx, liveNodes, shapeType, W, H );

		ctx.fillStyle = fill;
		ctx.fill();

		ctx.strokeStyle = stroke;
		ctx.lineWidth   = isSelected ? Math.max( strokeWidth, 2 ) : strokeWidth;
		ctx.stroke();

		drawShapeLabel( ctx, regionLabelText( region ), styles, liveNodes, shapeType, W, H );
	}

	if ( ! isSelected ) return;

	// Node handles.
	liveNodes.forEach( ( node, idx ) => {
		drawNodeHandle( ctx, node.x * W, node.y * H, repoNodeIdx === idx );
	} );
}

function findRegionAtPoint(
	ctx: CanvasRenderingContext2D,
	x: number,
	y: number,
	regions: HierarchyRegion[],
	W: number,
	H: number,
): HierarchyRegion | null {
	for ( let i = regions.length - 1; i >= 0; i-- ) {
		const r         = regions[ i ];
		const nodes     = r.nodes || [];
		const shapeType = r.shape_type || 'POLYGON';
		if ( nodes.length < minNodesFor( shapeType ) ) continue;
		buildAreaPathFromNodes( ctx, nodes, shapeType, W, H );
		if ( ctx.isPointInPath( x, y ) ) return r;
	}
	return null;
}

export default function HierarchyCanvas( {
	drawState, regions, selectedRegionId,
	onSelect, onDeselect, onNodesChange, peekRegionId, onPeekEnd,
	isPlacing, onPlace, overlay,
}: Props ) {
	const canvasRef = useRef<HTMLCanvasElement>( null );

	const [ repoNodeIdx, setRepoNodeIdx ] = useState<number | null>( null );
	const [ repoCursor,  setRepoCursor  ] = useState<CanvasPoint | null>( null );
	const [ hoveredId, setHoveredId ] = useState<number | null>( null );

	// Adding or removing a node invalidates a pickup already in flight: the
	// index would then address a different node, so deleting node 2 left the
	// old node 3 following the cursor (and a click committed it there).
	// Dropping the pickup whenever the node set changes keeps index and node
	// in agreement. Moving a node keeps the count, so commits are unaffected.
	const selectedNodeCount = ( regions.find( ( r ) => r.id === selectedRegionId )?.nodes || [] ).length;
	useEffect( () => {
		setRepoNodeIdx( null );
		setRepoCursor( null );
	}, [ selectedNodeCount, selectedRegionId, isPlacing ] );

	const stateRef = useRef<CanvasState>( {
		regions: [], selectedRegionId: null, onNodesChange, onDeselect,
		onPeekEnd, repoNodeIdx: null, repoCursor: null,
	} );
	stateRef.current = { regions, selectedRegionId, onNodesChange, onDeselect, onPeekEnd, repoNodeIdx, repoCursor };

	useEffect( () => {
		const canvas = canvasRef.current;
		if ( ! canvas ) return;
		void paintMap( canvas, drawState, ( ctx, W, H ) => {
			for ( const region of regions ) {
				// The nodes only matter for the selected region.
				drawRegion( ctx, region, W, H, region.id === selectedRegionId, repoNodeIdx, repoCursor );
			}
		} );
	} );

	function handleMouseMove( e: React.MouseEvent<HTMLCanvasElement> ) {
		const canvas = canvasRef.current!;
		const { x, y } = getCanvasCoords( canvas, e.nativeEvent );
		if ( repoNodeIdx !== null ) {
			setRepoCursor( { x, y } );
			return;
		}
		const ctx = canvas.getContext( '2d' )!;
		setHoveredId( findRegionAtPoint( ctx, x, y, regions, canvas.width, canvas.height )?.id ?? null );
	}

	function handleClick( e: React.MouseEvent<HTMLCanvasElement> ) {
		const canvas = canvasRef.current!;
		const { x, y } = getCanvasCoords( canvas, e.nativeEvent );
		const ctx = canvas.getContext( '2d' )!;
		const W   = canvas.width;
		const H   = canvas.height;

		if ( isPlacing ) {
			// The second click of a double click would place another one.
			if ( e.detail < 2 ) onPlace( { x, y } );
			return;
		}

		if ( repoNodeIdx !== null ) {
			const region = regions.find( ( r ) => r.id === selectedRegionId );
			if ( region && selectedRegionId !== null ) {
				onNodesChange( selectedRegionId, moveAreaNode( region, repoNodeIdx, x / W, y / H ) );
			}
			setRepoNodeIdx( null );
			setRepoCursor( null );
			return;
		}

		const selRegion = selectedRegionId ? regions.find( ( r ) => r.id === selectedRegionId ) : null;
		if ( selRegion ) {
			const nIdx = findNodeAtPoint( ctx, x, y, selRegion.nodes || [], W, H );
			if ( nIdx !== -1 ) {
				setRepoNodeIdx( nIdx );
				setRepoCursor( { x, y } );
				return;
			}
		}

		const hitRegion = findRegionAtPoint( ctx, x, y, regions, W, H );
		if ( hitRegion ) { onSelect( hitRegion.id ); return; }

		// Click empty space on selected region: add node (fixed-node shapes
		// can't grow — mirrors the areas canvas).
		if ( selRegion ) {
			const st = selRegion.shape_type || 'POLYGON';
			if ( st !== 'RECTANGLE' && st !== 'CIRCLE' ) {
				onNodesChange( selectedRegionId!, [ ...selRegion.nodes, { x: x / W, y: y / H } ] );
			}
			return;
		}

		onDeselect();
	}

	useEffect( () => {
		function onKeyDown( e: KeyboardEvent ) {
			const { regions: regionList, selectedRegionId: selId, onNodesChange: onChange,
				onDeselect: deselect, repoNodeIdx: nodeIdx, repoCursor: cursor } = stateRef.current;

			function drop() {
				setRepoNodeIdx( null );
				setRepoCursor( null );
			}

			if ( isFreeEscape( e ) ) {
				setHoveredId( null );
				stateRef.current.onPeekEnd();
				if ( nodeIdx !== null ) {
					drop();
				} else if ( selId !== null ) {
					deselect();
				}
				return;
			}

			// Without a picked-up node there is nothing the other keys act on.
			if ( nodeIdx === null || ! areCanvasKeysActive() ) return;
			const region = regionList.find( ( r ) => r.id === selId );
			if ( ! region ) return;

			if ( e.key === 'Delete' || e.key === 'Backspace' ) {
				e.preventDefault();
				if ( canRemoveAreaNode( region ) ) {
					onChange(
						region.id,
						( region.nodes || [] ).filter( ( _, i ) => i !== nodeIdx ),
					);
				}
				drop();
			} else if ( e.key === 'Enter' ) {
				e.preventDefault();
				if ( cursor ) {
					onChange( region.id, moveAreaNode(
						region, nodeIdx,
						cursor.x / canvasRef.current!.width,
						cursor.y / canvasRef.current!.height,
					) );
				}
				drop();
			}
		}

		document.addEventListener( 'keydown', onKeyDown );
		return () => document.removeEventListener( 'keydown', onKeyDown );
	}, [] );

	const isRepositioning = repoNodeIdx !== null;
	// In the way while a node is carried or a new region is placed.
	const cardId = isRepositioning || isPlacing ? null : peekRegionId ?? hoveredId;
	const cardRegion = regions.find( ( r ) => r.id === cardId );
	return (
		<div className={ `clouansp-node-canvas${ isRepositioning ? ' is-repositioning' : '' }${ isPlacing ? ' is-placing' : '' }` }>
			<CanvasZoomWrap
				label={ __( 'Map with the regions of its child maps', 'clouds-and-spaceships' ) }
				hasKeys
				overlay={
					<>
						{ overlay }
						{ cardRegion && hasRegionCard( cardRegion ) && (
							<RegionCardOnCanvas region={ cardRegion } canvasRef={ canvasRef } />
						) }
					</>
				}
			>
				<canvas
					ref={ canvasRef }
					onClick={ handleClick }
					onMouseMove={ handleMouseMove }
					onMouseLeave={ () => setHoveredId( null ) }
				/>
			</CanvasZoomWrap>
		</div>
	);
}
