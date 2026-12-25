import { mapMarker } from '@wordpress/icons';
import type { JSX } from 'react';
import {
	circleIcon,
	curveIcon,
	diamondIcon,
	polygonIcon,
	rectangleIcon,
	symbolIcon,
	textIcon,
} from '../../../../shared/admin/icons';
import type {
	LabelPlacement,
	ObjectDisplayMode,
	ShapeType,
} from '../../../choices';

/** One icon per entry of the choice lists in choices.ts. */
export const OBJECT_MODE_ICONS: Record< ObjectDisplayMode, JSX.Element > = {
	round: circleIcon,
	square: rectangleIcon,
	diamond: diamondIcon,
	icon: symbolIcon,
	text: textIcon,
};

export const SHAPE_ICONS: Record< ShapeType, JSX.Element > = {
	POLYGON: polygonIcon,
	RECTANGLE: rectangleIcon,
	BEZIER: curveIcon,
	CIRCLE: circleIcon,
};

export const LABEL_ICONS: Record< LabelPlacement, JSX.Element > = {
	centered: textIcon,
	indicator: mapMarker,
};
