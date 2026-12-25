import { useState } from '@wordpress/element';
import { Button, SelectControl } from '@wordpress/components';
import { undo } from '@wordpress/icons';
import { __, sprintf } from '@wordpress/i18n';
import type { ReactNode } from 'react';
import ColorField from '../../../../shared/admin/ColorField';
import Dialog, { useDialogSave } from '../../../../shared/admin/Dialog';
import NumberField from '../../../../shared/admin/NumberField';
import { LINE_DASHES } from '../../canvas/canvas';
import { LINE_STYLE_OPTIONS } from '../shared/lineStyles';
import type {
	EdgeFormData,
	LineStyle,
	StoryEdge,
	StorySettings,
} from '../../../types';

interface Props {
	edge: StoryEdge;
	/** Names of the two nodes. */
	from: string;
	to: string;
	/** Holds the line style that connections have by default. */
	story: StorySettings;
	onSave: ( data: EdgeFormData ) => Promise< unknown >;
	onDelete: () => Promise< unknown >;
	onClose: () => void;
}

/**
 * Two nodes and the connection between them, drawn like on the canvas.
 *
 * @param {Object} props
 * @param {string} props.color
 * @param {number} props.width
 * @param {string} props.lineStyle
 */
function LinePreview( {
	color,
	width,
	lineStyle,
}: {
	color: string;
	width: number;
	lineStyle: LineStyle;
} ) {
	const arrow = Math.max( 10, width * 3 );
	const half = arrow * Math.tan( Math.PI / 6 );
	return (
		<svg
			className="clouansp-line-preview"
			viewBox="0 0 416 72"
			aria-hidden="true"
		>
			<line
				x1="56"
				y1="36"
				x2="360"
				y2="36"
				stroke={ color }
				strokeWidth={ width }
				strokeDasharray={ LINE_DASHES[ lineStyle ].join( ' ' ) }
			/>
			<path
				d={ `M346 36l${ -arrow } ${ -half }v${ 2 * half }z` }
				fill={ color }
			/>
			<circle cx="56" cy="36" r="12" />
			<circle cx="360" cy="36" r="12" />
		</svg>
	);
}

/**
 * A field that follows the story until it is changed, and can go back.
 *
 * @param {Object}    props
 * @param {boolean}   props.isDefault Whether the field follows the story.
 * @param {Function}  props.onReset
 * @param {ReactNode} props.children  The field.
 */
function Overridable( {
	isDefault,
	onReset,
	children,
}: {
	isDefault: boolean;
	onReset: () => void;
	children: ReactNode;
} ) {
	return (
		<div className="clouansp-overridable">
			{ children }
			{ isDefault ? (
				<p className="clouansp-help">
					{ __( 'Story default', 'clouds-and-spaceships' ) }
				</p>
			) : (
				<Button variant="link" onClick={ onReset }>
					{ __( 'Use story default', 'clouds-and-spaceships' ) }
				</Button>
			) }
		</div>
	);
}

export default function EdgeStyleModal( {
	edge,
	from,
	to,
	story,
	onSave,
	onDelete,
	onClose,
}: Props ) {
	const { busy, error, submit } = useDialogSave( onClose );
	const [ form, setForm ] = useState< EdgeFormData >( {
		lineColor: edge.lineColor,
		lineWidth: edge.lineWidth,
		lineStyle: edge.lineStyle,
	} );

	function update( changes: Partial< EdgeFormData > ) {
		setForm( ( p ) => ( { ...p, ...changes } ) );
	}

	const hasOverride =
		form.lineColor !== null ||
		form.lineWidth !== null ||
		form.lineStyle !== null;

	return (
		<Dialog
			title={ __( 'Connection style', 'clouds-and-spaceships' ) }
			size="small"
			onClose={ onClose }
			error={ error }
			footer={
				<>
					<Button
						className="clouansp-dialog__secondary"
						variant="secondary"
						isDestructive
						disabled={ busy }
						onClick={ () => {
							if (
								// eslint-disable-next-line no-alert
								window.confirm(
									__(
										'Delete this connection?',
										'clouds-and-spaceships'
									)
								)
							) {
								void submit( onDelete );
							}
						} }
					>
						{ __( 'Delete connection', 'clouds-and-spaceships' ) }
					</Button>
					<Button variant="tertiary" onClick={ onClose }>
						{ __( 'Cancel', 'clouds-and-spaceships' ) }
					</Button>
					<Button
						variant="primary"
						isBusy={ busy }
						disabled={ busy }
						onClick={ () => submit( () => onSave( form ) ) }
					>
						{ __( 'Save', 'clouds-and-spaceships' ) }
					</Button>
				</>
			}
		>
			<div>
				<p className="clouansp-help">
					{ sprintf(
						/* translators: 1: node the connection starts at, 2: node it leads to. */
						__( '%1$s to %2$s', 'clouds-and-spaceships' ),
						from,
						to
					) }
				</p>
				<LinePreview
					color={ form.lineColor ?? story.lineColor }
					width={ form.lineWidth ?? story.lineWidth }
					lineStyle={ form.lineStyle ?? story.lineStyle }
				/>
			</div>
			<div className="clouansp-line-fields">
				<Overridable
					isDefault={ form.lineColor === null }
					onReset={ () => update( { lineColor: null } ) }
				>
					<ColorField
						label={ __( 'Color', 'clouds-and-spaceships' ) }
						value={ form.lineColor ?? story.lineColor }
						onChange={ ( v ) => update( { lineColor: v } ) }
					/>
				</Overridable>
				<Overridable
					isDefault={ form.lineWidth === null }
					onReset={ () => update( { lineWidth: null } ) }
				>
					<NumberField
						label={ __( 'Width', 'clouds-and-spaceships' ) }
						unit={ __( 'px', 'clouds-and-spaceships' ) }
						min={ 0.5 }
						max={ 20 }
						step={ 0.5 }
						value={ form.lineWidth ?? story.lineWidth }
						onChange={ ( v ) =>
							update( {
								lineWidth: parseFloat( v ) || story.lineWidth,
							} )
						}
					/>
				</Overridable>
				<Overridable
					isDefault={ form.lineStyle === null }
					onReset={ () => update( { lineStyle: null } ) }
				>
					<SelectControl
						__next40pxDefaultSize
						label={ __( 'Style', 'clouds-and-spaceships' ) }
						value={ form.lineStyle ?? story.lineStyle }
						options={ LINE_STYLE_OPTIONS }
						onChange={ ( v ) =>
							update( { lineStyle: v as LineStyle } )
						}
					/>
				</Overridable>
			</div>
			{ hasOverride && (
				<Button
					variant="tertiary"
					size="compact"
					icon={ undo }
					onClick={ () =>
						update( {
							lineColor: null,
							lineWidth: null,
							lineStyle: null,
						} )
					}
				>
					{ __(
						'Reset all to story defaults',
						'clouds-and-spaceships'
					) }
				</Button>
			) }
		</Dialog>
	);
}
