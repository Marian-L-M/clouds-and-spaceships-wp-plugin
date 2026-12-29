import {
	__experimentalInputControlSuffixWrapper as SuffixWrapper,
	__experimentalNumberControl as NumberControl,
} from '@wordpress/components';

interface Props {
	label: string;
	hideLabelFromVision?: boolean;
	/** Shown inside the field, after the number. */
	unit?: string;
	help?: string;
	value: number | string;
	min?: number;
	max?: number;
	step?: number;
	/** The raw input, empty while the field is being cleared. */
	onChange: ( value: string ) => void;
}

/**
 * Number input with its unit inside the field, so labels stay short.
 *
 * @param {Object}   props
 * @param {string}   props.unit     Unit, for example "px".
 * @param {Function} props.onChange Receives the raw text.
 */
export default function NumberField( { unit, onChange, ...props }: Props ) {
	return (
		<NumberControl
			__next40pxDefaultSize
			suffix={
				unit ? (
					<SuffixWrapper>
						<span className="clouansp-unit">{ unit }</span>
					</SuffixWrapper>
				) : undefined
			}
			onChange={ ( value ) => onChange( value ?? '' ) }
			{ ...props }
		/>
	);
}
