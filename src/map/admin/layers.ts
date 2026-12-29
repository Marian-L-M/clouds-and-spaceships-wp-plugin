import { drawAreaShape } from './areas';
import { drawLabelShape } from './labels';
import { drawObjectMarker } from './objects';
import type { MapArea, MapLabel, MapObject } from '../types';

/** What lies on the map. Leave out the layers that are not to be drawn. */
export interface MapLayers {
	areas?: MapArea[];
	objects?: MapObject[];
	labels?: MapLabel[];
}

const DIMMED = 0.35;

/**
 * Draws layers in the order visitors see them.
 * @param ctx
 * @param root0
 * @param root0.areas
 * @param root0.objects
 * @param root0.labels
 */
export async function drawLayers(
	ctx: CanvasRenderingContext2D,
	{ areas = [], objects = [], labels = [] }: MapLayers
): Promise< void > {
	const { width, height } = ctx.canvas;
	for ( const area of areas ) {
		drawAreaShape( ctx, area, width, height, false, null, null );
	}
	for ( const object of objects ) {
		await drawObjectMarker( ctx, object, false );
	}
	for ( const label of labels ) {
		// Visitors do not see labels without text.
		if ( label.text ) {
			drawLabelShape( ctx, label );
		}
	}
}

/**
 * The layers of the other modes: faint, for orientation.
 * @param ctx
 * @param layers
 */
export async function drawDimmedLayers(
	ctx: CanvasRenderingContext2D,
	layers: MapLayers
): Promise< void > {
	ctx.save();
	ctx.globalAlpha = DIMMED;
	await drawLayers( ctx, layers );
	ctx.restore();
}
