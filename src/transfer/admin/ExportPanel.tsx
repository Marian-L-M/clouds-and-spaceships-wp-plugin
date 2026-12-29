import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	CheckboxControl,
	Notice,
	Spinner,
} from '@wordpress/components';
import {
	useEffect,
	useId,
	useMemo,
	useRef,
	useState,
} from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { chevronDown, chevronUp, download, plus } from '@wordpress/icons';
import Callout from '../../shared/admin/Callout';
import type {
	DependencyPost,
	ExportItemsResponse,
	ExportType,
	ItemId,
	Selection,
} from './types';

type NeededDependency = {
	id: ItemId;
	post: DependencyPost;
	neededBy: string[];
};

/**
 * Export screen: every exportable item, all selected by default, with the
 * dependencies the current selection leaves out flagged next to the button.
 */
export default function ExportPanel() {
	const [ data, setData ] = useState< ExportItemsResponse | null >( null );
	const [ error, setError ] = useState( '' );
	const [ selection, setSelection ] = useState< Selection >( {} );
	const formRef = useRef< HTMLFormElement >( null );

	useEffect( () => {
		apiFetch< ExportItemsResponse >( {
			path: '/clouansp-transfer/v1/export/items',
		} )
			.then( ( response ) => {
				setData( response );
				setSelection(
					Object.fromEntries(
						response.types.map( ( type ) => [
							type.key,
							new Set( type.items.map( ( item ) => item.id ) ),
						] )
					)
				);
			} )
			.catch( ( e: { message?: string } ) =>
				setError(
					e.message ??
						__(
							'Could not load the content list.',
							'clouds-and-spaceships'
						)
				)
			);
	}, [] );

	const { needed, unavailable, external } = useMemo(
		() => analyseDependencies( data, selection ),
		[ data, selection ]
	);

	if ( error ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ error }
			</Notice>
		);
	}
	if ( ! data ) {
		return <Spinner />;
	}

	const toggle = ( typeKey: string, ids: ItemId[], checked: boolean ) =>
		setSelection( ( prev ) => {
			const next = new Set( prev[ typeKey ] );
			ids.forEach( ( id ) =>
				checked ? next.add( id ) : next.delete( id )
			);
			return { ...prev, [ typeKey ]: next };
		} );

	const selectNeeded = ( deps: NeededDependency[] ) =>
		setSelection( ( prev ) => {
			const next = { ...prev };
			deps.forEach( ( { id, post } ) => {
				const key = post.typeKey as string;
				next[ key ] = new Set( next[ key ] ).add( id );
			} );
			return next;
		} );

	const total = Object.values( selection ).reduce(
		( sum, ids ) => sum + ids.size,
		0
	);

	const submit = () => {
		const form = formRef.current;
		if ( ! form ) {
			return;
		}
		( form.elements.namedItem( 'selection' ) as HTMLInputElement ).value =
			JSON.stringify(
				Object.fromEntries(
					Object.entries( selection ).map( ( [ key, ids ] ) => [
						key,
						[ ...ids ],
					] )
				)
			);
		form.submit();
	};

	return (
		<div className="clouansp-columns clouansp-columns--narrow-side">
			<div className="clouansp-columns__main">
				<div className="clouansp-settings-card">
					<h2>
						{ __( 'Content to export', 'clouds-and-spaceships' ) }
					</h2>
					<p className="description">
						{ __(
							'Images used by the content are included automatically. Settings are not exported.',
							'clouds-and-spaceships'
						) }
					</p>
					<div className="clouansp-transfer-types">
						{ data.types.map( ( type ) => (
							<TypeSection
								key={ type.key }
								type={ type }
								selected={ selection[ type.key ] ?? new Set() }
								onToggle={ ( ids, checked ) =>
									toggle( type.key, ids, checked )
								}
							/>
						) ) }
					</div>
				</div>
			</div>

			<div className="clouansp-columns__side">
				<div className="clouansp-settings-card clouansp-transfer-summary">
					<h2>{ __( 'Summary', 'clouds-and-spaceships' ) }</h2>
					<p className="clouansp-transfer-summary__total">
						{ sprintf(
							/* translators: %d: number of selected items */
							_n(
								'%d item selected',
								'%d items selected',
								total,
								'clouds-and-spaceships'
							),
							total
						) }
					</p>

					{ needed.length > 0 && (
						<>
							<Callout tone="warning">
								<p>
									{ sprintf(
										/* translators: %d: number of items */
										_n(
											'%d needed item is not selected. Without it, links to it will show as missing after the import and need reconnecting.',
											'%d needed items are not selected. Without them, links to them will show as missing after the import and need reconnecting.',
											needed.length,
											'clouds-and-spaceships'
										),
										needed.length
									) }
								</p>
								<ul>
									{ needed.map( ( dep ) => (
										<li key={ dep.id }>
											<strong>
												{ dep.post.typeLabel }:{ ' ' }
												{ dep.post.title }
											</strong>
											{ ', ' }
											{ sprintf(
												/* translators: %s: comma-separated item titles */
												__(
													'used by %s',
													'clouds-and-spaceships'
												),
												dep.neededBy.join( ', ' )
											) }{ ' ' }
											<Button
												variant="link"
												onClick={ () =>
													selectNeeded( [ dep ] )
												}
											>
												{ __(
													'Select',
													'clouds-and-spaceships'
												) }
											</Button>
										</li>
									) ) }
								</ul>
							</Callout>
							<Button
								__next40pxDefaultSize
								variant="secondary"
								icon={ plus }
								onClick={ () => selectNeeded( needed ) }
							>
								{ __(
									'Select needed items',
									'clouds-and-spaceships'
								) }
							</Button>
						</>
					) }

					{ unavailable.length > 0 && (
						<Callout tone="info">
							{ sprintf(
								/* translators: %s: comma-separated item titles */
								__(
									'Some selected items link to content that is deleted or in the trash. Those links cannot be exported: %s',
									'clouds-and-spaceships'
								),
								unavailable.join( ', ' )
							) }
						</Callout>
					) }

					{ external > 0 && (
						<Callout tone="info">
							{ sprintf(
								/* translators: %d: number of posts */
								_n(
									'The selection links to %d post outside Clouds and Spaceships. It is not exported; the import will reconnect it if it finds a match, or ask you to.',
									'The selection links to %d posts outside Clouds and Spaceships. They are not exported; the import will reconnect them where it finds a match, or ask you to.',
									external,
									'clouds-and-spaceships'
								),
								external
							) }
						</Callout>
					) }

					<form
						ref={ formRef }
						method="post"
						action={ window.clouanspTransfer.exportUrl }
					>
						<input
							type="hidden"
							name="action"
							value="clouansp_transfer_export"
						/>
						<input
							type="hidden"
							name="_wpnonce"
							value={ window.clouanspTransfer.exportNonce }
						/>
						<input type="hidden" name="selection" value="" />
						<Button
							__next40pxDefaultSize
							variant="primary"
							icon={ download }
							onClick={ submit }
							disabled={ total === 0 }
						>
							{ sprintf(
								/* translators: %d: number of selected items */
								_n(
									'Export %d item',
									'Export %d items',
									total,
									'clouds-and-spaceships'
								),
								total
							) }
						</Button>
					</form>
				</div>
			</div>
		</div>
	);
}

