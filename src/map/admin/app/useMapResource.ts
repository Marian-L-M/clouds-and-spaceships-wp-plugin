import { useEffect, useState } from '@wordpress/element';
import { apiFetch } from '../utils';
import type { SaveTracker } from '../../../shared/admin/saves';

export type LoadState = 'loading' | 'ready' | 'failed';

/**
 * Loads one of the map's lists (objects, areas, labels, regions) when the
 * editor opens. A failure is reported with "Try again"; until that works the
 * state says so, because an empty list would look like a map without items.
 *
 * @param {number}   mapId    0 loads nothing.
 * @param {string}   resource Last part of the REST route.
 * @param {string}   error    What to say if it fails.
 * @param {Object}   saves
 * @param {Function} onLoaded Receives the rows.
 */
export function useMapResource< T >(
	mapId: number,
	resource: string,
	error: string,
	saves: SaveTracker,
	onLoaded: ( rows: T[] ) => void
): LoadState {
	const [ state, setState ] = useState< LoadState >(
		mapId ? 'loading' : 'ready'
	);

	useEffect( () => {
		if ( ! mapId ) {
			return;
		}
		saves.load( async () => {
			setState( 'loading' );
			try {
				onLoaded(
					await apiFetch< T[] >(
						'GET',
						`/maps/${ mapId }/${ resource }`
					)
				);
				setState( 'ready' );
			} catch ( err ) {
				setState( 'failed' );
				throw err;
			}
		}, error );
		// Once per map: the lists are the editor's own from then on.
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ mapId ] );

	return state;
}
