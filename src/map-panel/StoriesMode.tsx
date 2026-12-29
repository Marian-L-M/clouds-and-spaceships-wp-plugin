import { Button } from '@wordpress/components';
import { useEffect, useRef, useState } from '@wordpress/element';
import { __, _n, isRTL, sprintf } from '@wordpress/i18n';
import {
	arrowLeft,
	arrowRight,
	external,
	pencil,
	plus,
} from '@wordpress/icons';
import Callout from '../shared/admin/Callout';
import CanvasZoomWrap from '../shared/admin/CanvasZoomWrap';
import { SidePanel, Stage } from '../shared/admin/ModeLayout';
import { errorReason } from '../shared/admin/saves';
import StoryCanvas from '../story/admin/canvas/StoryCanvas';
import { apiFetch } from '../story/admin/utils';
import type {
	MapRenderData,
	StoryEdge,
	StoryNode,
	StoryPath,
	StorySettings,
} from '../story/types';

/** One row of GET /maps/{id}/stories. */
interface StoryRef {
	id: number;
	title: string;
	status: string;
	nodeCount: number;
	pathCount: number;
	editUrl: string;
	/** Empty for drafts. */
	viewUrl: string;
}

/** Answer of GET /stories/{id}/data. */
interface StoryData {
	story: StorySettings;
	mapData: MapRenderData | null;
	nodes: StoryNode[];
	edges: StoryEdge[];
	paths: StoryPath[];
}

const STATUS_LABELS: Record< string, string > = {
	publish: __( 'Published', 'clouds-and-spaceships' ),
	draft: __( 'Draft', 'clouds-and-spaceships' ),
	private: __( 'Private', 'clouds-and-spaceships' ),
};

function counts( { nodeCount, pathCount }: StoryRef ): string {
	return sprintf(
		/* translators: 1: number of nodes, such as "5 nodes", 2: number of paths, such as "2 paths". */
		__( '%1$s, %2$s', 'clouds-and-spaceships' ),
		sprintf(
			/* translators: %d: number of nodes. */
			_n( '%d node', '%d nodes', nodeCount, 'clouds-and-spaceships' ),
			nodeCount
		),
		sprintf(
			/* translators: %d: number of paths. */
			_n( '%d path', '%d paths', pathCount, 'clouds-and-spaceships' ),
			pathCount
		)
	);
}

/**
 * The Stories mode of the map editor: the stories that use the map, and the
 * paths of one of them on the canvas. Nothing here can be changed.
 *
 * @param {Object} props
 * @param {number} props.mapId
 * @param {string} props.overviewUrl
 */
