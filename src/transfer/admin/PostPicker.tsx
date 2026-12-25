import apiFetch from '@wordpress/api-fetch';
import { Button, SearchControl, Spinner } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { TargetPost } from './types';

/**
 * Searches this site for a post to reconnect a reference to.
 *
 * @param {Object}      props
 * @param {string|null} props.postType Post type the result must have, or null for any.
 * @param {Function}    props.onSelect Called with the chosen post.
 * @param {Function}    props.onCancel Called when the search is closed.
 */
export default function PostPicker( {
	postType,
	onSelect,
	onCancel,
}: {
	postType: string | null;
	onSelect: ( post: TargetPost ) => void;
	onCancel: () => void;
} ) {
	const [ search, setSearch ] = useState( '' );
	const [ results, setResults ] = useState< TargetPost[] | null >( null );

	useEffect( () => {
		setResults( null );
		const timer = setTimeout( () => {
			apiFetch< TargetPost[] >( {
				path:
					'/clouansp-transfer/v1/import/search?' +
					new URLSearchParams( {
						post_type: postType ?? '',
						search,
					} ),
			} )
				.then( setResults )
				.catch( () => setResults( [] ) );
		}, 300 );
		return () => clearTimeout( timer );
	}, [ postType, search ] );

	return (
		<div className="clouansp-transfer-picker">
			<SearchControl
				__nextHasNoMarginBottom
				value={ search }
				onChange={ setSearch }
				placeholder={ __(
					'Search this site…',
					'clouds-and-spaceships'
				) }
			/>
			{ results === null && <Spinner /> }
			{ results?.length === 0 && (
				<p>
					{ __(
						'No matching content found.',
						'clouds-and-spaceships'
					) }
				</p>
			) }
			{ results && results.length > 0 && (
				<ul>
					{ results.map( ( post ) => (
						<li key={ post.id }>
							<Button
								variant="link"
								onClick={ () => onSelect( post ) }
							>
								{ post.title }
							</Button>{ ' ' }
							<span className="clouansp-transfer-picker__type">
								{ post.typeLabel }
								{ post.status && post.status !== 'publish'
									? ` · ${ post.status }`
									: '' }
							</span>
						</li>
					) ) }
				</ul>
			) }
			<Button variant="tertiary" onClick={ onCancel }>
				{ __( 'Cancel', 'clouds-and-spaceships' ) }
			</Button>
		</div>
	);
}
