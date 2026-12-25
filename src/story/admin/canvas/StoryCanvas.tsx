import { useRef, useEffect, useCallback } from '@wordpress/element';
import {
	drawStory,
	drawPendingEdge,
	getNodeAtPoint,
	getEdgeAtPoint,
	preloadImages,
} from './canvas';
import type { DrawState } from './canvas';
import { mapCanvasHeight } from '../../../shared/map-geometry';
import type {
	MapAreaRef,
	MapObjectRef,
	MapRenderData,
	StoryEdge,
	StoryNode,
	StoryPath,
	StorySettings,
} from '../../types';

/** What the mouse does on the canvas. Positions are fractions of its size. */
export interface StoryCanvasHandlers {
	onNodeClick: ( nodeId: number ) => void;
	onCanvasClick: ( x: number, y: number ) => void;
	onEdgeClick: ( edgeId: number ) => void;
	onNodeDragEnd: ( nodeId: number, x: number, y: number ) => void;
}

interface Props {
	/** Line style, marker and map layers of the story. */
	story: StorySettings;
	mapData: MapRenderData | null;
	nodes: StoryNode[];
	edges: StoryEdge[];
	paths: StoryPath[];
	selectedNodeId?: number | null;
	/** Draws a line from this node to the mouse. */
	edgeStartNodeId?: number | null;
	/** Shape of the mouse pointer beside the nodes. */
	cursor?: 'default' | 'crosshair';
	/** Leave out for a picture that cannot be edited. */
	handlers?: StoryCanvasHandlers;
}

const NO_OBJECTS: MapObjectRef[] = [];
const NO_AREAS: MapAreaRef[] = [];

/**
 * Draws a story on its map.
 *
 * @param {Object}      props
 * @param {Object}      props.story
 * @param {Object|null} props.mapData
 * @param {Array}       props.nodes
 * @param {Array}       props.edges
 * @param {Array}       props.paths
 * @param {number|null} props.selectedNodeId
 * @param {number|null} props.edgeStartNodeId
 * @param {string}      props.cursor
 * @param {Object}      props.handlers
 */
