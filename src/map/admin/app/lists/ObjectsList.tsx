import { __ } from '@wordpress/i18n';
import EntityList, { ColorDot } from './EntityList';
import { OBJECT_TYPES } from '../../../choices';
import { objectUsesIcon } from '../../../../shared/map-geometry';
import type { MapObject } from '../../../types';

interface Props {
	objects: MapObject[];
	search: string;
	onSelect: ( id: number ) => void;
	onDuplicate: ( id: number ) => void;
	onDelete: ( id: number ) => void;
}

export default function ObjectsList( { objects, ...props }: Props ) {
	return (
		<EntityList
			{ ...props }
			rows={ objects.map( ( object ) => ( {
				id: object.id,
				title:
					object.title || __( '(no title)', 'clouds-and-spaceships' ),
				meta:
					OBJECT_TYPES.find( ( type ) => type.value === object.type )
						?.label ?? object.type,
				swatch:
					object.icon_url &&
					objectUsesIcon( object.canvas_styles ) ? (
						<img
							className="clouansp-list__icon"
							src={ object.icon_url }
							alt=""
						/>
					) : (
						<ColorDot
							color={ object.canvas_styles?.bgColor || '#2271b1' }
						/>
					),
			} ) ) }
			emptyText={ __(
				'No objects yet. Click the map to place one.',
				'clouds-and-spaceships'
			) }
		/>
	);
}
