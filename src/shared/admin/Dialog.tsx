import { Modal } from '@wordpress/components';
import { useState } from '@wordpress/element';
import type { ReactNode } from 'react';
import Callout from './Callout';
import { errorReason } from './saves';

interface Props {
	title: string;
	size?: 'small' | 'medium' | 'medium-wide' | 'large';
	onClose: () => void;
	children: ReactNode;
	/** Why the last save failed. Notices would be hidden behind the dialog. */
	error?: string;
	/**
	 * Buttons of the bottom bar, which stays visible while the rest scrolls.
	 * The first one with `clouansp-dialog__secondary` goes to the start side.
	 */
	footer?: ReactNode;
}

/**
 * The dialog of both editors: core's Modal with the plugin's measures.
 *
 * @param {Object}    props
 * @param {string}    props.title
 * @param {string}    props.size
 * @param {Function}  props.onClose
 * @param {ReactNode} props.children
 * @param {string}    props.error
 * @param {ReactNode} props.footer
 */
export default function Dialog( {
	title,
	size = 'medium',
	onClose,
	children,
	error,
	footer,
}: Props ) {
	return (
		<Modal
			title={ title }
			onRequestClose={ onClose }
			className={ `clouansp-dialog clouansp-dialog--${ size }` }
		>
			<div className="clouansp-dialog__body">{ children }</div>
			{ footer && (
				<div className="clouansp-dialog__footer">
					{ error && (
						<div className="clouansp-dialog__error" role="alert">
							<Callout tone="error">{ error }</Callout>
						</div>
					) }
					{ footer }
				</div>
			) }
		</Modal>
	);
}

/**
 * Requests sent from a dialog. `submit` closes it once the request has
 * worked; otherwise the dialog stays open with the input and the reason.
 * `attempt` is the same for a request in between, and leaves the dialog open.
 *
 * @param {Function} onClose
 */
export function useDialogSave( onClose: () => void ) {
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );

	async function attempt( task: () => Promise< unknown > ) {
		setBusy( true );
		setError( '' );
		try {
			await task();
			return true;
		} catch ( err ) {
			setError( errorReason( err ) );
			return false;
		} finally {
			setBusy( false );
		}
	}

	async function submit( task: () => Promise< unknown > ) {
		if ( await attempt( task ) ) {
			onClose();
		}
	}

	return { busy, error, attempt, submit };
}
