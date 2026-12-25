import { __ } from '@wordpress/i18n';
import {
	CheckboxControl,
	RadioControl,
	RangeControl,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';

import { useRef } from '@wordpress/element';
import ColorField from '../../../../shared/admin/ColorField';
import ImageField from '../../../../shared/admin/ImageField';
import { SidePanel, Stage } from '../../../../shared/admin/ModeLayout';
import Callout from '../../../../shared/admin/Callout';
import NumberField from '../../../../shared/admin/NumberField';
import Section from '../../../../shared/admin/Section';
import { loadImage } from '../../utils';
import BaseImageCard from '../BaseImageCard';
import SettingsCanvas from '../canvases/SettingsCanvas';
import type { MapSettings } from '../../../types';

const MIN_RATIO = 0.25;
const MAX_RATIO = 4;

/** Fill in the ratio field; any other value is just as good. */
const RATIO_PRESETS: [ ratio: number, label: string ][] = [
	[ 1, __( 'Square (1:1)', 'clouds-and-spaceships' ) ],
	[ 4 / 3, __( 'Landscape (4:3)', 'clouds-and-spaceships' ) ],
	[ 3 / 2, __( 'Landscape (3:2)', 'clouds-and-spaceships' ) ],
	[ 16 / 9, __( 'Widescreen (16:9)', 'clouds-and-spaceships' ) ],
	[ 2, __( 'Panorama (2:1)', 'clouds-and-spaceships' ) ],
	[ 3 / 4, __( 'Portrait (3:4)', 'clouds-and-spaceships' ) ],
	[ 2 / 3, __( 'Portrait (2:3)', 'clouds-and-spaceships' ) ],
	[ 9 / 16, __( 'Tall (9:16)', 'clouds-and-spaceships' ) ],
];

/** Exact enough that an image of this ratio fills the canvas. */
const roundRatio = ( ratio: number ) => Math.round( ratio * 10000 ) / 10000;

// The field works with two decimals: 1.78 is meant to be 16:9.
const isSameRatio = ( a: number, b: number ) => Math.abs( a - b ) < 0.005;

const BASE_IMAGE_TITLE = __( 'Select base map image', 'clouds-and-spaceships' );

interface Props {
	settings: MapSettings;
	/** Whether the map was never saved. */
	isNew: boolean;
	onChange: ( updater: ( prev: MapSettings ) => MapSettings ) => void;
}

export default function SettingsPanel( { settings, isNew, onChange }: Props ) {
	function set< K extends keyof MapSettings >(
		key: K,
		val: MapSettings[ K ]
	) {
		onChange( ( prev ) => ( { ...prev, [ key ]: val } ) );
	}

	// The canvas of a new map follows its image, until the user picks a ratio.
	const followsImage = useRef( isNew );

	function setRatio( ratio: number ) {
		followsImage.current = false;
		set( 'aspectRatio', ratio );
	}

	function setBaseImage( image: { id: number; url: string } | null ) {
		onChange( ( prev ) => ( {
			...prev,
			imageId: image ? image.id : 0,
			imageUrl: image ? image.url : '',
		} ) );
		if ( image && followsImage.current ) {
			void takeOverRatio( image.url );
		}
	}

	async function takeOverRatio( url: string ) {
		const image = await loadImage( url );
		// SVG files can come without a size.
		if ( ! image?.naturalWidth || ! image.naturalHeight ) {
			return;
		}
		const ratio = Math.min(
			MAX_RATIO,
			Math.max( MIN_RATIO, image.naturalWidth / image.naturalHeight )
		);
		// Things can have changed while the image was loading.
		onChange( ( prev ) =>
			followsImage.current && prev.imageUrl === url
				? { ...prev, aspectRatio: roundRatio( ratio ) }
				: prev
		);
	}

	const preset = RATIO_PRESETS.find( ( [ ratio ] ) =>
		isSameRatio( ratio, settings.aspectRatio )
	);

	// Either color being set makes this map an override; clearing the toggle
	// empties both, which is what "follow the global default" is stored as.
	const overridesZoomColors =
		settings.zoomMainColor !== '' || settings.zoomAccentColor !== '';

	return (
		<>
			<SidePanel title={ __( 'Settings', 'clouds-and-spaceships' ) }>
				<Section title={ __( 'Basics', 'clouds-and-spaceships' ) }>
					<TextControl
						__next40pxDefaultSize
						label={ __( 'Map title', 'clouds-and-spaceships' ) }
						value={ settings.title }
						placeholder={ __(
							'Enter map title…',
							'clouds-and-spaceships'
						) }
						onChange={ ( title ) => set( 'title', title ) }
					/>
					{ /* `time` stays in the settings as a placeholder for a future timeline. It has no control yet. */ }
					<ToggleControl
						label={ __( 'MasterMap', 'clouds-and-spaceships' ) }
						help={ __(
							'Links to child maps instead of holding its own objects, areas and labels.',
							'clouds-and-spaceships'
						) }
						checked={ settings.isMaster }
						onChange={ ( v ) => set( 'isMaster', v ) }
					/>
				</Section>

				<Section title={ __( 'Canvas', 'clouds-and-spaceships' ) }>
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Aspect ratio', 'clouds-and-spaceships' ) }
						value={ preset ? String( preset[ 0 ] ) : '' }
						options={ [
							...RATIO_PRESETS.map( ( [ ratio, label ] ) => ( {
								value: String( ratio ),
								label,
							} ) ),
							{
								value: '',
								label: __( 'Custom', 'clouds-and-spaceships' ),
								disabled: true,
							},
						] }
						onChange={ ( v ) =>
							setRatio( roundRatio( parseFloat( v ) ) )
						}
					/>
					<RangeControl
						__next40pxDefaultSize
						label={ __(
							'Width ÷ height',
							'clouds-and-spaceships'
						) }
						help={ __(
							'For any other ratio: 1 is square, 1.78 is 16:9, 0.75 is portrait.',
							'clouds-and-spaceships'
						) }
						withInputField
						isShiftStepEnabled
						value={ settings.aspectRatio }
						onChange={ ( v = 1 ) => {
							// Leaving the field rounds it to two decimals, which
							// is no reason to change 16:9.
							if ( ! isSameRatio( v, settings.aspectRatio ) ) {
								setRatio( v );
							}
						} }
						allowReset
						resetFallbackValue={ 1.0 }
						min={ MIN_RATIO }
						max={ MAX_RATIO }
						step={ 0.01 }
					/>
					<div className="clouansp-half">
						<NumberField
							label={ __(
								'Maximum width',
								'clouds-and-spaceships'
							) }
							unit={ __( 'px', 'clouds-and-spaceships' ) }
							min={ 100 }
							step={ 1 }
							value={ settings.width }
							onChange={ ( value ) =>
								set( 'width', parseInt( value, 10 ) || 1000 )
							}
						/>
					</div>
				</Section>

				<Section
					title={ __( 'Base map image', 'clouds-and-spaceships' ) }
				>
					<ImageField
						imageId={ settings.imageId }
						imageUrl={ settings.imageUrl }
						title={ BASE_IMAGE_TITLE }
						onChange={ setBaseImage }
					/>
					<RangeControl
						__next40pxDefaultSize
						label={ __( 'Width', 'clouds-and-spaceships' ) }
						help={ __(
							'1 = full canvas width. The height follows the image.',
							'clouds-and-spaceships'
						) }
						min={ 0.1 }
						max={ 2 }
						step={ 0.01 }
						withInputField
						value={ settings.imageW }
						onChange={ ( v ) => set( 'imageW', v ?? 1 ) }
					/>
					<RangeControl
						__next40pxDefaultSize
						label={ __(
							'Horizontal offset',
							'clouds-and-spaceships'
						) }
						min={ 0 }
						max={ 1 }
						step={ 0.01 }
						withInputField
						value={ settings.imageX }
						onChange={ ( v ) => set( 'imageX', v ?? 0 ) }
					/>
					<RangeControl
						__next40pxDefaultSize
						label={ __(
							'Vertical offset',
							'clouds-and-spaceships'
						) }
						min={ 0 }
						max={ 1 }
						step={ 0.01 }
						withInputField
						value={ settings.imageY }
						onChange={ ( v ) => set( 'imageY', v ?? 0 ) }
					/>
				</Section>

				<Section title={ __( 'Background', 'clouds-and-spaceships' ) }>
					<RadioControl
						label={ __( 'Background', 'clouds-and-spaceships' ) }
						hideLabelFromVision
						selected={ settings.bgType }
						options={ [
							{
								label: __( 'Color', 'clouds-and-spaceships' ),
								value: 'color',
							},
							{
								label: __( 'Image', 'clouds-and-spaceships' ),
								value: 'image',
							},
						] }
						onChange={ ( v ) =>
							set( 'bgType', v as MapSettings[ 'bgType' ] )
						}
					/>
					{ settings.bgType === 'color' && (
						<ColorField
							label={ __(
								'Background color',
								'clouds-and-spaceships'
							) }
							value={ settings.bgColor }
							onChange={ ( v ) => set( 'bgColor', v ) }
						/>
					) }
					{ settings.bgType === 'image' && (
						<ImageField
							imageId={ settings.bgImageId }
							imageUrl={ settings.bgImageUrl }
							title={ __(
								'Select background image',
								'clouds-and-spaceships'
							) }
							onChange={ ( att ) =>
								onChange( ( prev ) => ( {
									...prev,
									bgImageId: att ? att.id : 0,
									bgImageUrl: att ? att.url : '',
								} ) )
							}
						/>
					) }
				</Section>

				<Section title={ __( 'Thumbnail', 'clouds-and-spaceships' ) }>
					<ImageField
						imageId={ settings.thumbnailId ?? 0 }
						imageUrl={ settings.thumbnailUrl }
						title={ __(
							'Select map thumbnail',
							'clouds-and-spaceships'
						) }
						onChange={ ( att ) =>
							onChange( ( prev ) => ( {
								...prev,
								thumbnailId: att ? att.id : null,
								thumbnailUrl: att ? att.url : '',
							} ) )
						}
					/>
				</Section>

				<Section
					title={ __( 'Map controls', 'clouds-and-spaceships' ) }
				>
					<ToggleControl
						label={ __(
							'Use custom button colors',
							'clouds-and-spaceships'
						) }
						help={ __(
							'Off: the buttons use the colors from the Maps settings or your theme.',
							'clouds-and-spaceships'
						) }
						checked={ overridesZoomColors }
						onChange={ ( on ) =>
							onChange( ( prev ) => ( {
								...prev,
								zoomMainColor: on
									? prev.zoomMainColor || '#2271b1'
									: '',
								zoomAccentColor: on
									? prev.zoomAccentColor || '#ffffff'
									: '',
							} ) )
						}
					/>
					{ overridesZoomColors && (
						<>
							<div className="clouansp-half">
								<ColorField
									label={ __(
										'Button',
										'clouds-and-spaceships'
									) }
									value={ settings.zoomMainColor }
									onChange={ ( v ) =>
										set( 'zoomMainColor', v )
									}
								/>
							</div>
							<div className="clouansp-half">
								<ColorField
									label={ __(
										'Icon',
										'clouds-and-spaceships'
									) }
									value={ settings.zoomAccentColor }
									onChange={ ( v ) =>
										set( 'zoomAccentColor', v )
									}
								/>
							</div>
						</>
					) }
				</Section>

				<Section
					title={ __(
						'Layers shown to visitors',
						'clouds-and-spaceships'
					) }
				>
					<CheckboxControl
						label={ __( 'Areas', 'clouds-and-spaceships' ) }
						checked={ settings.showAreas }
						onChange={ ( v ) => set( 'showAreas', v ) }
					/>
					<CheckboxControl
						label={ __( 'Objects', 'clouds-and-spaceships' ) }
						checked={ settings.showObjects }
						onChange={ ( v ) => set( 'showObjects', v ) }
					/>
					<CheckboxControl
						label={ __( 'Labels', 'clouds-and-spaceships' ) }
						checked={ settings.showLabels }
						onChange={ ( v ) => set( 'showLabels', v ) }
					/>
					<p className="clouansp-help">
						{ __(
							'Sets the starting state. Visitors can switch layers on the map.',
							'clouds-and-spaceships'
						) }
					</p>
				</Section>
				{ isNew && (
					<div className="clouansp-panel__note">
						<Callout tone="info">
							{ __(
								'Save the map once to add objects, areas, labels and stories.',
								'clouds-and-spaceships'
							) }
						</Callout>
					</div>
				) }
			</SidePanel>

			<Stage
				hintIcon="info"
				hint={
					isNew
						? __(
								'Next: add a base image, then save the map to unlock the other modes.',
								'clouds-and-spaceships'
						  )
						: __(
								'Live preview of the empty map. Visitors see the changes once you save the map.',
								'clouds-and-spaceships'
						  )
				}
			>
				<SettingsCanvas
					settings={ settings }
					overlay={
						isNew &&
						! settings.imageId && (
							<BaseImageCard
								title={ BASE_IMAGE_TITLE }
								onSelect={ setBaseImage }
							/>
						)
					}
				/>
			</Stage>
		</>
	);
}
