import { Icon } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { mapMarker } from '@wordpress/icons';
import type { ReactNode } from 'react';
import Section from '../../../../shared/admin/Section';
import { getDefaultNodes, placeNodes } from '../../areas';
import { settingsToDrawState } from '../../canvas';
import HierarchyCanvas from '../canvases/HierarchyCanvas';
import HierarchyRegionList from '../lists/HierarchyRegionList';
import { DRAFT_ID, type ItemList } from '../useItems';
import type { LoadState } from '../useMapResource';
import AddTools from '../shared/AddTools';
import { SHAPE_ICONS } from '../shared/choiceIcons';
import { REGION_SHORTCUTS } from '../shortcuts';
import { useAddTool } from '../useAddTool';
import ItemsMode from './ItemsMode';
import {
	SHAPE_TYPES,
	SHAPE_TYPE_DEFAULT,
	type ShapeType,
} from '../../../choices';
import type {
	HierarchyRegion,
	MapSettings,
	Node,
	ParentMapRef,
} from '../../../types';

interface Props {
	mapId: number;
	settings: MapSettings;
	list: ItemList< HierarchyRegion >;
	loadState: LoadState;
	details: ReactNode;
	parentMaps: ParentMapRef[];
	/** Whether the region is open now; unsaved input can hold it back. */
	onOpen: ( id: number ) => boolean;
	onClose: () => void;
	/** Does something that closes the open form, after asking if needed. */
	onLeaveItem: ( next: () => void ) => void;
	onNodesChange: ( id: number, nodes: Node[] ) => void;
	onDelete: ( id: number ) => void;
}

export default function HierarchyPanel( {
	mapId,
	settings,
	list,
	loadState,
	details,
	parentMaps,
	onOpen,
	onClose,
	onLeaveItem,
	onNodesChange,
	onDelete,
}: Props ) {
	const { items, selected } = list;
	const { tool, toggle, clear } = useAddTool< ShapeType >(
		selected?.id ?? null
	);
	const shape = tool ?? SHAPE_TYPE_DEFAULT;
	const [ peekId, setPeekId ] = useState< number | null >( null );

	// The server refuses a region without a child map. So a new one stays a
	// draft in the editor until the user has picked a map and saves it.
	function addDraft( nodes: Node[] ) {
		onLeaveItem( () => {
			clear();
			list.add( {
				id: DRAFT_ID,
				parent_map_id: mapId,
				child_map_id: 0,
				shape_type: shape,
				nodes,
				canvas_styles: {
					fill: '#e8a020',
					stroke: '#e8a020',
					strokeWidth: 2,
				},
				title_override: null,
				description_override: null,
				child_map_title: '',
				child_map_excerpt: '',
				child_map_status: '',
				child_map_thumbnail: '',
				child_map_url: '',
				created_at: '',
				updated_at: '',
			} );
			list.select( DRAFT_ID );
		} );
	}

	const regions = items.filter( ( region ) => region.id !== DRAFT_ID );

	function hint(): string {
		if ( tool ) {
			return __(
				'Click the map where the new region belongs. Esc cancels.',
				'clouds-and-spaceships'
			);
		}
		return selected
			? __(
					'Click a node to pick it up, click again or press Enter to place it, Delete removes it, Esc cancels. Click empty canvas to add a node.',
					'clouds-and-spaceships'
			  )
			: __(
					'Draw a region that links to a child map. Visitors see a card on hover and open the child map with a click.',
					'clouds-and-spaceships'
			  );
	}

	return (
		<ItemsMode
			title={ __( 'Child maps', 'clouds-and-spaceships' ) }
			count={ regions.length }
			loadState={ loadState }
			addLabel={ __( 'Add region', 'clouds-and-spaceships' ) }
			onAdd={ () => addDraft( getDefaultNodes( shape ) ) }
			details={ details }
			hint={ hint() }
			shortcuts={ REGION_SHORTCUTS }
			canvas={
				<HierarchyCanvas
					drawState={ settingsToDrawState( settings ) }
					regions={ items }
					selectedRegionId={ selected?.id ?? null }
					onSelect={ onOpen }
					onDeselect={ onClose }
					onNodesChange={ onNodesChange }
					peekRegionId={ peekId }
					onPeekEnd={ () => setPeekId( null ) }
					isPlacing={ tool !== null }
					onPlace={ ( { x, y } ) =>
						addDraft(
							placeNodes( shape, {
								x: x / settings.width,
								y: ( y / settings.width ) * settings.aspectRatio,
							} )
						)
					}
					overlay={
						<AddTools
							choices={ SHAPE_TYPES }
							icons={ SHAPE_ICONS }
							active={ tool }
							onSelect={ toggle }
						/>
					}
				/>
			}
		>
			{ () => (
				<>
					<HierarchyRegionList
						regions={ regions }
						onSelect={ onOpen }
						onDelete={ onDelete }
						peekId={ peekId }
						onPeek={ setPeekId }
					/>
					{ parentMaps.length > 0 && (
						<Section
							title={ __(
								'Parent maps',
								'clouds-and-spaceships'
							) }
						>
							<p className="clouansp-help">
								{ __(
									'Maps that link to this one.',
									'clouds-and-spaceships'
								) }
							</p>
							<ul className="clouansp-parent-maps">
								{ parentMaps.map( ( p ) => (
									<li key={ p.map_id }>
										<a href={ p.url }>
											<Icon
												icon={ mapMarker }
												size={ 20 }
											/>
											{ p.title ||
												__(
													'(no title)',
													'clouds-and-spaceships'
												) }
										</a>
									</li>
								) ) }
							</ul>
						</Section>
					) }
				</>
			) }
		</ItemsMode>
	);
}
