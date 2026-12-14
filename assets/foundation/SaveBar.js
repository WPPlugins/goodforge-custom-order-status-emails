/**
 * WordPress dependencies
 */
import { Button } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * Sticky bar with Save and Discard buttons, enabled only when there are unsaved changes.
 *
 * @param {Object}     props           Props.
 * @param {boolean}    props.isDirty   Whether the form has unsaved changes.
 * @param {boolean}    props.isSaving  Whether a save is in progress.
 * @param {() => void} props.onSave    Save handler.
 * @param {() => void} props.onDiscard Discard handler.
 * @return {import('react').ReactElement} Save bar.
 */
export default function SaveBar( { isDirty, isSaving, onSave, onDiscard } ) {
	return (
		<div className="goodforge-save-bar">
			<span className="goodforge-save-bar__status" aria-live="polite">
				{ isDirty
					? __( 'You have unsaved changes.', 'goodforge-foundation' )
					: __( 'All changes saved.', 'goodforge-foundation' ) }
			</span>
			<Button
				variant="tertiary"
				onClick={ onDiscard }
				disabled={ ! isDirty || isSaving }
				__next40pxDefaultSize
			>
				{ __( 'Discard changes', 'goodforge-foundation' ) }
			</Button>
			<Button
				variant="primary"
				onClick={ onSave }
				isBusy={ isSaving }
				disabled={ ! isDirty || isSaving }
				accessibleWhenDisabled
				__next40pxDefaultSize
			>
				{ __( 'Save changes', 'goodforge-foundation' ) }
			</Button>
		</div>
	);
}
