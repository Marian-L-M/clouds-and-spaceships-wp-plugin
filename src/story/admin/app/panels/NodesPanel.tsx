import { Button, Icon } from '@wordpress/components';
import {
	arrowDown,
	arrowUp,
	caution,
	external,
	linkOff,
	pencil,
	plus,
	starEmpty,
	starFilled,
	trash,
} from '@wordpress/icons';
import { __ } from '@wordpress/i18n';
import { edgesFrom } from '../nodeTree';
import NodeSwatch, {
	isSubstoryMissing,
	nodeTitle,
	pathTitle,
	substoryTitle,
} from '../shared/NodeSwatch';
import type { StoryNode, StoryEdge, StoryPath } from '../../../types';

interface Props {
	nodes: StoryNode[];
	edges: StoryEdge[];
	paths: StoryPath[];
	startNodeId: number | null;
	onAddNode: () => void;
	onEditNode: ( nodeId: number ) => void;
	onDeleteNode: ( nodeId: number ) => void;
	onSetStartNode: ( nodeId: number ) => void;
	/** Moves a connection among those that leave the same node. */
	onMoveEdge: ( edgeId: number, step: -1 | 1 ) => void;
	onDeleteEdge: ( edgeId: number ) => void;
	onStyleEdge: ( edgeId: number ) => void;
}

