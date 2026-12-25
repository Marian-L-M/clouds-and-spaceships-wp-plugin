import { useState } from '@wordpress/element';
import { Button, TextControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import Dialog, { useDialogSave } from '../../../../shared/admin/Dialog';
import MarkerControls from '../shared/MarkerControls';
import type { StoryPath, PathFormData } from '../../../types';

interface Props {
	path: StoryPath | null; // null = new path
	onSave: ( data: PathFormData ) => Promise< unknown >;
	onClose: () => void;
}

function buildInitial( path: StoryPath | null ): PathFormData {
	return {
		label: path?.label ?? '',
		markerColor: path?.markerColor ?? '#00aaff',
		markerSize: path?.markerSize ?? 5,
		markerType: path?.markerType ?? 'inherit',
		markerIconId: path?.markerIconId ?? null,
		markerIconUrl: path?.markerIconUrl ?? '',
		markerIconOffsetX: path?.markerIconOffsetX ?? 0,
		markerIconOffsetY: path?.markerIconOffsetY ?? -30,
	};
}

export default function PathModal( { path, onSave, onClose }: Props ) {
	const [ form, setForm ] = useState< PathFormData >( () =>
		buildInitial( path )
	);
	const { busy, error, submit } = useDialogSave( onClose );

	const isNew = path === null;
	const saveLabel = isNew
		? __( 'Add path', 'clouds-and-spaceships' )
		: __( 'Save path', 'clouds-and-spaceships' );

	return (
		<Dialog
			title={
				isNew
					? __( 'Add path', 'clouds-and-spaceships' )
					: __( 'Edit path', 'clouds-and-spaceships' )
			}
			onClose={ onClose }
			error={ error }
			footer={
				<>
					<Button variant="tertiary" onClick={ onClose }>
						{ __( 'Cancel', 'clouds-and-spaceships' ) }
					</Button>
					<Button
						variant="primary"
						isBusy={ busy }
						disabled={ busy || ! form.label.trim() }
						onClick={ () => submit( () => onSave( form ) ) }
					>
						{ busy
							? __( 'Saving…', 'clouds-and-spaceships' )
							: saveLabel }
					</Button>
				</>
			}
		>
			<div className="clouansp-dialog__group">
				<TextControl
					__next40pxDefaultSize
					label={ __( 'Path name', 'clouds-and-spaceships' ) }
					placeholder={ __(
						'e.g. Main storyline',
						'clouds-and-spaceships'
					) }
					value={ form.label }
					onChange={ ( v ) =>
						setForm( ( p ) => ( { ...p, label: v } ) )
					}
				/>
			</div>

			<section className="clouansp-dialog__group">
				<h2>{ __( 'Active marker', 'clouds-and-spaceships' ) }</h2>
				<MarkerControls
					allowInherit
					markerType={ form.markerType }
					markerColor={ form.markerColor }
					markerSize={ form.markerSize }
					markerIconId={ form.markerIconId }
					markerIconUrl={ form.markerIconUrl }
					markerIconOffsetX={ form.markerIconOffsetX }
					markerIconOffsetY={ form.markerIconOffsetY }
					onChange={ ( updates ) =>
						setForm( ( p ) => ( { ...p, ...updates } ) )
					}
				/>
				<p className="clouansp-help">
					{ __(
						'Order of priority: single node, then path, then story.',
						'clouds-and-spaceships'
					) }
				</p>
			</section>
		</Dialog>
	);
}
