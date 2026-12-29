import { Button, Icon, SelectControl } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';
import { lineSolid, link, plus } from '@wordpress/icons';
import CanvasTools, {
	ToolPopover,
	type Tool,
} from '../../../shared/admin/CanvasTools';
import CanvasZoomWrap from '../../../shared/admin/CanvasZoomWrap';
import ColorField from '../../../shared/admin/ColorField';
import { layersIcon, selectIcon } from '../../../shared/admin/icons';
import { Stage } from '../../../shared/admin/ModeLayout';
import NumberField from '../../../shared/admin/NumberField';
import ShortcutsButton from '../../../shared/admin/Shortcuts';
import { useCanvasKeyboard } from '../../../shared/admin/useCanvasKeyboard';
import StoryCanvas, { type StoryCanvasHandlers } from '../canvas/StoryCanvas';
import { STORY_SHORTCUTS } from './shortcuts';
import { LINE_STYLE_OPTIONS } from './shared/lineStyles';
import MapLayerFields from './shared/MapLayerFields';
import { nodeTitle } from './shared/NodeSwatch';
import type { StoryGraph } from './useStoryGraph';
import type {
	CanvasMode,
	LineStyle,
	MapRenderData,
	StorySettings,
} from '../../types';

const TOOLS: Tool< CanvasMode >[] = [
	{
		id: 'select',
		label: __( 'Select', 'clouds-and-spaceships' ),
		icon: selectIcon,
	},
	{
		id: 'add',
		label: __( 'Add node', 'clouds-and-spaceships' ),
		icon: plus,
	},
	{
		id: 'connect',
		label: __( 'Connect', 'clouds-and-spaceships' ),
		icon: link,
	},
];

function hintFor(
	mode: CanvasMode,
	hasSelection: boolean,
	isConnecting: boolean
): string {
	if ( mode === 'add' ) {
		return __(
			'Click the map where the new node belongs. Esc goes back to selecting.',
			'clouds-and-spaceships'
		);
	}
	if ( mode === 'connect' ) {
		return isConnecting
			? __(
					'Click the next node to connect it. Press Enter or Esc to finish the path.',
					'clouds-and-spaceships'
			  )
			: __(
					'Click the node where the connection starts.',
					'clouds-and-spaceships'
			  );
	}
	return hasSelection
		? __(
				'Click the map to move the node there. Enter edits it, Delete removes it, Esc deselects.',
				'clouds-and-spaceships'
		  )
		: __(
				'Click a node to select it, or drag it to move it. Click a line to style the connection.',
				'clouds-and-spaceships'
		  );
}

interface Props {
	/** Beside the settings the canvas only shows what they change. */
	isPreview: boolean;
	settings: StorySettings;
	onSettingsChange: ( changes: Partial< StorySettings > ) => void;
	graph: StoryGraph;
	mapData: MapRenderData | null;
	mode: CanvasMode;
	onModeChange: ( mode: CanvasMode ) => void;
	selectedNodeId: number | null;
	edgeStartNodeId: number | null;
	handlers: StoryCanvasHandlers;
	onEditNode: ( nodeId: number ) => void;
	onDeleteNode: ( nodeId: number ) => void;
	onDeselect: () => void;
}

/**
 * The canvas of the story. The Settings and the Canvas mode share it, so it
 * keeps its zoom and scroll position when switching between them.
 *
 * @param {Object}      props
 * @param {boolean}     props.isPreview
 * @param {Object}      props.settings
 * @param {Function}    props.onSettingsChange
 * @param {Object}      props.graph
 * @param {Object|null} props.mapData
 * @param {string}      props.mode
 * @param {Function}    props.onModeChange
 * @param {number|null} props.selectedNodeId
 * @param {number|null} props.edgeStartNodeId
 * @param {Object}      props.handlers
 * @param {Function}    props.onEditNode
 * @param {Function}    props.onDeleteNode
 * @param {Function}    props.onDeselect
 */
