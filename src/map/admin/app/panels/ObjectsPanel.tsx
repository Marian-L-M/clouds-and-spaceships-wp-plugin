import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';
import { settingsToDrawState } from '../../canvas';
import ObjectsCanvas from '../canvases/ObjectsCanvas';
import {
	collectObjectPayload,
	defaultObjectFormData,
} from '../forms/ObjectForm';
import ObjectsList from '../lists/ObjectsList';
import { POINT_SHORTCUTS } from '../shortcuts';
import { useCanvasKeyboard } from '../../../../shared/admin/useCanvasKeyboard';
import type { ItemList } from '../useItems';
import type { LoadState } from '../useMapResource';
import { useAddTool, type OtherLayers } from '../useAddTool';
import AddTools from '../shared/AddTools';
import { OBJECT_MODE_ICONS } from '../shared/choiceIcons';
import ItemsMode from './ItemsMode';
import {
	OBJECT_DISPLAY_MODES,
	OBJECT_DISPLAY_MODE_DEFAULT,
	type ObjectDisplayMode,
} from '../../../choices';
import type {
	CanvasPoint,
	MapObject,
	MapSettings,
	ObjectSavePayload,
} from '../../../types';

// Internal clipboard for ⌘/Ctrl+C/V. Module scope so it survives mode
// switches within the editor page (not across page loads or other maps).
let clipboard: ObjectSavePayload | null = null;

interface Props {
	settings: MapSettings;
	list: ItemList< MapObject >;
	loadState: LoadState;
	details: ReactNode;
	others: OtherLayers;
	/** Whether the object is open now; unsaved input can hold it back. */
	onOpen: ( id: number ) => boolean;
	onClose: () => void;
	onCreate: ( payload: ObjectSavePayload ) => void;
	onMove: ( id: number, position: { x: number; y: number } ) => void;
	onDuplicate: ( id: number ) => void;
	onDelete: ( id: number ) => void;
}

export default function ObjectsPanel( {
	settings,
	list,
	loadState,
	details,
	others,
	onOpen,
	onClose,
	onCreate,
	onMove,
	onDuplicate,
	onDelete,
}: Props ) {
	const { items, selected } = list;
	const { tool, toggle } = useAddTool< ObjectDisplayMode >(
		selected?.id ?? null
	);

	useCanvasKeyboard( {
		copy() {
			if ( ! selected ) {
				return false;
			}
			clipboard = collectObjectPayload(
				defaultObjectFormData( selected, null, null )
			);
			return true;
		},
		paste() {
			if ( ! clipboard ) {
				return false;
			}
			// Every paste sits a bit further on, not on top of the last one.
			clipboard = {
				...clipboard,
				x: clipboard.x + 24,
				y: clipboard.y + 24,
			};
			onCreate( clipboard );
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
			onDelete( selected.id );
			return true;
		},
		nudge( dx, dy ) {
			// Read from the list: a held key is faster than the rendering.
			const object = selected && list.find( selected.id );
			if ( ! object ) {
				return false;
			}
			onMove( object.id, {
				x: Math.max( 0, Math.round( object.x + dx ) ),
				y: Math.max( 0, Math.round( object.y + dy ) ),
			} );
			return true;
		},
	} );

	function createAt( { x, y }: CanvasPoint ) {
		onCreate(
			collectObjectPayload( {
				...defaultObjectFormData(
					null,
					Math.round( x ),
					Math.round( y )
				),
				display_mode: tool ?? OBJECT_DISPLAY_MODE_DEFAULT,
				title: __( 'New object', 'clouds-and-spaceships' ),
			} )
		);
	}

	function hint(): string {
		if ( tool ) {
			return __(
				'Click the map where the new object belongs. Esc cancels.',
				'clouds-and-spaceships'
			);
		}
		return selected
			? __(
					'Enter picks the object up and places it, Esc cancels. Arrow keys move it, Delete removes it.',
					'clouds-and-spaceships'
			  )
			: __(
					'Click the map to place an object. Click an object to pick it up, click again to place it.',
					'clouds-and-spaceships'
			  );
	}

	return (
		<ItemsMode
			title={ __( 'Objects', 'clouds-and-spaceships' ) }
			count={ items.length }
			loadState={ loadState }
			addLabel={ __( 'Add object', 'clouds-and-spaceships' ) }
			onAdd={ () =>
				createAt( {
					x: settings.width / 2,
					y: settings.width / settings.aspectRatio / 2,
				} )
			}
			searchLabel={ __( 'Search objects', 'clouds-and-spaceships' ) }
			details={ details }
			hint={ hint() }
			shortcuts={ POINT_SHORTCUTS }
			canvas={
				<ObjectsCanvas
					drawState={ settingsToDrawState( settings ) }
					objects={ items }
					selectedObjectId={ selected?.id ?? null }
					onSelect={ onOpen }
					onDeselect={ onClose }
					onPositionUpdate={ ( id, x, y ) => onMove( id, { x, y } ) }
					others={ others.layers }
					isPlacing={ tool !== null }
					onPlace={ createAt }
					overlay={
						<AddTools
							choices={ OBJECT_DISPLAY_MODES }
							icons={ OBJECT_MODE_ICONS }
							active={ tool }
							onSelect={ toggle }
							others={ others }
						/>
					}
				/>
			}
		>
			{ ( search ) => (
				<ObjectsList
					objects={ items }
					search={ search }
					onSelect={ onOpen }
					onDuplicate={ onDuplicate }
					onDelete={ onDelete }
				/>
			) }
		</ItemsMode>
	);
}
