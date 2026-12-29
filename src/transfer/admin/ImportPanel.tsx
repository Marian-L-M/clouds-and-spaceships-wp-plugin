import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	DropZone,
	FormFileUpload,
	Icon,
	Notice,
	Spinner,
} from '@wordpress/components';
import { useState } from '@wordpress/element';
import type { ReactElement } from 'react';
import { __, _n, sprintf } from '@wordpress/i18n';
import { caution, check, image, plus, update, upload } from '@wordpress/icons';
import Callout from '../../shared/admin/Callout';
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

	const uploadFile = ( file: File ) => {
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
		<div className="clouansp-transfer-import">
			{ error && (
				<Notice status="error" onRemove={ () => setError( '' ) }>
					{ error }
				</Notice>
			) }

			{ report && <ReportNotice report={ report } /> }

			{ ! analysis && (
				<div className="clouansp-settings-card">
					<h2>
						{ __(
							'Import an export file',
							'clouds-and-spaceships'
						) }
					</h2>
					<p className="description">
						{ __(
							'Existing content is updated in place, everything else is added. You review all changes before anything is written.',
							'clouds-and-spaceships'
						) }
					</p>
					<div className="clouansp-transfer-drop">
						{ busy ? (
							<Spinner />
						) : (
							<Icon icon={ upload } size={ 32 } />
						) }
						<strong>
							{ __(
								'Drop a CNS export (.zip) here',
								'clouds-and-spaceships'
							) }
						</strong>
						<span>
							{ sprintf(
								/* translators: %s: file size, e.g. "64 MB" */
								__(
									'Maximum file size: %s.',
									'clouds-and-spaceships'
								),
								window.clouanspTransfer.maxUploadSize
							) }
						</span>
						<FormFileUpload
							accept=".zip,application/zip"
							onChange={ ( event ) => {
								const file = event.currentTarget.files?.[ 0 ];
								event.currentTarget.value = '';
								if ( file ) {
									uploadFile( file );
								}
							} }
							render={ ( { openFileDialog } ) => (
								<Button
									__next40pxDefaultSize
									variant="secondary"
									onClick={ openFileDialog }
									disabled={ busy }
								>
									{ __(
										'Choose file',
										'clouds-and-spaceships'
									) }
								</Button>
							) }
						/>
						{ ! busy && (
							<DropZone
								onFilesDrop={ ( files ) =>
									files[ 0 ] && uploadFile( files[ 0 ] )
								}
							/>
						) }
					</div>
				</div>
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
			<div className="clouansp-settings-card">
				<h2>{ __( 'Review import', 'clouds-and-spaceships' ) }</h2>
				<p className="description">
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

				<ul className="clouansp-stats">
					<Stat
						icon={ plus }
						tone="green"
						value={ creates.length }
						label={ __( 'will be added', 'clouds-and-spaceships' ) }
					/>
					<Stat
						icon={ update }
						tone="orange"
						value={ updates.length }
						label={ __(
							'will be overwritten',
							'clouds-and-spaceships'
						) }
					/>
					<Stat
						icon={ image }
						tone="blue"
						value={ analysis.media.import }
						label={ _n(
							'new image',
							'new images',
							analysis.media.import,
							'clouds-and-spaceships'
						) }
					/>
				</ul>

				{ updates.length > 0 && (
					<Callout tone="warning">
						{ __(
							'Overwritten items take the exported version. Changes made to them on this site since then will be lost.',
							'clouds-and-spaceships'
						) }
					</Callout>
				) }
				{ analysis.warnings.map( ( warning ) => (
					<Callout key={ warning } tone="warning">
						{ warning }
					</Callout>
				) ) }
				{ analysis.media.missing > 0 && (
					<Callout tone="warning">
						{ sprintf(
							/* translators: %d: number of images */
							_n(
								'%d image is not in the file and will be left out.',
								'%d images are not in the file and will be left out.',
								analysis.media.missing,
								'clouds-and-spaceships'
							),
							analysis.media.missing
						) }
					</Callout>
				) }
				{ analysis.media.reuse > 0 && (
					<p>
						{ sprintf(
							/* translators: %d: number of images */
							_n(
								'%d image is already on this site and will be reused.',
								'%d images are already on this site and will be reused.',
								analysis.media.reuse,
								'clouds-and-spaceships'
							),
							analysis.media.reuse
						) }
					</p>
				) }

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
			</div>

			{ analysis.references.length > 0 && (
				<div className="clouansp-settings-card">
					<h2>
						{ __(
							'Linked content not in this file',
							'clouds-and-spaceships'
						) }
					</h2>
					<p className="description">
						{ __(
							'Check each match, pick a replacement, or leave the link disconnected and fix it later under Unresolved links.',
							'clouds-and-spaceships'
						) }
					</p>
					<ul className="clouansp-transfer-refs">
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
				</div>
			) }

			<div className="clouansp-transfer-import__actions">
				<Button
					__next40pxDefaultSize
					variant="tertiary"
					onClick={ onCancel }
					disabled={ busy }
				>
					{ __( 'Cancel', 'clouds-and-spaceships' ) }
				</Button>
				<Button
					__next40pxDefaultSize
					variant="primary"
					icon={ upload }
					onClick={ onRun }
					isBusy={ busy }
					disabled={ busy }
				>
					{ sprintf(
						/* translators: %d: number of items */
						_n(
							'Import %d item',
							'Import %d items',
							analysis.items.length,
							'clouds-and-spaceships'
						),
						analysis.items.length
					) }
				</Button>
			</div>
		</>
	);
}

function Stat( {
	icon,
	tone,
	value,
	label,
}: {
	icon: ReactElement;
	tone: 'green' | 'orange' | 'blue';
	value: number;
	label: string;
} ) {
	return (
		<li className="clouansp-stat">
			<span
				className={ `clouansp-stat__icon clouansp-stat__icon--${ tone }` }
			>
				<Icon icon={ icon } />
			</span>
			<span className="clouansp-stat__text">
				<span className="clouansp-stat__value">{ value }</span>
				<span className="clouansp-stat__label">{ label }</span>
			</span>
		</li>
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
		<details className="clouansp-transfer-details">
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
		<li className="clouansp-transfer-ref">
			<div className="clouansp-transfer-ref__text">
				<strong>{ name }</strong>
				<span>
					{ sprintf(
						/* translators: %s: comma-separated item titles */
						__( 'Used by %s', 'clouds-and-spaceships' ),
						reference.neededBy.join( ', ' )
					) }
				</span>
			</div>
			{ picking ? (
				<PostPicker
					postType={ reference.expects }
					onSelect={ ( post ) => {
						onChoose( post );
						setPicking( false );
					} }
					onCancel={ () => setPicking( false ) }
				/>
			) : (
				<div className="clouansp-transfer-ref__actions">
					<span
						className={ `clouansp-transfer-ref__state ${
							choice ? 'is-connected' : 'is-unresolved'
						}` }
					>
						<Icon icon={ choice ? check : caution } size={ 20 } />
						{ choice
							? sprintf(
									/* translators: %s: post title */
									__(
										'Connects to %s',
										'clouds-and-spaceships'
									),
									choice.title
							  )
							: __(
									'Not found, stays disconnected',
									'clouds-and-spaceships'
							  ) }
					</span>
					<Button
						variant="secondary"
						size="compact"
						onClick={ () => setPicking( true ) }
					>
						{ choice
							? __( 'Change', 'clouds-and-spaceships' )
							: __(
									'Choose replacement',
									'clouds-and-spaceships'
							  ) }
					</Button>
					{ choice && (
						<Button
							variant="tertiary"
							size="compact"
							onClick={ () => onChoose( null ) }
						>
							{ __(
								'Leave disconnected',
								'clouds-and-spaceships'
							) }
						</Button>
					) }
				</div>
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
							'%d link was left disconnected. It is listed under Unresolved links.',
							'%d links were left disconnected. They are listed under Unresolved links.',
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
				<ul className="clouansp-transfer-failures">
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
