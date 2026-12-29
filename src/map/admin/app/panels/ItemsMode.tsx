import { Button, SearchControl } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { plus } from '@wordpress/icons';
import type { ReactNode } from 'react';
import { SidePanel, Stage } from '../../../../shared/admin/ModeLayout';
import ShortcutsButton, {
	type ShortcutGroup,
} from '../../../../shared/admin/Shortcuts';
import type { LoadState } from '../useMapResource';

interface Props {
	title: string;
	count: number;
	loadState: LoadState;
	addLabel: string;
	onAdd: () => void;
	/** Label of the search field. Leave out for lists that stay short. */
	searchLabel?: string;
	/** The form of the open item, shown in place of the list. */
	details: ReactNode;
	hint: string;
	/** What the shortcuts dialog lists. */
	shortcuts: ShortcutGroup[];
	canvas: ReactNode;
	/** The list. Receives what is typed in the search field. */
	children: ( search: string ) => ReactNode;
}

/**
 * A mode that edits items on the canvas: their list, or the form of the open
 * one, beside the map. The canvas stays in place while the panel changes, and
 * with it a drag, the shortcuts and the scroll position.
 *
 * @param {Object}    props
 * @param {string}    props.title
 * @param {number}    props.count
 * @param {string}    props.loadState
 * @param {string}    props.addLabel
 * @param {Function}  props.onAdd
 * @param {string}    props.searchLabel
 * @param {ReactNode} props.details
 * @param {string}    props.hint
 * @param {Array}     props.shortcuts
 * @param {ReactNode} props.canvas
 * @param {Function}  props.children
 */
export default function ItemsMode( {
	title,
	count,
	loadState,
	addLabel,
	onAdd,
	searchLabel,
	details,
	hint,
	shortcuts,
	canvas,
	children,
}: Props ) {
	const [ search, setSearch ] = useState( '' );

	return (
		<>
			{ details || (
				<SidePanel
					title={ title }
					count={ loadState === 'ready' ? count : undefined }
					action={
						<Button
							variant="primary"
							size="compact"
							icon={ plus }
							onClick={ onAdd }
						>
							{ addLabel }
						</Button>
					}
				>
					{ searchLabel && count > 0 && (
						<div className="clouansp-panel__search">
							<SearchControl
								label={ searchLabel }
								placeholder={ searchLabel }
								value={ search }
								onChange={ setSearch }
								size="compact"
							/>
						</div>
					) }
					{ loadState === 'loading' && (
						<p className="clouansp-list-empty">
							{ __( 'Loading…', 'clouds-and-spaceships' ) }
						</p>
					) }
					{ loadState === 'failed' && (
						<p className="clouansp-list-empty">
							{ __(
								'This list could not be loaded. It may hold items that are missing here.',
								'clouds-and-spaceships'
							) }
						</p>
					) }
					{ ( loadState === 'ready' || count > 0 ) &&
						children( search ) }
				</SidePanel>
			) }
			<Stage
				hint={ hint }
				hintAction={ <ShortcutsButton groups={ shortcuts } /> }
			>
				{ canvas }
			</Stage>
		</>
	);
}
