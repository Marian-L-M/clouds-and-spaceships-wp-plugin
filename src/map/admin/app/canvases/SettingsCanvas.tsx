import { useRef, useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { ReactNode } from 'react';
import { paintMap, settingsToDrawState } from '../../canvas';
import CanvasZoomWrap from '../../../../shared/admin/CanvasZoomWrap';
import type { MapSettings } from '../../../types';

interface Props {
	settings: MapSettings;
	/** Floats on the canvas. */
	overlay?: ReactNode;
}

export default function SettingsCanvas( { settings, overlay }: Props ) {
	const canvasRef = useRef< HTMLCanvasElement >( null );

	useEffect( () => {
		const canvas = canvasRef.current;
		if ( ! canvas ) {
			return;
		}
		void paintMap( canvas, settingsToDrawState( settings ) );
	}, [
		settings.width,
		settings.aspectRatio,
		settings.bgType,
		settings.bgColor,
		settings.bgImageUrl,
		settings.imageUrl,
		settings.imageX,
		settings.imageY,
		settings.imageW,
	] );

	return (
		<CanvasZoomWrap
			label={ __( 'Preview of the map', 'clouds-and-spaceships' ) }
			overlay={ overlay }
		>
			<canvas ref={ canvasRef } />
		</CanvasZoomWrap>
	);
}