function TypeSection( {
	type,
	selected,
	onToggle,
}: {
	type: ExportType;
	selected: Set< ItemId >;
	onToggle: ( ids: ItemId[], checked: boolean ) => void;
} ) {
	const [ open, setOpen ] = useState( false );
	const listId = useId();
	const allIds = type.items.map( ( item ) => item.id );
	const count = selected.size;

	return (
		<div className="clouansp-transfer-type">
			<div className="clouansp-transfer-type__row">
				<CheckboxControl
					__nextHasNoMarginBottom
					label={ type.label }
					checked={ count > 0 && count === type.items.length }
					indeterminate={ count > 0 && count < type.items.length }
					disabled={ type.items.length === 0 }
					onChange={ ( checked ) => onToggle( allIds, checked ) }
				/>
				<span className="clouansp-transfer-type__count">
					{ type.items.length === 0
						? __( 'Nothing to export', 'clouds-and-spaceships' )
						: sprintf(
								/* translators: 1: number of selected items, 2: number of all items */
								__( '%1$d of %2$d', 'clouds-and-spaceships' ),
								count,
								type.items.length
						  ) }
				</span>
				{ type.items.length > 0 && (
					<Button
						size="small"
						icon={ open ? chevronUp : chevronDown }
						label={ sprintf(
							/* translators: %s: content type, for example "Maps" */
							__(
								'Choose single items: %s',
								'clouds-and-spaceships'
							),
							type.label
						) }
						aria-expanded={ open }
						aria-controls={ listId }
						onClick={ () => setOpen( ! open ) }
					/>
				) }
			</div>
			<ul
				id={ listId }
				className="clouansp-transfer-type__items"
				hidden={ ! open }
			>
				{ open &&
					type.items.map( ( item ) => (
						<li key={ item.id }>
							<CheckboxControl
								__nextHasNoMarginBottom
								label={
									item.status === 'publish' ||
									item.status === 'inherit'
										? item.title
										: `${ item.title } (${ item.status })`
								}
								checked={ selected.has( item.id ) }
								onChange={ ( checked ) =>
									onToggle( [ item.id ], checked )
								}
							/>
						</li>
					) ) }
			</ul>
		</div>
	);
}

/**
 * Sorts the dependencies of the selected items into: exportable CNS content
 * left unselected, references that cannot be exported (deleted or trashed),
 * and the number of posts outside CNS.
 * @param data
 * @param selection
 */
function analyseDependencies(
	data: ExportItemsResponse | null,
	selection: Selection
) {
	const needed = new Map< ItemId, NeededDependency >();
	const unavailable = new Set< string >();
	const external = new Set< ItemId >();

	if ( ! data ) {
		return { needed: [], unavailable: [], external: 0 };
	}

	const exportable = new Set(
		data.types.flatMap( ( type ) => type.items.map( ( item ) => item.id ) )
	);

	for ( const type of data.types ) {
		for ( const item of type.items ) {
			if ( ! selection[ type.key ]?.has( item.id ) ) {
				continue;
			}
			for ( const depId of item.deps ) {
				const post = data.posts[ depId ];
				if ( ! post || post.missing || post.trashed ) {
					unavailable.add( item.title );
				} else if ( ! post.typeKey ) {
					external.add( depId );
				} else if (
					exportable.has( depId ) &&
					! selection[ post.typeKey ]?.has( depId )
				) {
					const entry = needed.get( depId ) ?? {
						id: depId,
						post,
						neededBy: [],
					};
					entry.neededBy.push( item.title );
					needed.set( depId, entry );
				}
			}
		}
	}

	return {
		needed: [ ...needed.values() ],
		unavailable: [ ...unavailable ],
		external: external.size,
	};
}
