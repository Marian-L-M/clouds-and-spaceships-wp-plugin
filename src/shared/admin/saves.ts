import { dispatch } from '@wordpress/data';
import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';

type Task< T > = () => Promise< T >;

interface SaveOptions {
	/** What went wrong, as a sentence: "The area could not be moved." */
	error: string;
	/**
	 * Names a change that is already on screen, such as a moved node. If its
	 * save fails, the editor counts as not saved until one with the same key
	 * works. Leave it out for actions that only show once they worked.
	 */
	key?: string;
	/** Saves in the same lane run one after the other. Default: the key. */
	lane?: string;
}

export type SaveState = 'saved' | 'saving' | 'failed';

/**
 * The reason a request was rejected, in words.
 *
 * @param {unknown} err
 */
export function errorReason( err: unknown ): string {
	return (
		( err as { message?: string } | null )?.message ||
		__( 'The server did not answer.', 'clouds-and-spaceships' )
	);
}

/**
 * Runs the editor's requests and knows whether everything is stored. Each
 * task has to do all of its work, including the update of the lists, because
 * "Try again" runs it once more.
 */
export class SaveTracker {
	private running = 0;
	private count = 0;
	private waiting = new Map<
		string,
		{ timer: number; send: () => Promise< unknown > }
	>();
	private failed = new Map< string, () => Promise< unknown > >();
	private lanes = new Map< string, Promise< unknown > >();

	constructor( private readonly onChange: () => void ) {}

	get state(): SaveState {
		if ( this.running || this.waiting.size ) {
			return 'saving';
		}
		return this.failed.size ? 'failed' : 'saved';
	}

	/**
	 * Counts a save as running and passes its result or error on. For dialogs,
	 * which show the error themselves.
	 *
	 * @param {Function} task
	 */
	async track< T >( task: Task< T > ): Promise< T > {
		this.running++;
		this.onChange();
		try {
			return await task();
		} finally {
			this.running--;
			this.onChange();
		}
	}

	/**
	 * Runs a save. A failure shows a notice with "Try again" and gives
	 * undefined.
	 *
	 * @param {Function} task
	 * @param {Object}   options
	 */
	async run< T >(
		task: Task< T >,
		options: SaveOptions
	): Promise< T | undefined > {
		const { key, lane = key } = options;
		if ( key ) {
			this.stopWaiting( key );
		}
		const before = lane ? this.lanes.get( lane ) : undefined;
		const request = this.track( async () => {
			await before;
			return task();
		} );
		if ( lane ) {
			this.lanes.set(
				lane,
				request.catch( () => undefined )
			);
		}
		return this.settle( request, options, () => this.run( task, options ) );
	}

	/**
	 * Loads something. A failure is reported like that of a save, but nothing
	 * counts as unsaved.
	 *
	 * @param {Function} task
	 * @param {string}   error
	 */
	load< T >( task: Task< T >, error: string ): Promise< T | undefined > {
		return this.settle( task(), { error }, () => this.load( task, error ) );
	}

	/**
	 * Saves once no further call with the same key came in for a while, so
	 * holding an arrow key does not send a request per pixel.
	 *
	 * @param {Function} task
	 * @param {Object}   options
	 * @param {number}   delay
	 */
	later< T >(
		task: Task< T >,
		options: SaveOptions & { key: string },
		delay = 500
	) {
		const { key } = options;
		this.stopWaiting( key );
		this.waiting.set( key, {
			timer: window.setTimeout( () => void this.flush( key ), delay ),
			send: () => this.run( task, options ),
		} );
		this.onChange();
	}

	/**
	 * Sends a waiting save now, and resolves once its lane is idle.
	 *
	 * @param {string} key
	 */
	async flush( key: string ): Promise< void > {
		await this.waiting.get( key )?.send();
		await this.lanes.get( key );
	}

	/**
	 * Drops what is still open for a key: the item is gone, or the user
	 * discarded the change.
	 *
	 * @param {string} key
	 */
	forget( key: string ) {
		this.stopWaiting( key );
		this.failed.delete( key );
		dispatch( noticesStore ).removeNotice( noticeId( key ) );
		this.onChange();
	}

	/** Sends everything again that failed. */
	async retryFailed(): Promise< void > {
		await Promise.all(
			[ ...this.failed.values() ].map( ( retry ) => retry() )
		);
	}

	private stopWaiting( key: string ) {
		window.clearTimeout( this.waiting.get( key )?.timer );
		this.waiting.delete( key );
	}

	private async settle< T >(
		request: Promise< T >,
		{ error, key }: SaveOptions,
		retry: () => Promise< T | undefined >
	): Promise< T | undefined > {
		try {
			const result = await request;
			if ( key && this.failed.has( key ) ) {
				this.forget( key );
			}
			return result;
		} catch ( err ) {
			if ( key ) {
				this.failed.set( key, retry );
				this.onChange();
			}
			dispatch( noticesStore ).createErrorNotice(
				`${ error } ${ errorReason( err ) }`,
				{
					id: noticeId( key ?? String( ++this.count ) ),
					type: 'snackbar',
					explicitDismiss: true,
					actions: [
						{
							label: __( 'Try again', 'clouds-and-spaceships' ),
							onClick: () => void retry(),
						},
					],
				}
			);
			return undefined;
		}
	}
}

function noticeId( key: string ): string {
	return `clouansp-save-${ key }`;
}

/** The editor's save tracker. The component renders again as its state changes. */
export function useSaves(): SaveTracker {
	const [ , update ] = useState( 0 );
	const tracker = useRef< SaveTracker | null >( null );
	if ( ! tracker.current ) {
		tracker.current = new SaveTracker( () => update( ( n ) => n + 1 ) );
	}
	return tracker.current;
}

/**
 * Lets the browser ask before the page is left while something is unsaved.
 *
 * @param {Function} isUnsaved Called when the page is about to go away.
 */
export function useLeaveWarning( isUnsaved: () => boolean ) {
	const check = useRef( isUnsaved );
	check.current = isUnsaved;

	useEffect( () => {
		function onBeforeUnload( e: BeforeUnloadEvent ) {
			if ( check.current() ) {
				e.preventDefault();
				e.returnValue = '';
			}
		}
		window.addEventListener( 'beforeunload', onBeforeUnload );
		return () =>
			window.removeEventListener( 'beforeunload', onBeforeUnload );
	}, [] );
}
