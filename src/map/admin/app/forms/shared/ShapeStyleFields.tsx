import { RangeControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ColorField from '../../../../../shared/admin/ColorField';

interface ShapeStyle {
	style_fill: string;
	style_stroke: string;
	style_stroke_width: number;
}

interface Props {
	formData: ShapeStyle;
	onChange: ( changes: Partial< ShapeStyle > ) => void;
}

/**
 * Fill and stroke of an area or a hierarchy region.
 *
 * @param {Object}   props
 * @param {Object}   props.formData
 * @param {Function} props.onChange Receives only the changed fields.
 */
export default function ShapeStyleFields( { formData, onChange }: Props ) {
	return (
		<>
			<div className="clouansp-half">
				<ColorField
					label={ __( 'Fill', 'clouds-and-spaceships' ) }
					value={ formData.style_fill }
					onChange={ ( v ) => onChange( { style_fill: v } ) }
				/>
			</div>
			<div className="clouansp-half">
				<ColorField
					label={ __( 'Stroke', 'clouds-and-spaceships' ) }
					value={ formData.style_stroke }
					onChange={ ( v ) => onChange( { style_stroke: v } ) }
				/>
			</div>
			<RangeControl
				__next40pxDefaultSize
				label={ __( 'Stroke width (px)', 'clouds-and-spaceships' ) }
				min={ 1 }
				max={ 10 }
				step={ 1 }
				withInputField
				value={ formData.style_stroke_width }
				onChange={ ( v ) => onChange( { style_stroke_width: v || 2 } ) }
			/>
		</>
	);
}
