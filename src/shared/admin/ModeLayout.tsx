import { Icon } from '@wordpress/components';
import { useEffect, useRef } from '@wordpress/element';
import { info } from '@wordpress/icons';
import type { ReactNode } from 'react';
import { isFocusLost } from './canvasKeys';
import { keyboardIcon } from './icons';
import { MODE_PANEL_ID, modeTabId } from './ModeRail';

/** The canvas names this as its description, so its keys are announced. */
export const HINT_ID = 'clouansp-canvas-hint';

/**
 * What the active mode shows: a side panel and the canvas, or one page.
 *
 * @param {Object}    props
 * @param {string}    props.mode
 * @param {ReactNode} props.children
 */
export function ModeContent( {
	mode,
	children,
}: {
	mode: string;
	children: ReactNode;
} ) {
	return (
		<div
			id={ MODE_PANEL_ID }
			className="clouansp-mode"
			role="tabpanel"
			aria-labelledby={ modeTabId( mode ) }
		>
			{ children }
		</div>
	);
}

// The page has just loaded: its focus belongs to the browser.
let isFirstPanel = true;

interface SidePanelProps {
	title: string;
	/** Number of items, beside the title. */
	count?: number;
	/** Button at the end of the heading row. */
	action?: ReactNode;
	children: ReactNode;
}

/**
 * The column between the modes and the canvas: a heading row, and a body that
 * scrolls on its own.
 *
 * @param {Object}    props
 * @param {string}    props.title
 * @param {number}    props.count
 * @param {ReactNode} props.action
 * @param {ReactNode} props.children
 */
export function SidePanel( {
	title,
	count,
	action,
	children,
}: SidePanelProps ) {
	const heading = useRef< HTMLHeadingElement >( null );

	// Coming back from the details of an item that is gone from the list, the
	// focus has nowhere to return to. (EntityList takes it if it can.)
	useEffect( () => {
		if ( isFocusLost() && ! isFirstPanel ) {
			heading.current?.focus( { preventScroll: true } );
		}
		isFirstPanel = false;
	}, [] );

	return (
		<section className="clouansp-panel" aria-label={ title }>
			<div className="clouansp-panel__header">
				<h2
					ref={ heading }
					className="clouansp-panel__title"
					tabIndex={ -1 }
				>
					{ title }
				</h2>
				{ count !== undefined && (
					<span className="clouansp-panel__count">{ count }</span>
				) }
				{ action }
			</div>
			<div className="clouansp-panel__body">{ children }</div>
		</section>
	);
}

interface StageProps {
	/** One sentence or two on what can be done here, below the canvas. */
	hint: string;
	/** Whether the hint names keys or only informs. */
	hintIcon?: 'keyboard' | 'info';
	/** Link at the end of the hint row. */
	hintAction?: ReactNode;
	children: ReactNode;
}

/**
 * The canvas side of a mode, with the hint row below it.
 *
 * @param {Object}    props
 * @param {string}    props.hint
 * @param {string}    props.hintIcon
 * @param {ReactNode} props.hintAction
 * @param {ReactNode} props.children
 */
export function Stage( {
	hint,
	hintIcon = 'keyboard',
	hintAction,
	children,
}: StageProps ) {
	return (
		<div className="clouansp-stage">
			<div className="clouansp-stage__canvas">{ children }</div>
			<div className="clouansp-stage__hint">
				<Icon
					icon={ hintIcon === 'keyboard' ? keyboardIcon : info }
					size={ 20 }
				/>
				<p id={ HINT_ID }>{ hint }</p>
				{ hintAction }
			</div>
		</div>
	);
}
