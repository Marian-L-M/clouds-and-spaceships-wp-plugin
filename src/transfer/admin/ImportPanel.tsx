import apiFetch from '@wordpress/api-fetch';
import { Button, FormFileUpload, Notice, Spinner } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import PostPicker from './PostPicker';
import type {
	ImportAnalysis,
	ImportReference,
	ImportReport,
	TargetPost,
} from './types';

/** A reference's chosen target: a post, or null to leave it disconnected. */
type Choice = TargetPost | null;

/**
 * Import screen: upload → review (versions, changes, references to reconnect)
 * → run → report.
 *
 * @param {Object}   props
 * @param {Function} props.onImported Called after a run, so the unresolved list can refresh.
 */
export default function ImportPanel( {
	onImported,
}: {
	onImported: () => void;
} ) {
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );
	const [ analysis, setAnalysis ] = useState< ImportAnalysis | null >( null );
	const [ choices, setChoices ] = useState< Record< number, Choice > >( {} );
	const [ report, setReport ] = useState< ImportReport | null >( null );

	const fail = ( e: { message?: string } ) => {
		setError(
			e.message ?? __( 'The import failed.', 'clouds-and-spaceships' )
		);
		setBusy( false );
	};

	const upload = ( file: File ) => {
		const body = new FormData();
		body.append( 'package', file );
		setBusy( true );
		setError( '' );
		setReport( null );
		apiFetch< ImportAnalysis >( {
			path: '/clouansp-transfer/v1/import/upload',
			method: 'POST',
			body,
		} )
			.then( ( result ) => {
				setAnalysis( result );
				setChoices( {} );
				setBusy( false );
			} )
			.catch( fail );
	};

	const run = () => {
		if ( ! analysis ) {
			return;
		}
		// Only explicit choices are sent; the rest keep their automatic match.
		const resolutions = Object.fromEntries(
			Object.entries( choices ).map( ( [ id, choice ] ) => [
				id,
				choice?.id ?? 0,
			] )
		);
		setBusy( true );
		apiFetch< ImportReport >( {
			path: '/clouansp-transfer/v1/import/run',
			method: 'POST',
			data: { token: analysis.token, resolutions },
		} )
			.then( ( result ) => {
				setReport( result );
				setAnalysis( null );
				setBusy( false );
				onImported();
			} )
			.catch( fail );
	};

	const cancel = () => {
		if ( analysis ) {
			apiFetch( {
				path: '/clouansp-transfer/v1/import/cancel',
				method: 'POST',
				data: { token: analysis.token },
			} ).catch( () => undefined );
		}
		setAnalysis( null );
	};

	return (
		<div className="clouansp-transfer">
			<h2>{ __( 'Import', 'clouds-and-spaceships' ) }</h2>

			{ error && (
				<Notice status="error" onRemove={ () => setError( '' ) }>
					{ error }
				</Notice>
			) }

			{ report && <ReportNotice report={ report } /> }

			{ ! analysis && (
				<>
					<p>
						{ __(
							'Import an export file from Clouds and Spaceships. Content that already exists on this site is updated in place; everything else is added. You can review the changes before anything is written.',
							'clouds-and-spaceships'
						) }{ ' ' }
						{ sprintf(
							/* translators: %s: file size, e.g. "64 MB" */
							__(
								'Maximum file size: %s.',
								'clouds-and-spaceships'
							),
							window.clouanspTransfer.maxUploadSize
						) }
					</p>
					<FormFileUpload
						accept=".zip,application/zip"
						onChange={ ( event ) => {
							const file = event.currentTarget.files?.[ 0 ];
							event.currentTarget.value = '';
							if ( file ) {
								upload( file );
							}
						} }
						render={ ( { openFileDialog } ) => (
							<Button
								variant="secondary"
								onClick={ openFileDialog }
								disabled={ busy }
							>
								{ __(
									'Choose export file…',
									'clouds-and-spaceships'
								) }
							</Button>
						) }
					/>
					{ busy && <Spinner /> }
				</>
			) }

			{ analysis && (
				<Review
					analysis={ analysis }
					choices={ choices }
					onChoose={ ( id, choice ) =>
						setChoices( ( prev ) => ( {
							...prev,
							[ id ]: choice,
						} ) )
					}
					busy={ busy }
					onRun={ run }
					onCancel={ cancel }
				/>
			) }
		</div>
	);
}

