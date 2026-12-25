import { SelectControl, TextControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import Section from '../../../../shared/admin/Section';
import InfoboxSection, { infoboxFormDefaults } from './shared/InfoboxSection';
import ShapeLabelSection from './shared/ShapeLabelSection';
import ShapeStyleFields from './shared/ShapeStyleFields';
import {
	AREA_TYPES,
	AREA_TYPE_DEFAULT,
	SHAPE_TYPES,
	SHAPE_TYPE_DEFAULT,
} from '../../../choices';
import type {
	AreaFormData,
	AreaType,
	ShapeType,
	MapArea,
} from '../../../types';

interface Props {
	formData: AreaFormData;
	onChange: ( formData: AreaFormData ) => void;
	onShapeTypeChange: ( shapeType: ShapeType ) => void;
}

// `object_time` stays in the form data as a placeholder for a future timeline.
// It has no control yet.
export default function AreaForm( {
	formData,
	onChange,
	onShapeTypeChange,
}: Props ) {
	function update( changes: Partial< AreaFormData > ) {
		onChange( { ...formData, ...changes } );
	}

	function handleShapeChange( value: string ) {
		const st = value as ShapeType;
		update( { shape_type: st } );
		onShapeTypeChange?.( st );
	}

	return (
		<>
			<Section title={ __( 'Details', 'clouds-and-spaceships' ) }>
				<TextControl
					__next40pxDefaultSize
					label={ __( 'Title', 'clouds-and-spaceships' ) }
					value={ formData.title }
					onChange={ ( v ) => update( { title: v } ) }
				/>
				<div className="clouansp-half">
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Type', 'clouds-and-spaceships' ) }
						value={ formData.type }
						options={ AREA_TYPES }
						onChange={ ( v ) => update( { type: v as AreaType } ) }
					/>
				</div>
				<div className="clouansp-half">
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Shape', 'clouds-and-spaceships' ) }
						value={ formData.shape_type }
						options={ SHAPE_TYPES }
						onChange={ handleShapeChange }
					/>
				</div>
			</Section>

			<InfoboxSection formData={ formData } onChange={ onChange } />

			<Section title={ __( 'Design', 'clouds-and-spaceships' ) }>
				<ShapeStyleFields formData={ formData } onChange={ update } />
			</Section>

			<ShapeLabelSection
				formData={ formData }
				onChange={ update }
				help={ __(
					'Shows the infobox title, or the title of the area if there is none.',
					'clouds-and-spaceships'
				) }
			/>
		</>
	);
}

export function defaultAreaFormData( area?: MapArea ): AreaFormData {
	const styles = area?.canvas_styles || {};
	return {
		title: area?.title || '',
		type: ( area?.type as AreaType | undefined ) || AREA_TYPE_DEFAULT,
		shape_type: area?.shape_type || SHAPE_TYPE_DEFAULT,
		object_time: area?.object_time ?? 0,
		...infoboxFormDefaults( area ?? null ),
		style_fill: styles.fill || '#2271b14d',
		style_stroke: styles.stroke || '#2271b1',
		style_stroke_width: styles.strokeWidth || 2,
		style_label_hidden: styles.labelHidden ?? false,
		style_label_font_family: styles.labelFontFamily || 'sans-serif',
		style_label_font_size: styles.labelFontSize || 12,
		style_label_color: styles.labelColor || '#ffffff',
	};
}
