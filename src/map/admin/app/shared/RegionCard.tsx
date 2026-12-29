import { useLayoutEffect, useRef } from '@wordpress/element';
import type { CSSProperties, RefObject } from 'react';
import { regionLabelText } from '../../../../shared/map-geometry';
import type { HierarchyRegion } from '../../../types';

/** Names the card for the list row that brought it up. */
export const REGION_CARD_ID = 'clouansp-region-card';

/** What the card says; the same precedence as on the published map. */
function cardContent( region: HierarchyRegion ) {
	return {
		thumb: region.child_map_thumbnail,
		title: regionLabelText( region ),
		excerpt: region.description_override || region.child_map_excerpt,
	};
}

export function hasRegionCard( region: HierarchyRegion ): boolean {
	return Object.values( cardContent( region ) ).some( Boolean );
}

/**
 * The card visitors see when they point at a region. At its true size (240px),
 * because the point is to judge the real thing: colors, crop and the clamped
 * excerpt. Mirrors .clouansp-map-hierarchy-tip in src/blocks/map/style.scss;
 * keep the two in step.
 *
 * @param {Object} props
 * @param {Object} props.region
 */
export default function RegionCard( { region }: { region: HierarchyRegion } ) {
	const { thumb, title, excerpt } = cardContent( region );
	const styles = region.canvas_styles;

	return (
		<div
			className="clouansp-hovercard-preview"
			style={
				{
					'--clouansp-tip-bg': styles?.tipBgColor || undefined,
					'--clouansp-tip-border':
						styles?.tipBorderColor || undefined,
					'--clouansp-tip-text': styles?.tipTextColor || undefined,
				} as CSSProperties
			}
		>
			{ thumb && (
				<img
					className="clouansp-hovercard-preview__thumb"
					src={ thumb }
					alt=""
				/>
			) }
			{ title && (
				<strong className="clouansp-hovercard-preview__title">
					{ title }
				</strong>
			) }
			{ excerpt && (
				<p className="clouansp-hovercard-preview__excerpt">
					{ excerpt }
				</p>
			) }
		</div>
	);
}

const GAP = 8;

/**
 * The card on the canvas, below the name of its region, or above it where
 * there is no room.
 *
 * @param {Object} props
 * @param {Object} props.region
 * @param {Object} props.canvasRef
 */
export function RegionCardOnCanvas( {
	region,
	canvasRef,
}: {
	region: HierarchyRegion;
	canvasRef: RefObject< HTMLCanvasElement | null >;
} ) {
	const cardRef = useRef< HTMLDivElement >( null );

	useLayoutEffect( () => {
		const card = cardRef.current;
		const frame = card?.offsetParent;
		if ( ! card || ! frame || ! canvasRef.current ) {
			return;
		}

		function place() {
			const box = frame!.getBoundingClientRect();
			const map = canvasRef.current!.getBoundingClientRect();
			// The first node of a circle is its center.
			const nodes =
				region.shape_type === 'CIRCLE'
					? region.nodes.slice( 0, 1 )
					: region.nodes;
			const middle = ( values: number[] ) =>
				( Math.min( ...values ) + Math.max( ...values ) ) / 2;
			const x =
				map.left +
				middle( nodes.map( ( n ) => n.x ) ) * map.width -
				box.left;
			const y =
				map.top +
				middle( nodes.map( ( n ) => n.y ) ) * map.height -
				box.top;

			const { offsetWidth: w, offsetHeight: h } = card!;
			const left = Math.min( x - w / 2, box.width - w - GAP );
			const below = y + 2 * GAP;
			const top =
				below + h + GAP <= box.height ? below : y - 2 * GAP - h;
			card!.style.left = `${ Math.max( GAP, left ) }px`;
			card!.style.top = `${ Math.max( GAP, top ) }px`;
		}

		place();
		// Zoomed in, the map can move below the card.
		frame.addEventListener( 'scroll', place, true );
		window.addEventListener( 'resize', place );
		return () => {
			frame.removeEventListener( 'scroll', place, true );
			window.removeEventListener( 'resize', place );
		};
	} );

	return (
		<div
			ref={ cardRef }
			id={ REGION_CARD_ID }
			className="clouansp-region-card"
			role="tooltip"
		>
			<RegionCard region={ region } />
		</div>
	);
}
