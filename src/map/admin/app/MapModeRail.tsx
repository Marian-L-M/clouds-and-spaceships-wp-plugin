import { __ } from '@wordpress/i18n';
import { alignLeft, mapMarker, seen, settings } from '@wordpress/icons';
import {
	layersIcon,
	pathIcon,
	polygonIcon,
	textIcon,
} from '../../../shared/admin/icons';
import ModeRail, { type Mode } from '../../../shared/admin/ModeRail';
import type { Tab } from '../../types';

/** A MasterMap links to child maps and has no items or stories of its own. */
const MODES: ( Mode< Tab > & { only?: 'map' | 'master' } )[] = [
	{
		id: 'settings',
		label: __( 'Settings', 'clouds-and-spaceships' ),
		icon: settings,
	},
	{
		id: 'description',
		label: __( 'Description', 'clouds-and-spaceships' ),
		icon: alignLeft,
	},
	{
		id: 'objects',
		label: __( 'Objects', 'clouds-and-spaceships' ),
		icon: mapMarker,
		only: 'map',
	},
	{
		id: 'areas',
		label: __( 'Areas', 'clouds-and-spaceships' ),
		icon: polygonIcon,
		only: 'map',
	},
	{
		id: 'labels',
		label: __( 'Labels', 'clouds-and-spaceships' ),
		icon: textIcon,
		only: 'map',
	},
	{
		id: 'hierarchy',
		label: __( 'Hierarchy', 'clouds-and-spaceships' ),
		icon: layersIcon,
		only: 'master',
	},
	{
		id: 'preview',
		label: __( 'Preview', 'clouds-and-spaceships' ),
		icon: seen,
		only: 'map',
	},
	{
		id: 'stories',
		label: __( 'Stories', 'clouds-and-spaceships' ),
		icon: pathIcon,
		only: 'map',
	},
];

interface Props {
	activeTab: Tab;
	isMaster: boolean;
	/** Until it is stored, a map has nothing the other modes could work on. */
	isNew: boolean;
	onChange: ( tab: Tab ) => void;
}

export default function MapModeRail( {
	activeTab,
	isMaster,
	isNew,
	onChange,
}: Props ) {
	return (
		<ModeRail
			modes={ MODES.filter(
				( { only } ) => ! only || ( only === 'master' ) === isMaster
			).map( ( mode ) =>
				isNew && mode.id !== 'settings'
					? {
							...mode,
							disabledReason: __(
								'Save the map first',
								'clouds-and-spaceships'
							),
					  }
					: mode
			) }
			activeMode={ activeTab }
			onChange={ onChange }
			label={ __( 'Map editor modes', 'clouds-and-spaceships' ) }
		/>
	);
}
