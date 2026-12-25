import {
	SelectControl,
	TextControl,
	TextareaControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ColorField from '../../../../shared/admin/ColorField';
import Section from '../../../../shared/admin/Section';
import PostSearch from '../shared/PostSearch';
import RegionCard, { hasRegionCard } from '../shared/RegionCard';
import ShapeLabelSection from './shared/ShapeLabelSection';
import ShapeStyleFields from './shared/ShapeStyleFields';
import { SHAPE_TYPES, SHAPE_TYPE_DEFAULT } from '../../../choices';
import type {
	HierarchyFormData,
	HierarchyRegion,
	ShapeType,
} from '../../../types';

interface Props {
	formData: HierarchyFormData;
	onChange: ( data: HierarchyFormData ) => void;
	onShapeTypeChange: ( shapeType: ShapeType ) => void;
	/** The region as the canvas draws it, with what is typed here. */
	region: HierarchyRegion;
}

export default function HierarchyRegionForm( {
	formData,
	onChange,
	onShapeTypeChange,
	region,
}: Props ) {
	function update( changes: Partial< HierarchyFormData > ) {
		onChange( { ...formData, ...changes } );
	}

	function handleShapeChange( value: string ) {
		const st = value as ShapeType;
		update( { shape_type: st } );
		onShapeTypeChange?.( st );
	}

	return (
		<>
			<Section title={ __( 'Child map', 'clouds-and-spaceships' ) }>
				<PostSearch
					label={ __( 'Child map', 'clouds-and-spaceships' ) }
					subtype="clouansp_map"
					selectedId={ formData.child_map_id }
					selectedLabel={ formData.child_map_label }
					onChange={ ( item ) =>
						update( {
							child_map_id: item ? item.id : 0,
							child_map_label: item ? item.title : '',
						} )
					}
				/>
				<SelectControl
					__next40pxDefaultSize
					label={ __( 'Shape', 'clouds-and-spaceships' ) }
					value={ formData.shape_type }
					options={ SHAPE_TYPES }
					onChange={ handleShapeChange }
				/>
			</Section>

			<Section
				title={ __( 'Infobox override', 'clouds-and-spaceships' ) }
			>
				<p className="clouansp-help">
					{ __(
						'Leave empty to use the title and excerpt of the child map.',
						'clouds-and-spaceships'
					) }
				</p>
				<TextControl
					__next40pxDefaultSize
					label={ __( 'Title', 'clouds-and-spaceships' ) }
					value={ formData.title_override }
					placeholder={
						formData.child_map_label ||
						__( 'Child map title', 'clouds-and-spaceships' )
					}
					onChange={ ( v ) => update( { title_override: v } ) }
				/>
				<TextareaControl
					label={ __( 'Description', 'clouds-and-spaceships' ) }
					rows={ 3 }
					value={ formData.description_override }
					placeholder={ __(
						'Child map excerpt',
						'clouds-and-spaceships'
					) }
					onChange={ ( v ) => update( { description_override: v } ) }
				/>
			</Section>

			<Section title={ __( 'Region style', 'clouds-and-spaceships' ) }>
				<ShapeStyleFields formData={ formData } onChange={ update } />
			</Section>

			<ShapeLabelSection
				formData={ formData }
				onChange={ update }
				help={ __(
					'Shows the title from the infobox override, or the title of the child map if there is none.',
					'clouds-and-spaceships'
				) }
			/>

			<Section title={ __( 'Hover card', 'clouds-and-spaceships' ) }>
				<p className="clouansp-help">
					{ __(
						'Shown on the published map when a visitor hovers over this region.',
						'clouds-and-spaceships'
					) }
				</p>
				<div className="clouansp-half">
					<ColorField
						label={ __( 'Background', 'clouds-and-spaceships' ) }
						value={ formData.style_tip_bg }
						onChange={ ( v ) => update( { style_tip_bg: v } ) }
					/>
				</div>
				<div className="clouansp-half">
					<ColorField
						label={ __( 'Border', 'clouds-and-spaceships' ) }
						value={ formData.style_tip_border }
						onChange={ ( v ) => update( { style_tip_border: v } ) }
					/>
				</div>
				<div className="clouansp-half">
					<ColorField
						label={ __( 'Text', 'clouds-and-spaceships' ) }
						value={ formData.style_tip_text }
						onChange={ ( v ) => update( { style_tip_text: v } ) }
					/>
				</div>
				{ hasRegionCard( region ) ? (
					<RegionCard region={ region } />
				) : (
					<p className="clouansp-help">
						{ __(
							'Choose a child map to preview its hover card.',
							'clouds-and-spaceships'
						) }
					</p>
				) }
			</Section>
		</>
	);
}

export function defaultHierarchyFormData(
	region?: HierarchyRegion
): HierarchyFormData {
	const styles = region?.canvas_styles || {};
	return {
		child_map_id: region?.child_map_id || 0,
		child_map_label: region?.child_map_title || '',
		shape_type: region?.shape_type || SHAPE_TYPE_DEFAULT,
		title_override: region?.title_override || '',
		description_override: region?.description_override || '',
		style_fill: styles.fill || '#e8a02040',
		style_stroke: styles.stroke || '#e8a020',
		style_stroke_width: styles.strokeWidth || 2,
		style_label_hidden: styles.labelHidden ?? false,
		style_label_font_family: styles.labelFontFamily || 'sans-serif',
		style_label_font_size: styles.labelFontSize || 12,
		style_label_color: styles.labelColor || '#ffffff',
		style_tip_bg: styles.tipBgColor || '#000000d1',
		style_tip_border: styles.tipBorderColor || '#ffffff26',
		style_tip_text: styles.tipTextColor || '#ffffff',
	};
}
