import { Button, RangeControl } from '@wordpress/components';
import {
	arrowDown,
	arrowLeft,
	arrowRight,
	arrowUp,
	image as imageIcon,
	lineSolid,
	positionCenter,
} from '@wordpress/icons';
import { __ } from '@wordpress/i18n';
import ColorField from '../../../../shared/admin/ColorField';
import ImageField from '../../../../shared/admin/ImageField';
import NumberField from '../../../../shared/admin/NumberField';
import SegmentedControl from '../../../../shared/admin/SegmentedControl';
import { circleIcon } from '../../../../shared/admin/icons';
import type { MarkerType, NodeMarkerType } from '../../../types';

interface MarkerValues< T extends MarkerType | NodeMarkerType = MarkerType > {
	markerType: T;
	markerColor: string;
	markerSize: number;
	markerIconId: number | null;
	markerIconUrl: string;
	markerIconOffsetX: number;
	markerIconOffsetY: number;
}

interface Props< T extends MarkerType | NodeMarkerType >
	extends MarkerValues< T > {
	/** Adds an "inherit" choice — used by paths, which defer to the story. */
	allowInherit?: boolean;
	onChange: ( updates: Partial< MarkerValues< T > > ) => void;
}

const PRESETS = [
	{
		label: __( 'Top', 'clouds-and-spaceships' ),
		icon: arrowUp,
		x: 0,
		y: -30,
	},
	{
		label: __( 'Bottom', 'clouds-and-spaceships' ),
		icon: arrowDown,
		x: 0,
		y: 30,
	},
	{
		label: __( 'Left', 'clouds-and-spaceships' ),
		icon: arrowLeft,
		x: -30,
		y: 0,
	},
	{
		label: __( 'Right', 'clouds-and-spaceships' ),
		icon: arrowRight,
		x: 30,
		y: 0,
	},
	{
		label: __( 'Center', 'clouds-and-spaceships' ),
		icon: positionCenter,
		x: 0,
		y: 0,
	},
];

/** The marker types as segments, shared with the node dialog. */
export const MARKER_TYPE_OPTIONS = [
	{
		value: 'inherit' as const,
		label: __( 'Inherit', 'clouds-and-spaceships' ),
		icon: lineSolid,
	},
	{
		value: 'ring' as const,
		label: __( 'Ring', 'clouds-and-spaceships' ),
		icon: circleIcon,
	},
	{
		value: 'icon' as const,
		label: __( 'Icon', 'clouds-and-spaceships' ),
		icon: imageIcon,
	},
];

export default function MarkerControls<
	T extends MarkerType | NodeMarkerType = MarkerType,
>( {
	markerType,
	markerColor,
	markerSize,
	markerIconId,
	markerIconUrl,
	markerIconOffsetX,
	markerIconOffsetY,
	allowInherit = false,
	onChange,
}: Props< T > ) {
	const px = __( 'px', 'clouds-and-spaceships' );

	return (
		<div className="clouansp-fields">
			<SegmentedControl< NodeMarkerType >
				label={ __( 'Marker type', 'clouds-and-spaceships' ) }
				hideLabelFromVision
				value={ markerType }
				options={ MARKER_TYPE_OPTIONS.filter(
					( option ) => allowInherit || option.value !== 'inherit'
				) }
				onChange={ ( v ) => onChange( { markerType: v as T } ) }
			/>

			<ColorField
				label={ __( 'Color', 'clouds-and-spaceships' ) }
				value={ markerColor }
				onChange={ ( v ) => onChange( { markerColor: v } ) }
			/>
			<RangeControl
				__next40pxDefaultSize
				label={
					markerType === 'icon'
						? __( 'Icon size (px)', 'clouds-and-spaceships' )
						: __( 'Ring size (px)', 'clouds-and-spaceships' )
				}
				min={ 1 }
				max={ 30 }
				step={ 1 }
				withInputField
				value={ markerSize }
				onChange={ ( v ) => onChange( { markerSize: v ?? 5 } ) }
			/>

			{ markerType === 'icon' && (
				<>
					<ImageField
						imageId={ markerIconId ?? 0 }
						imageUrl={ markerIconUrl }
						label={ __( 'Icon image', 'clouds-and-spaceships' ) }
						title={ __(
							'Select marker icon',
							'clouds-and-spaceships'
						) }
						onChange={ ( att ) =>
							onChange( {
								markerIconId: att ? att.id : null,
								markerIconUrl: att ? att.url : '',
							} )
						}
					/>
					<div
						className="clouansp-presets"
						role="group"
						aria-label={ __(
							'Position on the node',
							'clouds-and-spaceships'
						) }
					>
						<span className="clouansp-presets__label">
							{ __(
								'Position on the node',
								'clouds-and-spaceships'
							) }
						</span>
						{ PRESETS.map( ( preset ) => (
							<Button
								key={ preset.label }
								size="compact"
								icon={ preset.icon }
								label={ preset.label }
								isPressed={
									markerIconOffsetX === preset.x &&
									markerIconOffsetY === preset.y
								}
								onClick={ () =>
									onChange( {
										markerIconOffsetX: preset.x,
										markerIconOffsetY: preset.y,
									} )
								}
							/>
						) ) }
					</div>
					<div className="clouansp-half">
						<NumberField
							label={ __( 'Offset X', 'clouds-and-spaceships' ) }
							unit={ px }
							min={ -100 }
							max={ 100 }
							step={ 1 }
							value={ markerIconOffsetX }
							onChange={ ( v ) =>
								onChange( {
									markerIconOffsetX: parseFloat( v ) || 0,
								} )
							}
						/>
					</div>
					<div className="clouansp-half">
						<NumberField
							label={ __( 'Offset Y', 'clouds-and-spaceships' ) }
							unit={ px }
							min={ -100 }
							max={ 100 }
							step={ 1 }
							value={ markerIconOffsetY }
							onChange={ ( v ) =>
								onChange( {
									markerIconOffsetY: parseFloat( v ) || 0,
								} )
							}
						/>
					</div>
				</>
			) }
		</div>
	);
}
