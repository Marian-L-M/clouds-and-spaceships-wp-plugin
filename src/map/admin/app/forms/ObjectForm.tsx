import {
	ExternalLink,
	RadioControl,
	RangeControl,
	SelectControl,
	TextControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ColorField from '../../../../shared/admin/ColorField';
import ImageField from '../../../../shared/admin/ImageField';
import NumberField from '../../../../shared/admin/NumberField';
import Section from '../../../../shared/admin/Section';
import SegmentedControl from '../../../../shared/admin/SegmentedControl';
import IconPicker from '../shared/IconPicker';
import InfoboxSection, { infoboxFormDefaults } from './shared/InfoboxSection';
import { OBJECT_MODE_ICONS } from '../shared/choiceIcons';
import { LABEL_FONTS } from '../shared/labelFonts';
import {
	OBJECT_DISPLAY_MODES,
	OBJECT_DISPLAY_MODE_DEFAULT,
	OBJECT_TYPES,
	OBJECT_TYPE_DEFAULT,
} from '../../../choices';
import type {
	ObjectCanvasStyles,
	ObjectFormData,
	ObjectSavePayload,
	ObjectType,
	LibraryIcon,
	MapObject,
} from '../../../types';

interface Props {
	formData: ObjectFormData;
	onChange: ( formData: ObjectFormData ) => void;
	icons: LibraryIcon[];
}

const MODE_OPTIONS = OBJECT_DISPLAY_MODES.map( ( mode ) => ( {
	...mode,
	icon: OBJECT_MODE_ICONS[ mode.value ],
} ) );

// `object_time` stays in the form data as a placeholder for a future timeline.
// It has no control yet.
export default function ObjectForm( { formData, onChange, icons }: Props ) {
	function update( changes: Partial< ObjectFormData > ) {
		onChange( { ...formData, ...changes } );
	}

	const px = __( 'px', 'clouds-and-spaceships' );
	const isSvgSource = formData.icon_source !== 'image';
	const isIconMode = formData.display_mode === 'icon';
	const isTextMode = formData.display_mode === 'text';

	return (
		<>
			<Section title={ __( 'Display', 'clouds-and-spaceships' ) }>
				<SegmentedControl
					label={ __( 'Shown as', 'clouds-and-spaceships' ) }
					hideLabelFromVision
					iconsOnly
					value={ formData.display_mode }
					options={ MODE_OPTIONS }
					onChange={ ( v ) => update( { display_mode: v } ) }
				/>
				{ isIconMode && (
					<RadioControl
						label={ __( 'Icon source', 'clouds-and-spaceships' ) }
						selected={ isSvgSource ? 'svg' : 'image' }
						options={ [
							{
								label: __(
									'From library',
									'clouds-and-spaceships'
								),
								value: 'svg',
							},
							{
								label: __(
									'Custom image',
									'clouds-and-spaceships'
								),
								value: 'image',
							},
						] }
						onChange={ ( v ) =>
							update( { icon_source: v as 'svg' | 'image' } )
						}
					/>
				) }
				{ isIconMode && isSvgSource && (
					<>
						<IconPicker
							icons={ icons }
							selectedIconId={ formData.icon_image_id_svg }
							onSelect={ ( id ) =>
								update( { icon_image_id_svg: id } )
							}
						/>
						<ExternalLink href={ window.clouanspMapSuite.iconsUrl }>
							{ __(
								'Manage icon library',
								'clouds-and-spaceships'
							) }
						</ExternalLink>
					</>
				) }
				{ isIconMode && ! isSvgSource && (
					<ImageField
						imageId={ formData.icon_image_id_custom }
						imageUrl={ formData.icon_image_url }
						title={ __(
							'Select icon image',
							'clouds-and-spaceships'
						) }
						onChange={ ( att ) =>
							update( {
								icon_image_id_custom: att ? att.id : 0,
								icon_image_url: att ? att.url : '',
							} )
						}
					/>
				) }
			</Section>

			<Section title={ __( 'Details', 'clouds-and-spaceships' ) }>
				<TextControl
					__next40pxDefaultSize
					label={ __( 'Title', 'clouds-and-spaceships' ) }
					value={ formData.title }
					onChange={ ( v ) => update( { title: v } ) }
				/>
				<SelectControl
					__next40pxDefaultSize
					label={ __( 'Type', 'clouds-and-spaceships' ) }
					value={ formData.type }
					options={ OBJECT_TYPES }
					onChange={ ( v ) => update( { type: v as ObjectType } ) }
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
			</Section>

			<InfoboxSection formData={ formData } onChange={ onChange } />

			<Section title={ __( 'Design', 'clouds-and-spaceships' ) }>
				<RangeControl
					__next40pxDefaultSize
					label={
						isIconMode
							? __( 'Icon size (px)', 'clouds-and-spaceships' )
							: __( 'Size (px)', 'clouds-and-spaceships' )
					}
					min={ 8 }
					max={ 128 }
					step={ 1 }
					withInputField
					value={ formData.style_size }
					onChange={ ( v ) => update( { style_size: v ?? 32 } ) }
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
						value={ formData.style_border_color }
						onChange={ ( v ) =>
							update( { style_border_color: v } )
						}
					/>
				</div>
				<RangeControl
					__next40pxDefaultSize
					label={ __(
						'Border thickness (px)',
						'clouds-and-spaceships'
					) }
					min={ 0 }
					max={ 10 }
					step={ 0.5 }
					withInputField
					value={ formData.style_border_width }
					onChange={ ( v ) =>
						update( { style_border_width: v ?? 0 } )
					}
				/>
				{ isTextMode && (
					<>
						<SelectControl
							__next40pxDefaultSize
							label={ __( 'Font', 'clouds-and-spaceships' ) }
							value={ formData.style_font_family }
							options={ LABEL_FONTS }
							onChange={ ( v ) =>
								update( { style_font_family: v } )
							}
						/>
						<div className="clouansp-half">
							<NumberField
								label={ __(
									'Font size',
									'clouds-and-spaceships'
								) }
								unit={ px }
								min={ 6 }
								max={ 96 }
								step={ 1 }
								value={ formData.style_font_size }
								onChange={ ( v ) =>
									update( {
										style_font_size:
											parseInt( v, 10 ) || 14,
									} )
								}
							/>
						</div>
						<div className="clouansp-half">
							<ColorField
								label={ __(
									'Font color',
									'clouds-and-spaceships'
								) }
								value={ formData.style_text_color }
								onChange={ ( v ) =>
									update( { style_text_color: v } )
								}
							/>
						</div>
					</>
				) }
				{ isIconMode && (
					<>
						<div className="clouansp-half">
							<ColorField
								label={ __(
									'Icon fill',
									'clouds-and-spaceships'
								) }
								value={ formData.style_fill }
								onChange={ ( v ) =>
									update( { style_fill: v } )
								}
							/>
						</div>
						<div className="clouansp-half">
							<ColorField
								label={ __(
									'Icon stroke',
									'clouds-and-spaceships'
								) }
								value={ formData.style_stroke }
								onChange={ ( v ) =>
									update( { style_stroke: v } )
								}
							/>
						</div>
						<p className="clouansp-help">
							{ __(
								'Fill and stroke recolor SVG icons only.',
								'clouds-and-spaceships'
							) }
						</p>
					</>
				) }
			</Section>
		</>
	);
}

export function defaultObjectFormData(
	obj: MapObject | null,
	x: number | null,
	y: number | null
): ObjectFormData {
	const isSvg =
		! obj || ! obj.icon_image_id || obj.icon_mime === 'image/svg+xml';
	const styles = obj?.canvas_styles;
	return {
		display_mode: styles?.displayMode || OBJECT_DISPLAY_MODE_DEFAULT,
		icon_source: isSvg ? 'svg' : 'image',
		icon_image_id_svg:
			isSvg && obj?.icon_image_id ? obj.icon_image_id : null,
		icon_image_id_custom:
			! isSvg && obj?.icon_image_id ? obj.icon_image_id : 0,
		icon_image_url: obj?.icon_url && ! isSvg ? obj.icon_url : '',
		title: obj?.title || '',
		type: obj?.type || OBJECT_TYPE_DEFAULT,
		object_time: obj?.object_time ?? 0,
		x: obj ? obj.x : x ?? 0,
		y: obj ? obj.y : y ?? 0,
		...infoboxFormDefaults( obj ),
		style_size: styles?.size || 32,
		style_fill: styles?.fillStyle || '#ffffff',
		style_stroke: styles?.strokeStyle || '#2271b1',
		style_bg: styles?.bgColor || '#2271b1',
		style_border_color: styles?.borderColor || '#1e1e1e',
		style_border_width: styles?.borderWidth ?? 0,
		style_font_family: styles?.textFontFamily || 'sans-serif',
		style_font_size: styles?.textFontSize || 14,
		style_text_color: styles?.textColor || '#ffffff',
	};
}

/**
 * The form's styling as the canvas reads it — the inverse of the style half of
 * defaultObjectFormData. The context panel mirrors this onto the in-memory
 * object so edits preview immediately, which is also why it lives beside the
 * form: a style field added to one side has to appear on the other.
 * @param formData
 */
export function objectCanvasStylesFromForm(
	formData: ObjectFormData
): ObjectCanvasStyles {
	return {
		displayMode: formData.display_mode || OBJECT_DISPLAY_MODE_DEFAULT,
		size: formData.style_size || 32,
		fillStyle: formData.style_fill || '#ffffff',
		strokeStyle: formData.style_stroke || '#2271b1',
		bgColor: formData.style_bg || '#2271b1',
		borderColor: formData.style_border_color || '#1e1e1e',
		borderWidth: formData.style_border_width ?? 0,
		textFontFamily: formData.style_font_family || 'sans-serif',
		textFontSize: formData.style_font_size || 14,
		textColor: formData.style_text_color || '#ffffff',
	};
}

export function collectObjectPayload(
	formData: ObjectFormData
): ObjectSavePayload {
	const iconImageId =
		formData.icon_source === 'svg'
			? formData.icon_image_id_svg || 0
			: formData.icon_image_id_custom || 0;
	return {
		display_mode: formData.display_mode || OBJECT_DISPLAY_MODE_DEFAULT,
		icon_image_id: iconImageId,
		title: formData.title || '',
		type: formData.type || OBJECT_TYPE_DEFAULT,
		x: formData.x || 0,
		y: formData.y || 0,
		object_time: formData.object_time || 0,
		infobox_source: formData.infobox_source || 'manual',
		linked_post_id: formData.linked_post_id || 0,
		infobox_title: formData.infobox_title || '',
		infobox_description: formData.infobox_description || '',
		infobox_image_id: formData.infobox_image_id || 0,
		display_infobox: formData.display_infobox,
		show_title: formData.show_title,
		show_excerpt: formData.show_excerpt,
		show_thumbnail: formData.show_thumbnail,
		style_size: formData.style_size || 32,
		style_fill: formData.style_fill || '#ffffff',
		style_stroke: formData.style_stroke || '#2271b1',
		style_bg: formData.style_bg || '#2271b1',
		style_border_color: formData.style_border_color || '#1e1e1e',
		style_border_width: formData.style_border_width ?? 0,
		style_font_family: formData.style_font_family || 'sans-serif',
		style_font_size: formData.style_font_size || 14,
		style_text_color: formData.style_text_color || '#ffffff',
	};
}
