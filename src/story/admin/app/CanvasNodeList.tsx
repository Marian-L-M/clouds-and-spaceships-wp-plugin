import { Button, Icon, VisuallyHidden } from '@wordpress/components';
import { Fragment } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
	arrowDown,
	arrowRight,
	arrowUp,
	brush,
	caution,
	link,
	linkOff,
	pencil,
	plus,
	starEmpty,
	trash,
} from '@wordpress/icons';
import ActionMenu from '../../../shared/admin/ActionMenu';
import { SidePanel } from '../../../shared/admin/ModeLayout';
import { buildTree, edgesFrom, type TreeItem } from './nodeTree';
import NodeSwatch, {
	isSubstoryMissing,
	nodeTitle,
	pathTitle,
} from './shared/NodeSwatch';
import type { StoryEdge, StoryNode, StoryPath } from '../../types';

interface Props {
	nodes: StoryNode[];
	edges: StoryEdge[];
	paths: StoryPath[];
	startNodeId: number | null;
	selectedNodeId: number | null;
	onAdd: () => void;
	/** Selects the node, or connects it in Connect mode. */
	onSelect: ( nodeId: number ) => void;
	onEdit: ( nodeId: number ) => void;
	onDelete: ( nodeId: number ) => void;
	onSetStartNode: ( nodeId: number ) => void;
	/** Moves a branch among those that leave the same node. */
	onMoveEdge: ( edgeId: number, step: -1 | 1 ) => void;
	/** Swaps the two nodes a connection joins. */
	onSwapNodes: ( edge: StoryEdge ) => void;
	onStyleEdge: ( edgeId: number ) => void;
	onDeleteEdge: ( edgeId: number ) => void;
	onConnectFrom: ( nodeId: number ) => void;
}

interface Group {
	path: StoryPath | null;
	items: TreeItem[];
}

/**
 * The nodes of each path, in the order readers follow. Nodes without a path
 * come last.
 *
 * @param {Array} items
 * @param {Array} paths
 */
function groupByPath( items: TreeItem[], paths: StoryPath[] ): Group[] {
	const pathIds = paths.map( ( p ) => p.id );
	return [
		...paths.map( ( path ) => ( {
			path,
			items: items.filter( ( i ) => i.node.pathId === path.id ),
		} ) ),
		{
			path: null,
			items: items.filter(
				( i ) => ! pathIds.includes( i.node.pathId! )
			),
		},
	].filter( ( group ) => group.items.length );
}

/**
 * The list beside the canvas: every node with its place in the story, and a
 * menu with what can be done to it.
 *
 * @param {Object}      props
 * @param {Array}       props.nodes
 * @param {Array}       props.edges
 * @param {Array}       props.paths
 * @param {number|null} props.startNodeId
 * @param {number|null} props.selectedNodeId
 * @param {Function}    props.onAdd
 * @param {Function}    props.onSelect
 * @param {Function}    props.onEdit
 * @param {Function}    props.onDelete
 * @param {Function}    props.onSetStartNode
 * @param {Function}    props.onMoveEdge
 * @param {Function}    props.onSwapNodes
 * @param {Function}    props.onStyleEdge
 * @param {Function}    props.onDeleteEdge
 * @param {Function}    props.onConnectFrom
 */
