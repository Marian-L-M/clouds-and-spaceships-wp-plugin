import { __ } from '@wordpress/i18n';
import EntityList, { ColorDot } from './EntityList';
import type { MapLabel } from '../../../types';

interface Props {
	labels: MapLabel[];
	search: string;
	onSelect: ( id: number ) => void;
	onDuplicate: ( id: number ) => void;
	onDelete: ( id: number ) => void;
}

export default function LabelsList( { labels, ...props }: Props ) {
	return (
		<EntityList
			{ ...props }
			rows={ labels.map( ( label ) => ( {
				id: label.id,
				title:
					label.text ||
					__( '(empty label)', 'clouds-and-spaceships' ),
				meta:
					label.placement === 'indicator'
						? __( 'Indicator', 'clouds-and-spaceships' )
						: __( 'Centered', 'clouds-and-spaceships' ),
				swatch: (
					<ColorDot
						square
						color={ label.canvas_styles?.bgColor || '#ffffff' }
						border={ label.canvas_styles?.borderColor || '#1e1e1e' }
					/>
				),
			} ) ) }
			emptyText={ __(
				'No labels yet. Click “Add label” to create one.',
				'clouds-and-spaceships'
			) }
		/>
	);
}
