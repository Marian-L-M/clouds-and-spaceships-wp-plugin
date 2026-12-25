import { useDispatch } from '@wordpress/data';
import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';
import EditorHeader, { headerState } from '../../../shared/admin/EditorHeader';
import { ModeContent } from '../../../shared/admin/ModeLayout';
import Notices from '../../../shared/admin/Notices';
import { useLeaveWarning, useSaves } from '../../../shared/admin/saves';
import AreaForm from './forms/AreaForm';
import HierarchyRegionForm from './forms/HierarchyRegionForm';
import LabelForm, {
	collectLabelPayload,
	defaultLabelFormData,
} from './forms/LabelForm';
import NodeList from './forms/NodeList';
import ObjectForm, {
	collectObjectPayload,
	defaultObjectFormData,
} from './forms/ObjectForm';
import ItemDetails, { type OpenItem } from './ItemDetails';
import { AREAS, LABELS, OBJECTS, REGIONS, pick, type ItemKind } from './itemKinds';
import MapModeRail from './MapModeRail';
import AreasPanel from './panels/AreasPanel';
import DescriptionPanel from './panels/DescriptionPanel';
import HierarchyPanel from './panels/HierarchyPanel';
import LabelsPanel from './panels/LabelsPanel';
import ObjectsPanel from './panels/ObjectsPanel';
import PreviewPanel from './panels/PreviewPanel';
import SettingsPanel from './panels/SettingsPanel';
import UnsavedDialog from './UnsavedDialog';
import { DRAFT_ID, useItems, type Item, type ItemList } from './useItems';
import { useMapResource } from './useMapResource';
import { normalizeNodesForShapeType } from '../areas';
import { iconLibraryCache, loadIconLibraryIntoCache } from '../icons';
import { apiFetch } from '../utils';
import type { MapLayers } from '../layers';
import type { OtherLayers } from './useAddTool';
import type {
	HierarchyRegion,
	LabelFormData,
	LibraryIcon,
	MapArea,
	MapLabel,
	MapObject,
	MapSettings,
	Node,
	ParentMapRef,
	PostStatus,
	ShapeType,
	Tab,
} from '../../types';

function buildInitialSettings(): MapSettings {
	const d =
		window.clouanspMapEditor || ( {} as typeof window.clouanspMapEditor );
	return {
		status: d.status ?? 'draft',
		title: d.title ?? '',
		description: d.description ?? '',
		width: d.width ?? 1000,
		aspectRatio: d.aspectRatio ?? 1.0,
		time: d.time ?? 0,
		imageId: d.imageId ?? 0,
		imageUrl: d.imageUrl ?? '',
		imageX: d.imageX ?? 0,
		imageY: d.imageY ?? 0,
		imageW: d.imageWidth ?? 1.0,
		isMaster: d.isMaster ?? false,
		bgType: d.bgType ?? 'color',
		bgColor: d.bgColor ?? '#1a1a2e',
		bgImageId: d.bgImageId ?? 0,
		bgImageUrl: d.bgImageUrl ?? '',
		thumbnailId: d.thumbnailId ? d.thumbnailId : null,
		thumbnailUrl: d.thumbnailUrl ?? '',
		zoomMainColor: d.zoomMainColor ?? '',
		zoomAccentColor: d.zoomAccentColor ?? '',
		showAreas: d.showAreas ?? true,
		showObjects: d.showObjects ?? true,
		showLabels: d.showLabels ?? true,
	};
}