function Review( {
	analysis,
	choices,
	onChoose,
	busy,
	onRun,
	onCancel,
}: {
	analysis: ImportAnalysis;
	choices: Record< number, Choice >;
	onChoose: ( id: number, choice: Choice ) => void;
	busy: boolean;
	onRun: () => void;
	onCancel: () => void;
} ) {
	const creates = analysis.items.filter(
		( item ) => item.action === 'create'
	);
	const updates = analysis.items.filter(
		( item ) => item.action === 'update'
	);
	const exportedAt = analysis.manifest.exportedAt
		? new Date( analysis.manifest.exportedAt ).toLocaleString()
		: '';

	return (
		<>
			<p className="clouansp-transfer__muted">
				{ sprintf(
					/* translators: 1: site URL, 2: date, 3: plugin version */
					__(
						'Exported from %1$s on %2$s with version %3$s.',
						'clouds-and-spaceships'
					),
					analysis.manifest.sourceUrl,
					exportedAt,
					analysis.manifest.pluginVersion
				) }
			</p>

			{ analysis.warnings.map( ( warning ) => (
				<Notice
					key={ warning }
					status="warning"
					isDismissible={ false }
				>
					{ warning }
				</Notice>
			) ) }

			<ItemList
				title={ sprintf(
					/* translators: %d: number of items */
					_n(
						'%d item will be added',
						'%d items will be added',
						creates.length,
						'clouds-and-spaceships'
					),
					creates.length
				) }
				items={ creates }
			/>
			<ItemList
				title={ sprintf(
					/* translators: %d: number of items */
					_n(
						'%d item already exists and will be overwritten',
						'%d items already exist and will be overwritten',
						updates.length,
						'clouds-and-spaceships'
					),
					updates.length
				) }
				items={ updates }
			/>
			{ updates.length > 0 && (
				<Notice status="info" isDismissible={ false }>
					{ __(
						'Overwritten items take the exported version: changes made to them on this site since will be lost.',
						'clouds-and-spaceships'
					) }
				</Notice>
			) }

			<p>
				{ sprintf(
					/* translators: 1: new images, 2: reused images */
					__(
						'Images: %1$d new, %2$d already on this site.',
						'clouds-and-spaceships'
					),
					analysis.media.import,
					analysis.media.reuse
				) }
				{ analysis.media.missing > 0 &&
					' ' +
						sprintf(
							/* translators: %d: number of images */
							_n(
								'%d image is not in the file and will be left out.',
								'%d images are not in the file and will be left out.',
								analysis.media.missing,
								'clouds-and-spaceships'
							),
							analysis.media.missing
						) }
			</p>

			{ analysis.references.length > 0 && (
				<>
					<h3>
						{ __(
							'Linked content not in this file',
							'clouds-and-spaceships'
						) }
					</h3>
					<p>
						{ __(
							'The imported items link to the content below. Check each match, pick a replacement, or leave the link disconnected; disconnected links can be reconnected later from the list on this page.',
							'clouds-and-spaceships'
						) }
					</p>
					<ul className="clouansp-transfer__refs">
						{ analysis.references.map( ( ref ) => (
							<ReferenceRow
								key={ ref.id }
								reference={ ref }
								choice={
									ref.id in choices
										? choices[ ref.id ]
										: ref.match
								}
								onChoose={ ( choice ) =>
									onChoose( ref.id, choice )
								}
							/>
						) ) }
					</ul>
				</>
			) }

			<div className="clouansp-transfer__actions">
				<Button
					variant="primary"
					onClick={ onRun }
					isBusy={ busy }
					disabled={ busy }
				>
					{ __( 'Import', 'clouds-and-spaceships' ) }
				</Button>
				<Button
					variant="tertiary"
					onClick={ onCancel }
					disabled={ busy }
				>
					{ __( 'Cancel', 'clouds-and-spaceships' ) }
				</Button>
			</div>
		</>
	);
}

