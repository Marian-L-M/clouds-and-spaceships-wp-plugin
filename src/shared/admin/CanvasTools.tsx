import { Button, Dropdown } from '@wordpress/components';
import type { ReactElement, ReactNode } from 'react';

export interface Tool< T extends string > {
	id: T;
	label: string;
	icon: ReactElement;
}

interface Props< T extends string > {
	/** Accessible name of the toolbar. */
	label: string;
	/** Word in front of the tools, such as "Add". */
	heading?: string;
	tools: Tool< T >[];
	/** Show the icons alone; each label becomes a tooltip. */
	iconsOnly?: boolean;
	/** The tool that the next click on the canvas uses. */
	active: T | null;
	onSelect: ( tool: T ) => void;
	/** Further controls, set apart from the tools. */
	children?: ReactNode;
}

/**
 * The toolbar that floats at the lower edge of a canvas. Goes into the
 * overlay of CanvasZoomWrap.
 *
 * @param {Object}      props
 * @param {string}      props.label
 * @param {string}      props.heading
 * @param {Array}       props.tools
 * @param {boolean}     props.iconsOnly
 * @param {string|null} props.active
 * @param {Function}    props.onSelect
 * @param {ReactNode}   props.children
 */
export default function CanvasTools< T extends string >( {
	label,
	heading,
	tools,
	iconsOnly = false,
	active,
	onSelect,
	children,
}: Props< T > ) {
	return (
		<div
			className="clouansp-tools clouansp-float"
			role="group"
			aria-label={ label }
		>
			{ heading && (
				<span className="clouansp-tools__heading">{ heading }</span>
			) }
			{ tools.map( ( tool ) => (
				<Button
					key={ tool.id }
					size="compact"
					icon={ tool.icon }
					label={ iconsOnly ? tool.label : undefined }
					isPressed={ tool.id === active }
					onClick={ () => onSelect( tool.id ) }
				>
					{ iconsOnly ? undefined : tool.label }
				</Button>
			) ) }
			{ children && <span className="clouansp-tools__divider" /> }
			{ children }
		</div>
	);
}

/**
 * A button of the toolbar that opens a few settings above it.
 *
 * @param {Object}       props
 * @param {string}       props.label
 * @param {ReactElement} props.icon
 * @param {string}       props.title    Heading of the popover.
 * @param {ReactNode}    props.children Fields.
 */
export function ToolPopover( {
	label,
	icon,
	title,
	children,
}: {
	label: string;
	icon: ReactElement;
	title: string;
	children: ReactNode;
} ) {
	return (
		<Dropdown
			popoverProps={ {
				placement: 'top',
				offset: 12,
				className: 'clouansp-tool-popover',
			} }
			renderToggle={ ( { isOpen, onToggle } ) => (
				<Button
					size="compact"
					icon={ icon }
					aria-expanded={ isOpen }
					onClick={ onToggle }
				>
					{ label }
				</Button>
			) }
			renderContent={ () => (
				<>
					<h2>{ title }</h2>
					<div className="clouansp-fields">{ children }</div>
				</>
			) }
		/>
	);
}
