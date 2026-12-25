import { useRef, useState } from '@wordpress/element';
import { Button, ComboboxControl, Icon } from '@wordpress/components';
import { arrowDown, arrowUp, closeSmall, dragHandle } from '@wordpress/icons';
import { __, sprintf } from '@wordpress/i18n';
import Callout from '../../../../shared/admin/Callout';
import Dialog, { useDialogSave } from '../../../../shared/admin/Dialog';
import { edgesFrom } from '../nodeTree';
import NodeSwatch, { nodeTitle, pathTitle } from '../shared/NodeSwatch';
import SubstoryPicker from '../shared/SubstoryPicker';
import type { StoryNode, StoryEdge, StoryPath } from '../../../types';

interface Props {
	path: StoryPath;
	nodes: StoryNode[];
	edges: StoryEdge[];
	/** Creates a node for a substory that is in the path already. */
	onAddSubstory: ( substoryId: number ) => Promise< StoryNode >;
	/** Makes the path consist of these nodes, connected in this order. */
	onApply: ( orderedNodeIds: number[] ) => Promise< unknown >;
	onClose: () => void;
}

/**
 * Initial sequence for the path's nodes: follow existing connections between
 * path members (branch order = edge sort order), starting from members without
 * an incoming member connection; unconnected members are appended last.
 * @param members
 * @param edges
 */
function deriveOrder( members: StoryNode[], edges: StoryEdge[] ): number[] {
	const memberIds = new Set( members.map( ( m ) => m.id ) );
	const inDegree = new Map( members.map( ( m ) => [ m.id, 0 ] ) );
	for ( const e of edges ) {
		if ( memberIds.has( e.fromNodeId ) && memberIds.has( e.toNodeId ) ) {
			inDegree.set( e.toNodeId, ( inDegree.get( e.toNodeId ) ?? 0 ) + 1 );
		}
	}

	const visited = new Set< number >();
	const order: number[] = [];
	function visit( id: number ) {
		if ( visited.has( id ) ) {
			return;
		}
		visited.add( id );
		order.push( id );
		edgesFrom( edges, id )
			.filter( ( e ) => memberIds.has( e.toNodeId ) )
			.forEach( ( e ) => visit( e.toNodeId ) );
	}

	for ( const m of members ) {
		if ( ( inDegree.get( m.id ) ?? 0 ) === 0 ) {
			visit( m.id );
		}
	}
	for ( const m of members ) {
		visit( m.id );
	} // cycles / leftovers

	return order;
}

