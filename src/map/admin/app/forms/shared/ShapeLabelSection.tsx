import { SelectControl, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ColorField from '../../../../../shared/admin/ColorField';
import NumberField from '../../../../../shared/admin/NumberField';
import Section from '../../../../../shared/admin/Section';
import { LABEL_FONTS } from '../../shared/labelFonts';

interface ShapeLabelFields {
	style_label_hidden: boolean;
	style_label_font_family: string;
	style_label_font_size: number;
	style_label_color: string;
}

interface Props {
	formData: ShapeLabelFields;
	onChange: ( changes: Partial< ShapeLabelFields > ) => void;
	/** Where the text of the label comes from. */
	help: string;
}

/**
 * The label drawn on an area or a hierarchy region.
 *
 * @param {Object}   props
 * @param {Object}   props.formData
 * @param {Function} props.onChange Receives only the changed fields.
 * @param {string}   props.help
 */
export default function ShapeLabelSection( {
	formData,
	onChange,
	help,
}: Props ) {
	return (
		<Section title={ __( 'Canvas label', 'clouds-and-spaceships' ) }>
			<ToggleControl
				label={ __( 'Show label on the map', 'clouds-and-spaceships' ) }
				help={ help }
				// Stored the other way around, as "hidden".
				checked={ ! formData.style_label_hidden }
				onChange={ ( shown ) =>
					onChange( { style_label_hidden: ! shown } )
				}
			/>
			<SelectControl
				__next40pxDefaultSize
				label={ __( 'Font', 'clouds-and-spaceships' ) }
				value={ formData.style_label_font_family }
				options={ LABEL_FONTS }
				onChange={ ( v ) => onChange( { style_label_font_family: v } ) }
			/>
			<div className="clouansp-half">
				<NumberField
					label={ __( 'Size', 'clouds-and-spaceships' ) }
					unit={ __( 'px', 'clouds-and-spaceships' ) }
					min={ 6 }
					max={ 96 }
					step={ 1 }
					value={ formData.style_label_font_size }
					onChange={ ( v ) =>
						onChange( {
							style_label_font_size: parseInt( v, 10 ) || 12,
						} )
					}
				/>
			</div>
			<div className="clouansp-half">
				<ColorField
					label={ __( 'Color', 'clouds-and-spaceships' ) }
					value={ formData.style_label_color }
					onChange={ ( v ) => onChange( { style_label_color: v } ) }
				/>
			</div>
		</Section>
	);
}