export default function StoryStage( {
	isPreview,
	settings,
	onSettingsChange,
	graph,
	mapData,
	mode,
	onModeChange,
	selectedNodeId,
	edgeStartNodeId,
	handlers,
	onEditNode,
	onDeleteNode,
	onDeselect,
}: Props ) {
	const connectingFrom = graph.nodes.find(
		( n ) => n.id === edgeStartNodeId
	);

	/**
	 * Hands the selected node to an action, if there is one to act on.
	 * @param action
	 */
	function withSelection( action: ( nodeId: number ) => void ): boolean {
		if ( mode !== 'select' || selectedNodeId === null ) {
			return false;
		}
		action( selectedNodeId );
		return true;
	}

	useCanvasKeyboard(
		isPreview
			? {}
			: {
					enter() {
						if ( mode === 'connect' ) {
							onModeChange( 'select' );
							return true;
						}
						return withSelection( onEditNode );
					},
					remove: () => withSelection( onDeleteNode ),
					escape() {
						if ( mode === 'select' ) {
							onDeselect();
						} else {
							onModeChange( 'select' );
						}
					},
			  }
	);

	let hint = hintFor( mode, selectedNodeId !== null, !! connectingFrom );
	if ( isPreview ) {
		hint = settings.mapId
			? __(
					'Live preview of the story on its map.',
					'clouds-and-spaceships'
			  )
			: __(
					'Choose a map in the settings to see it here.',
					'clouds-and-spaceships'
			  );
	}

	const overlay = ! isPreview && (
		<>
			{ connectingFrom && (
				<div
					className="clouansp-canvas-banner clouansp-float"
					role="status"
				>
					<Icon icon={ link } size={ 20 } />
					<span>
						{ sprintf(
							/* translators: %s: name of the node the connection starts at. */
							__( 'Connecting from %s', 'clouds-and-spaceships' ),
							nodeTitle( connectingFrom )
						) }
					</span>
					<Button
						variant="link"
						onClick={ () => onModeChange( 'select' ) }
					>
						{ __( 'Finish', 'clouds-and-spaceships' ) }
					</Button>
				</div>
			) }
			<CanvasTools
				label={ __( 'Canvas tools', 'clouds-and-spaceships' ) }
				tools={ TOOLS }
				active={ mode }
				onSelect={ onModeChange }
			>
				<ToolPopover
					label={ __( 'Line style', 'clouds-and-spaceships' ) }
					icon={ lineSolid }
					title={ __(
						'Default line style',
						'clouds-and-spaceships'
					) }
				>
					<div className="clouansp-half">
						<ColorField
							label={ __( 'Color', 'clouds-and-spaceships' ) }
							value={ settings.lineColor }
							onChange={ ( v ) =>
								onSettingsChange( { lineColor: v } )
							}
						/>
					</div>
					<div className="clouansp-half">
						<NumberField
							label={ __( 'Width', 'clouds-and-spaceships' ) }
							unit={ __( 'px', 'clouds-and-spaceships' ) }
							min={ 0.5 }
							max={ 20 }
							step={ 0.5 }
							value={ settings.lineWidth }
							onChange={ ( v ) =>
								onSettingsChange( {
									lineWidth:
										parseFloat( v ) || settings.lineWidth,
								} )
							}
						/>
					</div>
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Style', 'clouds-and-spaceships' ) }
						value={ settings.lineStyle }
						options={ LINE_STYLE_OPTIONS }
						onChange={ ( v ) =>
							onSettingsChange( { lineStyle: v as LineStyle } )
						}
					/>
					<p className="clouansp-help">
						{ __(
							'A single connection can have a style of its own.',
							'clouds-and-spaceships'
						) }
					</p>
				</ToolPopover>
				{ settings.mapId && (
					<ToolPopover
						label={ __( 'Map layers', 'clouds-and-spaceships' ) }
						icon={ layersIcon }
						title={ __( 'Map layers', 'clouds-and-spaceships' ) }
					>
						<MapLayerFields
							settings={ settings }
							onChange={ onSettingsChange }
						/>
					</ToolPopover>
				) }
			</CanvasTools>
		</>
	);

	return (
		<Stage
			hintIcon={ isPreview ? 'info' : 'keyboard' }
			hint={ hint }
			hintAction={
				! isPreview && <ShortcutsButton groups={ STORY_SHORTCUTS } />
			}
		>
			<CanvasZoomWrap
				label={ __( 'Map with the story', 'clouds-and-spaceships' ) }
				hasKeys={ ! isPreview }
				overlay={ overlay }
			>
				<StoryCanvas
					story={ settings }
					mapData={ mapData }
					nodes={ graph.nodes }
					edges={ graph.edges }
					paths={ graph.paths }
					selectedNodeId={ selectedNodeId }
					edgeStartNodeId={ edgeStartNodeId }
					cursor={ mode === 'select' ? 'default' : 'crosshair' }
					handlers={ isPreview ? undefined : handlers }
				/>
			</CanvasZoomWrap>
		</Stage>
	);
}
