import { __, _n, sprintf } from '@wordpress/i18n';
import EntityList, { ColorDot } from './EntityList';
import type { MapArea } from '../../../types';

interface Props {
	areas: MapArea[];
	search: string;
	onSelect: ( id: number ) => void;
	onDuplicate: ( id: number ) => void;
	onDelete: ( id: number ) => void;
}

export default function AreasList( { areas, ...props }: Props ) {
	return (
		<EntityList
			{ ...props }
			rows={ areas.map( ( area ) => {
				const count = ( area.nodes || [] ).length;
				return {
					id: area.id,
					title:
						area.title ||
						__( '(no title)', 'clouds-and-spaceships' ),
					meta: sprintf(
						/* translators: %d: number of nodes. */
						_n(
							'%d node',
							'%d nodes',
							count,
							'clouds-and-spaceships'
						),
						count
					),
					swatch: (
						<ColorDot
							color={ area.canvas_styles?.fill || '#2271b14d' }
							border={ area.canvas_styles?.stroke || '#2271b1' }
						/>
					),
				};
			} ) }
			emptyText={ __(
				'No areas yet. Click “Add area” to create one.',
				'clouds-and-spaceships'
			) }
		/>
	);
}
