import { __ } from '@wordpress/i18n';
import type { LineStyle } from '../../../types';

export const LINE_STYLE_OPTIONS: { value: LineStyle; label: string }[] = [
	{ value: 'solid', label: __( 'Solid', 'clouds-and-spaceships' ) },
	{ value: 'dashed', label: __( 'Dashed', 'clouds-and-spaceships' ) },
	{ value: 'dotted', label: __( 'Dotted', 'clouds-and-spaceships' ) },
];
