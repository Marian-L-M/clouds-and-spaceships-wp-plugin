import wpApiFetch from '@wordpress/api-fetch';
import { createApiFetch } from '../../shared/admin/api';

/** Map-suite REST namespace. */
export const apiFetch = createApiFetch( '/clouansp-map-suite/v1' );

/**
 * Puts a file into the Media Library. This is core's own upload route, so an
 * SVG passes the sanitizer in includes/map/admin/icons.php like any other.
 */
export async function uploadMedia( file: File ): Promise< { id: number; url: string } > {
	const body = new FormData();
	body.append( 'file', file );
	const attachment = await wpApiFetch< { id: number; source_url: string } >( {
		path: '/wp/v2/media',
		method: 'POST',
		body,
	} );
	return { id: attachment.id, url: attachment.source_url };
}

// ── Image cache ───────────────────────────────────────────────────────────────

const imageCache: Record<string, HTMLImageElement> = {};

export function loadImage( url: string ): Promise<HTMLImageElement | null> {
	if ( ! url ) return Promise.resolve( null );
	if ( imageCache[ url ] ) return Promise.resolve( imageCache[ url ] );
	return new Promise( ( resolve ) => {
		const img = new Image();
		img.onload  = () => { imageCache[ url ] = img; resolve( img ); };
		img.onerror = () => { resolve( null ); };
		img.src = url;
	} );
}

export async function loadSvgWithColors(
	url: string,
	fill: string | null,
	stroke: string | null,
): Promise<HTMLImageElement | null> {
	const key = `${ url }|${ fill ?? '' }|${ stroke ?? '' }`;
	if ( imageCache[ key ] ) return imageCache[ key ];
	try {
		const resp = await fetch( url, { credentials: 'same-origin' } );
		const text = await resp.text();
		const doc  = new DOMParser().parseFromString( text, 'image/svg+xml' );
		const svg  = doc.documentElement;
		if ( fill )   svg.setAttribute( 'fill',   fill );
		if ( stroke ) svg.setAttribute( 'stroke', stroke );
		const blob    = new Blob( [ new XMLSerializer().serializeToString( doc ) ], { type: 'image/svg+xml' } );
		const blobUrl = URL.createObjectURL( blob );
		return new Promise( ( resolve ) => {
			const img = new Image();
			img.onload  = () => { URL.revokeObjectURL( blobUrl ); imageCache[ key ] = img; resolve( img ); };
			img.onerror = () => { URL.revokeObjectURL( blobUrl ); resolve( null ); };
			img.src = blobUrl;
		} );
	} catch { return null; }
}
