import { __ } from '@wordpress/i18n';
import {
	collectObjectPayload,
	defaultObjectFormData,
	objectCanvasStylesFromForm,
} from './forms/ObjectForm';
import { collectLabelPayload, defaultLabelFormData } from './forms/LabelForm';
import { defaultAreaFormData } from './forms/AreaForm';
import { defaultHierarchyFormData } from './forms/HierarchyRegionForm';
import { iconLibraryCache } from '../icons';
import type { Item } from './useItems';
import type {
	AreaFormData,
	HierarchyFormData,
	HierarchyRegion,
	InfoboxFormFields,
	LabelFormData,
	MapArea,
	MapLabel,
	MapObject,
	ObjectFormData,
} from '../../types';

/**
 * What the editor has to know about objects, areas, labels and regions to
 * treat them alike: where they are stored, and how a row, its form and the
 * request body translate into each other.
 */
export interface ItemKind< T extends Item, F > {
	/** Last part of the REST routes, and the start of the save keys. */
	route: string;
	text: {
		kind: string;
		save: string;
		confirmDelete: string;
		loadFailed: string;
		addFailed: string;
		saveFailed: string;
		deleteFailed: string;
	};
	title: ( item: T ) => string;
	toForm: ( item: T ) => F;
	/** What the canvas can change while the form is open. */
	live: ( keyof T )[];
	/** Only for display; the server does not send it back. */
	displayOnly: ( keyof F )[];
	/** Everything a save sends. `item` has what the form does not show. */
	toPayload: ( form: F, item: T ) => object;
	/** The form as the canvas draws it. `stored` is missing for a draft. */
	toPreview: ( form: F, stored?: T ) => Partial< T >;
	/** Why the form cannot be saved as it is. `others` are the other rows. */
	problem?: ( form: F, others: T[] ) => string;
}

export function pick< T extends object, K extends keyof T >(
	source: T,
	keys: K[]
): Pick< T, K > {
	return Object.fromEntries(
		keys.map( ( key ) => [ key, source[ key ] ] )
	) as Pick< T, K >;
}

function infoboxPreview( form: InfoboxFormFields ) {
	return {
		infobox_source: form.infobox_source,
		linked_post_id: form.linked_post_id,
		infobox_data: {
			title: form.infobox_title,
			description: form.infobox_description,
			image_id: form.infobox_image_id,
		},
	};
}

export const OBJECTS: ItemKind< MapObject, ObjectFormData > = {
	route: 'objects',
	text: {
		kind: __( 'Object', 'clouds-and-spaceships' ),
		save: __( 'Save object', 'clouds-and-spaceships' ),
		confirmDelete: __( 'Delete this object?', 'clouds-and-spaceships' ),
		loadFailed: __(
			'The objects could not be loaded.',
			'clouds-and-spaceships'
		),
		addFailed: __(
			'The object could not be added.',
			'clouds-and-spaceships'
		),
		saveFailed: __(
			'The object could not be saved.',
			'clouds-and-spaceships'
		),
		deleteFailed: __(
			'The object could not be deleted.',
			'clouds-and-spaceships'
		),
	},
	title: ( item ) =>
		item.title || __( '(no title)', 'clouds-and-spaceships' ),
	toForm: ( item ) => defaultObjectFormData( item, null, null ),
	live: [ 'x', 'y' ],
	displayOnly: [ 'infobox_image_url', 'linked_post_label', 'icon_image_url' ],
	toPayload: collectObjectPayload,
	toPreview( form ) {
		const isSvg = form.icon_source !== 'image';
		const iconId = isSvg
			? form.icon_image_id_svg || 0
			: form.icon_image_id_custom || 0;
		return {
			title: form.title,
			type: form.type,
			x: form.x,
			y: form.y,
			object_time: form.object_time,
			icon_image_id: iconId || null,
			// The canvas draws from the URL, not the ID, so a newly picked
			// icon needs one straight away. The library holds only SVGs; a
			// custom image clears the mime so it takes the bitmap path.
			icon_url: isSvg
				? iconLibraryCache?.find( ( i ) => i.id === iconId )?.url ?? ''
				: form.icon_image_url,
			icon_mime: isSvg ? 'image/svg+xml' : '',
			...infoboxPreview( form ),
			canvas_styles: objectCanvasStylesFromForm( form ),
		};
	},
};

export const LABELS: ItemKind< MapLabel, LabelFormData > = {
	route: 'labels',
	text: {
		kind: __( 'Label', 'clouds-and-spaceships' ),
		save: __( 'Save label', 'clouds-and-spaceships' ),
		confirmDelete: __( 'Delete this label?', 'clouds-and-spaceships' ),
		loadFailed: __(
			'The labels could not be loaded.',
			'clouds-and-spaceships'
		),
		addFailed: __(
			'The label could not be added.',
			'clouds-and-spaceships'
		),
		saveFailed: __(
			'The label could not be saved.',
			'clouds-and-spaceships'
		),
		deleteFailed: __(
			'The label could not be deleted.',
			'clouds-and-spaceships'
		),
	},
	title: ( item ) =>
		item.text || __( '(empty label)', 'clouds-and-spaceships' ),
	toForm: ( item ) => defaultLabelFormData( item, null, null ),
	live: [ 'x', 'y', 'offset_x', 'offset_y' ],
	displayOnly: [ 'infobox_image_url', 'linked_post_label' ],
	toPayload: collectLabelPayload,
	toPreview: ( form ) => ( {
		text: form.text,
		placement: form.placement,
		x: form.x,
		y: form.y,
		offset_x: form.offset_x,
		offset_y: form.offset_y,
		...infoboxPreview( form ),
		canvas_styles: {
			bgColor: form.style_bg,
			borderColor: form.style_border,
			textColor: form.style_text_color,
			fontSize: form.style_font_size,
		},
	} ),
};

