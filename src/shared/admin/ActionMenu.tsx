import { DropdownMenu, MenuGroup, MenuItem } from '@wordpress/components';
import { moreVertical } from '@wordpress/icons';
import type { ReactElement } from 'react';

export interface Action {
	label: string;
	icon: ReactElement;
	onClick: () => void;
	isDisabled?: boolean;
	isDestructive?: boolean;
}

/**
 * The ⋮ menu of a row in a list.
 *
 * @param {Object} props
 * @param {string} props.label  Accessible name, with the name of the row.
 * @param {Array}  props.groups Actions, in groups divided by a line.
 */
export default function ActionMenu( {
	label,
	groups,
}: {
	label: string;
	groups: Action[][];
} ) {
	return (
		<DropdownMenu
			icon={ moreVertical }
			label={ label }
			toggleProps={ { size: 'small' } }
		>
			{ ( { onClose } ) =>
				groups
					.filter( ( actions ) => actions.length )
					.map( ( actions ) => (
						<MenuGroup key={ actions[ 0 ].label }>
							{ actions.map( ( action ) => (
								<MenuItem
									key={ action.label }
									icon={ action.icon }
									iconPosition="left"
									disabled={ action.isDisabled }
									isDestructive={ action.isDestructive }
									onClick={ () => {
										onClose();
										action.onClick();
									} }
								>
									{ action.label }
								</MenuItem>
							) ) }
						</MenuGroup>
					) )
			}
		</DropdownMenu>
	);
}
