import { Icon } from '@wordpress/components';
import type { ReactNode } from 'react';
import { caution, info } from '@wordpress/icons';

/**
 * A remark inside a card, next to the thing it is about. Notices that report
 * the outcome of an action use the core Notice component instead.
 *
 * @param {Object}    props
 * @param {string}    props.tone     Color and icon.
 * @param {ReactNode} props.children Content.
 */
export default function Callout( {
	tone,
	children,
}: {
	tone: 'warning' | 'info' | 'error';
	children: ReactNode;
} ) {
	return (
		<div className={ `clouansp-callout clouansp-callout--${ tone }` }>
			<Icon icon={ tone === 'info' ? info : caution } size={ 20 } />
			<div>{ children }</div>
		</div>
	);
}
