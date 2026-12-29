// Geometry, drawing, and hit-testing of labels live in
// src/shared/map-geometry.ts so the editor and the frontend map block render
// them identically.
export {
	measureLabelBox,
	traceRoundedRect,
	drawLabelShape,
	findLabelPartAtPoint,
} from '../../shared/map-geometry';
export type { LabelPart, LabelHit } from '../../shared/map-geometry';
