import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';
import {
	canRemoveAreaNode,
	getDefaultNodes,
	moveAreaNode,
	placeNodes,
} from '../../areas';
import { settingsToDrawState } from '../../canvas';
import AreasCanvas from '../canvases/AreasCanvas';
import { AREAS } from '../itemKinds';
import AreasList from '../lists/AreasList';
import { AREA_SHORTCUTS } from '../shortcuts';
import { useCanvasKeyboard } from '../../../../shared/admin/useCanvasKeyboard';
import type { ItemList } from '../useItems';
import type { LoadState } from '../useMapResource';
import { useAddTool, type OtherLayers } from '../useAddTool';
import AddTools from '../shared/AddTools';
import { SHAPE_ICONS } from '../shared/choiceIcons';
import ItemsMode from './ItemsMode';
import {
	SHAPE_TYPES,
	SHAPE_TYPE_DEFAULT,
	type ShapeType,
} from '../../../choices';
import type { MapArea, MapSettings, Node } from '../../../types';

// Internal clipboard for ⌘/Ctrl+C/V. Module scope so it survives mode
// switches within the editor page (not across page loads or other maps).
let clipboard: MapArea | null = null;

interface Props {
	settings: MapSettings;
	list: ItemList< MapArea >;
	loadState: LoadState;
	details: ReactNode;
	others: OtherLayers;
	/** Whether the area is open now; unsaved input can hold it back. */
	onOpen: ( id: number ) => boolean;
	onClose: () => void;
	onCreate: ( payload: object ) => void;
	onNodesChange: ( id: number, nodes: Node[] ) => void;
	/** Moves the nodes of a copy off the original. */
	shiftNodes: ( nodes: Node[] ) => Node[];
	onDuplicate: ( id: number ) => void;
	onDelete: ( id: number ) => void;
	// Owned by MapEditorApp: "Add node" in the form needs it too.
	focusedNodeIdx: number | null;
	onNodeFocusChange: ( idx: number | null ) => void;
}