export default function StoriesMode( {
	mapId,
	overviewUrl,
}: {
	mapId: number;
	overviewUrl: string;
} ) {
	const [ stories, setStories ] = useState< StoryRef[] | null >( null );
	const [ selectedId, setSelectedId ] = useState< number | null >( null );
	const [ data, setData ] = useState< StoryData | null >( null );
	const [ error, setError ] = useState( '' );

	const { editorUrl } = (
		window as unknown as { clouanspStorySuite: { editorUrl: string } }
	 ).clouanspStorySuite;
	const newStoryUrl = `${ editorUrl }${
		editorUrl.includes( '?' ) ? '&' : '?'
	}preset_map=${ mapId }`;

	async function loadList() {
		setError( '' );
		try {
			const rows = await apiFetch< StoryRef[] >(
				'GET',
				`/maps/${ mapId }/stories`
			);
			setStories( rows );
			if ( rows.length ) {
				await loadStory( rows[ 0 ].id );
			}
		} catch ( err ) {
			setError( errorReason( err ) );
		}
	}

	// Counts the stories asked for, so that a slow answer cannot replace the
	// one picked after it.
	const request = useRef( 0 );

	async function loadStory( id: number ) {
		const turn = ++request.current;
		setSelectedId( id );
		setError( '' );
		try {
			const answer = await apiFetch< StoryData >(
				'GET',
				`/stories/${ id }/data`
			);
			if ( turn === request.current ) {
				setData( answer );
			}
		} catch ( err ) {
			if ( turn === request.current ) {
				setData( null );
				setError( errorReason( err ) );
			}
		}
	}

	useEffect( () => {
		void loadList();
	}, [] );

	return (
		<>
			<SidePanel
				title={ __( 'Stories', 'clouds-and-spaceships' ) }
				count={ stories?.length }
				action={
					<Button
						variant="primary"
						size="compact"
						icon={ plus }
						href={ newStoryUrl }
					>
						{ __( 'New story', 'clouds-and-spaceships' ) }
					</Button>
				}
			>
				{ error && (
					<div className="clouansp-panel__note">
						<Callout tone="error">
							<p>
								{ stories
									? __(
											'The story could not be loaded.',
											'clouds-and-spaceships'
									  )
									: __(
											'The stories could not be loaded.',
											'clouds-and-spaceships'
									  ) }{ ' ' }
								{ error }
							</p>
							<Button
								size="compact"
								variant="secondary"
								onClick={ () =>
									void ( stories && selectedId
										? loadStory( selectedId )
										: loadList() )
								}
							>
								{ __( 'Try again', 'clouds-and-spaceships' ) }
							</Button>
						</Callout>
					</div>
				) }
				{ ! error && ! stories && (
					<p className="clouansp-list-empty">
						{ __( 'Loading…', 'clouds-and-spaceships' ) }
					</p>
				) }
				{ stories?.length === 0 && (
					<p className="clouansp-list-empty">
						{ __(
							'No stories on this map yet.',
							'clouds-and-spaceships'
						) }
					</p>
				) }
				{ !! stories?.length && (
					<ul className="clouansp-story-cards">
						{ stories.map( ( story ) => (
							<li
								key={ story.id }
								className={
									story.id === selectedId ? 'is-selected' : ''
								}
							>
								<button
									type="button"
									className="clouansp-story-cards__title"
									aria-pressed={ story.id === selectedId }
									onClick={ () => void loadStory( story.id ) }
								>
									{ story.title }
								</button>
								<div className="clouansp-story-cards__meta">
									<span
										className={ `clouansp-badge clouansp-badge--${ story.status }` }
									>
										{ STATUS_LABELS[ story.status ] ??
											story.status }
									</span>
									{ counts( story ) }
								</div>
								<div className="clouansp-story-cards__actions">
									<Button
										size="compact"
										variant="secondary"
										icon={ pencil }
										href={ story.editUrl }
									>
										{ __(
											'Edit story',
											'clouds-and-spaceships'
										) }
									</Button>
									{ story.viewUrl && (
										<Button
											size="compact"
											variant="tertiary"
											icon={ external }
											href={ story.viewUrl }
											target="_blank"
										>
											{ __(
												'View',
												'clouds-and-spaceships'
											) }
										</Button>
									) }
								</div>
							</li>
						) ) }
					</ul>
				) }
				<Button
					className="clouansp-story-cards__all"
					variant="tertiary"
					icon={ isRTL() ? arrowLeft : arrowRight }
					href={ overviewUrl }
				>
					{ __( 'All stories', 'clouds-and-spaceships' ) }
				</Button>
			</SidePanel>
			<Stage
				hintIcon="info"
				hint={ __(
					'Read-only overview of the stories that use this map. Edit nodes and paths in the story editor.',
					'clouds-and-spaceships'
				) }
			>
				{ data && (
					<CanvasZoomWrap
						label={ __(
							'Map with the selected story',
							'clouds-and-spaceships'
						) }
					>
						<StoryCanvas
							story={ data.story }
							mapData={ data.mapData }
							nodes={ data.nodes }
							edges={ data.edges }
							paths={ data.paths }
						/>
					</CanvasZoomWrap>
				) }
			</Stage>
		</>
	);
}
