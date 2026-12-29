import { useEffect, useRef } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { copy, pencil, trash } from '@wordpress/icons';
import type { ReactNode } from 'react';
import ActionMenu from '../../../../shared/admin/ActionMenu';
import { isFocusLost } from '../../../../shared/admin/canvasKeys';

export interface EntityRow {
	id: number;
	title: string;
	/** Small picture of the item: its icon, or a dot in its color. */
	swatch: ReactNode;
	/** One short fact, such as the type or the number of nodes. */
	meta: string;
}

interface Props {
	rows: EntityRow[];
	/** Shows only rows with this text in the title. */
	search?: string;
	emptyText: string;
	onSelect: ( id: number ) => void;
	/** Hierarchy regions cannot be duplicated. */
	onDuplicate?: ( id: number ) => void;
	onDelete: ( id: number ) => void;
	/** For items with a card on the canvas: a row that is pointed at shows it. */
	peek?: {
		id: number | null;
		set: ( id: number | null ) => void;
		/** ID of the card's element. */
		describedBy: string;
	};
}

// The item opened last, so the focus can return to its row.
let lastOpened: number | null = null;

/**
 * The list of a mode's items (objects, areas, labels, regions). The row itself
 * opens the item; the per-entity lists only say what a row shows.
 *
 * @param {Object}   props
 * @param {Array}    props.rows
 * @param {string}   props.search
 * @param {string}   props.emptyText
 * @param {Function} props.onSelect
 * @param {Function} props.onDuplicate
 * @param {Function} props.onDelete
 * @param {Object}   props.peek
 */
export default function EntityList( {
	rows,
	search = '',
	emptyText,
	onSelect,
	onDuplicate,
	onDelete,
	peek,
}: Props ) {
	const list = useRef< HTMLUListElement >( null );

	// Back from the details: their button is gone, and the focus with it.
	useEffect( () => {
		if ( isFocusLost() && lastOpened !== null ) {
			list.current
				?.querySelector< HTMLElement >( `[data-row="${ lastOpened }"]` )
				?.focus();
		}
	}, [] );

	// Opening a row removes the list before the mouse can leave it.
	useEffect( () => () => peek?.set( null ), [] );

	function open( id: number ) {
		lastOpened = id;
		onSelect( id );
	}

	const needle = search.trim().toLocaleLowerCase();
	const shown = rows.filter( ( row ) =>
		row.title.toLocaleLowerCase().includes( needle )
	);

	if ( ! shown.length ) {
		return (
			<p className="clouansp-list-empty">
				{ rows.length
					? __( 'Nothing found.', 'clouds-and-spaceships' )
					: emptyText }
			</p>
		);
	}

	return (
		<ul className="clouansp-list" ref={ list }>
			{ shown.map( ( row ) => (
				<li
					key={ row.id }
					className="clouansp-list__row"
					onMouseEnter={ () => peek?.set( row.id ) }
					onMouseLeave={ () => peek?.set( null ) }
				>
					<button
						type="button"
						className="clouansp-list__main"
						data-row={ row.id }
						aria-describedby={
							peek?.id === row.id ? peek.describedBy : undefined
						}
						onClick={ () => open( row.id ) }
						onFocus={ ( e ) => {
							// With the mouse, pointing at it is enough.
							if ( e.currentTarget.matches( ':focus-visible' ) ) {
								peek?.set( row.id );
							}
						} }
						onBlur={ () => peek?.set( null ) }
					>
						{ row.swatch }
						<span className="clouansp-list__title">
							{ row.title }
						</span>
						<span className="clouansp-list__meta">
							{ row.meta }
						</span>
					</button>
					<ActionMenu
						label={ sprintf(
							/* translators: %s: name of a map item. */
							__( 'Actions for “%s”', 'clouds-and-spaceships' ),
							row.title
						) }
						groups={ [
							[
								{
									label: __(
										'Edit',
										'clouds-and-spaceships'
									),
									icon: pencil,
									onClick: () => open( row.id ),
								},
								...( onDuplicate
									? [
											{
												label: __(
													'Duplicate',
													'clouds-and-spaceships'
												),
												icon: copy,
												onClick: () =>
													onDuplicate( row.id ),
											},
									  ]
									: [] ),
							],
							[
								{
									label: __(
										'Delete',
										'clouds-and-spaceships'
									),
									icon: trash,
									isDestructive: true,
									onClick: () => onDelete( row.id ),
								},
							],
						] }
					/>
				</li>
			) ) }
		</ul>
	);
}

/**
 * A dot in the item's own color.
 *
 * @param {Object}  props
 * @param {string}  props.color
 * @param {string}  props.border Color of the outline, if the item has one.
 * @param {boolean} props.square For items that are boxes, such as labels.
 */
export function ColorDot( {
	color,
	border,
	square = false,
}: {
	color: string;
	border?: string;
	square?: boolean;
} ) {
	return (
		<span
			className={ `clouansp-dot${
				square ? ' clouansp-dot--square' : ''
			}` }
			style={ { background: color, borderColor: border } }
		/>
	);
}
