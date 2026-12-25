import { __ } from '@wordpress/i18n';
import {
	KEY,
	VIEW_SHORTCUTS,
	type ShortcutGroup,
} from '../../../shared/admin/Shortcuts';

/** What StoryStage.tsx and StoryCanvas.tsx react to, for the dialog. */
export const STORY_SHORTCUTS: ShortcutGroup[] = [
	{
		title: __( 'Nodes', 'clouds-and-spaceships' ),
		items: [
			[ __( 'Select', 'clouds-and-spaceships' ), KEY.click ],
			[ __( 'Move', 'clouds-and-spaceships' ), KEY.drag ],
			[
				__( 'Move the selected node there', 'clouds-and-spaceships' ),
				KEY.click,
			],
			[
				__( 'Edit the selected node', 'clouds-and-spaceships' ),
				KEY.enter,
			],
			[
				__( 'Delete the selected node', 'clouds-and-spaceships' ),
				KEY.delete,
			],
			[ __( 'Deselect', 'clouds-and-spaceships' ), KEY.esc ],
		],
	},
	{
		title: __( 'Connections', 'clouds-and-spaceships' ),
		items: [
			[ __( 'Style a connection', 'clouds-and-spaceships' ), KEY.click ],
			[
				__( 'Finish connecting', 'clouds-and-spaceships' ),
				KEY.enter,
				KEY.esc,
			],
			[ __( 'Back to selecting', 'clouds-and-spaceships' ), KEY.esc ],
		],
	},
	VIEW_SHORTCUTS,
];
