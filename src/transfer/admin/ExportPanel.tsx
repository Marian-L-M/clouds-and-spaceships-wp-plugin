import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	CheckboxControl,
	Notice,
	PanelBody,
	Spinner,
} from '@wordpress/components';
import { useEffect, useMemo, useRef, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import type {
	DependencyPost,
	ExportItemsResponse,
	ExportType,
	Selection,
} from './types';

type NeededDependency = {
	id: number;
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

	const toggle = ( typeKey: string, ids: number[], checked: boolean ) =>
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
		<div className="clouansp-transfer">
			<h2>{ __( 'Export', 'clouds-and-spaceships' ) }</h2>
			<p>
				{ __(
					'Choose the content to export. Images the content uses are included automatically. Settings are not exported.',
					'clouds-and-spaceships'
				) }
			</p>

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

			{ needed.length > 0 && (
				<Notice status="warning" isDismissible={ false }>
					<p>
						{ __(
							'The selection references content that is not selected. Without it, these links will show as missing after import and need reconnecting:',
							'clouds-and-spaceships'
						) }
					</p>
					<ul className="clouansp-transfer__deps">
						{ needed.map( ( dep ) => (
							<li key={ dep.id }>
								<strong>
									{ dep.post.typeLabel }: { dep.post.title }
								</strong>{ ' ' }
								{ sprintf(
									/* translators: %s: comma-separated item titles */
									__(
										'— needed by %s',
										'clouds-and-spaceships'
									),
									dep.neededBy.join( ', ' )
								) }{ ' ' }
								<Button
									variant="link"
									onClick={ () => selectNeeded( [ dep ] ) }
								>
									{ __( 'Select', 'clouds-and-spaceships' ) }
								</Button>
							</li>
						) ) }
					</ul>
					<Button
						variant="secondary"
						onClick={ () => selectNeeded( needed ) }
					>
						{ __(
							'Select all needed content',
							'clouds-and-spaceships'
						) }
					</Button>
				</Notice>
			) }

			{ unavailable.length > 0 && (
				<Notice status="info" isDismissible={ false }>
					{ sprintf(
						/* translators: %s: comma-separated item titles */
						__(
							'Some selected items point at content that is deleted or in the trash, so it cannot be exported: %s',
							'clouds-and-spaceships'
						),
						unavailable.join( ', ' )
					) }
				</Notice>
			) }

			{ external > 0 && (
				<Notice status="info" isDismissible={ false }>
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
				</Notice>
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
					variant="primary"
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
	);
}

function TypeSection( {
	type,
	selected,
	onToggle,
}: {
	type: ExportType;
	selected: Set< number >;
	onToggle: ( ids: number[], checked: boolean ) => void;
} ) {
	const allIds = type.items.map( ( item ) => item.id );
	const count = selected.size;

	return (
		<PanelBody
			title={ `${ type.label } (${ count }/${ type.items.length })` }
			initialOpen={ false }
		>
			{ type.items.length === 0 ? (
				<p>{ __( 'Nothing to export.', 'clouds-and-spaceships' ) }</p>
			) : (
				<>
					<CheckboxControl
						__nextHasNoMarginBottom
						label={ __( 'Select all', 'clouds-and-spaceships' ) }
						checked={ count === type.items.length }
						indeterminate={ count > 0 && count < type.items.length }
						onChange={ ( checked ) => onToggle( allIds, checked ) }
					/>
					<ul className="clouansp-transfer__items">
						{ type.items.map( ( item ) => (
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
				</>
			) }
		</PanelBody>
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
	const needed = new Map< number, NeededDependency >();
	const unavailable = new Set< string >();
	const external = new Set< number >();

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
