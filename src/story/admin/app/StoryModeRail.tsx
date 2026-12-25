import { __ } from '@wordpress/i18n';
import { mapMarker, settings } from '@wordpress/icons';
import { nodesIcon, pathIcon } from '../../../shared/admin/icons';
import ModeRail, { type Mode } from '../../../shared/admin/ModeRail';
import type { StoryTab } from '../../types';

const MODES: Mode< StoryTab >[] = [
	{
		id: 'settings',
		label: __( 'Settings', 'clouds-and-spaceships' ),
		icon: settings,
	},
	{
		id: 'canvas',
		label: __( 'Canvas', 'clouds-and-spaceships' ),
		icon: mapMarker,
	},
	{
		id: 'nodes',
		label: __( 'Nodes', 'clouds-and-spaceships' ),
		icon: nodesIcon,
	},
	{
		id: 'paths',
		label: __( 'Paths', 'clouds-and-spaceships' ),
		icon: pathIcon,
	},
];

interface Props {
	activeTab: StoryTab;
	/** Until it is stored, a story can have no nodes or paths. */
	isNew: boolean;
	onChange: ( tab: StoryTab ) => void;
}

export default function StoryModeRail( { activeTab, isNew, onChange }: Props ) {
	return (
		<ModeRail
			modes={ MODES.map( ( mode ) =>
				isNew && mode.id !== 'settings'
					? {
							...mode,
							disabledReason: __(
								'Save the story first',
								'clouds-and-spaceships'
							),
					  }
					: mode
			) }
			activeMode={ activeTab }
			onChange={ onChange }
			label={ __( 'Story editor modes', 'clouds-and-spaceships' ) }
		/>
	);
}
