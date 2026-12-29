import { PanelBody } from '@wordpress/components';
import type { ReactNode } from 'react';

interface Props {
	title: string;
	/** Rarely needed sections can start closed. */
	initialOpen?: boolean;
	children: ReactNode;
}

/**
 * One collapsible group of fields in an editor panel. The children are laid
 * out on the two-column `.clouansp-fields` grid: full width by default, half
 * width inside a `.clouansp-half` wrapper.
 *
 * @param {Object}    props
 * @param {string}    props.title       Heading, also the toggle.
 * @param {boolean}   props.initialOpen Whether the section starts open.
 * @param {ReactNode} props.children    Fields.
 */
export default function Section( {
	title,
	initialOpen = true,
	children,
}: Props ) {
	return (
		<PanelBody
			className="clouansp-section"
			title={ title }
			initialOpen={ initialOpen }
		>
			<div className="clouansp-fields">{ children }</div>
		</PanelBody>
	);
}