export default function StoryCanvas( {
	story,
	mapData,
	nodes,
	edges,
	paths,
	selectedNodeId = null,
	edgeStartNodeId = null,
	cursor = 'default',
	handlers,
}: Props ) {
	const canvasRef = useRef< HTMLCanvasElement >( null );
	const mapObjects = mapData?.objects ?? NO_OBJECTS;
	const { markerIconUrl } = story;
	const state: DrawState = {
		...story,
		layers: {
			areas: story.showAreas,
			objects: story.showObjects,
			labels: story.showLabels,
		},
		mapData,
		mapObjects,
		mapAreas: mapData?.areas ?? NO_AREAS,
		nodes,
		edges,
		paths,
		selectedNodeId,
		edgeStartNodeId,
	};
	const stateRef = useRef( state );
	const dragging = useRef< {
		nodeId: number;
		startX: number;
		startY: number;
	} | null >( null );
	const isPressed = useRef( false );
	const mousePos = useRef< { x: number; y: number } | null >( null );
	const animFrame = useRef< number >( 0 );

	const canvasW = mapData?.width ?? 900;
	const canvasH = mapData
		? mapCanvasHeight( mapData.width, mapData.aspectRatio )
		: 600;

	// Keep stateRef current and sync the cursor when the tool changes.
	useEffect( () => {
		stateRef.current = state;
		if ( ! dragging.current ) {
			setCursor( cursor );
		}
	} );

	// Preload all image URLs.
	useEffect( () => {
		const urls: string[] = [];
		if ( mapData?.bgImageUrl )  urls.push( mapData.bgImageUrl );
		if ( mapData?.imageUrl )    urls.push( mapData.imageUrl );
		mapObjects.forEach( ( o ) => { if ( o.iconUrl ) urls.push( o.iconUrl ); } );
		nodes.forEach( ( n ) => {
			if ( n.iconUrl )         urls.push( n.iconUrl );
			if ( n.markerIconUrl )   urls.push( n.markerIconUrl );
		} );
		paths.forEach( ( p ) => { if ( p.markerIconUrl ) urls.push( p.markerIconUrl ); } );
		if ( markerIconUrl ) urls.push( markerIconUrl );
		preloadImages( urls );
	}, [ mapData, mapObjects, nodes, paths, markerIconUrl ] );

	// Render loop.
	const render = useCallback( () => {
		const canvas = canvasRef.current;
		if ( ! canvas ) return;
		const ctx = canvas.getContext( '2d' );
		if ( ! ctx ) return;
		const s = stateRef.current;
		const W = canvas.width;
		const H = canvas.height;

		drawStory( ctx, W, H, s );

		// Pending edge overlay.
		if ( s.edgeStartNodeId !== null && mousePos.current ) {
			const fromNode = s.nodes.find( ( n ) => n.id === s.edgeStartNodeId );
			if ( fromNode ) {
				drawPendingEdge( ctx, W, H, fromNode, mousePos.current.x, mousePos.current.y, s.lineColor );
			}
		}

		animFrame.current = requestAnimationFrame( render );
	}, [] );

	useEffect( () => {
		animFrame.current = requestAnimationFrame( render );
		return () => cancelAnimationFrame( animFrame.current );
	}, [ render ] );

	// ── Pointer helpers ───────────────────────────────────────────────────────

	function getCanvasCoords( e: React.MouseEvent< HTMLCanvasElement > ): { x: number; y: number } {
		const rect = canvasRef.current!.getBoundingClientRect();
		const scaleX = canvasRef.current!.width  / rect.width;
		const scaleY = canvasRef.current!.height / rect.height;
		return {
			x: ( e.clientX - rect.left ) * scaleX,
			y: ( e.clientY - rect.top  ) * scaleY,
		};
	}

	function setCursor( value: string ) {
		if ( canvasRef.current ) canvasRef.current.style.cursor = value;
	}

	// ── Pointer handlers ──────────────────────────────────────────────────────

	function handlePointerDown( e: React.PointerEvent< HTMLCanvasElement > ) {
		if ( ! handlers || e.button !== 0 ) return;
		const { x, y } = getCanvasCoords( e );
		const canvas   = canvasRef.current!;
		const s        = stateRef.current;

		isPressed.current = true;
		const nodeId = getNodeAtPoint( x, y, s.nodes, canvas.width, canvas.height );
		if ( nodeId !== null ) {
			dragging.current = { nodeId, startX: x, startY: y };
			// The toolbar floats on the canvas; the drag goes on below it.
			canvas.setPointerCapture( e.pointerId );
			setCursor( 'grabbing' );
		}
	}

	function handlePointerMove( e: React.PointerEvent< HTMLCanvasElement > ) {
		if ( ! handlers ) return;
		const { x, y } = getCanvasCoords( e );
		mousePos.current = { x, y };

		// While dragging the cursor is already 'grabbing'.
		if ( dragging.current || cursor !== 'default' ) return;

		const canvas = canvasRef.current!;
		const s      = stateRef.current;
		const nodeId = getNodeAtPoint( x, y, s.nodes, canvas.width, canvas.height );
		setCursor( nodeId !== null ? 'grab' : 'default' );
	}

	function handlePointerUp( e: React.PointerEvent< HTMLCanvasElement > ) {
		// Released here after a press elsewhere, e.g. while selecting text.
		if ( ! handlers || e.button !== 0 || ! isPressed.current ) return;
		isPressed.current = false;
		const { x, y } = getCanvasCoords( e );
		const canvas   = canvasRef.current!;
		const s        = stateRef.current;

		if ( dragging.current ) {
			const { nodeId, startX, startY } = dragging.current;
			dragging.current = null;

			const dx = x - startX;
			const dy = y - startY;
			if ( Math.sqrt( dx * dx + dy * dy ) > 4 ) {
				const nx = Math.max( 0, Math.min( 1, x / canvas.width  ) );
				const ny = Math.max( 0, Math.min( 1, y / canvas.height ) );
				handlers.onNodeDragEnd( nodeId, nx, ny );
			} else {
				// Short movement = click: select the node.
				handlers.onNodeClick( nodeId );
			}

			// Restore hover cursor.
			const hoverNodeId = getNodeAtPoint( x, y, s.nodes, canvas.width, canvas.height );
			setCursor( cursor === 'default' && hoverNodeId !== null ? 'grab' : cursor );
			return;
		}

		const nodeId = getNodeAtPoint( x, y, s.nodes, canvas.width, canvas.height );
		if ( nodeId !== null ) {
			handlers.onNodeClick( nodeId );
			return;
		}

		const edgeId = getEdgeAtPoint( x, y, s.edges, s.nodes, canvas.width, canvas.height );
		if ( edgeId !== null ) {
			handlers.onEdgeClick( edgeId );
			return;
		}

		// Empty canvas click — add node or cancel edge mode.
		const nx = Math.max( 0, Math.min( 1, x / canvas.width  ) );
		const ny = Math.max( 0, Math.min( 1, y / canvas.height ) );
		handlers.onCanvasClick( nx, ny );
	}

	function handlePointerLeave() {
		mousePos.current = null;
		if ( ! dragging.current ) {
			isPressed.current = false;
			setCursor( cursor );
		}
	}

	// On a touch screen: the browser took the gesture for scrolling.
	function handlePointerCancel() {
		dragging.current = null;
		isPressed.current = false;
	}

	return (
		<canvas
			ref={ canvasRef }
			width={ canvasW }
			height={ canvasH }
			onPointerDown={ handlePointerDown }
			onPointerMove={ handlePointerMove }
			onPointerUp={ handlePointerUp }
			onPointerLeave={ handlePointerLeave }
			onPointerCancel={ handlePointerCancel }
		/>
	);
}
