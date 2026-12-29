import { useState } from '@wordpress/element';
import { Button } from '@wordpress/components';
import { listView, pencil, plus, trash } from '@wordpress/icons';
import { __ } from '@wordpress/i18n';
import PathModal from '../forms/PathModal';
import PathNodesModal from '../forms/PathNodesModal';
import { MARKER_TYPE_OPTIONS } from '../shared/MarkerControls';
import { pathTitle } from '../shared/NodeSwatch';
import type { SaveTracker } from '../../../../shared/admin/saves';
import type { StoryGraph } from '../useStoryGraph';
import type { StoryPath } from '../../../types';

interface Props {
	graph: StoryGraph;
	saves: SaveTracker;
	onDeletePath: ( path: StoryPath ) => void;
}

export default function PathsPanel( { graph, saves, onDeletePath }: Props ) {
	const { paths, nodes, edges } = graph;
	const [ modal, setModal ] = useState< {
		open: boolean;
		path: StoryPath | null;
	} >( { open: false, path: null } );
	const [ nodesModalPath, setNodesModalPath ] = useState< StoryPath | null >(
		null
	);

	return (
		<div className="clouansp-page clouansp-mode__page">
			<div className="clouansp-page__header">
				<div>
					<h2>{ __( 'Story paths', 'clouds-and-spaceships' ) }</h2>
					<p className="clouansp-help">
						{ __(
							'A path is a chronological order of nodes with its own color and marker.',
							'clouds-and-spaceships'
						) }
					</p>
				</div>
				<Button
					variant="primary"
					icon={ plus }
					onClick={ () => setModal( { open: true, path: null } ) }
				>
					{ __( 'Add path', 'clouds-and-spaceships' ) }
				</Button>
			</div>

			{ paths.length === 0 ? (
				<p className="clouansp-page__empty">
					{ __( 'No paths yet.', 'clouds-and-spaceships' ) }
				</p>
			) : (
				<div className="clouansp-table-wrap">
					<table className="clouansp-table">
						<thead>
							<tr>
								<th scope="col">
									{ __( 'Path', 'clouds-and-spaceships' ) }
								</th>
								<th scope="col">
									{ __( 'Marker', 'clouds-and-spaceships' ) }
								</th>
								<th scope="col">
									{ __( 'Nodes', 'clouds-and-spaceships' ) }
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
							{ paths.map( ( path ) => (
								<tr key={ path.id }>
									<td>
										<span className="clouansp-table__title">
											<span
												className="clouansp-dot clouansp-dot--square"
												style={ {
													background:
														path.markerColor,
												} }
											/>
											{ pathTitle( path ) }
										</span>
									</td>
									<td>
										{
											MARKER_TYPE_OPTIONS.find(
												( o ) =>
													o.value === path.markerType
											)?.label
										}
									</td>
									<td>
										{
											nodes.filter(
												( n ) => n.pathId === path.id
											).length
										}
									</td>
									<td className="clouansp-table__actions">
										<Button
											size="compact"
											variant="secondary"
											icon={ listView }
											onClick={ () =>
												setNodesModalPath( path )
											}
										>
											{ __(
												'Manage nodes',
												'clouds-and-spaceships'
											) }
										</Button>
										<Button
											size="compact"
											icon={ pencil }
											label={ __(
												'Edit path',
												'clouds-and-spaceships'
											) }
											onClick={ () =>
												setModal( {
													open: true,
													path,
												} )
											}
										/>
										<Button
											size="compact"
											icon={ trash }
											isDestructive
											label={ __(
												'Delete path',
												'clouds-and-spaceships'
											) }
											onClick={ () =>
												onDeletePath( path )
											}
										/>
									</td>
								</tr>
							) ) }
						</tbody>
					</table>
				</div>
			) }

			{ modal.open && (
				<PathModal
					path={ modal.path }
					onSave={ ( form ) =>
						saves.track( () =>
							modal.path
								? graph.updatePath( modal.path.id, form )
								: graph.createPath( form )
						)
					}
					onClose={ () => setModal( { open: false, path: null } ) }
				/>
			) }

			{ nodesModalPath && (
				<PathNodesModal
					path={ nodesModalPath }
					nodes={ nodes }
					edges={ edges }
					onAddSubstory={ ( substoryId ) =>
						saves.track( () =>
							graph.createPathNode(
								substoryId,
								nodesModalPath.id
							)
						)
					}
					onApply={ ( orderedIds ) =>
						saves.track( () =>
							graph.orderPath( nodesModalPath.id, orderedIds )
						)
					}
					onClose={ () => setNodesModalPath( null ) }
				/>
			) }
		</div>
	);
}
