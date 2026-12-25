import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';
import { settingsToDrawState } from '../../canvas';
import LabelsCanvas, { type LabelGeometry } from '../canvases/LabelsCanvas';
import { collectLabelPayload, defaultLabelFormData } from '../forms/LabelForm';
import LabelsList from '../lists/LabelsList';
import { POINT_SHORTCUTS } from '../shortcuts';
import { useCanvasKeyboard } from '../../../../shared/admin/useCanvasKeyboard';
import type { ItemList } from '../useItems';
import type { LoadState } from '../useMapResource';
import { useAddTool, type OtherLayers } from '../useAddTool';
import AddTools from '../shared/AddTools';
import { LABEL_ICONS } from '../shared/choiceIcons';
import ItemsMode from './ItemsMode';
import {
	LABEL_PLACEMENTS,
	LABEL_PLACEMENT_DEFAULT,
	type LabelPlacement,
} from '../../../choices';
import type {
	CanvasPoint,
	LabelSavePayload,
	MapLabel,
	MapSettings,
} from '../../../types';

// Internal clipboard for ⌘/Ctrl+C/V. Module scope so it survives mode
// switches within the editor page (not across page loads or other maps).
let clipboard: LabelSavePayload | null = null;

interface Props {
	settings: MapSettings;
	list: ItemList< MapLabel >;
	loadState: LoadState;
	details: ReactNode;
	others: OtherLayers;
	/** Whether the label is open now; unsaved input can hold it back. */
	onOpen: ( id: number ) => boolean;
	onClose: () => void;
	onCreate: ( payload: LabelSavePayload ) => void;
	onMove: ( id: number, position: Partial< LabelGeometry > ) => void;
	onDuplicate: ( id: number ) => void;
	onDelete: ( id: number ) => void;
}

export default function LabelsPanel( {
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
	const { tool, toggle } = useAddTool< LabelPlacement >(
		selected?.id ?? null
	);

	useCanvasKeyboard( {
		copy() {
			if ( ! selected ) {
				return false;
			}
			clipboard = collectLabelPayload(
				defaultLabelFormData( selected, null, null )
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
			const label = selected && list.find( selected.id );
			if ( ! label ) {
				return false;
			}
			onMove( label.id, {
				x: Math.max( 0, Math.round( label.x + dx ) ),
				y: Math.max( 0, Math.round( label.y + dy ) ),
			} );
			return true;
		},
	} );

	function createAt( { x, y }: CanvasPoint ) {
		onCreate(
			collectLabelPayload( {
				...defaultLabelFormData(
					null,
					Math.round( x ),
					Math.round( y )
				),
				placement: tool ?? LABEL_PLACEMENT_DEFAULT,
				text: __( 'New label', 'clouds-and-spaceships' ),
			} )
		);
	}

	function hint(): string {
		if ( tool ) {
			return __(
				'Click the map where the new label belongs. Esc cancels.',
				'clouds-and-spaceships'
			);
		}
		return selected
			? __(
					'Enter picks the label up and places it, Esc cancels. Arrow keys move it, Delete removes it.',
					'clouds-and-spaceships'
			  )
			: __(
					'Click a label to pick it up, click again to place it. The dot and the text of an indicator label move on their own.',
					'clouds-and-spaceships'
			  );
	}

	return (
		<ItemsMode
			title={ __( 'Labels', 'clouds-and-spaceships' ) }
			count={ items.length }
			loadState={ loadState }
			addLabel={ __( 'Add label', 'clouds-and-spaceships' ) }
			onAdd={ () =>
				createAt( {
					x: settings.width / 2,
					y: settings.width / settings.aspectRatio / 2,
				} )
			}
			searchLabel={ __( 'Search labels', 'clouds-and-spaceships' ) }
			details={ details }
			hint={ hint() }
			shortcuts={ POINT_SHORTCUTS }
			canvas={
				<LabelsCanvas
					drawState={ settingsToDrawState( settings ) }
					labels={ items }
					selectedLabelId={ selected?.id ?? null }
					onSelect={ onOpen }
					onDeselect={ onClose }
					onGeometryUpdate={ onMove }
					others={ others.layers }
					isPlacing={ tool !== null }
					onPlace={ createAt }
					overlay={
						<AddTools
							choices={ LABEL_PLACEMENTS }
							icons={ LABEL_ICONS }
							active={ tool }
							onSelect={ toggle }
							others={ others }
						/>
					}
				/>
			}
		>
			{ ( search ) => (
				<LabelsList
					labels={ items }
					search={ search }
					onSelect={ onOpen }
					onDuplicate={ onDuplicate }
					onDelete={ onDelete }
				/>
			) }
		</ItemsMode>
	);
}
