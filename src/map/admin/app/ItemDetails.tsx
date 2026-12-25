import { Button } from '@wordpress/components';
import { useDispatch } from '@wordpress/data';
import { useEffect, useRef, useState } from '@wordpress/element';
import { __, isRTL } from '@wordpress/i18n';
import { arrowLeft, arrowRight, close, copy, trash } from '@wordpress/icons';
import { store as noticesStore } from '@wordpress/notices';
import type { ReactNode, RefObject } from 'react';
import {
	isFocusLost,
	itemHeadingProps,
} from '../../../shared/admin/canvasKeys';
import type { SaveTracker } from '../../../shared/admin/saves';
import { pick, type ItemKind } from './itemKinds';
import type { Item, ItemList } from './useItems';

/** Lets the editor look after unsaved input before the form goes away. */
export interface OpenItem {
	title: string;
	isDirty: () => boolean;
	/** Whether it worked. */
	save: () => Promise< boolean >;
	discard: () => void;
}

interface Props< T extends Item, F > {
	kind: ItemKind< T, F >;
	list: ItemList< T >;
	item: T;
	saves: SaveTracker;
	/** Stores the form and gives the row as the server has it. */
	request: ( id: number, payload: object ) => Promise< T >;
	/** Filled while the form is open. */
	openItem: RefObject< OpenItem | null >;
	onDirtyChange: ( isDirty: boolean ) => void;
	onClose: () => void;
	onDelete: () => void;
	/** Regions have none. */
	onDuplicate?: () => void;
	/** The fields. */
	children: ( form: F, onChange: ( form: F ) => void ) => ReactNode;
}

const same = ( a: unknown, b: unknown ) =>
	JSON.stringify( a ) === JSON.stringify( b );

/**
 * The form of the open object, area, label or region, in place of the list.
 * Every input shows on the canvas at once and is stored with "Save"; until
 * then the form counts as unsaved. Mount it with the item's ID as the key.
 *
 * @param {Object}   props
 * @param {Object}   props.kind
 * @param {Object}   props.list
 * @param {Object}   props.item
 * @param {Object}   props.saves
 * @param {Function} props.request
 * @param {Object}   props.openItem
 * @param {Function} props.onDirtyChange
 * @param {Function} props.onClose
 * @param {Function} props.onDelete
 * @param {Function} props.onDuplicate
 * @param {Function} props.children
 */
export default function ItemDetails< T extends Item, F extends object >( {
	kind,
	list,
	item,
	saves,
	request,
	openItem,
	onDirtyChange,
	onClose,
	onDelete,
	onDuplicate,
	children,
}: Props< T, F > ) {
	const [ input, setInput ] = useState< F >( () => kind.toForm( item ) );
	const [ isSaving, setIsSaving ] = useState( false );
	const heading = useRef< HTMLHeadingElement >( null );
	const { createSuccessNotice, createErrorNotice } =
		useDispatch( noticesStore );

	const { id } = item;
	const key = `${ kind.route }-${ id }-form`;

	// Moves on the canvas change the row, not the input. Reading those values
	// from the row keeps a save from sending the old position back.
	const form = { ...input, ...pick( item, kind.live ) } as F;
	const latest = useRef( { input, form, item } );
	latest.current = { input, form, item };

	const copyOfRow = list.stored( id );
	const isDirty =
		! copyOfRow ||
		! same(
			kind.toPayload( form, item ),
			kind.toPayload( kind.toForm( copyOfRow ), copyOfRow )
		);

	useEffect( () => {
		onDirtyChange( isDirty );
		return () => onDirtyChange( false );
	}, [ isDirty ] );

	// The button that opened the item was in the list, which is gone now.
	useEffect( () => {
		if ( isFocusLost() ) {
			heading.current?.focus( { preventScroll: true } );
		}
	}, [] );

	function change( next: F ) {
		setInput( next );
		list.preview( id, kind.toPreview( next, copyOfRow ) );
	}

	async function store(): Promise< T > {
		const sent = latest.current;
		const row = await request( id, kind.toPayload( sent.form, sent.item ) );
		const now = latest.current;
		const live = pick( now.item, kind.live );
		const saved = list.stored( id );
		list.store( id, row );
		// What the user did while the request ran stays. Moves have their own
		// save; input is unsaved again.
		if ( ! same( live, pick( sent.item, kind.live ) ) ) {
			const isMove = saved && same( live, pick( saved, kind.live ) );
			list[ isMove ? 'commit' : 'preview' ](
				row.id,
				live as Partial< T >
			);
		}
		if ( same( now.input, sent.input ) ) {
			setInput( {
				...kind.toForm( row ),
				...pick( now.input, kind.displayOnly ),
			} );
		} else {
			list.preview( row.id, kind.toPreview( now.form, row ) );
		}
		return row;
	}

	async function save(): Promise< boolean > {
		const problem = kind.problem?.(
			latest.current.form,
			list.items.filter( ( other ) => other.id !== id )
		);
		if ( problem ) {
			createErrorNotice( problem, { type: 'snackbar' } );
			return false;
		}
		setIsSaving( true );
		const row = await saves.run( store, {
			error: kind.text.saveFailed,
			key,
			lane: `${ kind.route }-${ id }`,
		} );
		setIsSaving( false );
		if ( row ) {
			createSuccessNotice( __( 'Saved.', 'clouds-and-spaceships' ), {
				type: 'snackbar',
			} );
		}
		return !! row;
	}

	useEffect( () => {
		openItem.current = {
			title: kind.title( item ),
			isDirty: () => isDirty,
			save,
			discard() {
				saves.forget( key );
				list.restore( id );
				if ( copyOfRow ) {
					setInput( kind.toForm( copyOfRow ) );
				}
			},
		};
	} );
	useEffect(
		() => () => {
			openItem.current = null;
		},
		[]
	);

	return (
		<section
			className="clouansp-panel"
			aria-label={ kind.text.kind }
			id="clouansp-item-details"
		>
			<div className="clouansp-panel__header">
				<Button
					size="compact"
					icon={ isRTL() ? arrowRight : arrowLeft }
					label={ __( 'Back to the list', 'clouds-and-spaceships' ) }
					onClick={ onClose }
				/>
				<h2
					ref={ heading }
					className="clouansp-panel__title"
					tabIndex={ -1 }
					{ ...itemHeadingProps }
				>
					<span className="clouansp-panel__kind">
						{ kind.text.kind }
					</span>
					{ kind.title( item ) }
				</h2>
				{ onDuplicate && (
					<Button
						size="compact"
						icon={ copy }
						label={ __( 'Duplicate', 'clouds-and-spaceships' ) }
						onClick={ onDuplicate }
					/>
				) }
				<Button
					size="compact"
					icon={ close }
					label={ __( 'Close', 'clouds-and-spaceships' ) }
					onClick={ onClose }
				/>
			</div>

			<div className="clouansp-panel__body">
				{ children( form, change ) }
			</div>

			<div className="clouansp-panel__footer">
				<Button
					size="compact"
					icon={ trash }
					isDestructive
					label={ __( 'Delete', 'clouds-and-spaceships' ) }
					onClick={ onDelete }
				/>
				{ isDirty && (
					<span className="clouansp-panel__state">
						{ __( 'Unsaved', 'clouds-and-spaceships' ) }
					</span>
				) }
				<Button
					className="clouansp-panel__save"
					variant="primary"
					size="compact"
					isBusy={ isSaving }
					disabled={ isSaving }
					onClick={ save }
				>
					{ kind.text.save }
				</Button>
			</div>
		</section>
	);
}
