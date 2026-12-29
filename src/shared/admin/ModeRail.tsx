import {
	DropdownMenu,
	Icon,
	MenuGroup,
	MenuItem,
	Tooltip,
} from '@wordpress/components';
import { useRef } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { check, chevronDown } from '@wordpress/icons';
import type { ReactElement } from 'react';

export interface Mode< T extends string > {
	id: T;
	label: string;
	icon: ReactElement;
	/** Why the mode cannot be opened yet. */
	disabledReason?: string;
}

interface Props< T extends string > {
	modes: Mode< T >[];
	activeMode: T;
	onChange: ( mode: T ) => void;
	/** Accessible name, e.g. "Story editor modes". */
	label: string;
}

/** Ties the tab to the panel it opens; only the active mode is rendered. */
export const MODE_PANEL_ID = 'clouansp-mode-panel';
export const modeTabId = ( mode: string ) => `clouansp-mode-tab-${ mode }`;

/**
 * The modes of an editor, one below the other at the start of the page. Arrow
 * keys move the focus, Enter or Space opens the mode. On narrow screens the
 * same modes are a dropdown menu; the stylesheet shows one of the two.
 *
 * @param {Object}   props
 * @param {Array}    props.modes
 * @param {string}   props.activeMode
 * @param {Function} props.onChange
 * @param {string}   props.label
 */
export default function ModeRail< T extends string >( {
	modes,
	activeMode,
	onChange,
	label,
}: Props< T > ) {
	const rail = useRef< HTMLDivElement >( null );
	const active = modes.find( ( m ) => m.id === activeMode ) ?? modes[ 0 ];

	function open( mode: Mode< T > ) {
		if ( ! mode.disabledReason && mode.id !== activeMode ) {
			onChange( mode.id );
		}
	}

	function handleKeyDown( e: React.KeyboardEvent ) {
		const tabs = [
			...rail.current!.querySelectorAll< HTMLElement >( '[role="tab"]' ),
		];
		const current = tabs.indexOf(
			( e.target as HTMLElement ).closest( '[role="tab"]' ) as HTMLElement
		);
		const next = {
			ArrowDown: ( current + 1 ) % tabs.length,
			ArrowUp: ( current - 1 + tabs.length ) % tabs.length,
			Home: 0,
			End: tabs.length - 1,
		}[ e.key ];
		if ( next !== undefined ) {
			e.preventDefault();
			tabs[ next ].focus();
		}
	}

	return (
		<>
			<div
				ref={ rail }
				className="clouansp-rail"
				role="tablist"
				aria-orientation="vertical"
				aria-label={ label }
				onKeyDown={ handleKeyDown }
				tabIndex={ -1 }
			>
				{ modes.map( ( mode ) => {
					const tab = (
						<button
							key={ mode.id }
							type="button"
							id={ modeTabId( mode.id ) }
							className="clouansp-rail__tab"
							role="tab"
							aria-selected={ mode === active }
							aria-disabled={ !! mode.disabledReason }
							aria-controls={
								mode === active ? MODE_PANEL_ID : undefined
							}
							tabIndex={ mode === active ? 0 : -1 }
							onClick={ () => open( mode ) }
						>
							<Icon icon={ mode.icon } size={ 24 } />
							<span>{ mode.label }</span>
						</button>
					);
					return mode.disabledReason ? (
						<Tooltip
							key={ mode.id }
							text={ mode.disabledReason }
							placement="right"
						>
							{ tab }
						</Tooltip>
					) : (
						tab
					);
				} ) }
			</div>

			<div className="clouansp-mode-menu">
				<DropdownMenu
					icon={ active.icon }
					text={ active.label }
					label={ sprintf(
						/* translators: 1: "Map editor modes" or "Story editor modes", 2: the current mode, e.g. "Settings". */
						__( '%1$s: %2$s', 'clouds-and-spaceships' ),
						label,
						active.label
					) }
					toggleProps={ {
						showTooltip: false,
						variant: 'secondary',
						children: <Icon icon={ chevronDown } size={ 24 } />,
					} }
				>
					{ ( { onClose } ) => (
						<MenuGroup label={ label }>
							{ modes.map( ( mode ) => (
								<MenuItem
									key={ mode.id }
									role="menuitemradio"
									isSelected={ mode === active }
									icon={ mode === active ? check : null }
									disabled={ !! mode.disabledReason }
									info={ mode.disabledReason }
									onClick={ () => {
										onClose();
										open( mode );
									} }
								>
									{ mode.label }
								</MenuItem>
							) ) }
						</MenuGroup>
					) }
				</DropdownMenu>
			</div>
		</>
	);
}
