import {
	Button,
	SelectControl,
	__experimentalInputControlPrefixWrapper as PrefixWrapper,
} from '@wordpress/components';
import { arrowLeft, arrowRight, external } from '@wordpress/icons';
import { __, isRTL } from '@wordpress/i18n';
import type { SaveState } from './saves';

export type PostStatus = 'draft' | 'publish' | 'private';

const STATUS_OPTIONS: { value: PostStatus; label: string }[] = [
	{ value: 'draft', label: __( 'Draft', 'clouds-and-spaceships' ) },
	{ value: 'publish', label: __( 'Published', 'clouds-and-spaceships' ) },
	{ value: 'private', label: __( 'Private', 'clouds-and-spaceships' ) },
];

const SAVE_LABELS = {
	new: __( 'Not saved yet', 'clouds-and-spaceships' ),
	saving: __( 'Saving…', 'clouds-and-spaceships' ),
	saved: __( 'All changes saved', 'clouds-and-spaceships' ),
	unsaved: __( 'Unsaved changes', 'clouds-and-spaceships' ),
	failed: __( 'Not saved', 'clouds-and-spaceships' ),
};

/** What the header says about the work so far. */
export type HeaderState = keyof typeof SAVE_LABELS;

/**
 * Combines what the header has to report into one state. A failed save weighs
 * more than input nobody has tried to save yet.
 *
 * @param {boolean} isNew      Whether the map or story does not exist yet.
 * @param {string}  saves      State of the saves that run on their own.
 * @param {boolean} hasUnsaved Whether a form holds unsaved input.
 */
export function headerState(
	isNew: boolean,
	saves: SaveState,
	hasUnsaved: boolean
): HeaderState {
	if ( isNew ) {
		return saves === 'saving' ? 'saving' : 'new';
	}
	return saves === 'saved' && hasUnsaved ? 'unsaved' : saves;
}

interface Props {
	pageTitle: string;
	overviewUrl: string;
	viewUrl: string;
	status: PostStatus;
	onStatusChange: ( status: PostStatus ) => void;
	/** Leave out while there is nothing that could be saved. */
	saveState?: HeaderState;
	isSaving: boolean;
	onSave: () => void;
	/** Label of the "back to overview" link, e.g. "All maps". */
	backLabel: string;
	/** Label of the "view on site" link, e.g. "View map". */
	viewLabel: string;
	/** Label of the primary save button, e.g. "Save map". */
	saveLabel: string;
}

/**
 * Editor chrome shared by the map and story editors: back link, title, post
 * status, view link, and the save button. The three action labels are passed
 * in because they name the entity being edited; everything else is identical.
 *
 * @param {Object}   props
 * @param {string}   props.pageTitle
 * @param {string}   props.overviewUrl
 * @param {string}   props.viewUrl
 * @param {string}   props.status
 * @param {Function} props.onStatusChange
 * @param {string}   props.saveState
 * @param {boolean}  props.isSaving
 * @param {Function} props.onSave
 * @param {string}   props.backLabel
 * @param {string}   props.viewLabel
 * @param {string}   props.saveLabel
 */
export default function EditorHeader( {
	pageTitle,
	overviewUrl,
	viewUrl,
	status,
	onStatusChange,
	saveState,
	isSaving,
	onSave,
	backLabel,
	viewLabel,
	saveLabel,
}: Props ) {
	return (
		<header className="clouansp-editor-header">
			<Button
				className="clouansp-editor-header__back"
				href={ overviewUrl }
				variant="tertiary"
				size="compact"
				icon={ isRTL() ? arrowRight : arrowLeft }
			>
				{ backLabel }
			</Button>
			<h1 className="clouansp-editor-header__title">{ pageTitle }</h1>
			{ saveState && (
				<span
					className={ `clouansp-editor-header__state${
						saveState === 'failed' ? ' is-failed' : ''
					}` }
				>
					{ SAVE_LABELS[ saveState ] }
				</span>
			) }
			<div className="clouansp-editor-header__actions">
				{ viewUrl && (
					<Button
						href={ viewUrl }
						variant="tertiary"
						size="compact"
						icon={ external }
						target="_blank"
					>
						{ viewLabel }
					</Button>
				) }
				<SelectControl
					label={ __( 'Post status', 'clouds-and-spaceships' ) }
					hideLabelFromVision
					size="compact"
					value={ status }
					disabled={ ! saveState }
					options={ STATUS_OPTIONS }
					onChange={ ( v ) => onStatusChange( v as PostStatus ) }
					prefix={
						<PrefixWrapper>
							<span
								className={ `clouansp-status-dot clouansp-status-dot--${ status }` }
							/>
						</PrefixWrapper>
					}
				/>
				<Button
					variant="primary"
					size="compact"
					isBusy={ isSaving }
					disabled={ isSaving || ! saveState }
					onClick={ () => onSave() }
				>
					{ saveLabel }
				</Button>
			</div>
		</header>
	);
}
