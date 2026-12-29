import { Circle, Path, Rect, SVG } from '@wordpress/components';

/**
 * Icons the @wordpress/icons set has no match for: canvas shapes, and the
 * editor modes that are about them. Same 24px grid and line weight as that
 * set. The child elements carry `fill="none"` because Button fills its icon
 * with the text color.
 */
const line = {
	fill: 'none',
	stroke: 'currentColor',
	strokeWidth: 1.5,
} as const;

export const circleIcon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Circle cx="12" cy="12" r="6.25" { ...line } />
	</SVG>
);

export const rectangleIcon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Rect x="5.75" y="7.25" width="12.5" height="9.5" { ...line } />
	</SVG>
);

export const diamondIcon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Path d="M12 5.25 18.75 12 12 18.75 5.25 12Z" { ...line } />
	</SVG>
);

export const symbolIcon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Path d="M14.25 6 20.25 12 14.25 18 8.25 12Z" { ...line } />
		<Path d="M9.75 6 3.75 12 9.75 18" { ...line } />
	</SVG>
);

export const textIcon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Path d="M4.5 5.75h7M8 5.75v8M11.5 13.25H19M4.5 18.25H19" { ...line } />
	</SVG>
);

export const polygonIcon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Path d="m12 4.75 7.25 5.4-2.8 8.6h-8.9l-2.8-8.6Z" { ...line } />
	</SVG>
);

export const curveIcon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Path
			d="M6.5 16.75c6 0 1.5-9.5 9.5-9.5"
			{ ...line }
			strokeLinecap="round"
		/>
		<Circle cx="5.25" cy="16.75" r="1.5" />
		<Circle cx="17.75" cy="7.25" r="1.5" />
	</SVG>
);

export const selectIcon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Circle cx="12" cy="12" r="7.25" { ...line } />
		<Circle cx="12" cy="12" r="3" />
	</SVG>
);

export const layersIcon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Path d="m12 4.75 7.5 4.25-7.5 4.25L4.5 9Z" { ...line } />
		<Path d="m4.5 12.75 7.5 4.25 7.5-4.25" { ...line } />
	</SVG>
);

export const nodesIcon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Circle cx="12" cy="6" r="1.9" { ...line } />
		<Circle cx="6" cy="17" r="1.9" { ...line } />
		<Circle cx="18" cy="17" r="1.9" { ...line } />
		<Path d="m11 7.75-4 7.5M13 7.75l4 7.5" { ...line } />
	</SVG>
);

export const pathIcon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Circle cx="17.5" cy="6.25" r="1.75" { ...line } />
		<Circle cx="6.5" cy="17.75" r="1.75" { ...line } />
		<Path
			d="M15.75 6.25H8.5a2.87 2.87 0 0 0 0 5.75h7a2.87 2.87 0 0 1 0 5.75H8.25"
			{ ...line }
		/>
	</SVG>
);

export const keyboardIcon = (
	<SVG xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
		<Rect x="3.75" y="6.75" width="16.5" height="10.5" { ...line } />
		<Path d="M6.5 10h1.5M10 10h1.5M13.5 10H15M17 10h1M8 14h8" { ...line } />
	</SVG>
);
