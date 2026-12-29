import { CheckboxControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import type { StorySettings } from '../../../types';

interface Props {
	settings: StorySettings;
	onChange: ( changes: Partial< StorySettings > ) => void;
}

/**
 * Which layers of the map the story shows, here and to readers.
 *
 * @param {Object}   props
 * @param {Object}   props.settings
 * @param {Function} props.onChange
 */
export default function MapLayerFields( { settings, onChange }: Props ) {
	return (
		<>
			<CheckboxControl
				label={ __( 'Areas', 'clouds-and-spaceships' ) }
				checked={ settings.showAreas }
				onChange={ ( v ) => onChange( { showAreas: v } ) }
			/>
			<CheckboxControl
				label={ __( 'Objects', 'clouds-and-spaceships' ) }
				checked={ settings.showObjects }
				onChange={ ( v ) => onChange( { showObjects: v } ) }
			/>
			<CheckboxControl
				label={ __( 'Labels', 'clouds-and-spaceships' ) }
				checked={ settings.showLabels }
				onChange={ ( v ) => onChange( { showLabels: v } ) }
			/>
			<p className="clouansp-help">
				{ __(
					'Also sets what readers see first.',
					'clouds-and-spaceships'
				) }
			</p>
		</>
	);
}