export default function MapEditorApp() {
	const d =
		window.clouanspMapEditor || ( {} as typeof window.clouanspMapEditor );
	const mapId = d.mapId || 0;
	const isNew = d.isNew || false;
	const overviewUrl = d.overviewUrl || '#';
	const wpEditUrl = d.wpEditUrl || '';
	const initialParentMaps: ParentMapRef[] = d.parentMaps || [];

	const saves = useSaves();
	const { createSuccessNotice } = useDispatch( noticesStore );

	const [ activeTab, setActiveTab ] = useState< Tab >( 'settings' );
	const [ viewUrl, setViewUrl ] = useState< string >( d.viewUrl || '' );
	const [ isSaving, setIsSaving ] = useState( false );

	// ── Items ─────────────────────────────────────────────────────────────────

	const objects = useItems< MapObject >();
	const areas = useItems< MapArea >();
	const labels = useItems< MapLabel >();
	const regions = useItems< HierarchyRegion >();

	const [ settings, setSettings ] =
		useState< MapSettings >( buildInitialSettings );

	// Everything loads once, up front. The Preview mode draws objects, areas
	// and labels, and loading a list again would drop what is being edited.
	const objectsState = useMapResource< MapObject >(
		mapId,
		OBJECTS.route,
		OBJECTS.text.loadFailed,
		saves,
		objects.load
	);
	const areasState = useMapResource< MapArea >(
		mapId,
		AREAS.route,
		AREAS.text.loadFailed,
		saves,
		areas.load
	);
	const labelsState = useMapResource< MapLabel >(
		mapId,
		LABELS.route,
		LABELS.text.loadFailed,
		saves,
		labels.load
	);
	const regionsState = useMapResource< HierarchyRegion >(
		settings.isMaster ? mapId : 0,
		REGIONS.route,
		REGIONS.text.loadFailed,
		saves,
		regions.load
	);

	// The focused node of the open area. The canvas highlights it and inserts
	// after it, and so does "Add node" in the form.
	const [ focusedNodeIdx, setFocusedNodeIdx ] = useState< number | null >(
		null
	);

	const [ showsOthers, setShowsOthers ] = useState( true );

	const layers = {
		areas: areas.items,
		objects: objects.items,
		labels: labels.items,
	};

	/**
	 * What the canvas shows faintly below the layer that is being edited.
	 * @param edited
	 */
	function layersBeside( edited: keyof MapLayers ): OtherLayers {
		return {
			layers: showsOthers ? { ...layers, [ edited ]: undefined } : {},
			isShown: showsOthers,
			onToggle: () => setShowsOthers( ( shown ) => ! shown ),
		};
	}

	const [ icons, setIcons ] = useState< LibraryIcon[] >(
		iconLibraryCache || []
	);
	const needsIcons = objects.selected !== null && iconLibraryCache === null;
	useEffect( () => {
		if ( needsIcons ) {
			void saves.load(
				async () => {
					await loadIconLibraryIntoCache();
					setIcons( iconLibraryCache || [] );
				},
				__(
					'The icon library could not be loaded.',
					'clouds-and-spaceships'
				)
			);
		}
	}, [ needsIcons ] );

	// ── Unsaved input ─────────────────────────────────────────────────────────

	// What is stored, to compare with. Objects, areas, labels and regions have
	// their own forms and requests.
	const [ savedSettings, setSavedSettings ] = useState( () =>
		JSON.stringify( settings )
	);
	const latestSettings = useRef( settings );
	latestSettings.current = settings;
	const hasUnsavedSettings = JSON.stringify( settings ) !== savedSettings;

	// The form refills this on every render, so it is safe to clear it once
	// the question about unsaved input is answered.
	const openItem = useRef< OpenItem | null >( null );
	const [ isItemDirty, setIsItemDirty ] = useState( false );
	const [ leaving, setLeaving ] = useState< {
		title: string;
		next: () => void;
	} | null >( null );

	// Creating a map ends in a page load that nobody has to confirm.
	const isRedirecting = useRef( false );
	useLeaveWarning(
		() =>
			! isRedirecting.current &&
			( hasUnsavedSettings || isItemDirty || saves.state !== 'saved' )
	);

	/**
	 * Does something that closes the open form. If it holds unsaved input, the
	 * user decides first, and the answer runs `next` or not. Gives whether it
	 * ran right away.
	 *
	 * @param {Function} next
	 */
	function leaveItem( next: () => void ): boolean {
		if ( openItem.current?.isDirty() ) {
			setLeaving( { title: openItem.current.title, next } );
			return false;
		}
		next();
		return true;
	}

	function openRow< T extends Item >( list: ItemList< T >, id: number ) {
		return (
			list.selected?.id === id || leaveItem( () => list.select( id ) )
		);
	}

	function closeRow< T extends Item >( list: ItemList< T > ) {
		leaveItem( () => list.select( null ) );
	}

	function handleTabChange( tab: Tab ) {
		leaveItem( () => {
			objects.select( null );
			areas.select( null );
			labels.select( null );
			regions.select( null );
			setActiveTab( tab );
		} );
	}

	// ── Map settings ──────────────────────────────────────────────────────────

	/**
	 * Saves the map, and with it an open form with unsaved input and whatever
	 * failed before. `override` lets a panel hand in state it holds more
	 * recently than React does (the Description mode reads TinyMCE back on
	 * click). Resolves true when the map is saved and the page is staying put:
	 * false on failure, and after creating a map, where we are already
	 * navigating to the new map's editor.
	 * @param override
	 */
	async function handleSave( override?: MapSettings ): Promise< boolean > {
		if ( override ) {
			latestSettings.current = override;
			setSettings( override );
		}
		setIsSaving( true );
		await saves.retryFailed();
		if ( openItem.current?.isDirty() ) {
			await openItem.current.save();
		}
		const isSaved = await saves.run( storeSettings, {
			error: __(
				'The map could not be saved.',
				'clouds-and-spaceships'
			),
			key: 'settings',
		} );
		setIsSaving( isRedirecting.current );
		return isSaved ?? false;
	}

	async function storeSettings(): Promise< boolean > {
		const next = latestSettings.current;
		const data = await apiFetch< {
			created?: boolean;
			edit_url?: string;
			view_url?: string;
		} >( 'POST', '/maps', {
			map_id: mapId,
			title: next.title,
			description: next.description,
			status: next.status,
			width: next.width,
			aspect_ratio: next.aspectRatio,
			time: next.time,
			image_id: next.imageId,
			image_x: next.imageX,
			image_y: next.imageY,
			image_width: next.imageW,
			is_master: next.isMaster,
			bg_type: next.bgType,
			bg_color: next.bgColor,
			bg_image_id: next.bgImageId,
			thumbnail_id: next.thumbnailId ?? 0,
			zoom_main_color: next.zoomMainColor,
			zoom_accent_color: next.zoomAccentColor,
			show_areas: next.showAreas,
			show_objects: next.showObjects,
			show_labels: next.showLabels,
		} );
		setSavedSettings( JSON.stringify( next ) );
		if ( data.created && data.edit_url ) {
			isRedirecting.current = true;
			window.location.href = data.edit_url;
			return false;
		}
		if ( data.view_url !== undefined ) {
			setViewUrl( data.view_url );
		}
		createSuccessNotice( __( 'Map saved.', 'clouds-and-spaceships' ), {
			type: 'snackbar',
		} );
		return true;
	}

	/**
	 * Description mode hand-off: save first so the WordPress editor opens on
	 * the current content rather than silently discarding it, then leave. A
	 * failed save keeps the user here with the error notice.
	 * @param description
	 */
	async function handleEditInWordPress( description: string ) {
		if (
			wpEditUrl &&
			( await handleSave( { ...latestSettings.current, description } ) )
		) {
			window.location.href = wpEditUrl;
		}
	}

	// ── Adding, copying and deleting ──────────────────────────────────────────

	/**
	 * Stores a new row and opens its form.
	 * @param list
	 * @param kind
	 * @param payload
	 */
	function createRow< T extends Item, F >(
		list: ItemList< T >,
		kind: ItemKind< T, F >,
		payload: object
	) {
		leaveItem( () => {
			void saves.run(
				async () => {
					const row = await apiFetch< T >(
						'POST',
						`/maps/${ mapId }/${ kind.route }`,
						payload
					);
					list.add( row );
					openRow( list, row.id );
				},
				{ error: kind.text.addFailed }
			);
		} );
	}

	async function deleteRow< T extends Item, F >(
		list: ItemList< T >,
		kind: ItemKind< T, F >,
		id: number
	) {
		// eslint-disable-next-line no-alert
		if ( ! window.confirm( kind.text.confirmDelete ) ) {
			return;
		}
		const key = `${ kind.route }-${ id }`;
		// A move that is still on its way would arrive after the item is gone.
		await saves.flush( key );
		await saves.run(
			async () => {
				if ( id !== DRAFT_ID ) {
					await apiFetch( 'DELETE', `/${ kind.route }/${ id }` );
				}
				saves.forget( key );
				saves.forget( `${ key }-form` );
				list.remove( id );
			},
			{ error: kind.text.deleteFailed }
		);
	}

	// Copies are taken from the row when it is their turn: if there was
	// unsaved input, the user has just decided whether it belongs to it.

	function duplicateObject( id: number ) {
		leaveItem( () => {
			const payload = collectObjectPayload(
				defaultObjectFormData( objects.find( id )!, null, null )
			);
			payload.x += 24;
			payload.y += 24;
			createRow( objects, OBJECTS, payload );
		} );
	}

	function duplicateLabel( id: number ) {
		leaveItem( () => {
			const payload = collectLabelPayload(
				defaultLabelFormData( labels.find( id )!, null, null )
			);
			payload.x += 24;
			payload.y += 24;
			createRow( labels, LABELS, payload );
		} );
	}

	function duplicateArea( id: number ) {
		leaveItem( () => {
			const area = areas.find( id )!;
			createRow(
				areas,
				AREAS,
				AREAS.toPayload( AREAS.toForm( area ), {
					...area,
					nodes: shiftNodes( area.nodes || [] ),
				} )
			);
		} );
	}

	/**
	 * Nodes are fractions of the canvas; copies sit 24 px further on.
	 * @param nodes
	 */
	function shiftNodes( nodes: Node[] ): Node[] {
		const width = settings.width || 1000;
		const height = width / ( settings.aspectRatio || 1 );
		return nodes.map( ( n ) => ( {
			...n,
			x: n.x + 24 / width,
			y: n.y + 24 / height,
		} ) );
	}

	// ── Moving and reshaping ──────────────────────────────────────────────────

	// Moves show at once and save themselves shortly after. The delay takes in
	// a held arrow key, or typing in the list of nodes.
	const MOVE_DELAY = 500;

	function movePoint< T extends MapObject | MapLabel, F >(
		list: ItemList< T >,
		kind: ItemKind< T, F >,
		id: number,
		position: Partial< T >
	) {
		list.commit( id, position );
		const row = list.find( id );
		if ( ! row ) {
			return;
		}
		saves.later(
			() =>
				apiFetch(
					'PATCH',
					`/${ kind.route }/${ id }/position`,
					pick( row, kind.live )
				),
			{ error: kind.text.saveFailed, key: `${ kind.route }-${ id }` },
			MOVE_DELAY
		);
	}

	function reshapeArea(
		id: number,
		shape: { nodes: Node[]; shape_type?: ShapeType }
	) {
		areas.commit( id, shape );
		const row = areas.find( id );
		if ( ! row ) {
			return;
		}
		saves.later(
			() =>
				apiFetch( 'PATCH', `/${ AREAS.route }/${ id }/nodes`, {
					nodes: JSON.stringify( row.nodes || [] ),
					shape_type: row.shape_type || 'POLYGON',
				} ),
			{ error: AREAS.text.saveFailed, key: `${ AREAS.route }-${ id }` },
			MOVE_DELAY
		);
	}

	function switchShape(
		row: MapArea | HierarchyRegion,
		shapeType: ShapeType
	) {
		return {
			shape_type: shapeType,
			nodes: normalizeNodesForShapeType( row.nodes || [], shapeType ),
		};
	}

	// ── Forms ─────────────────────────────────────────────────────────────────

	const formProps = {
		saves,
		openItem,
		onDirtyChange: setIsItemDirty,
	};

	const objectForm = objects.selected && (
		<ItemDetails
			{ ...formProps }
			key={ objects.selected.id }
			kind={ OBJECTS }
			list={ objects }
			item={ objects.selected }
			request={ ( id, payload ) =>
				apiFetch( 'POST', `/${ OBJECTS.route }/${ id }`, payload )
			}
			onClose={ () => closeRow( objects ) }
			onDelete={ () =>
				deleteRow( objects, OBJECTS, objects.selected!.id )
			}
			onDuplicate={ () => duplicateObject( objects.selected!.id ) }
		>
			{ ( form, onChange ) => (
				<ObjectForm
					formData={ form }
					onChange={ onChange }
					icons={ icons }
				/>
			) }
		</ItemDetails>
	);

	const labelForm = labels.selected && (
		<ItemDetails
			{ ...formProps }
			key={ labels.selected.id }
			kind={ LABELS }
			list={ labels }
			item={ labels.selected }
			request={ ( id, payload ) =>
				apiFetch( 'POST', `/${ LABELS.route }/${ id }`, payload )
			}
			onClose={ () => closeRow( labels ) }
			onDelete={ () => deleteRow( labels, LABELS, labels.selected!.id ) }
			onDuplicate={ () => duplicateLabel( labels.selected!.id ) }
		>
			{ ( form, onChange ) => (
				<LabelForm formData={ form } onChange={ onChange } />
			) }
		</ItemDetails>
	);

	const area = areas.selected;
	const areaForm = area && (
		<ItemDetails
			{ ...formProps }
			key={ area.id }
			kind={ AREAS }
			list={ areas }
			item={ area }
			request={ ( id, payload ) =>
				apiFetch( 'POST', `/${ AREAS.route }/${ id }`, payload )
			}
			onClose={ () => closeRow( areas ) }
			onDelete={ () => deleteRow( areas, AREAS, area.id ) }
			onDuplicate={ () => duplicateArea( area.id ) }
		>
			{ ( form, onChange ) => (
				<>
					<AreaForm
						formData={ form }
						onChange={ onChange }
						onShapeTypeChange={ ( shapeType ) =>
							reshapeArea(
								area.id,
								switchShape( area, shapeType )
							)
						}
					/>
					<NodeList
						shape={ area }
						onNodesChange={ ( nodes ) =>
							reshapeArea( area.id, { nodes } )
						}
						focusedNodeIdx={ focusedNodeIdx }
						onNodeFocusChange={ setFocusedNodeIdx }
					/>
				</>
			) }
		</ItemDetails>
	);

	const region = regions.selected;
	const regionForm = region && (
		<ItemDetails
			{ ...formProps }
			key={ region.id }
			kind={ REGIONS }
			list={ regions }
			item={ region }
			request={ ( id, payload ) =>
				apiFetch(
					'POST',
					id === DRAFT_ID
						? `/maps/${ mapId }/${ REGIONS.route }`
						: `/${ REGIONS.route }/${ id }`,
					payload
				)
			}
			onClose={ () => closeRow( regions ) }
			onDelete={ () => deleteRow( regions, REGIONS, region.id ) }
		>
			{ ( form, onChange ) => (
				<>
					<HierarchyRegionForm
						formData={ form }
						region={ region }
						onChange={ onChange }
						onShapeTypeChange={ ( shapeType ) =>
							regions.preview(
								region.id,
								switchShape( region, shapeType )
							)
						}
					/>
					<NodeList
						shape={ region }
						onNodesChange={ ( nodes ) =>
							regions.preview( region.id, { nodes } )
						}
					/>
				</>
			) }
		</ItemDetails>
	);

	// ── Render ────────────────────────────────────────────────────────────────

	const pageTitle = isNew
		? __( 'New map', 'clouds-and-spaceships' )
		: settings.title || __( '(no title)', 'clouds-and-spaceships' );

	// Zoom control colors, resolved the same way the front end resolves them:
	// this map's override, else the global default, else unset so the
	// stylesheet fallback applies. Set once on the editor root so every
	// CanvasZoomWrap inside inherits them.
	const zoomVars: Record< string, string > = {};
	const zoomMain = settings.zoomMainColor || d.zoomMainDefault || '';
	const zoomAccent = settings.zoomAccentColor || d.zoomAccentDefault || '';
	if ( zoomMain ) {
		zoomVars[ '--clouansp-map-zoom-main' ] = zoomMain;
	}
	if ( zoomAccent ) {
		zoomVars[ '--clouansp-map-zoom-accent' ] = zoomAccent;
	}

	return (
		<div className="clouansp-editor" style={ zoomVars }>
			<EditorHeader
				pageTitle={ pageTitle }
				overviewUrl={ overviewUrl }
				viewUrl={ ! isNew && viewUrl ? viewUrl : '' }
				status={ settings.status }
				onStatusChange={ ( s: PostStatus ) =>
					setSettings( ( prev ) => ( { ...prev, status: s } ) )
				}
				saveState={ headerState(
					isNew,
					saves.state,
					hasUnsavedSettings || isItemDirty
				) }
				isSaving={ isSaving }
				onSave={ handleSave }
				backLabel={ __( 'All maps', 'clouds-and-spaceships' ) }
				viewLabel={ __( 'View map', 'clouds-and-spaceships' ) }
				saveLabel={ __( 'Save map', 'clouds-and-spaceships' ) }
			/>
			<div className="clouansp-editor__main">
				<MapModeRail
					activeTab={ activeTab }
					isMaster={ settings.isMaster }
					isNew={ isNew }
					onChange={ handleTabChange }
				/>

				{ /* One mode at a time: each binds its canvas shortcuts to the
				     whole page. */ }
				<ModeContent key={ activeTab } mode={ activeTab }>
					{ activeTab === 'settings' && (
						<SettingsPanel
							settings={ settings }
							onChange={ setSettings }
							isNew={ isNew }
						/>
					) }
					{ activeTab === 'description' && (
						<DescriptionPanel
							value={ settings.description }
							onChange={ ( html ) =>
								setSettings( ( prev ) => ( {
									...prev,
									description: html,
								} ) )
							}
							wpEditUrl={ wpEditUrl }
							isSaving={ isSaving }
							onEditInWordPress={ handleEditInWordPress }
						/>
					) }
					{ activeTab === 'objects' && (
						<ObjectsPanel
							settings={ settings }
							list={ objects }
							loadState={ objectsState }
							details={ objectForm }
							others={ layersBeside( 'objects' ) }
							onOpen={ ( id ) => openRow( objects, id ) }
							onClose={ () => closeRow( objects ) }
							onCreate={ ( payload ) =>
								createRow( objects, OBJECTS, payload )
							}
							onMove={ ( id, position ) =>
								movePoint( objects, OBJECTS, id, position )
							}
							onDuplicate={ duplicateObject }
							onDelete={ ( id ) =>
								deleteRow( objects, OBJECTS, id )
							}
						/>
					) }
					{ activeTab === 'areas' && (
						<AreasPanel
							settings={ settings }
							list={ areas }
							loadState={ areasState }
							details={ areaForm }
							others={ layersBeside( 'areas' ) }
							onOpen={ ( id ) => openRow( areas, id ) }
							onClose={ () => closeRow( areas ) }
							onCreate={ ( payload ) =>
								createRow( areas, AREAS, payload )
							}
							onNodesChange={ ( id, nodes ) =>
								reshapeArea( id, { nodes } )
							}
							shiftNodes={ shiftNodes }
							onDuplicate={ duplicateArea }
							onDelete={ ( id ) => deleteRow( areas, AREAS, id ) }
							focusedNodeIdx={ focusedNodeIdx }
							onNodeFocusChange={ setFocusedNodeIdx }
						/>
					) }
					{ activeTab === 'labels' && (
						<LabelsPanel
							settings={ settings }
							list={ labels }
							loadState={ labelsState }
							details={ labelForm }
							others={ layersBeside( 'labels' ) }
							onOpen={ ( id ) => openRow( labels, id ) }
							onClose={ () => closeRow( labels ) }
							onCreate={ ( payload ) =>
								createRow( labels, LABELS, payload )
							}
							onMove={ ( id, position ) =>
								movePoint< MapLabel, LabelFormData >(
									labels,
									LABELS,
									id,
									position
								)
							}
							onDuplicate={ duplicateLabel }
							onDelete={ ( id ) =>
								deleteRow( labels, LABELS, id )
							}
						/>
					) }
					{ activeTab === 'hierarchy' && (
						<HierarchyPanel
							mapId={ mapId }
							settings={ settings }
							list={ regions }
							loadState={ regionsState }
							details={ regionForm }
							parentMaps={ initialParentMaps }
							onOpen={ ( id ) => openRow( regions, id ) }
							onClose={ () => closeRow( regions ) }
							onLeaveItem={ leaveItem }
							onNodesChange={ ( id, nodes ) =>
								regions.preview( id, { nodes } )
							}
							onDelete={ ( id ) =>
								deleteRow( regions, REGIONS, id )
							}
						/>
					) }
					{ activeTab === 'preview' && (
						<PreviewPanel
							mapId={ mapId }
							settings={ settings }
							layers={ layers }
							saves={ saves }
						/>
					) }
					{ activeTab === 'stories' && (
						<div
							id="clouansp-map-stories-panel"
							className="clouansp-mode__slot"
							data-map-id={ mapId }
							data-overview-url={
								window.clouanspMapEditor.storiesOverviewUrl ||
								''
							}
						/>
					) }
				</ModeContent>
			</div>

			{ leaving && (
				<UnsavedDialog
					title={ leaving.title }
					onSave={ async () => {
						const isSaved = await openItem.current?.save();
						setLeaving( null );
						if ( isSaved ) {
							openItem.current = null;
							leaving.next();
						}
					} }
					onDiscard={ () => {
						openItem.current?.discard();
						openItem.current = null;
						setLeaving( null );
						leaving.next();
					} }
					onCancel={ () => setLeaving( null ) }
				/>
			) }

			<Notices />
		</div>
	);
}