export default function AreasPanel( {
	settings,
	list,
	loadState,
	details,
	others,
	onOpen,
	onClose,
	onCreate,
	onNodesChange,
	shiftNodes,
	onDuplicate,
	onDelete,
	focusedNodeIdx,
	onNodeFocusChange,
}: Props ) {
	const { items, selected } = list;
	const { tool, toggle } = useAddTool< ShapeType >( selected?.id ?? null );
	const canvasW = settings.width || 1000;
	const canvasH = canvasW / ( settings.aspectRatio || 1 );

	// Tab steps through the nodes of the open area. Arrow keys then nudge the
	// focused node instead of the whole area, Delete removes it, Escape leaves
	// it (in the canvas, before closing the area), and new nodes go after it.
	useEffect( () => {
		onNodeFocusChange( null );
	}, [ selected?.id ] );

	// The list of nodes in the form can get shorter; keep the index valid.
	const nodeCount = selected?.nodes?.length ?? 0;
	useEffect( () => {
		if ( focusedNodeIdx !== null && focusedNodeIdx >= nodeCount ) {
			onNodeFocusChange( nodeCount ? nodeCount - 1 : null );
		}
	}, [ nodeCount ] );

	useCanvasKeyboard( {
		copy() {
			clipboard = selected ?? clipboard;
			return selected !== null;
		},
		paste() {
			if ( ! clipboard ) {
				return false;
			}
			// Every paste sits a bit further on, not on top of the last one.
			clipboard = {
				...clipboard,
				nodes: shiftNodes( clipboard.nodes || [] ),
			};
			onCreate( AREAS.toPayload( AREAS.toForm( clipboard ), clipboard ) );
			return true;
		},
		duplicate() {
			if ( ! selected ) {
				return false;
			}
			onDuplicate( selected.id );
			return true;
		},
		remove() {
			if ( ! selected ) {
				return false;
			}
			if ( focusedNodeIdx === null ) {
				onDelete( selected.id );
			} else if ( canRemoveAreaNode( selected ) ) {
				onNodesChange(
					selected.id,
					selected.nodes.filter( ( _, i ) => i !== focusedNodeIdx )
				);
				// Repeated presses walk backwards.
				onNodeFocusChange( Math.max( 0, focusedNodeIdx - 1 ) );
			}
			return true;
		},
		nudge( dx, dy ) {
			// Read from the list: a held key is faster than the rendering.
			const area = selected && list.find( selected.id );
			if ( ! area ) {
				return false;
			}
			const nodes = area.nodes || [];
			const node =
				focusedNodeIdx === null ? undefined : nodes[ focusedNodeIdx ];
			onNodesChange(
				area.id,
				node
					? moveAreaNode(
							area,
							focusedNodeIdx!,
							Math.min( 1, Math.max( 0, node.x + dx / canvasW ) ),
							Math.min( 1, Math.max( 0, node.y + dy / canvasH ) )
					  )
					: nodes.map( ( n ) => ( {
							...n,
							x: n.x + dx / canvasW,
							y: n.y + dy / canvasH,
					  } ) )
			);
			return true;
		},
		// After the last node Tab moves on to the next control.
		tab( backwards ) {
			const first = backwards ? nodeCount - 1 : 0;
			const next =
				focusedNodeIdx === null
					? first
					: focusedNodeIdx + ( backwards ? -1 : 1 );
			const isNode = next >= 0 && next < nodeCount;
			onNodeFocusChange( isNode ? next : null );
			return isNode;
		},
	} );

	const shape = tool ?? SHAPE_TYPE_DEFAULT;

	function create( nodes: Node[] ) {
		onCreate( {
			title: __( 'New area', 'clouds-and-spaceships' ),
			shape_type: shape,
			nodes: JSON.stringify( nodes ),
			style_fill: '#2271b1',
			style_stroke: '#2271b1',
			style_stroke_width: 2,
		} );
	}

	function hint(): string {
		if ( tool ) {
			return __(
				'Click the map where the new area belongs. Esc cancels.',
				'clouds-and-spaceships'
			);
		}
		if ( ! selected ) {
			return __(
				'Click an area to select it. Pick a shape in the toolbar to draw a new one.',
				'clouds-and-spaceships'
			);
		}
		if ( focusedNodeIdx !== null ) {
			return __(
				'Arrow keys move the node, Delete removes it, Tab goes to the next one, Esc leaves it.',
				'clouds-and-spaceships'
			);
		}
		return __(
			'Click a node to pick it up, click again to place it. Click empty canvas to add a node. Arrow keys move the area, Tab goes to its nodes, Delete removes it.',
			'clouds-and-spaceships'
		);
	}

	return (
		<ItemsMode
			title={ __( 'Areas', 'clouds-and-spaceships' ) }
			count={ items.length }
			loadState={ loadState }
			addLabel={ __( 'Add area', 'clouds-and-spaceships' ) }
			onAdd={ () => create( getDefaultNodes( shape ) ) }
			searchLabel={ __( 'Search areas', 'clouds-and-spaceships' ) }
			details={ details }
			hint={ hint() }
			shortcuts={ AREA_SHORTCUTS }
			canvas={
				<AreasCanvas
					drawState={ settingsToDrawState( settings ) }
					areas={ items }
					selectedAreaId={ selected?.id ?? null }
					focusedNodeIdx={ focusedNodeIdx }
					onSelect={ onOpen }
					onDeselect={ onClose }
					onNodesChange={ onNodesChange }
					onNodeFocusChange={ onNodeFocusChange }
					others={ others.layers }
					isPlacing={ tool !== null }
					onPlace={ ( { x, y } ) =>
						create(
							placeNodes( shape, {
								x: x / canvasW,
								y: y / canvasH,
							} )
						)
					}
					overlay={
						<AddTools
							choices={ SHAPE_TYPES }
							icons={ SHAPE_ICONS }
							active={ tool }
							onSelect={ toggle }
							others={ others }
						/>
					}
				/>
			}
		>
			{ ( search ) => (
				<AreasList
					areas={ items }
					search={ search }
					onSelect={ onOpen }
					onDuplicate={ onDuplicate }
					onDelete={ onDelete }
				/>
			) }
		</ItemsMode>
	);
}
