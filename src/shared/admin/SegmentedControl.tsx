import { BaseControl, Icon, Tooltip } from '@wordpress/components';
import { useId } from '@wordpress/element';
import type { JSX } from 'react';

interface Option< T extends string > {
	value: T;
	label: string;
	icon?: JSX.Element;
}

interface Props< T extends string > {
	label: string;
	hideLabelFromVision?: boolean;
	value: T;
	options: Option< T >[];
	/** Show the icons alone; each label becomes a tooltip. */
	iconsOnly?: boolean;
	onChange: ( value: T ) => void;
}

/**
 * A short choice shown side by side. These are real radio inputs, so arrow
 * keys, form semantics and screen readers work without any code here.
 *
 * @param {Object}   props
 * @param {string}   props.label               Name of the group.
 * @param {boolean}  props.hideLabelFromVision Keep the name for screen readers only.
 * @param {string}   props.value               Current choice.
 * @param {Array}    props.options             Choices, in order.
 * @param {boolean}  props.iconsOnly           Hide the option labels visually.
 * @param {Function} props.onChange            Receives the new value.
 */
export default function SegmentedControl< T extends string >( {
	label,
	hideLabelFromVision = false,
	value,
	options,
	iconsOnly = false,
	onChange,
}: Props< T > ) {
	const name = useId();

	return (
		<fieldset className="clouansp-segmented">
			<BaseControl.VisualLabel
				as="legend"
				className={
					hideLabelFromVision ? 'screen-reader-text' : undefined
				}
			>
				{ label }
			</BaseControl.VisualLabel>
			<div className="clouansp-segmented__options">
				{ options.map( ( option ) => {
					const id = `${ name }-${ option.value }`;
					const item = (
						<label
							key={ option.value }
							htmlFor={ id }
							className="clouansp-segmented__option"
						>
							<input
								type="radio"
								id={ id }
								name={ name }
								value={ option.value }
								checked={ option.value === value }
								onChange={ () => onChange( option.value ) }
							/>
							{ option.icon && (
								<Icon icon={ option.icon } size={ 24 } />
							) }
							<span
								className={
									iconsOnly ? 'screen-reader-text' : undefined
								}
							>
								{ option.label }
							</span>
						</label>
					);
					return iconsOnly ? (
						<Tooltip key={ option.value } text={ option.label }>
							{ item }
						</Tooltip>
					) : (
						item
					);
				} ) }
			</div>
		</fieldset>
	);
}
