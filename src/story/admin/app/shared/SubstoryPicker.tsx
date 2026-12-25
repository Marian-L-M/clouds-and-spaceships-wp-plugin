import { useState, useRef, useEffect } from '@wordpress/element';
import { ComboboxControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { apiFetch } from '../../utils';
import { substoryTitle } from './NodeSwatch';
import type { SubstorySearchResult } from '../../../types';

interface Props {
	substoryId: number | null;
	substoryLabel: string;
	onChange: ( id: number | null, label: string ) => void;
	label?: string;
	help?: string;
}

/**
 * Async substory picker on top of ComboboxControl: typing queries the
 * plugin's /substories endpoint (debounced); clearing resets the link.
 * @param root0
 * @param root0.substoryId
 * @param root0.substoryLabel
 * @param root0.onChange
 * @param root0.label
 * @param root0.help
 */
export default function SubstoryPicker( {
	substoryId,
	substoryLabel,
	onChange,
	label = __( 'Substory post', 'clouds-and-spaceships' ),
	help,
}: Props ) {
	const [ results, setResults ] = useState< SubstorySearchResult[] >( [] );
	const timer = useRef< number | null >( null );

	useEffect(
		() => () => {
			if ( timer.current ) {
				window.clearTimeout( timer.current );
			}
		},
		[]
	);

	const options = [
		...( substoryId
			? [
					{
						value: String( substoryId ),
						label: substoryTitle( substoryId, substoryLabel ),
					},
			  ]
			: [] ),
		...results
			.filter( ( r ) => r.id !== substoryId )
			.map( ( r ) => ( {
				value: String( r.id ),
				label:
					r.status && r.status !== 'publish'
						? `${ r.title } (${ r.status })`
						: r.title,
			} ) ),
	];

	function handleFilterValueChange( input: string ) {
		if ( timer.current ) {
			window.clearTimeout( timer.current );
		}
		timer.current = window.setTimeout( async () => {
			try {
				const data = await apiFetch< SubstorySearchResult[] >(
					'GET',
					`/substories?search=${ encodeURIComponent(
						input
					) }&per_page=20`
				);
				if ( Array.isArray( data ) ) {
					setResults( data );
				}
			} catch {
				/* silent */
			}
		}, 300 );
	}

	return (
		<ComboboxControl
			label={ label }
			help={ help }
			placeholder={ __( 'Search substories…', 'clouds-and-spaceships' ) }
			value={ substoryId ? String( substoryId ) : null }
			options={ options }
			onFilterValueChange={ handleFilterValueChange }
			onChange={ ( value ) => {
				if ( ! value ) {
					onChange( null, '' );
					return;
				}
				const opt = options.find( ( o ) => o.value === value );
				onChange( parseInt( value, 10 ), opt?.label || '' );
			} }
			allowReset
		/>
	);
}