export default function PathNodesModal( {
	path,
	nodes,
	edges,
	onAddSubstory,
	onApply,
	onClose,
}: Props ) {
	const [ orderedIds, setOrderedIds ] = useState< number[] >( () =>
		deriveOrder(
			nodes.filter( ( n ) => n.pathId === path.id ),
			edges
		)
	);
	const { busy, error, attempt, submit } = useDialogSave( onClose );

	const nodeMap = new Map( nodes.map( ( n ) => [ n.id, n ] ) );

	function moveTo( id: number, place: number ) {
		setOrderedIds( ( prev ) => {
			const next = prev.filter( ( x ) => x !== id );
			next.splice( place, 0, id );
			return next;
		} );
	}

	// Dragging by the handle. The list catches the pointer, not the row: the
	// row changes its place in the document while it is being dragged.
	const list = useRef< HTMLOListElement >( null );
	const [ draggedId, setDraggedId ] = useState< number | null >( null );

	function handleDrag( e: React.PointerEvent ) {
		if ( draggedId === null ) {
			return;
		}
		const rows = [ ...list.current!.children ];
		const below = rows.findIndex(
			( row ) => e.clientY < row.getBoundingClientRect().bottom
		);
		const place = below === -1 ? rows.length - 1 : below;
		if ( orderedIds[ place ] !== draggedId ) {
			moveTo( draggedId, place );
		}
		rows[ place ].scrollIntoView( { block: 'nearest' } );
	}

	const endDrag = () => setDraggedId( null );

	// The focus moves on with the button that had it: to the next row, or to
	// the dialog when the list is empty.
	function removeAt( index: number ) {
		const rows = list.current!.children;
		const neighbor = rows[ index + 1 ] ?? rows[ index - 1 ];
		const target =
			neighbor?.querySelector< HTMLElement >( 'button:last-of-type' ) ??
			list.current!.closest< HTMLElement >( '[role="dialog"]' );
		target?.focus();
		setOrderedIds( ( p ) => p.filter( ( x, i ) => i !== index ) );
	}

	// Story nodes not currently in the list — candidates for "add existing".
	const available = nodes.filter( ( n ) => ! orderedIds.includes( n.id ) );

	function addSubstory( substoryId: number | null ) {
		if ( substoryId && ! busy ) {
			void attempt( async () => {
				const node = await onAddSubstory( substoryId );
				setOrderedIds( ( p ) => [ ...p, node.id ] );
			} );
		}
	}

	return (
		<Dialog
			title={ sprintf(
				/* translators: %s: path label */
				__( 'Nodes in %s', 'clouds-and-spaceships' ),
				pathTitle( path )
			) }
			size="medium-wide"
			onClose={ onClose }
			error={ error }
			footer={
				<>
					<Button variant="tertiary" onClick={ onClose }>
						{ __( 'Cancel', 'clouds-and-spaceships' ) }
					</Button>
					<Button
						variant="primary"
						isBusy={ busy }
						disabled={ busy }
						onClick={ () => submit( () => onApply( orderedIds ) ) }
					>
						{ __( 'Apply order', 'clouds-and-spaceships' ) }
					</Button>
				</>
			}
		>
			<p className="clouansp-help">
				{ __(
					'Drag the nodes into reading order, or use the arrows. They are connected from top to bottom.',
					'clouds-and-spaceships'
				) }
			</p>

			{ orderedIds.length === 0 ? (
				<p className="clouansp-list-empty">
					{ __(
						'No nodes in this path yet.',
						'clouds-and-spaceships'
					) }
				</p>
			) : (
				<ol
					ref={ list }
					className="clouansp-path-nodes"
					onPointerMove={ handleDrag }
					onPointerUp={ endDrag }
					onPointerCancel={ endDrag }
				>
					{ orderedIds.map( ( id, index ) => {
						const node = nodeMap.get( id );
						if ( ! node ) {
							return null;
						}
						return (
							<li
								key={ id }
								className={ `clouansp-path-nodes__item${
									id === draggedId ? ' is-dragged' : ''
								}` }
							>
								<span
									className="clouansp-path-nodes__handle"
									onPointerDown={ ( e ) => {
										e.preventDefault();
										list.current!.setPointerCapture(
											e.pointerId
										);
										setDraggedId( id );
									} }
								>
									<Icon icon={ dragHandle } size={ 24 } />
								</span>
								<span className="clouansp-path-nodes__index">
									{ index + 1 }
								</span>
								<NodeSwatch node={ node } />
								<span className="clouansp-path-nodes__title">
									{ nodeTitle( node ) }
								</span>
								<Button
									size="small"
									icon={ arrowUp }
									label={ __(
										'Move up',
										'clouds-and-spaceships'
									) }
									accessibleWhenDisabled
									disabled={ index === 0 }
									onClick={ () => moveTo( id, index - 1 ) }
								/>
								<Button
									size="small"
									icon={ arrowDown }
									label={ __(
										'Move down',
										'clouds-and-spaceships'
									) }
									accessibleWhenDisabled
									disabled={ index === orderedIds.length - 1 }
									onClick={ () => moveTo( id, index + 1 ) }
								/>
								<Button
									size="small"
									icon={ closeSmall }
									isDestructive
									label={ __(
										'Remove from this path',
										'clouds-and-spaceships'
									) }
									onClick={ () => removeAt( index ) }
								/>
							</li>
						);
					} ) }
				</ol>
			) }

			<div className="clouansp-fields">
				<ComboboxControl
					__next40pxDefaultSize
					label={ __(
						'Add an existing node',
						'clouds-and-spaceships'
					) }
					placeholder={ __(
						'Search this story’s nodes',
						'clouds-and-spaceships'
					) }
					value={ null }
					options={ available.map( ( n ) => ( {
						value: String( n.id ),
						label: n.pathId
							? sprintf(
									/* translators: %s: node title. */
									__(
										'%s (currently in another path)',
										'clouds-and-spaceships'
									),
									nodeTitle( n )
							  )
							: nodeTitle( n ),
					} ) ) }
					onChange={ ( value ) => {
						const id = parseInt( value ?? '', 10 );
						if ( id ) {
							setOrderedIds( ( p ) => [ ...p, id ] );
						}
					} }
				/>
				<SubstoryPicker
					label={ __(
						'Add a substory as a new node',
						'clouds-and-spaceships'
					) }
					help={ __(
						'The node appears in the center of the map right away. Move it into place on the canvas.',
						'clouds-and-spaceships'
					) }
					substoryId={ null }
					substoryLabel=""
					onChange={ addSubstory }
				/>
			</div>

			<Callout tone="warning">
				{ __(
					'Applying replaces the connections between these nodes. Connections to nodes outside this list stay.',
					'clouds-and-spaceships'
				) }
			</Callout>
		</Dialog>
	);
}
