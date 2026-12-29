import { useRef, useState } from '@wordpress/element';

export interface Item {
	id: number;
}

/** A region that is drawn but not stored yet. There is one at most. */
export const DRAFT_ID = -1;

/**
 * The objects, areas, labels or regions of the map: the rows as the editor
 * shows them, a copy of each as it is stored, and which one is open. The two
 * differ while a form holds input that is not saved.
 */
export interface ItemList< T extends Item > {
	items: T[];
	selected: T | null;
	select: ( id: number | null ) => void;
	/** The row as it is right now, also between two renders. */
	find: ( id: number ) => T | undefined;
	/** The row as it is stored; undefined for a draft. */
	stored: ( id: number ) => T | undefined;
	/** Replaces all rows. A draft stays. */
	load: ( rows: T[] ) => void;
	/** Adds a row that is stored, or a draft. */
	add: ( row: T ) => void;
	/** Takes over what the server stored for a row. */
	store: ( id: number, row: T ) => void;
	/** Shows a change that still has to be saved with the form. */
	preview: ( id: number, patch: Partial< T > ) => void;
	/** Shows a change that saves itself, such as a move on the canvas. */
	commit: ( id: number, patch: Partial< T > ) => void;
	/** Goes back to the stored row. A draft goes away. */
	restore: ( id: number ) => void;
	remove: ( id: number ) => void;
}

export function useItems< T extends Item >(): ItemList< T > {
	const [ items, setItems ] = useState< T[] >( [] );
	const [ selectedId, setSelectedId ] = useState< number | null >( null );
	const latest = useRef( items );
	const copies = useRef( new Map< number, T >() );

	function update( rows: T[] ) {
		latest.current = rows;
		setItems( rows );
	}

	function replace( id: number, change: ( row: T ) => T ) {
		update(
			latest.current.map( ( row ) =>
				row.id === id ? change( row ) : row
			)
		);
	}

	function remove( id: number ) {
		copies.current.delete( id );
		update( latest.current.filter( ( row ) => row.id !== id ) );
		setSelectedId( ( current ) => ( current === id ? null : current ) );
	}

	return {
		items,
		selected: items.find( ( row ) => row.id === selectedId ) ?? null,
		select: setSelectedId,
		find: ( id ) => latest.current.find( ( row ) => row.id === id ),
		stored: ( id ) => copies.current.get( id ),
		load( rows ) {
			copies.current = new Map( rows.map( ( row ) => [ row.id, row ] ) );
			update( [
				...rows,
				...latest.current.filter( ( row ) => row.id === DRAFT_ID ),
			] );
		},
		add( row ) {
			if ( row.id !== DRAFT_ID ) {
				copies.current.set( row.id, row );
			}
			update( [ ...latest.current, row ] );
		},
		store( id, row ) {
			copies.current.set( row.id, row );
			replace( id, () => row );
			setSelectedId( ( current ) =>
				current === id ? row.id : current
			);
		},
		preview( id, patch ) {
			replace( id, ( row ) => ( { ...row, ...patch } ) );
		},
		commit( id, patch ) {
			const copy = copies.current.get( id );
			if ( copy ) {
				copies.current.set( id, { ...copy, ...patch } );
			}
			replace( id, ( row ) => ( { ...row, ...patch } ) );
		},
		restore( id ) {
			const copy = copies.current.get( id );
			if ( copy ) {
				replace( id, () => copy );
			} else {
				remove( id );
			}
		},
		remove,
	};
}
