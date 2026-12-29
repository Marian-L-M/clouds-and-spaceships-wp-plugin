import { loadImage } from './utils';
import type { DrawState, MapSettings, CanvasPoint } from '../types';

async function drawMapCanvas(
	canvasEl: HTMLCanvasElement,
	state: DrawState,
): Promise<void> {
	const ctx    = canvasEl.getContext( '2d' )!;
	const width  = state.width;
	const height = Math.round( width / state.aspectRatio );

	canvasEl.width  = width;
	canvasEl.height = height;
	ctx.clearRect( 0, 0, width, height );

	if ( state.bgType === 'image' ) {
		const bgImg = await loadImage( state.bgImageUrl );
		if ( bgImg ) {
			const scale = Math.max( width / bgImg.naturalWidth, height / bgImg.naturalHeight );
			const drawW = bgImg.naturalWidth  * scale;
			const drawH = bgImg.naturalHeight * scale;
			ctx.drawImage( bgImg, ( width - drawW ) / 2, ( height - drawH ) / 2, drawW, drawH );
		} else {
			ctx.fillStyle = '#888';
			ctx.fillRect( 0, 0, width, height );
		}
	} else {
		ctx.fillStyle = state.bgColor;
		ctx.fillRect( 0, 0, width, height );
	}

	const mapImg = await loadImage( state.imgUrl );
	if ( mapImg ) {
		const drawW = width  * state.imageW;
		const drawH = drawW * ( mapImg.naturalHeight / mapImg.naturalWidth );
		ctx.drawImage( mapImg, width * state.imageX, height * state.imageY, drawW, drawH );
	}
}

interface Painter {
	started: number;
	shown: number;
	/** Hidden canvas of the last drawing, to use again. */
	spare: HTMLCanvasElement | null;
}

const painters = new WeakMap< HTMLCanvasElement, Painter >();

/**
 * Draws the map, and what `drawItems` puts on it. This happens on a hidden
 * canvas that is shown once it is complete: pictures load in between, and two
 * drawings that overlap in time would end up on top of each other.
 */
export async function paintMap(
	canvas: HTMLCanvasElement,
	state: DrawState,
	drawItems?: (
		ctx: CanvasRenderingContext2D,
		W: number,
		H: number
	) => void | Promise< void >
): Promise< void > {
	const painter = painters.get( canvas ) ?? {
		started: 0,
		shown: 0,
		spare: null,
	};
	painters.set( canvas, painter );
	const turn = ++painter.started;

	// The layout needs the size before the pictures are there.
	const height = Math.round( state.width / state.aspectRatio );
	if ( canvas.width !== state.width || canvas.height !== height ) {
		canvas.width = state.width;
		canvas.height = height;
	}

	const buffer = painter.spare ?? document.createElement( 'canvas' );
	painter.spare = null;
	await drawMapCanvas( buffer, state );
	await drawItems?.( buffer.getContext( '2d' )!, buffer.width, buffer.height );

	// One that started later may have been faster.
	if ( turn > painter.shown ) {
		painter.shown = turn;
		const ctx = canvas.getContext( '2d' )!;
		ctx.clearRect( 0, 0, canvas.width, canvas.height );
		ctx.drawImage( buffer, 0, 0 );
	}
	painter.spare = buffer;
}

export function getCanvasCoords(
	canvas: HTMLCanvasElement,
	event: MouseEvent,
): CanvasPoint {
	const rect = canvas.getBoundingClientRect();
	return {
		x: Math.round( ( event.clientX - rect.left ) * ( canvas.width  / rect.width ) ),
		y: Math.round( ( event.clientY - rect.top )  * ( canvas.height / rect.height ) ),
	};
}

export function settingsToDrawState( s: MapSettings ): DrawState {
	return {
		width:       s.width,
		aspectRatio: s.aspectRatio,
		bgType:      s.bgType,
		bgColor:     s.bgColor,
		bgImageUrl:  s.bgImageUrl,
		imgUrl:      s.imageUrl,
		imageX:      s.imageX,
		imageY:      s.imageY,
		imageW:      s.imageW,
	};
}
