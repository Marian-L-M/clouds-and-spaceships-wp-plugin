import { Button } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import type { ReactElement } from 'react';
import CanvasTools from '../../../../shared/admin/CanvasTools';
import { layersIcon } from '../../../../shared/admin/icons';

interface Props< T extends string > {
	/** What each tool places, from choices.ts. */
	choices: { value: T; label: string }[];
	icons: Record< T, ReactElement >;
	active: T | null;
	onSelect: ( tool: T ) => void;
	/** Leave out where the map has no other layers. */
	others?: { isShown: boolean; onToggle: () => void };
}

/**
 * The toolbar of the item modes: one tool per shape or style of a new item,
 * and the switch for the layers of the other modes.
 *
 * @param {Object}      props
 * @param {Array}       props.choices
 * @param {Object}      props.icons
 * @param {string|null} props.active
 * @param {Function}    props.onSelect
 * @param {Object}      props.others
 */
export default function AddTools< T extends string >( {
	choices,
	icons,
	active,
	onSelect,
	others,
}: Props< T > ) {
	return (
		<CanvasTools
			label={ __( 'Add to the map', 'clouds-and-spaceships' ) }
			heading={ __( 'Add', 'clouds-and-spaceships' ) }
			iconsOnly
			tools={ choices.map( ( { value, label } ) => ( {
				id: value,
				label,
				icon: icons[ value ],
			} ) ) }
			active={ active }
			onSelect={ onSelect }
		>
			{ others && (
				<Button
					size="compact"
					icon={ layersIcon }
					isPressed={ others.isShown }
					onClick={ others.onToggle }
				>
					{ __( 'Other layers', 'clouds-and-spaceships' ) }
				</Button>
			) }
		</CanvasTools>
	);
}
