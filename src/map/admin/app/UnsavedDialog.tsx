import { Button } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import Dialog from '../../../shared/admin/Dialog';

interface Props {
	/** Name of the item with the unsaved form. */
	title: string;
	onSave: () => Promise< void >;
	onDiscard: () => void;
	onCancel: () => void;
}

/**
 * Asked before a form with unsaved input goes away.
 *
 * @param {Object}   props
 * @param {string}   props.title
 * @param {Function} props.onSave
 * @param {Function} props.onDiscard
 * @param {Function} props.onCancel
 */
export default function UnsavedDialog( {
	title,
	onSave,
	onDiscard,
	onCancel,
}: Props ) {
	const [ isSaving, setIsSaving ] = useState( false );

	return (
		<Dialog
			title={ __( 'Unsaved changes', 'clouds-and-spaceships' ) }
			size="small"
			onClose={ onCancel }
			footer={
				<>
					<Button
						className="clouansp-dialog__secondary"
						variant="secondary"
						isDestructive
						disabled={ isSaving }
						onClick={ onDiscard }
					>
						{ __( 'Discard changes', 'clouds-and-spaceships' ) }
					</Button>
					<Button
						variant="tertiary"
						disabled={ isSaving }
						onClick={ onCancel }
					>
						{ __( 'Keep editing', 'clouds-and-spaceships' ) }
					</Button>
					<Button
						variant="primary"
						isBusy={ isSaving }
						disabled={ isSaving }
						onClick={ () => {
							setIsSaving( true );
							void onSave();
						} }
					>
						{ __( 'Save', 'clouds-and-spaceships' ) }
					</Button>
				</>
			}
		>
			<p>
				{ sprintf(
					/* translators: %s: name of an object, area, label or child map. */
					__(
						'“%s” has changes that are not saved yet.',
						'clouds-and-spaceships'
					),
					title
				) }
			</p>
		</Dialog>
	);
}