export default function CanvasNodeList( {
	nodes,
	edges,
	paths,
	startNodeId,
	selectedNodeId,
	onAdd,
	onSelect,
	onEdit,
	onDelete,
	onSetStartNode,
	onMoveEdge,
	onSwapNodes,
	onStyleEdge,
	onDeleteEdge,
	onConnectFrom,
}: Props ) {
	/**
	 * What moves a node one place earlier or later. One of several branches
	 * trades places with its neighbor; any other node trades places with the
	 * node before or after it.
	 *
	 * @param {Object} item
	 * @param {number} step
	 * @return {Function|null} Null if it is the first or last already.
	 */
	function move( item: TreeItem, step: -1 | 1 ): ( () => void ) | null {
		const { incomingEdge, siblings, node } = item;
		if ( ! incomingEdge ) {
			return null;
		}
		if ( siblings.length > 1 ) {
			const place = siblings.indexOf( incomingEdge ) + step;
			return siblings[ place ]
				? () => onMoveEdge( incomingEdge.id, step )
				: null;
		}
		if ( step === -1 ) {
			return () => onSwapNodes( incomingEdge );
		}
		const next = edgesFrom( edges, node.id );
		return next.length === 1 ? () => onSwapNodes( next[ 0 ] ) : null;
	}

	function actionsFor( item: TreeItem ) {
		const { node, incomingEdge } = item;
		const earlier = move( item, -1 );
		const later = move( item, 1 );

		return [
			[
				{
					label: __( 'Edit node', 'clouds-and-spaceships' ),
					icon: pencil,
					onClick: () => onEdit( node.id ),
				},
				...( incomingEdge
					? [
							{
								label: __(
									'Move earlier',
									'clouds-and-spaceships'
								),
								icon: arrowUp,
								isDisabled: ! earlier,
								onClick: () => earlier?.(),
							},
							{
								label: __(
									'Move later',
									'clouds-and-spaceships'
								),
								icon: arrowDown,
								isDisabled: ! later,
								onClick: () => later?.(),
							},
					  ]
					: [] ),
				{
					label: __(
						'Connect to another node',
						'clouds-and-spaceships'
					),
					icon: link,
					onClick: () => onConnectFrom( node.id ),
				},
				...( incomingEdge
					? [
							{
								label: __(
									'Add parallel branch',
									'clouds-and-spaceships'
								),
								icon: plus,
								onClick: () =>
									onConnectFrom( incomingEdge.fromNodeId ),
							},
							{
								label: __(
									'Style incoming connection',
									'clouds-and-spaceships'
								),
								icon: brush,
								onClick: () => onStyleEdge( incomingEdge.id ),
							},
					  ]
					: [] ),
				...( node.id !== startNodeId
					? [
							{
								label: __(
									'Set as start',
									'clouds-and-spaceships'
								),
								icon: starEmpty,
								onClick: () => onSetStartNode( node.id ),
							},
					  ]
					: [] ),
			],
			[
				...( incomingEdge
					? [
							{
								label: __(
									'Remove incoming connection',
									'clouds-and-spaceships'
								),
								icon: linkOff,
								isDestructive: true,
								onClick: () => onDeleteEdge( incomingEdge.id ),
							},
					  ]
					: [] ),
				{
					label: __( 'Delete node', 'clouds-and-spaceships' ),
					icon: trash,
					isDestructive: true,
					onClick: () => onDelete( node.id ),
				},
			],
		];
	}

	const tree = buildTree( nodes, edges, startNodeId );

	/**
	 * The nodes a node leads to although they already have their place in the
	 * story behind another one. Without them the list would hide a connection.
	 *
	 * @param {Object} item
	 * @param          item.node
	 */
	function joinsOf( { node }: TreeItem ): TreeItem[] {
		return edgesFrom( edges, node.id ).flatMap(
			( edge ) =>
				tree.find(
					( other ) =>
						other.node.id === edge.toNodeId &&
						other.incomingEdge?.id !== edge.id
				) ?? []
		);
	}

	/**
	 * What stands before a node in the list.
	 *
	 * @param {Object} item
	 * @param          item.node
	 * @param          item.stepNumber
	 */
	function stepOf( { node, stepNumber }: TreeItem ): string {
		return node.id === startNodeId ? '★' : stepNumber?.join( '.' ) ?? '—';
	}

	function renderRow( item: TreeItem ) {
		const { node, stepNumber } = item;
		const isStart = node.id === startNodeId;
		const isSelected = node.id === selectedNodeId;
		const title = nodeTitle( node );

		const level = {
			// Only branches step in: 1.3.2, not 1.3.
			'--clouansp-level': Math.min(
				4,
				Math.max( 0, ( stepNumber?.length ?? 0 ) - 2 )
			),
		} as React.CSSProperties;

		return (
			<Fragment key={ node.id }>
				<li
					className={ `clouansp-list__row${
						isSelected ? ' is-selected' : ''
					}` }
					style={ level }
				>
					<button
						type="button"
						className="clouansp-list__main"
						aria-current={ isSelected || undefined }
						onClick={ () => onSelect( node.id ) }
					>
						<span className="clouansp-list__step">
							{ stepOf( item ) }
						</span>
						<NodeSwatch node={ node } />
						<span className="clouansp-list__title">{ title }</span>
						{ isSubstoryMissing( node ) && (
							<>
								<Icon
									className="clouansp-list__warning"
									icon={ caution }
									size={ 20 }
								/>
								<VisuallyHidden as="span">
									{ __(
										'Its substory was deleted.',
										'clouds-and-spaceships'
									) }
								</VisuallyHidden>
							</>
						) }
						{ isStart && (
							<span className="clouansp-badge clouansp-badge--featured">
								{ __( 'Start', 'clouds-and-spaceships' ) }
							</span>
						) }
					</button>
					<ActionMenu
						label={ sprintf(
							/* translators: %s: name of a story node. */
							__( 'Actions for “%s”', 'clouds-and-spaceships' ),
							title
						) }
						groups={ actionsFor( item ) }
					/>
				</li>
				{ joinsOf( item ).map( ( target ) => (
					<li
						key={ target.node.id }
						className="clouansp-list__join"
						style={ level }
					>
						<Icon icon={ arrowRight } size={ 20 } />
						<span>
							{ sprintf(
								/* translators: 1: step number of a story node, such as 1.2. 2: its name. */
								__(
									'Joins %1$s, %2$s',
									'clouds-and-spaceships'
								),
								stepOf( target ),
								nodeTitle( target.node )
							) }
						</span>
					</li>
				) ) }
			</Fragment>
		);
	}

	const groups = groupByPath( tree, paths );

	return (
		<SidePanel
			title={ __( 'Nodes', 'clouds-and-spaceships' ) }
			count={ nodes.length }
			action={
				<Button
					variant="primary"
					size="compact"
					icon={ plus }
					onClick={ onAdd }
				>
					{ __( 'Add node', 'clouds-and-spaceships' ) }
				</Button>
			}
		>
			{ ! nodes.length && (
				<p className="clouansp-list-empty">
					{ __(
						'No nodes yet. Add the first one here or on the canvas.',
						'clouds-and-spaceships'
					) }
				</p>
			) }
			{ groups.map( ( { path, items } ) => (
				<section key={ path?.id ?? 0 }>
					{ paths.length > 0 && (
						<h3 className="clouansp-list-group">
							{ path && (
								<span
									className="clouansp-dot clouansp-dot--square"
									style={ { background: path.markerColor } }
								/>
							) }
							<span className="clouansp-list__title">
								{ path
									? pathTitle( path )
									: __( 'No path', 'clouds-and-spaceships' ) }
							</span>
							<span className="clouansp-list__meta">
								{ sprintf(
									/* translators: %d: number of nodes. */
									_n(
										'%d node',
										'%d nodes',
										items.length,
										'clouds-and-spaceships'
									),
									items.length
								) }
							</span>
						</h3>
					) }
					<ul className="clouansp-list">
						{ items.map( renderRow ) }
					</ul>
				</section>
			) ) }
		</SidePanel>
	);
}