export const AREAS: ItemKind< MapArea, AreaFormData > = {
	route: 'areas',
	text: {
		kind: __( 'Area', 'clouds-and-spaceships' ),
		save: __( 'Save area', 'clouds-and-spaceships' ),
		confirmDelete: __( 'Delete this area?', 'clouds-and-spaceships' ),
		loadFailed: __(
			'The areas could not be loaded.',
			'clouds-and-spaceships'
		),
		addFailed: __(
			'The area could not be added.',
			'clouds-and-spaceships'
		),
		saveFailed: __(
			'The area could not be saved.',
			'clouds-and-spaceships'
		),
		deleteFailed: __(
			'The area could not be deleted.',
			'clouds-and-spaceships'
		),
	},
	title: ( item ) =>
		item.title || __( '(no title)', 'clouds-and-spaceships' ),
	toForm: ( item ) => defaultAreaFormData( item ),
	live: [ 'nodes', 'shape_type' ],
	displayOnly: [ 'infobox_image_url', 'linked_post_label' ],
	toPayload( form, item ) {
		const { infobox_image_url, linked_post_label, ...fields } = form;
		return {
			...fields,
			shape_type: item.shape_type || 'POLYGON',
			nodes: JSON.stringify( item.nodes || [] ),
		};
	},
	// Without the shape: switching it also changes the nodes.
	toPreview: ( form ) => ( {
		title: form.title,
		type: form.type,
		object_time: form.object_time,
		...infoboxPreview( form ),
		canvas_styles: {
			fill: form.style_fill,
			stroke: form.style_stroke,
			strokeWidth: form.style_stroke_width,
			labelHidden: form.style_label_hidden,
			labelFontFamily: form.style_label_font_family,
			labelFontSize: form.style_label_font_size,
			labelColor: form.style_label_color,
		},
	} ),
};

export const REGIONS: ItemKind< HierarchyRegion, HierarchyFormData > = {
	route: 'hierarchy',
	text: {
		kind: __( 'Child map region', 'clouds-and-spaceships' ),
		save: __( 'Save region', 'clouds-and-spaceships' ),
		confirmDelete: __( 'Delete this region?', 'clouds-and-spaceships' ),
		loadFailed: __(
			'The child maps could not be loaded.',
			'clouds-and-spaceships'
		),
		addFailed: __(
			'The region could not be added.',
			'clouds-and-spaceships'
		),
		saveFailed: __(
			'The region could not be saved.',
			'clouds-and-spaceships'
		),
		deleteFailed: __(
			'The region could not be deleted.',
			'clouds-and-spaceships'
		),
	},
	title: ( item ) =>
		item.child_map_title || __( 'New region', 'clouds-and-spaceships' ),
	toForm: ( item ) => defaultHierarchyFormData( item ),
	live: [ 'nodes', 'shape_type' ],
	displayOnly: [ 'child_map_label' ],
	// All form fields go along: one that is missing falls back to its REST
	// default, so a hand-written list would silently reset new fields.
	toPayload( form, item ) {
		const { child_map_label, ...fields } = form;
		return {
			...fields,
			shape_type: item.shape_type || 'POLYGON',
			nodes: JSON.stringify( item.nodes ),
		};
	},
	toPreview: ( form, stored ) => ( {
		child_map_id: form.child_map_id,
		// The label on the canvas falls back to this, so picking another
		// child map renames the shape right away.
		child_map_title: form.child_map_label,
		// The card shows these. For a map that was just picked, the server
		// delivers them with the save.
		...( stored?.child_map_id === form.child_map_id
			? pick( stored, [ 'child_map_excerpt', 'child_map_thumbnail' ] )
			: { child_map_excerpt: '', child_map_thumbnail: '' } ),
		title_override: form.title_override,
		description_override: form.description_override,
		canvas_styles: {
			fill: form.style_fill,
			stroke: form.style_stroke,
			strokeWidth: form.style_stroke_width,
			labelHidden: form.style_label_hidden,
			labelFontFamily: form.style_label_font_family,
			labelFontSize: form.style_label_font_size,
			labelColor: form.style_label_color,
			tipBgColor: form.style_tip_bg,
			tipBorderColor: form.style_tip_border,
			tipTextColor: form.style_tip_text,
		},
	} ),
	problem( form, others ) {
		if ( ! form.child_map_id ) {
			return __(
				'Select a child map before saving.',
				'clouds-and-spaceships'
			);
		}
		return others.some( ( o ) => o.child_map_id === form.child_map_id )
			? __(
					'This child map already has a region on this map.',
					'clouds-and-spaceships'
			  )
			: '';
	},
};
