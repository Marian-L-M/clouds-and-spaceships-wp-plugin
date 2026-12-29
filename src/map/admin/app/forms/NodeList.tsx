import {
	Button,
	__experimentalNumberControl as NumberControl,
} from '@wordpress/components';
import { plus, closeSmall } from '@wordpress/icons';
import { __ } from '@wordpress/i18n';
import Section from '../../../../shared/admin/Section';
import { insertAreaNode, moveAreaNode } from '../../areas';
import type { Node, ShapeType } from '../../../types';

const NODE_LABELS: Partial< Record< ShapeType, string[] > > = {
	RECTANGLE: [
		__( 'Top left', 'clouds-and-spaceships' ),
		__( 'Top right', 'clouds-and-spaceships' ),
		__( 'Bottom right', 'clouds-and-spaceships' ),
		__( 'Bottom left', 'clouds-and-spaceships' ),
	],
	CIRCLE: [
		__( 'Center', 'clouds-and-spaceships' ),
		__( 'Edge', 'clouds-and-spaceships' ),
	],
};

interface Props {
	/** An area or a hierarchy region. */
	shape: { nodes: Node[]; shape_type: ShapeType };
	onNodesChange: ( nodes: Node[] ) => void;
	/** New nodes go in after this one, or at the end without it. */
	focusedNodeIdx?: number | null;
	onNodeFocusChange?: ( idx: number | null ) => void;
}

/**
 * The nodes of a shape as numbers, in percent of the canvas. This is also how
 * a shape is edited without a mouse.
 *
 * @param {Object}      props
 * @param {Object}      props.shape
 * @param {Function}    props.onNodesChange
 * @param {number|null} props.focusedNodeIdx
 * @param {Function}    props.onNodeFocusChange
 */
export default function NodeList( {
	shape,
	onNodesChange,
	focusedNodeIdx = null,
	onNodeFocusChange,
}: Props ) {
	const nodes = shape.nodes || [];
	const shapeType = shape.shape_type || 'POLYGON';
	const isFixed = shapeType === 'RECTANGLE' || shapeType === 'CIRCLE';
	const labels = NODE_LABELS[ shapeType ];

	function updateNode( idx: number, axis: 'x' | 'y', rawVal: string ) {
		const val =
			Math.max( 0, Math.min( 100, parseFloat( rawVal ) || 0 ) ) / 100;
		const newX = axis === 'x' ? val : nodes[ idx ].x;
		const newY = axis === 'y' ? val : nodes[ idx ].y;
		onNodesChange( moveAreaNode( shape, idx, newX, newY ) );
	}

	function addNode() {
		const { nodes: next, index } = insertAreaNode( nodes, focusedNodeIdx, {
			x: 0.5,
			y: 0.5,
		} );
		onNodesChange( next );
		// Follow the new node so a run of adds walks forward along the shape.
		onNodeFocusChange?.( index );
	}

	function deleteNode( idx: number ) {
		onNodesChange( nodes.filter( ( _, i ) => i !== idx ) );
	}

	return (
		<Section title={ __( 'Nodes', 'clouds-and-spaceships' ) }>
			{ nodes.length === 0 ? (
				<p className="clouansp-help">
					{ __(
						'No nodes yet. Click the canvas to add nodes.',
						'clouds-and-spaceships'
					) }
				</p>
			) : (
				<table className="clouansp-node-numbers">
					<thead>
						<tr>
							<th scope="col">
								{ __( 'Node', 'clouds-and-spaceships' ) }
							</th>
							<th scope="col">
								{ __( 'X (%)', 'clouds-and-spaceships' ) }
							</th>
							<th scope="col">
								{ __( 'Y (%)', 'clouds-and-spaceships' ) }
							</th>
							<th>
								<span className="screen-reader-text">
									{ __( 'Actions', 'clouds-and-spaceships' ) }
								</span>
							</th>
						</tr>
					</thead>
					<tbody>
						{ nodes.map( ( node, idx ) => (
							<tr key={ idx }>
								<th scope="row" className="clouansp-node-num">
									{ labels?.[ idx ] ?? idx + 1 }
								</th>
								{ ( [ 'x', 'y' ] as const ).map( ( axis ) => (
									<td key={ axis }>
										<NumberControl
											size="compact"
											label={
												axis === 'x'
													? __(
															'X (%)',
															'clouds-and-spaceships'
													  )
													: __(
															'Y (%)',
															'clouds-and-spaceships'
													  )
											}
											hideLabelFromVision
											value={ (
												node[ axis ] * 100
											).toFixed( 1 ) }
											min={ 0 }
											max={ 100 }
											step={ 0.1 }
											onChange={ ( v ) =>
												updateNode( idx, axis, v ?? '' )
											}
										/>
									</td>
								) ) }
								<td>
									{ ! isFixed && (
										<Button
											size="small"
											icon={ closeSmall }
											label={ __(
												'Remove node',
												'clouds-and-spaceships'
											) }
											onClick={ () => deleteNode( idx ) }
										/>
									) }
								</td>
							</tr>
						) ) }
					</tbody>
				</table>
			) }
			{ ! isFixed && (
				<Button
					className="clouansp-add-node"
					variant="secondary"
					size="compact"
					icon={ plus }
					onClick={ addNode }
				>
					{ __( 'Add node', 'clouds-and-spaceships' ) }
				</Button>
			) }
		</Section>
	);
}
