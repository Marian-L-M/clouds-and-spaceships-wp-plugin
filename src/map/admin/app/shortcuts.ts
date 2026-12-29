import { __ } from '@wordpress/i18n';
import {
	KEY,
	VIEW_SHORTCUTS,
	type ShortcutGroup,
} from '../../../shared/admin/Shortcuts';

// What useCanvasKeyboard.ts, usePickupDrag.ts, AreasCanvas.tsx and
// HierarchyCanvas.tsx react to, for the shortcuts dialog. Regions have fewer:
// they cannot be copied, moved as a whole or stepped through with Tab.

type Item = ShortcutGroup[ 'items' ][ number ];

const PICK_UP: Item = [
	__( 'Pick up, then place', 'clouds-and-spaceships' ),
	KEY.click,
	KEY.enter,
];
const CANCEL: Item = [
	__( 'Cancel or deselect', 'clouds-and-spaceships' ),
	KEY.esc,
];
const MOVE: Item[] = [
	[
		__( 'Move by 1 px', 'clouds-and-spaceships' ),
		KEY.left,
		KEY.up,
		KEY.down,
		KEY.right,
	],
	[
		__( 'Move by 10 px', 'clouds-and-spaceships' ),
		KEY.shift,
		KEY.arrow,
	],
];
const EDIT: Item[] = [
	[ __( 'Copy', 'clouds-and-spaceships' ), KEY.ctrl, 'C' ],
	[ __( 'Paste', 'clouds-and-spaceships' ), KEY.ctrl, 'V' ],
	[ __( 'Duplicate', 'clouds-and-spaceships' ), KEY.ctrl, 'D' ],
	[ __( 'Delete the selection', 'clouds-and-spaceships' ), KEY.delete ],
];
const ADD_NODE: Item = [
	__( 'Add a node on empty canvas', 'clouds-and-spaceships' ),
	KEY.click,
];
const REMOVE_NODE: Item = [
	__( 'Remove the selected node', 'clouds-and-spaceships' ),
	KEY.delete,
];

/** Objects and labels. */
export const POINT_SHORTCUTS: ShortcutGroup[] = [
	{
		title: __( 'Selected item', 'clouds-and-spaceships' ),
		items: [ PICK_UP, CANCEL, ...MOVE, ...EDIT ],
	},
	VIEW_SHORTCUTS,
];

export const AREA_SHORTCUTS: ShortcutGroup[] = [
	{
		title: __( 'Selected area', 'clouds-and-spaceships' ),
		items: [
			[ __( 'Select', 'clouds-and-spaceships' ), KEY.click ],
			CANCEL,
			...MOVE,
			...EDIT,
		],
	},
	{
		title: __( 'Nodes of the area', 'clouds-and-spaceships' ),
		items: [
			PICK_UP,
			[ __( 'Select next node', 'clouds-and-spaceships' ), KEY.tab ],
			[
				__( 'Select previous node', 'clouds-and-spaceships' ),
				KEY.shift,
				KEY.tab,
			],
			[
				__( 'Move the selected node', 'clouds-and-spaceships' ),
				KEY.arrow,
			],
			REMOVE_NODE,
			ADD_NODE,
		],
	},
	VIEW_SHORTCUTS,
];

export const REGION_SHORTCUTS: ShortcutGroup[] = [
	{
		title: __( 'Selected region', 'clouds-and-spaceships' ),
		items: [
			[ __( 'Select', 'clouds-and-spaceships' ), KEY.click ],
			[
				__( 'Pick up a node, then place it', 'clouds-and-spaceships' ),
				KEY.click,
				KEY.enter,
			],
			[
				__( 'Remove the picked-up node', 'clouds-and-spaceships' ),
				KEY.delete,
			],
			ADD_NODE,
			CANCEL,
		],
	},
	VIEW_SHORTCUTS,
];
