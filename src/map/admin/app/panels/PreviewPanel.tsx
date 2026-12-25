import { ToggleControl } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { SidePanel, Stage } from '../../../../shared/admin/ModeLayout';
import type { SaveTracker } from '../../../../shared/admin/saves';
import Section from '../../../../shared/admin/Section';
import { settingsToDrawState } from '../../canvas';
import type { MapLayers } from '../../layers';
import { apiFetch } from '../../utils';
import PreviewCanvas, { type PreviewItem } from '../canvases/PreviewCanvas';
import InfoboxDrawer from '../InfoboxDrawer';
import { AREAS, LABELS, OBJECTS } from '../itemKinds';
import type { MapSettings } from '../../../types';

/** Resolved infobox content by item ID, as the map page gets it. */
type Infoboxes = Record< keyof MapLayers, Record< number, object > >;

const KINDS = {
	areas: AREAS.text.kind,
	objects: OBJECTS.text.kind,
	labels: LABELS.text.kind,
};

interface Props {
	mapId: number;
	settings: MapSettings;
	layers: Required< MapLayers >;
	saves: SaveTracker;
}

export default function PreviewPanel( {
	mapId,
	settings,
	layers,
	saves,
}: Props ) {
	// Starts the way the page does for visitors, who can switch layers too.
	const [ visible, setVisible ] = useState( {
		areas: settings.showAreas,
		objects: settings.showObjects,
		labels: settings.showLabels,
	} );
	const [ infoboxes, setInfoboxes ] = useState< Infoboxes | null >( null );
	const [ open, setOpen ] = useState< PreviewItem | null >( null );

	useEffect( () => {
		void saves.load(
			async () =>
				setInfoboxes(
					await apiFetch< Infoboxes >(
						'GET',
						`/maps/${ mapId }/infoboxes`
					)
				),
			__( 'The infoboxes could not be loaded.', 'clouds-and-spaceships' )
		);
	}, [] );

	function layer< K extends keyof MapLayers >( name: K ) {
		return visible[ name ]
			? ( layers[ name ].map( ( item ) => ( {
					...item,
					infobox_resolved: infoboxes?.[ name ][ item.id ],
			  } ) ) as MapLayers[ K ] )
			: [];
	}
	const shown = {
		areas: layer( 'areas' ),
		objects: layer( 'objects' ),
		labels: layer( 'labels' ),
	};
	const openItem =
		open && shown[ open.layer ]?.find( ( item ) => item.id === open.id );

	function toggle( name: keyof MapLayers, label: string ) {
		return (
			<ToggleControl
				label={ label }
				checked={ visible[ name ] }
				onChange={ ( isOn ) =>
					setVisible( { ...visible, [ name ]: isOn } )
				}
			/>
		);
	}

	return (
		<>
			<SidePanel title={ __( 'Preview', 'clouds-and-spaceships' ) }>
				<Section
					title={ __( 'Visitor view', 'clouds-and-spaceships' ) }
				>
					<p className="clouansp-help">
						{ __(
							'The map as visitors see it. Nothing here changes the map.',
							'clouds-and-spaceships'
						) }
					</p>
					{ toggle(
						'areas',
						__( 'Areas', 'clouds-and-spaceships' )
					) }
					{ toggle(
						'objects',
						__( 'Objects', 'clouds-and-spaceships' )
					) }
					{ toggle(
						'labels',
						__( 'Labels', 'clouds-and-spaceships' )
					) }
				</Section>
				{ settings.description.trim() !== '' && (
					<Section
						title={ __( 'Description', 'clouds-and-spaceships' ) }
					>
						{ /* The user's own input; the server sanitizes it
						     (wp_kses_post) on save. */ }
						<div
							className="clouansp-map-description--preview"
							dangerouslySetInnerHTML={ {
								__html: settings.description,
							} }
						/>
					</Section>
				) }
			</SidePanel>
			<Stage
				hintIcon="info"
				hint={ __(
					'Click an area, object or label to open its infobox. Those without one do not react, as on the map page. Connected posts that are not published stay hidden.',
					'clouds-and-spaceships'
				) }
			>
				<PreviewCanvas
					drawState={ settingsToDrawState( settings ) }
					layers={ shown }
					onOpen={ setOpen }
					overlay={
						open &&
						openItem && (
							<InfoboxDrawer
								key={ `${ open.layer }-${ open.id }` }
								item={ openItem }
								kind={ KINDS[ open.layer ] }
								onClose={ () => setOpen( null ) }
							/>
						)
					}
				/>
			</Stage>
		</>
	);
}
