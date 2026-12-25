import { __, sprintf } from '@wordpress/i18n';
import EntityList, { ColorDot } from './EntityList';
import { REGION_CARD_ID } from '../shared/RegionCard';
import type { HierarchyRegion } from '../../../types';

interface Props {
	regions: HierarchyRegion[];
	onSelect: ( id: number ) => void;
	onDelete: ( id: number ) => void;
	/** The region whose card is on the canvas. */
	peekId: number | null;
	onPeek: ( id: number | null ) => void;
}

const STATUS_LABELS: Record< string, string > = {
	publish: __( 'Published', 'clouds-and-spaceships' ),
	draft: __( 'Draft', 'clouds-and-spaceships' ),
	pending: __( 'Pending', 'clouds-and-spaceships' ),
	private: __( 'Private', 'clouds-and-spaceships' ),
};

export default function HierarchyRegionList( {
	regions,
	peekId,
	onPeek,
	...props
}: Props ) {
	return (
		<EntityList
			{ ...props }
			peek={ { id: peekId, set: onPeek, describedBy: REGION_CARD_ID } }
			rows={ regions.map( ( region ) => ( {
				id: region.id,
				title:
					region.child_map_title ||
					sprintf(
						/* translators: %d: map post ID. */
						__( 'Map #%d', 'clouds-and-spaceships' ),
						region.child_map_id
					),
				meta:
					STATUS_LABELS[ region.child_map_status ] ??
					region.child_map_status,
				swatch: (
					<ColorDot
						color={ region.canvas_styles?.fill || '#e8a02040' }
						border={ region.canvas_styles?.stroke || '#e8a020' }
					/>
				),
			} ) ) }
			emptyText={ __(
				'No child maps yet. Click “Add region” to draw one.',
				'clouds-and-spaceships'
			) }
		/>
	);
}