function ItemList( {
	title,
	items,
}: {
	title: string;
	items: ImportAnalysis[ 'items' ];
} ) {
	if ( items.length === 0 ) {
		return null;
	}
	return (
		<details className="clouansp-transfer__details">
			<summary>{ title }</summary>
			<ul>
				{ items.map( ( item, index ) => (
					<li key={ index }>
						{ item.type }: { item.title }
					</li>
				) ) }
			</ul>
		</details>
	);
}

function ReferenceRow( {
	reference,
	choice,
	onChoose,
}: {
	reference: ImportReference;
	choice: Choice;
	onChoose: ( choice: Choice ) => void;
} ) {
	const [ picking, setPicking ] = useState( false );

	const name = reference.missing
		? __( 'Deleted content', 'clouds-and-spaceships' )
		: `${ reference.typeLabel }: ${ reference.title }`;

	return (
		<li className={ choice ? '' : 'is-unresolved' }>
			<strong>{ name }</strong>
			<span className="clouansp-transfer__muted">
				{ ' ' }
				{ sprintf(
					/* translators: %s: comma-separated item titles */
					__( '— used by %s', 'clouds-and-spaceships' ),
					reference.neededBy.join( ', ' )
				) }
			</span>
			<div>
				{ choice
					? sprintf(
							/* translators: %s: post title */
							__( 'Connects to: %s', 'clouds-and-spaceships' ),
							choice.title
					  )
					: __(
							'Not found on this site — will be left disconnected.',
							'clouds-and-spaceships'
					  ) }{ ' ' }
				{ ! picking && (
					<Button variant="link" onClick={ () => setPicking( true ) }>
						{ choice
							? __( 'Change', 'clouds-and-spaceships' )
							: __(
									'Choose a replacement',
									'clouds-and-spaceships'
							  ) }
					</Button>
				) }
				{ ! picking && choice && (
					<>
						{ ' · ' }
						<Button
							variant="link"
							onClick={ () => onChoose( null ) }
						>
							{ __(
								'Leave disconnected',
								'clouds-and-spaceships'
							) }
						</Button>
					</>
				) }
			</div>
			{ picking && (
				<PostPicker
					postType={ reference.expects }
					onSelect={ ( post ) => {
						onChoose( post );
						setPicking( false );
					} }
					onCancel={ () => setPicking( false ) }
				/>
			) }
		</li>
	);
}

function ReportNotice( { report }: { report: ImportReport } ) {
	const hasProblems =
		report.failures.length > 0 ||
		report.unresolved > 0 ||
		report.mediaMissing > 0;

	return (
		<Notice
			status={ hasProblems ? 'warning' : 'success' }
			isDismissible={ false }
		>
			<p>
				{ sprintf(
					/* translators: 1: created items, 2: updated items, 3: imported images */
					__(
						'Import finished: %1$d added, %2$d updated, %3$d new images.',
						'clouds-and-spaceships'
					),
					report.created,
					report.updated,
					report.mediaImported
				) }
			</p>
			{ report.unresolved > 0 && (
				<p>
					{ sprintf(
						/* translators: %d: number of links */
						_n(
							'%d link was left disconnected. It is listed under Unresolved links below.',
							'%d links were left disconnected. They are listed under Unresolved links below.',
							report.unresolved,
							'clouds-and-spaceships'
						),
						report.unresolved
					) }
				</p>
			) }
			{ report.mediaMissing > 0 && (
				<p>
					{ sprintf(
						/* translators: %d: number of images */
						_n(
							'%d image could not be imported and was left out.',
							'%d images could not be imported and were left out.',
							report.mediaMissing,
							'clouds-and-spaceships'
						),
						report.mediaMissing
					) }
				</p>
			) }
			{ report.failures.length > 0 && (
				<ul className="clouansp-transfer__deps">
					{ report.failures.map( ( failure, index ) => (
						<li key={ index }>
							<strong>{ failure.title }</strong>:{ ' ' }
							{ failure.message }
						</li>
					) ) }
				</ul>
			) }
		</Notice>
	);
}
