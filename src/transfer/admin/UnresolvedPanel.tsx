import apiFetch from '@wordpress/api-fetch';
import { Button, Notice, Spinner } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { external, link } from '@wordpress/icons';
import PostPicker from './PostPicker';
import type { UnresolvedEntry } from './types';

/**
 * Links earlier imports left disconnected, with a way to reconnect or
 * dismiss each.
 *
 * @param {Object}   props
 * @param {number}   props.refreshKey Changes whenever the list should reload (after an import).
 * @param {Function} props.onCount    Receives the number of open links.
 */
export default function UnresolvedPanel( {
	refreshKey,
	onCount,
}: {
	refreshKey: number;
	onCount: ( count: number ) => void;
} ) {
	const [ entries, setEntries ] = useState< UnresolvedEntry[] | null >(
		null
	);
	const [ error, setError ] = useState( '' );

	useEffect( () => {
		apiFetch< UnresolvedEntry[] >( {
			path: '/clouansp-transfer/v1/unresolved',
		} )
			.then( setEntries )
			.catch( ( e: { message?: string } ) =>
				setError( e.message ?? '' )
			);
	}, [ refreshKey ] );

	useEffect( () => {
		if ( entries ) {
			onCount( entries.length );
		}
	}, [ entries, onCount ] );

	const remove = ( id: string ) =>
		setEntries(
			( prev ) => prev?.filter( ( entry ) => entry.id !== id ) ?? null
		);

	if ( entries === null && ! error ) {
		return <Spinner />;
	}
	if ( ! entries?.length && ! error ) {
		return (
			<div className="clouansp-empty-state">
				<span
					className="clouansp-empty-state__icon dashicons dashicons-yes-alt"
					aria-hidden="true"
				/>
				<h2>
					{ __( 'No unresolved links', 'clouds-and-spaceships' ) }
				</h2>
				<p>
					{ __(
						'Links an import could not reconnect are listed here.',
						'clouds-and-spaceships'
					) }
				</p>
			</div>
		);
	}

	return (
		<div className="clouansp-settings-card">
			<h2>{ __( 'Unresolved links', 'clouds-and-spaceships' ) }</h2>
			<p className="description">
				{ __(
					'These links pointed at content that was not found during an import. Reconnect them, or dismiss them to keep them disconnected.',
					'clouds-and-spaceships'
				) }
			</p>
			{ error && (
				<Notice status="error" onRemove={ () => setError( '' ) }>
					{ error }
				</Notice>
			) }
			<ul className="clouansp-transfer-refs">
				{ entries?.map( ( entry ) => (
					<UnresolvedRow
						key={ entry.id }
						entry={ entry }
						onDone={ () => remove( entry.id ) }
						onError={ setError }
					/>
				) ) }
			</ul>
		</div>
	);
}

function UnresolvedRow( {
	entry,
	onDone,
	onError,
}: {
	entry: UnresolvedEntry;
	onDone: () => void;
	onError: ( message: string ) => void;
} ) {
	const [ picking, setPicking ] = useState( false );
	const [ busy, setBusy ] = useState( false );

	const request = ( method: 'POST' | 'DELETE', data?: object ) => {
		setBusy( true );
		apiFetch( {
			path: `/clouansp-transfer/v1/unresolved/${ entry.id }`,
			method,
			data,
		} )
			.then( onDone )
			.catch( ( e: { message?: string } ) => {
				onError( e.message ?? '' );
				setBusy( false );
			} );
	};

	const missing = entry.source.missing
		? __( 'content that had been deleted', 'clouds-and-spaceships' )
		: `${ entry.source.typeLabel }: ${ entry.source.title }`;

	return (
		<li className="clouansp-transfer-ref">
			<div className="clouansp-transfer-ref__text">
				<strong>
					{ entry.postTypeLabel }: { entry.postTitle }
				</strong>
				<span>
					{ sprintf(
						/* translators: 1: where the link sits, for example "Area infobox", 2: missing content */
						__(
							'%1$s, was linked to %2$s',
							'clouds-and-spaceships'
						),
						entry.field,
						missing
					) }
				</span>
			</div>
			{ picking ? (
				<PostPicker
					postType={ entry.expects }
					onSelect={ ( post ) => {
						setPicking( false );
						request( 'POST', { target: post.id } );
					} }
					onCancel={ () => setPicking( false ) }
				/>
			) : (
				<div className="clouansp-transfer-ref__actions">
					{ entry.reconnectable ? (
						<Button
							variant="secondary"
							size="compact"
							icon={ link }
							onClick={ () => setPicking( true ) }
							disabled={ busy }
						>
							{ __( 'Reconnect', 'clouds-and-spaceships' ) }
						</Button>
					) : (
						<Button
							variant="secondary"
							size="compact"
							icon={ external }
							href={ entry.editUrl }
							target="_blank"
							rel="noopener"
						>
							{ __( 'Edit to relink', 'clouds-and-spaceships' ) }
							<span className="screen-reader-text">
								{ __(
									'(opens in a new tab)',
									'clouds-and-spaceships'
								) }
							</span>
						</Button>
					) }
					<Button
						variant="tertiary"
						size="compact"
						onClick={ () => request( 'DELETE' ) }
						disabled={ busy }
					>
						{ __( 'Dismiss', 'clouds-and-spaceships' ) }
					</Button>
				</div>
			) }
		</li>
	);
}
