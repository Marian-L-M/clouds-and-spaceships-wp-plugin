import apiFetch from '@wordpress/api-fetch';
import { Button, ExternalLink, Notice, Spinner } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import PostPicker from './PostPicker';
import type { UnresolvedEntry } from './types';

/**
 * Links earlier imports left disconnected, with a way to reconnect or
 * dismiss each.
 *
 * @param {Object} props
 * @param {number} props.refreshKey Changes whenever the list should reload (after an import).
 */
export default function UnresolvedPanel( {
	refreshKey,
}: {
	refreshKey: number;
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

	const remove = ( id: string ) =>
		setEntries(
			( prev ) => prev?.filter( ( entry ) => entry.id !== id ) ?? null
		);

	if ( entries === null && ! error ) {
		return <Spinner />;
	}
	if ( ! entries?.length && ! error ) {
		return null;
	}

	return (
		<div className="clouansp-transfer">
			<h2>{ __( 'Unresolved links', 'clouds-and-spaceships' ) }</h2>
			<p>
				{ __(
					'These links pointed at content that was not found when it was imported. Reconnect each one, or dismiss it to keep it disconnected.',
					'clouds-and-spaceships'
				) }
			</p>
			{ error && (
				<Notice status="error" onRemove={ () => setError( '' ) }>
					{ error }
				</Notice>
			) }
			<ul className="clouansp-transfer__refs">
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
		<li className="is-unresolved">
			<strong>
				{ entry.postTypeLabel }: { entry.postTitle }
			</strong>{ ' ' }
			<span className="clouansp-transfer__muted">— { entry.field }</span>
			<div>
				{ sprintf(
					/* translators: %s: missing content */
					__( 'Was linked to %s', 'clouds-and-spaceships' ),
					missing
				) }
			</div>
			{ ! picking && (
				<div className="clouansp-transfer__actions">
					{ entry.reconnectable ? (
						<Button
							variant="secondary"
							size="compact"
							onClick={ () => setPicking( true ) }
							disabled={ busy }
						>
							{ __( 'Reconnect', 'clouds-and-spaceships' ) }
						</Button>
					) : (
						<ExternalLink href={ entry.editUrl }>
							{ __( 'Edit to relink', 'clouds-and-spaceships' ) }
						</ExternalLink>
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
			{ picking && (
				<PostPicker
					postType={ entry.expects }
					onSelect={ ( post ) => {
						setPicking( false );
						request( 'POST', { target: post.id } );
					} }
					onCancel={ () => setPicking( false ) }
				/>
			) }
		</li>
	);
}
