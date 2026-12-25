import { Button } from '@wordpress/components';
import { useDispatch } from '@wordpress/data';
import { useEffect, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';
import Callout from '../../../shared/admin/Callout';
import EditorHeader, { headerState } from '../../../shared/admin/EditorHeader';
import { ModeContent } from '../../../shared/admin/ModeLayout';
import Notices from '../../../shared/admin/Notices';
import {
	errorReason,
	useLeaveWarning,
	useSaves,
} from '../../../shared/admin/saves';
import CanvasNodeList from './CanvasNodeList';
import EdgeStyleModal from './forms/EdgeStyleModal';
import NodeModal from './forms/NodeModal';
import NodesPanel from './panels/NodesPanel';
import PathsPanel from './panels/PathsPanel';
import SettingsPanel from './panels/SettingsPanel';
import { nodeTitle } from './shared/NodeSwatch';
import StoryModeRail from './StoryModeRail';
import StoryStage from './StoryStage';
import { useStoryGraph } from './useStoryGraph';
import { apiFetch } from '../utils';
import type {
	CanvasMode,
	MapRenderData,
	PostStatus,
	StoryEdge,
	StoryNode,
	StoryPath,
	StorySettings,
	StoryTab,
} from '../../types';

/** The open node dialog: an existing node, or where a new one goes. */
type NodeDialog = { id: number } | { id: null; x: number; y: number };

function buildInitialSettings(): StorySettings {
	const d =
		window.clouanspStoryEditor ||
		( {} as typeof window.clouanspStoryEditor );
	return {
		title: d.title ?? '',
		status: d.status ?? 'draft',
		mapId: d.presetMapId ?? null,
		mapTitle: d.presetMapTitle ?? '',
		lineColor: '#ffffff',
		lineWidth: 3,
		lineStyle: 'solid',
		// A new story shows the whole linked map until the author says otherwise.
		showAreas: true,
		showObjects: true,
		showLabels: true,
		// Both opt-in: the map stays clickable and the window stays visible
		// until the author turns them off.
		disableMapClick: false,
		hideWindow: false,
		startNodeId: null,
		thumbnailId: null,
		thumbnailUrl: '',
		description: '',
		markerColor: '#00aaff',
		markerSize: 5,
		markerType: 'ring',
		markerIconId: null,
		markerIconUrl: '',
		markerIconOffsetX: 0,
		markerIconOffsetY: -30,
	};
}

export default function StoryEditorApp() {
	const d =
		window.clouanspStoryEditor ||
		( {} as typeof window.clouanspStoryEditor );
	const storyId = d.storyId || 0;
	const isNew = d.isNew || false;

	const saves = useSaves();
	const { createSuccessNotice } = useDispatch( noticesStore );

	const [ activeTab, setActiveTab ] = useState< StoryTab >( 'settings' );
	const [ viewUrl, setViewUrl ] = useState( d.viewUrl || '' );
	const [ isSaving, setIsSaving ] = useState( false );
	const [ settings, setSettings ] =
		useState< StorySettings >( buildInitialSettings );
	const graph = useStoryGraph( storyId, saves );
	const [ mapData, setMapData ] = useState< MapRenderData | null >( null );

	const [ canvasMode, setCanvasMode ] = useState< CanvasMode >( 'select' );
	const [ selectedNodeId, setSelectedNodeId ] = useState< number | null >(
		null
	);
	const [ edgeStartNodeId, setEdgeStartNodeId ] = useState< number | null >(
		null
	);
	const [ nodeDialog, setNodeDialog ] = useState< NodeDialog | null >( null );
	const [ edgeDialogId, setEdgeDialogId ] = useState< number | null >( null );

	// ── Unsaved settings ──────────────────────────────────────────────────────

	// What is stored, to compare with. Nodes, connections and paths have their
	// own requests; the start node belongs to the settings.
	const [ savedSettings, setSavedSettings ] = useState( () =>
		JSON.stringify( settings )
	);
	const latestSettings = useRef( settings );
	latestSettings.current = settings;
	const hasUnsavedSettings = JSON.stringify( settings ) !== savedSettings;

	// Creating a story ends in a page load that nobody has to confirm.
	const isRedirecting = useRef( false );
	useLeaveWarning(
		() =>
			! isRedirecting.current &&
			( hasUnsavedSettings || saves.state !== 'saved' )
	);

	function changeSettings( changes: Partial< StorySettings > ) {
		setSettings( ( prev ) => ( { ...prev, ...changes } ) );
	}

	// ── Loading ───────────────────────────────────────────────────────────────

	// Until the story is here, the editor only holds defaults. Saving those
	// would overwrite it.
	const [ isLoaded, setIsLoaded ] = useState( isNew );
	const [ loadError, setLoadError ] = useState( '' );

	async function loadStory() {
		setLoadError( '' );
		try {
			const { story, ...data } = await apiFetch< {
				story: StorySettings & { id: number; viewUrl: string };
				mapData: MapRenderData | null;
				nodes: StoryNode[];
				edges: StoryEdge[];
				paths: StoryPath[];
			} >( 'GET', `/stories/${ storyId }/data` );
			const { viewUrl: url, ...loaded } = story;
			setViewUrl( url );
			setSettings( loaded );
			setSavedSettings( JSON.stringify( loaded ) );
			graph.load( data );
			setMapData( data.mapData );
			setIsLoaded( true );
		} catch ( err ) {
			setLoadError( errorReason( err ) );
		}
	}

	useEffect( () => {
		if ( isNew ) {
			// "New story" in the map editor brings its map along.
			loadMap( settings.mapId );
		} else {
			void loadStory();
		}
	}, [] );

	// Counts the maps asked for, so that a slow answer cannot replace the map
	// picked after it.
	const mapRequest = useRef( 0 );

	function loadMap( mapId: number | null ) {
		const request = ++mapRequest.current;
		if ( ! mapId ) {
			setMapData( null );
			return;
		}
		void saves.load(
			async () => {
				try {
					const map = await apiFetch< MapRenderData >(
						'GET',
						`/maps/${ mapId }/data`
					);
					if ( request === mapRequest.current ) {
						setMapData( map );
					}
				} catch ( err ) {
					if ( request === mapRequest.current ) {
						setMapData( null );
						throw err;
					}
				}
			},
			__( 'The map could not be loaded.', 'clouds-and-spaceships' )
		);
	}

	// ── Story settings ────────────────────────────────────────────────────────

	/** Saves the story, and with it whatever failed before. */
	async function handleSave() {
		setIsSaving( true );
		await saves.retryFailed();
		await saves.run( storeSettings, {
			error: __(
				'The story could not be saved.',
				'clouds-and-spaceships'
			),
			key: 'settings',
		} );
		setIsSaving( isRedirecting.current );
	}

	async function storeSettings() {
		const next = latestSettings.current;
		const data = await apiFetch< {
			created?: boolean;
			editUrl?: string;
			viewUrl?: string;
		} >( 'POST', '/stories', {
			story_id: storyId,
			title: next.title,
			description: next.description,
			status: next.status,
			map_id: next.mapId ?? 0,
			line_color: next.lineColor,
			line_width: next.lineWidth,
			line_style: next.lineStyle,
			start_node_id: next.startNodeId ?? 0,
			thumbnail_id: next.thumbnailId ?? 0,
			marker_color: next.markerColor,
			marker_size: next.markerSize,
			marker_type: next.markerType,
			marker_icon_id: next.markerIconId ?? 0,
			marker_icon_offset_x: next.markerIconOffsetX,
			marker_icon_offset_y: next.markerIconOffsetY,
			show_areas: next.showAreas,
			show_objects: next.showObjects,
			show_labels: next.showLabels,
			disable_map_click: next.disableMapClick,
			hide_window: next.hideWindow,
		} );
		setSavedSettings( JSON.stringify( next ) );
		if ( data.created && data.editUrl ) {
			isRedirecting.current = true;
			window.location.href = data.editUrl;
			return;
		}
		if ( data.viewUrl !== undefined ) {
			setViewUrl( data.viewUrl );
		}
		createSuccessNotice( __( 'Story saved.', 'clouds-and-spaceships' ), {
			type: 'snackbar',
		} );
	}

	// ── Changes from buttons and menus ────────────────────────────────────────

	/**
	 * Deletes a node. If the story started with it, the server clears that
	 * setting too, so it is no unsaved change here.
	 *
	 * @param id
	 */
	async function removeNode( id: number ) {
		await graph.deleteNode( id );
		const withoutStart = ( prev: StorySettings ) =>
			prev.startNodeId === id ? { ...prev, startNodeId: null } : prev;
		setSettings( withoutStart );
		setSavedSettings( ( saved ) =>
			JSON.stringify( withoutStart( JSON.parse( saved ) ) )
		);
		setSelectedNodeId( ( selected ) =>
			selected === id ? null : selected
		);
	}

	function deleteNode( id: number ) {
		if (
			// eslint-disable-next-line no-alert
			! window.confirm(
				__(
					'Delete this node and all of its connections?',
					'clouds-and-spaceships'
				)
			)
		) {
			return;
		}
		void saves.run( () => removeNode( id ), {
			error: __(
				'The node could not be deleted.',
				'clouds-and-spaceships'
			),
		} );
	}

	function deleteEdge( id: number ) {
		if (
			// eslint-disable-next-line no-alert
			window.confirm(
				__( 'Delete this connection?', 'clouds-and-spaceships' )
			)
		) {
			void saves.run( () => graph.deleteEdge( id ), {
				error: __(
					'The connection could not be deleted.',
					'clouds-and-spaceships'
				),
			} );
		}
	}

	function deletePath( path: StoryPath ) {
		if (
			// eslint-disable-next-line no-alert
			window.confirm(
				sprintf(
					/* translators: %s: path label. */
					__(
						'Delete the path “%s”? Its nodes stay, without a path.',
						'clouds-and-spaceships'
					),
					path.label
				)
			)
		) {
			void saves.run( () => graph.deletePath( path.id ), {
				error: __(
					'The path could not be deleted.',
					'clouds-and-spaceships'
				),
			} );
		}
	}

	const orderError = __(
		'The new order could not be saved.',
		'clouds-and-spaceships'
	);

	function moveEdge( id: number, step: -1 | 1 ) {
		void saves.run( graph.moveEdge( id, step ), { error: orderError } );
	}

	function swapNodes( edge: StoryEdge ) {
		const send = graph.swapNodes( edge );
		void saves.run(
			async () => {
				await send();
				// The node that takes the first place becomes the start.
				setSettings( ( prev ) =>
					prev.startNodeId === edge.fromNodeId
						? { ...prev, startNodeId: edge.toNodeId }
						: prev
				);
			},
			{ error: orderError }
		);
	}

	const setStartNode = ( id: number ) =>
		changeSettings( { startNodeId: id } );

	// ── Canvas ────────────────────────────────────────────────────────────────

	function changeCanvasMode( mode: CanvasMode ) {
		setCanvasMode( mode );
		setEdgeStartNodeId( mode === 'connect' ? selectedNodeId : null );
	}

	function connectFrom( nodeId: number ) {
		setSelectedNodeId( nodeId );
		setEdgeStartNodeId( nodeId );
		setCanvasMode( 'connect' );
	}

	function handleNodeClick( nodeId: number ) {
		if ( canvasMode !== 'connect' ) {
			setSelectedNodeId( nodeId );
			return;
		}
		if ( edgeStartNodeId === nodeId ) {
			changeCanvasMode( 'select' );
			return;
		}
		if ( edgeStartNodeId !== null ) {
			void saves.run( () => graph.createEdge( edgeStartNodeId, nodeId ), {
				error: __(
					'The connection could not be added.',
					'clouds-and-spaceships'
				),
				// Nodes clicked quickly one after the other stay in order.
				lane: 'edges',
			} );
		}
		connectFrom( nodeId );
	}

	function handleCanvasClick( x: number, y: number ) {
		if ( canvasMode === 'connect' ) {
			changeCanvasMode( 'select' );
		} else if ( canvasMode === 'add' ) {
			setNodeDialog( { id: null, x, y } );
		} else if ( selectedNodeId !== null ) {
			graph.moveNode( selectedNodeId, x, y );
			setSelectedNodeId( null );
		}
	}

	function handleTabChange( tab: StoryTab ) {
		changeCanvasMode( 'select' );
		setSelectedNodeId( null );
		setActiveTab( tab );
	}

	function closeNodeDialog() {
		setNodeDialog( null );
		setSelectedNodeId( null );
	}

	const addNode = () => setNodeDialog( { id: null, x: 0.5, y: 0.5 } );
	const editNode = ( id: number ) => setNodeDialog( { id } );

	// ── Render ────────────────────────────────────────────────────────────────

	const pageTitle = isNew
		? __( 'New story', 'clouds-and-spaceships' )
		: settings.title || __( '(no title)', 'clouds-and-spaceships' );
	const dialogNode =
		graph.nodes.find( ( n ) => n.id === nodeDialog?.id ) ?? null;
	const dialogEdge = graph.edges.find( ( e ) => e.id === edgeDialogId );
	const titleOf = ( id: number ) => {
		const node = graph.nodes.find( ( n ) => n.id === id );
		return node ? nodeTitle( node ) : `#${ id }`;
	};

	return (
		<div className="clouansp-editor clouansp-editor--story">
			<EditorHeader
				pageTitle={ pageTitle }
				overviewUrl={ d.overviewUrl || '#' }
				viewUrl={ isNew ? '' : viewUrl }
				status={ settings.status }
				onStatusChange={ ( status: PostStatus ) =>
					changeSettings( { status } )
				}
				saveState={
					isLoaded
						? headerState( isNew, saves.state, hasUnsavedSettings )
						: undefined
				}
				isSaving={ isSaving }
				onSave={ handleSave }
				backLabel={ __( 'All stories', 'clouds-and-spaceships' ) }
				viewLabel={ __( 'View story', 'clouds-and-spaceships' ) }
				saveLabel={ __( 'Save story', 'clouds-and-spaceships' ) }
			/>

			{ ! isLoaded && ! loadError && (
				<div className="clouansp-loading">
					{ __( 'Loading…', 'clouds-and-spaceships' ) }
				</div>
			) }

			{ loadError && (
				<div className="clouansp-loading" role="alert">
					<Callout tone="error">
						{ __(
							'The story could not be loaded.',
							'clouds-and-spaceships'
						) }{ ' ' }
						{ loadError }
					</Callout>
					<Button variant="secondary" onClick={ loadStory }>
						{ __( 'Try again', 'clouds-and-spaceships' ) }
					</Button>
				</div>
			) }

			{ isLoaded && (
				<div className="clouansp-editor__main">
					<StoryModeRail
						activeTab={ activeTab }
						isNew={ isNew }
						onChange={ handleTabChange }
					/>
					<ModeContent mode={ activeTab }>
						{ activeTab === 'settings' && (
							<SettingsPanel
								settings={ settings }
								isMapHidden={
									!! mapData && mapData.status !== 'publish'
								}
								onChange={ changeSettings }
								onMapChange={ ( mapId, mapTitle ) => {
									changeSettings( { mapId, mapTitle } );
									loadMap( mapId );
								} }
								note={
									isNew && (
										<Callout tone="info">
											{ __(
												'Save the story once to add nodes and paths.',
												'clouds-and-spaceships'
											) }
										</Callout>
									)
								}
							/>
						) }
						{ activeTab === 'canvas' && (
							<CanvasNodeList
								nodes={ graph.nodes }
								edges={ graph.edges }
								paths={ graph.paths }
								startNodeId={ settings.startNodeId }
								selectedNodeId={ selectedNodeId }
								onAdd={ addNode }
								onSelect={ handleNodeClick }
								onEdit={ editNode }
								onDelete={ deleteNode }
								onSetStartNode={ setStartNode }
								onMoveEdge={ moveEdge }
								onSwapNodes={ swapNodes }
								onStyleEdge={ setEdgeDialogId }
								onDeleteEdge={ deleteEdge }
								onConnectFrom={ connectFrom }
							/>
						) }
						{ ( activeTab === 'settings' ||
							activeTab === 'canvas' ) && (
							<StoryStage
								isPreview={ activeTab === 'settings' }
								settings={ settings }
								onSettingsChange={ changeSettings }
								graph={ graph }
								mapData={ mapData }
								mode={ canvasMode }
								onModeChange={ changeCanvasMode }
								selectedNodeId={ selectedNodeId }
								edgeStartNodeId={ edgeStartNodeId }
								handlers={ {
									onNodeClick: handleNodeClick,
									onCanvasClick: handleCanvasClick,
									onEdgeClick: setEdgeDialogId,
									onNodeDragEnd: graph.moveNode,
								} }
								onEditNode={ editNode }
								onDeleteNode={ deleteNode }
								onDeselect={ () => setSelectedNodeId( null ) }
							/>
						) }
						{ activeTab === 'nodes' && (
							<NodesPanel
								nodes={ graph.nodes }
								edges={ graph.edges }
								paths={ graph.paths }
								startNodeId={ settings.startNodeId }
								onAddNode={ addNode }
								onEditNode={ editNode }
								onDeleteNode={ deleteNode }
								onSetStartNode={ setStartNode }
								onMoveEdge={ moveEdge }
								onDeleteEdge={ deleteEdge }
								onStyleEdge={ setEdgeDialogId }
							/>
						) }
						{ activeTab === 'paths' && (
							<PathsPanel
								graph={ graph }
								saves={ saves }
								onDeletePath={ deletePath }
							/>
						) }
					</ModeContent>
				</div>
			) }

			{ nodeDialog && ( nodeDialog.id === null || dialogNode ) && (
				<NodeModal
					node={ dialogNode }
					position={
						nodeDialog.id === null ? nodeDialog : dialogNode!
					}
					paths={ graph.paths }
					onSave={ ( form ) =>
						saves.track< unknown >( () =>
							dialogNode
								? graph.updateNode( dialogNode.id, form )
								: graph.createNode( form )
						)
					}
					onDelete={ () =>
						saves.track( () => removeNode( dialogNode!.id ) )
					}
					onClose={ closeNodeDialog }
				/>
			) }

			{ dialogEdge && (
				<EdgeStyleModal
					edge={ dialogEdge }
					from={ titleOf( dialogEdge.fromNodeId ) }
					to={ titleOf( dialogEdge.toNodeId ) }
					story={ settings }
					onSave={ ( form ) =>
						saves.track( () =>
							graph.styleEdge( dialogEdge.id, form )
						)
					}
					onDelete={ () =>
						saves.track( () => graph.deleteEdge( dialogEdge.id ) )
					}
					onClose={ () => setEdgeDialogId( null ) }
				/>
			) }

			<Notices />
		</div>
	);
}
