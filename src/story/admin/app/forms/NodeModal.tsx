import { useState } from '@wordpress/element';
import {
	Button,
	CheckboxControl,
	RangeControl,
	SelectControl,
	TextControl,
	TextareaControl,
} from '@wordpress/components';
import { image as imageIcon, plus } from '@wordpress/icons';
import { __, sprintf } from '@wordpress/i18n';
import Callout from '../../../../shared/admin/Callout';
import ColorField from '../../../../shared/admin/ColorField';
import Dialog, { useDialogSave } from '../../../../shared/admin/Dialog';
import ImageField from '../../../../shared/admin/ImageField';
import NumberField from '../../../../shared/admin/NumberField';
import SegmentedControl from '../../../../shared/admin/SegmentedControl';
import {
	circleIcon,
	diamondIcon,
	rectangleIcon,
	symbolIcon,
} from '../../../../shared/admin/icons';
import { MARKER_TYPE_OPTIONS } from '../shared/MarkerControls';
import { isSubstoryMissing, pathTitle } from '../shared/NodeSwatch';
import SubstoryPicker from '../shared/SubstoryPicker';
import { apiFetch } from '../../utils';
import { NODE_BASE_RADIUS } from '../../canvas/canvas';
import type {
	StoryNode,
	StoryPath,
	NodeFormData,
	IconType,
	IconBgShape,
} from '../../../types';

// iconSize is stored as a multiplier of the node's base radius, which is what
// both canvases draw with. The control works in pixels because a diameter is
// what the user actually sees; these convert between the two.
const NODE_BASE_DIAMETER = NODE_BASE_RADIUS * 2;
// Matches the 0.25–3 multiplier range the control has always allowed, and stays
// inside the 0.25–4 clamp the REST layer applies.
const NODE_PX_MIN = Math.round( 0.25 * NODE_BASE_DIAMETER );
const NODE_PX_MAX = Math.round( 3 * NODE_BASE_DIAMETER );

interface Props {
	node: StoryNode | null; // null = new node
	position: { x: number; y: number }; // 0–1 normalised
	paths: StoryPath[];
	onSave: ( data: NodeFormData ) => Promise< unknown >;
	onDelete: () => Promise< unknown >;
	onClose: () => void;
}

function buildInitialForm(
	node: StoryNode | null,
	{ x, y }: { x: number; y: number }
): NodeFormData {
	return {
		x,
		y,
		pathId: node?.pathId ?? null,
		substoryId: node?.substoryId ?? null,
		substoryLabel: node?.substoryTitle ?? '',
		titleOverride: node?.titleOverride ?? '',
		excerptOverride: node?.excerptOverride ?? '',
		iconType: node?.iconType ?? 'round',
		iconId: node?.iconId ?? null,
		iconColor: node?.iconColor ?? '#ffffff',
		iconSize: node?.iconSize ?? 1.0,
		iconBorderColor: node?.iconBorderColor ?? '#000000',
		iconBorderWidth: node?.iconBorderWidth ?? 2,
		iconBgColor: node?.iconBgColor ?? '#ffffff',
		iconBgShape: node?.iconBgShape ?? 'none',
		markerType: node?.markerType ?? 'inherit',
		markerIconId: node?.markerIconId ?? null,
		markerColor: node?.markerColor ?? null,
		markerSize: node?.markerSize ?? null,
		markerIconOffsetX: node?.markerIconOffsetX ?? null,
		markerIconOffsetY: node?.markerIconOffsetY ?? null,
	};
}

const SHAPE_OPTIONS = [
	{
		value: 'round' as const,
		label: __( 'Round', 'clouds-and-spaceships' ),
		icon: circleIcon,
	},
	{
		value: 'square' as const,
		label: __( 'Square', 'clouds-and-spaceships' ),
		icon: rectangleIcon,
	},
	{
		value: 'diamond' as const,
		label: __( 'Diamond', 'clouds-and-spaceships' ),
		icon: diamondIcon,
	},
	{
		value: 'icon' as const,
		label: __( 'Icon', 'clouds-and-spaceships' ),
		icon: symbolIcon,
	},
	{
		value: 'thumbnail' as const,
		label: __( 'Thumbnail', 'clouds-and-spaceships' ),
		icon: imageIcon,
	},
];