export default function NodesPanel( {
	nodes,
	edges,
	paths,
	startNodeId,
	onAddNode,
	onEditNode,
	onDeleteNode,
	onSetStartNode,
	onMoveEdge,
	onDeleteEdge,
	onStyleEdge,
}: Props ) {
	const pathMap = new Map( paths.map( ( p ) => [ p.id, p ] ) );

	return (
		<div className="clouansp-page clouansp-mode__page">
			<div className="clouansp-page__header">
				<div>
					<h2>{ __( 'Story nodes', 'clouds-and-spaceships' ) }</h2>
					<p className="clouansp-help">
						{ __(
							'All nodes with their substory and the nodes that follow. Where the story branches, the first of the next nodes is the main path.',
							'clouds-and-spaceships'
						) }
					</p>
				</div>
				<Button variant="primary" icon={ plus } onClick={ onAddNode }>
					{ __( 'Add node', 'clouds-and-spaceships' ) }
				</Button>
			</div>

			{ nodes.length === 0 ? (
				<p className="clouansp-page__empty">
					{ __( 'No nodes yet.', 'clouds-and-spaceships' ) }
				</p>
			) : (
				<div className="clouansp-table-wrap">
					<table className="clouansp-table">
						<thead>
							<tr>
								<th scope="col">
									{ __( 'Node', 'clouds-and-spaceships' ) }
								</th>
								<th scope="col">
									{ __( 'Path', 'clouds-and-spaceships' ) }
								</th>
								<th scope="col">
									{ __(
										'Substory',
										'clouds-and-spaceships'
									) }
								</th>
								<th scope="col">
									{ __(
										'Next nodes',
										'clouds-and-spaceships'
									) }
								</th>
								<th
									scope="col"
									className="clouansp-table__actions"
								>
									{ __( 'Actions', 'clouds-and-spaceships' ) }
								</th>
							</tr>
						</thead>
						<tbody>
							{ nodes.map( ( node ) => {
								const outEdges = edgesFrom( edges, node.id );
								const path = node.pathId
									? pathMap.get( node.pathId )
									: undefined;
								const isStart = node.id === startNodeId;

								return (
									<tr key={ node.id }>
										<td>
											<span className="clouansp-table__title">
												<NodeSwatch node={ node } />
												{ nodeTitle( node ) }
												{ isStart && (
													<span className="clouansp-badge clouansp-badge--featured">
														{ __(
															'Start',
															'clouds-and-spaceships'
														) }
													</span>
												) }
											</span>
										</td>
										<td>
											{ path && (
												<span className="clouansp-table__path">
													<span
														className="clouansp-dot clouansp-dot--square"
														style={ {
															background:
																path.markerColor,
														} }
													/>
													{ pathTitle( path ) }
												</span>
											) }
										</td>
										<td>
											{ node.substoryEditUrl ? (
												<a
													href={
														node.substoryEditUrl
													}
													target="_blank"
													rel="noopener noreferrer"
												>
													{ substoryTitle(
														node.substoryId,
														node.substoryTitle
													) }{ ' ' }
													<Icon
														icon={ external }
														size={ 16 }
													/>
												</a>
											) : (
												node.substoryTitle
											) }
											{ isSubstoryMissing( node ) && (
												<Button
													className="clouansp-table__warning"
													variant="link"
													icon={ caution }
													onClick={ () =>
														onEditNode( node.id )
													}
												>
													{ __(
														'Substory was deleted. Choose another',
														'clouds-and-spaceships'
													) }
												</Button>
											) }
										</td>
										<td>
											{ outEdges.length === 0 && (
												<span className="clouansp-help">
													{ __(
														'End of path',
														'clouds-and-spaceships'
													) }
												</span>
											) }
											{ outEdges.map( ( edge, index ) => {
												const toNode = nodes.find(
													( n ) =>
														n.id === edge.toNodeId
												);
												return (
													<div
														key={ edge.id }
														className="clouansp-table__next"
													>
														<span>
															→{ ' ' }
															{ toNode
																? nodeTitle(
																		toNode
																  )
																: `#${ edge.toNodeId }` }
														</span>
														{ outEdges.length >
															1 && (
															<>
																<Button
																	size="small"
																	icon={
																		arrowUp
																	}
																	label={ __(
																		'Move branch up',
																		'clouds-and-spaceships'
																	) }
																	disabled={
																		index ===
																		0
																	}
																	onClick={ () =>
																		onMoveEdge(
																			edge.id,
																			-1
																		)
																	}
																/>
																<Button
																	size="small"
																	icon={
																		arrowDown
																	}
																	label={ __(
																		'Move branch down',
																		'clouds-and-spaceships'
																	) }
																	disabled={
																		index ===
																		outEdges.length -
																			1
																	}
																	onClick={ () =>
																		onMoveEdge(
																			edge.id,
																			1
																		)
																	}
																/>
															</>
														) }
														<Button
															size="small"
															icon={ pencil }
															label={ __(
																'Style this connection',
																'clouds-and-spaceships'
															) }
															onClick={ () =>
																onStyleEdge(
																	edge.id
																)
															}
														/>
														<Button
															size="small"
															icon={ linkOff }
															isDestructive
															label={ __(
																'Delete connection',
																'clouds-and-spaceships'
															) }
															onClick={ () =>
																onDeleteEdge(
																	edge.id
																)
															}
														/>
													</div>
												);
											} ) }
										</td>
										<td className="clouansp-table__actions">
											<Button
												size="small"
												icon={
													isStart
														? starFilled
														: starEmpty
												}
												isPressed={ isStart }
												label={
													isStart
														? __(
																'Start of the story',
																'clouds-and-spaceships'
														  )
														: __(
																'Set as start of the story',
																'clouds-and-spaceships'
														  )
												}
												onClick={ () =>
													onSetStartNode( node.id )
												}
											/>
											<Button
												size="small"
												icon={ pencil }
												label={ __(
													'Edit node',
													'clouds-and-spaceships'
												) }
												onClick={ () =>
													onEditNode( node.id )
												}
											/>
											<Button
												size="small"
												icon={ trash }
												isDestructive
												label={ __(
													'Delete node',
													'clouds-and-spaceships'
												) }
												onClick={ () =>
													onDeleteNode( node.id )
												}
											/>
										</td>
									</tr>
								);
							} ) }
						</tbody>
					</table>
				</div>
			) }
		</div>
	);
}
