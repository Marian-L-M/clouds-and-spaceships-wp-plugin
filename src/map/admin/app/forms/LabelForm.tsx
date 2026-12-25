import { RadioControl, RangeControl, TextControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ColorField from '../../../../shared/admin/ColorField';
import NumberField from '../../../../shared/admin/NumberField';
import Section from '../../../../shared/admin/Section';
import InfoboxSection, { infoboxFormDefaults } from './shared/InfoboxSection';
import { LABEL_PLACEMENTS, LABEL_PLACEMENT_DEFAULT } from '../../../choices';
import type {
	LabelFormData,
	LabelSavePayload,
	LabelPlacement,
	MapLabel,
} from '../../../types';

interface Props {
	formData: LabelFormData;
	onChange: ( formData: LabelFormData ) => void;
}

export default function LabelForm( { formData, onChange }: Props ) {
	function update( changes: Partial< LabelFormData > ) {
		onChange( { ...formData, ...changes } );
	}

	const px = __( 'px', 'clouds-and-spaceships' );
	const isIndicator = formData.placement === 'indicator';

	return (
		<>
			<Section title={ __( 'Label', 'clouds-and-spaceships' ) }>
				<TextControl
					__next40pxDefaultSize
					label={ __( 'Text', 'clouds-and-spaceships' ) }
					value={ formData.text }
					onChange={ ( v ) => update( { text: v } ) }
				/>
				<div className="clouansp-half">
					<NumberField
						label={ __( 'Label time', 'clouds-and-spaceships' ) }
						value={ formData.object_time }
						step={ 1 }
						onChange={ ( v ) =>
							update( { object_time: parseInt( v, 10 ) || 0 } )
						}
					/>
				</div>
			</Section>

			<Section title={ __( 'Placement', 'clouds-and-spaceships' ) }>
				<RadioControl
					label={ __( 'Placement', 'clouds-and-spaceships' ) }
					hideLabelFromVision
					selected={ isIndicator ? 'indicator' : 'centered' }
					options={ LABEL_PLACEMENTS }
					onChange={ ( v ) =>
						update( { placement: v as LabelPlacement } )
					}
				/>
				<div className="clouansp-half">
					<NumberField
						label={ __( 'X', 'clouds-and-spaceships' ) }
						unit={ px }
						value={ formData.x }
						step={ 1 }
						onChange={ ( v ) =>
							update( { x: parseInt( v, 10 ) || 0 } )
						}
					/>
				</div>
				<div className="clouansp-half">
					<NumberField
						label={ __( 'Y', 'clouds-and-spaceships' ) }
						unit={ px }
						value={ formData.y }
						step={ 1 }
						onChange={ ( v ) =>
							update( { y: parseInt( v, 10 ) || 0 } )
						}
					/>
				</div>
				{ isIndicator && (
					<>
						<div className="clouansp-half">
							<NumberField
								label={ __(
									'Offset X',
									'clouds-and-spaceships'
								) }
								unit={ px }
								value={ formData.offset_x }
								step={ 1 }
								onChange={ ( v ) =>
									update( {
										offset_x: parseInt( v, 10 ) || 0,
									} )
								}
							/>
						</div>
						<div className="clouansp-half">
							<NumberField
								label={ __(
									'Offset Y',
									'clouds-and-spaceships'
								) }
								unit={ px }
								value={ formData.offset_y }
								step={ 1 }
								onChange={ ( v ) =>
									update( {
										offset_y: parseInt( v, 10 ) || 0,
									} )
								}
							/>
						</div>
						<p className="clouansp-help">
							{ __(
								'The dot marks the point. The label sits at the offset, connected by a line.',
								'clouds-and-spaceships'
							) }
						</p>
					</>
				) }
			</Section>

			<InfoboxSection
				formData={ formData }
				onChange={ onChange }
				note={ __(
					'A label with infobox content opens the infobox drawer when clicked. Without content it is only decoration.',
					'clouds-and-spaceships'
				) }
			/>

			<Section title={ __( 'Design', 'clouds-and-spaceships' ) }>
				<RangeControl
					__next40pxDefaultSize
					label={ __( 'Font size (px)', 'clouds-and-spaceships' ) }
					min={ 8 }
					max={ 64 }
					step={ 1 }
					withInputField
					value={ formData.style_font_size }
					onChange={ ( v ) => update( { style_font_size: v ?? 14 } ) }
				/>
				<div className="clouansp-half">
					<ColorField
						label={ __( 'Background', 'clouds-and-spaceships' ) }
						value={ formData.style_bg }
						onChange={ ( v ) => update( { style_bg: v } ) }
					/>
				</div>
				<div className="clouansp-half">
					<ColorField
						label={ __( 'Border', 'clouds-and-spaceships' ) }
						value={ formData.style_border }
						onChange={ ( v ) => update( { style_border: v } ) }
					/>
				</div>
				<div className="clouansp-half">
					<ColorField
						label={ __( 'Text', 'clouds-and-spaceships' ) }
						value={ formData.style_text_color }
						onChange={ ( v ) => update( { style_text_color: v } ) }
					/>
				</div>
			</Section>
		</>
	);
}

export function defaultLabelFormData(
	label: MapLabel | null,
	x: number | null,
	y: number | null
): LabelFormData {
	return {
		text: label?.text || '',
		placement: label?.placement || LABEL_PLACEMENT_DEFAULT,
		x: label ? label.x : x ?? 0,
		y: label ? label.y : y ?? 0,
		offset_x: label?.offset_x ?? 40,
		offset_y: label?.offset_y ?? -40,
		object_time: label?.object_time ?? 0,
		...infoboxFormDefaults( label ),
		style_bg: label?.canvas_styles?.bgColor || '#ffffff',
		style_border: label?.canvas_styles?.borderColor || '#1e1e1e',
		style_text_color: label?.canvas_styles?.textColor || '#1e1e1e',
		style_font_size: label?.canvas_styles?.fontSize || 14,
	};
}

export function collectLabelPayload(
	formData: LabelFormData
): LabelSavePayload {
	const { infobox_image_url, linked_post_label, ...payload } = formData;
	return payload;
}