const BACKGROUND_OPTIONS: { value: IconBgShape; label: string }[] = [
	{ value: 'none', label: __( 'None', 'clouds-and-spaceships' ) },
	{ value: 'round', label: __( 'Round', 'clouds-and-spaceships' ) },
	{ value: 'square', label: __( 'Square', 'clouds-and-spaceships' ) },
];

function clampPercent( value: string ): number {
	return Math.max( 0, Math.min( 1, ( parseFloat( value ) || 0 ) / 100 ) );
}

/**
 * What an inheriting node's marker comes from, in words.
 *
 * @param {Object|undefined} path The node's path, if it has one.
 */
function inheritedFrom( path: StoryPath | undefined ): string {
	return path
		? sprintf(
				/* translators: %s: path label. */
				__(
					'Uses the marker of the path %s.',
					'clouds-and-spaceships'
				),
				pathTitle( path )
		  )
		: __( 'Uses the marker of the story.', 'clouds-and-spaceships' );
}

export default function NodeModal( {
	node,
	position,
	paths,
	onSave,
	onDelete,
	onClose,
}: Props ) {
	const [ form, setForm ] = useState< NodeFormData >( () =>
		buildInitialForm( node, position )
	);
	const [ newTitle, setNewTitle ] = useState( '' );
	const { busy, error, attempt, submit } = useDialogSave( onClose );

	const isNew = node === null;
	const isMissing =
		node !== null &&
		isSubstoryMissing( node ) &&
		form.substoryId === node.substoryId;

	function set< K extends keyof NodeFormData >(
		key: K,
		value: NodeFormData[ K ]
	) {
		setForm( ( p ) => ( { ...p, [ key ]: value } ) );
	}

	function createSubstory() {
		if ( busy || ! newTitle.trim() ) {
			return;
		}
		void attempt( async () => {
			const data = await apiFetch< { id: number; title: string } >(
				'POST',
				'/substories',
				{ title: newTitle }
			);
			set( 'substoryId', data.id );
			set( 'substoryLabel', data.title );
			setNewTitle( '' );
		} );
	}

	function deleteNode() {
		if (
			// eslint-disable-next-line no-alert
			window.confirm(
				__(
					'Delete this node and all of its connections?',
					'clouds-and-spaceships'
				)
			)
		) {
			void submit( onDelete );
		}
	}

	const isPicture = form.iconType === 'icon' || form.iconType === 'thumbnail';
	const saveLabel = isNew
		? __( 'Add node', 'clouds-and-spaceships' )
		: __( 'Save node', 'clouds-and-spaceships' );

	return (
		<Dialog
			title={
				isNew
					? __( 'Add node', 'clouds-and-spaceships' )
					: __( 'Edit node', 'clouds-and-spaceships' )
			}
			size="large"
			onClose={ onClose }
			error={ error }
			footer={
				<>
					{ ! isNew && (
						<Button
							className="clouansp-dialog__secondary"
							variant="secondary"
							isDestructive
							disabled={ busy }
							onClick={ deleteNode }
						>
							{ __( 'Delete node', 'clouds-and-spaceships' ) }
						</Button>
					) }
					<Button variant="tertiary" onClick={ onClose }>
						{ __( 'Cancel', 'clouds-and-spaceships' ) }
					</Button>
					<Button
						variant="primary"
						isBusy={ busy }
						disabled={ busy }
						onClick={ () => submit( () => onSave( form ) ) }
					>
						{ busy
							? __( 'Saving…', 'clouds-and-spaceships' )
							: saveLabel }
					</Button>
				</>
			}
		>
			<div className="clouansp-dialog__columns">
				<div>
					<section className="clouansp-dialog__group">
						<h2>{ __( 'Substory', 'clouds-and-spaceships' ) }</h2>
						<div className="clouansp-fields">
							{ isMissing && (
								<Callout tone="warning">
									{ __(
										'The substory of this node was deleted. Choose another one below, or clear the field and give the node a title of its own.',
										'clouds-and-spaceships'
									) }
								</Callout>
							) }
							<SubstoryPicker
								substoryId={ form.substoryId }
								substoryLabel={ form.substoryLabel }
								onChange={ ( id, label ) => {
									set( 'substoryId', id );
									set( 'substoryLabel', label );
								} }
							/>
							{ ! form.substoryId && (
								<div className="clouansp-inline-add">
									<TextControl
										__next40pxDefaultSize
										label={ __(
											'Or create a new substory',
											'clouds-and-spaceships'
										) }
										placeholder={ __(
											'Title of the substory',
											'clouds-and-spaceships'
										) }
										value={ newTitle }
										onChange={ setNewTitle }
										onKeyDown={ (
											e: React.KeyboardEvent
										) => {
											if ( e.key === 'Enter' ) {
												createSubstory();
											}
										} }
									/>
									<Button
										variant="secondary"
										icon={ plus }
										disabled={ busy || ! newTitle.trim() }
										onClick={ createSubstory }
									>
										{ __(
											'Create',
											'clouds-and-spaceships'
										) }
									</Button>
								</div>
							) }
							<TextControl
								__next40pxDefaultSize
								label={ __(
									'Title override',
									'clouds-and-spaceships'
								) }
								value={ form.titleOverride }
								placeholder={ form.substoryLabel }
								onChange={ ( v ) => set( 'titleOverride', v ) }
							/>
							<TextareaControl
								label={ __(
									'Excerpt override',
									'clouds-and-spaceships'
								) }
								help={ __(
									'Leave empty to use the title and excerpt of the substory.',
									'clouds-and-spaceships'
								) }
								rows={ 3 }
								value={ form.excerptOverride }
								onChange={ ( v ) =>
									set( 'excerptOverride', v )
								}
							/>
						</div>
					</section>

					<section className="clouansp-dialog__group">
						<h2>
							{ __(
								'Path and position',
								'clouds-and-spaceships'
							) }
						</h2>
						<div className="clouansp-fields">
							<SelectControl
								__next40pxDefaultSize
								label={ __(
									'Story path',
									'clouds-and-spaceships'
								) }
								value={
									form.pathId !== null
										? String( form.pathId )
										: ''
								}
								options={ [
									{
										value: '',
										label: __(
											'— No path —',
											'clouds-and-spaceships'
										),
									},
									...paths.map( ( p ) => ( {
										value: String( p.id ),
										label: pathTitle( p ),
									} ) ),
								] }
								onChange={ ( v ) =>
									set(
										'pathId',
										v ? parseInt( v, 10 ) : null
									)
								}
							/>
							<div className="clouansp-half">
								<NumberField
									label={ __( 'X', 'clouds-and-spaceships' ) }
									unit="%"
									min={ 0 }
									max={ 100 }
									step={ 0.1 }
									value={ Math.round( form.x * 1000 ) / 10 }
									onChange={ ( v ) =>
										set( 'x', clampPercent( v ) )
									}
								/>
							</div>
							<div className="clouansp-half">
								<NumberField
									label={ __( 'Y', 'clouds-and-spaceships' ) }
									unit="%"
									min={ 0 }
									max={ 100 }
									step={ 0.1 }
									value={ Math.round( form.y * 1000 ) / 10 }
									onChange={ ( v ) =>
										set( 'y', clampPercent( v ) )
									}
								/>
							</div>
							<p className="clouansp-help">
								{ __(
									'Measured from the top left of the map. You can also move the node on the canvas.',
									'clouds-and-spaceships'
								) }
							</p>
						</div>
					</section>
				</div>

				<div>
					<section className="clouansp-dialog__group">
						<h2>{ __( 'Appearance', 'clouds-and-spaceships' ) }</h2>
						<div className="clouansp-fields">
							<SegmentedControl< IconType >
								label={ __( 'Shape', 'clouds-and-spaceships' ) }
								hideLabelFromVision
								iconsOnly
								value={ form.iconType }
								options={ SHAPE_OPTIONS.filter(
									( o ) =>
										o.value !== 'thumbnail' ||
										!! form.substoryId
								) }
								onChange={ ( v ) => set( 'iconType', v ) }
							/>
							{ form.iconType === 'thumbnail' && (
								<p className="clouansp-help">
									{ __(
										'Uses the featured image of the substory, clipped to a circle.',
										'clouds-and-spaceships'
									) }
								</p>
							) }
							{ ! form.substoryId && (
								<p className="clouansp-help">
									{ __(
										'Choose a substory to use its thumbnail.',
										'clouds-and-spaceships'
									) }
								</p>
							) }

							{ form.iconType === 'icon' && (
								<ImageField
									imageId={ form.iconId ?? 0 }
									imageUrl=""
									label={ __(
										'Icon image',
										'clouds-and-spaceships'
									) }
									title={ __(
										'Select icon',
										'clouds-and-spaceships'
									) }
									onChange={ ( att ) =>
										set( 'iconId', att ? att.id : null )
									}
								/>
							) }
							{ isPicture && (
								<SegmentedControl< IconBgShape >
									label={ __(
										'Background shape',
										'clouds-and-spaceships'
									) }
									value={ form.iconBgShape }
									options={ BACKGROUND_OPTIONS.filter(
										( o ) =>
											o.value !== 'none' ||
											form.iconType === 'icon'
									) }
									onChange={ ( v ) =>
										set( 'iconBgShape', v )
									}
								/>
							) }
							{ isPicture && form.iconBgShape !== 'none' && (
								<div className="clouansp-half">
									<ColorField
										label={ __(
											'Background',
											'clouds-and-spaceships'
										) }
										value={ form.iconBgColor }
										onChange={ ( v ) =>
											set( 'iconBgColor', v )
										}
									/>
								</div>
							) }
							{ ! isPicture && (
								<div className="clouansp-half">
									<ColorField
										label={ __(
											'Fill',
											'clouds-and-spaceships'
										) }
										value={ form.iconColor }
										onChange={ ( v ) =>
											set( 'iconColor', v )
										}
									/>
								</div>
							) }
							<div className="clouansp-half">
								<ColorField
									label={ __(
										'Border',
										'clouds-and-spaceships'
									) }
									value={ form.iconBorderColor }
									onChange={ ( v ) =>
										set( 'iconBorderColor', v )
									}
								/>
							</div>
							<RangeControl
								__next40pxDefaultSize
								label={ __(
									'Border width (px)',
									'clouds-and-spaceships'
								) }
								min={ 0 }
								max={ 10 }
								step={ 0.5 }
								withInputField
								value={ form.iconBorderWidth }
								onChange={ ( v ) =>
									set( 'iconBorderWidth', v ?? 2 )
								}
							/>
							<RangeControl
								__next40pxDefaultSize
								label={ __(
									'Size (px)',
									'clouds-and-spaceships'
								) }
								min={ NODE_PX_MIN }
								max={ NODE_PX_MAX }
								step={ 1 }
								withInputField
								value={ Math.round(
									form.iconSize * NODE_BASE_DIAMETER
								) }
								onChange={ ( v ) =>
									set(
										'iconSize',
										( v ?? NODE_BASE_DIAMETER ) /
											NODE_BASE_DIAMETER
									)
								}
							/>
						</div>
					</section>

					<section className="clouansp-dialog__group">
						<h2>
							{ __( 'Active marker', 'clouds-and-spaceships' ) }
						</h2>
						<div className="clouansp-fields">
							<SegmentedControl
								label={ __(
									'Marker type',
									'clouds-and-spaceships'
								) }
								hideLabelFromVision
								value={ form.markerType }
								options={ MARKER_TYPE_OPTIONS }
								onChange={ ( v ) => set( 'markerType', v ) }
							/>
							{ form.markerType === 'inherit' && (
								<p className="clouansp-help">
									{ inheritedFrom(
										paths.find(
											( p ) => p.id === form.pathId
										)
									) }
								</p>
							) }
							{ form.markerType === 'icon' && (
								<ImageField
									imageId={ form.markerIconId ?? 0 }
									imageUrl=""
									label={ __(
										'Marker icon',
										'clouds-and-spaceships'
									) }
									title={ __(
										'Select marker icon',
										'clouds-and-spaceships'
									) }
									onChange={ ( att ) =>
										set(
											'markerIconId',
											att ? att.id : null
										)
									}
								/>
							) }

							<div className="clouansp-override">
								<CheckboxControl
									label={ __(
										'Own color',
										'clouds-and-spaceships'
									) }
									checked={ form.markerColor !== null }
									onChange={ ( checked ) =>
										set(
											'markerColor',
											checked ? '#00aaff' : null
										)
									}
								/>
								{ form.markerColor !== null && (
									<ColorField
										label={ __(
											'Marker color',
											'clouds-and-spaceships'
										) }
										value={ form.markerColor }
										onChange={ ( v ) =>
											set( 'markerColor', v )
										}
									/>
								) }
							</div>
							<div className="clouansp-override">
								<CheckboxControl
									label={ __(
										'Own size',
										'clouds-and-spaceships'
									) }
									checked={ form.markerSize !== null }
									onChange={ ( checked ) =>
										set( 'markerSize', checked ? 5 : null )
									}
								/>
								{ form.markerSize !== null && (
									<RangeControl
										__next40pxDefaultSize
										label={ __(
											'Marker size (px)',
											'clouds-and-spaceships'
										) }
										min={ 1 }
										max={ 30 }
										step={ 1 }
										withInputField
										value={ form.markerSize }
										onChange={ ( v ) =>
											set( 'markerSize', v ?? 5 )
										}
									/>
								) }
							</div>

							{ /* Offsets only matter for an icon marker. */ }
							{ form.markerType === 'icon' && (
								<>
									<div className="clouansp-half clouansp-override">
										<CheckboxControl
											label={ __(
												'Own offset X',
												'clouds-and-spaceships'
											) }
											checked={
												form.markerIconOffsetX !== null
											}
											onChange={ ( checked ) =>
												set(
													'markerIconOffsetX',
													checked ? 0 : null
												)
											}
										/>
										{ form.markerIconOffsetX !== null && (
											<NumberField
												label={ __(
													'Offset X',
													'clouds-and-spaceships'
												) }
												unit={ __(
													'px',
													'clouds-and-spaceships'
												) }
												min={ -100 }
												max={ 100 }
												step={ 1 }
												value={ form.markerIconOffsetX }
												onChange={ ( v ) =>
													set(
														'markerIconOffsetX',
														parseFloat( v ) || 0
													)
												}
											/>
										) }
									</div>
									<div className="clouansp-half clouansp-override">
										<CheckboxControl
											label={ __(
												'Own offset Y',
												'clouds-and-spaceships'
											) }
											checked={
												form.markerIconOffsetY !== null
											}
											onChange={ ( checked ) =>
												set(
													'markerIconOffsetY',
													checked ? -30 : null
												)
											}
										/>
										{ form.markerIconOffsetY !== null && (
											<NumberField
												label={ __(
													'Offset Y',
													'clouds-and-spaceships'
												) }
												unit={ __(
													'px',
													'clouds-and-spaceships'
												) }
												min={ -100 }
												max={ 100 }
												step={ 1 }
												value={ form.markerIconOffsetY }
												onChange={ ( v ) =>
													set(
														'markerIconOffsetY',
														parseFloat( v ) || 0
													)
												}
											/>
										) }
									</div>
								</>
							) }
						</div>
					</section>
				</div>
			</div>
		</Dialog>
	);
}
