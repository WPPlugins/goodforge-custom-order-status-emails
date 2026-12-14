/**
 * WordPress dependencies
 */
import { Button, Modal, SelectControl } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { statusOptions } from './orderStatuses';

/**
 * Confirms the deletion of a status. When orders still use it, asks for the status they move
 * to first; the orders then move in the background and the status is removed afterwards.
 *
 * A Modal, not ConfirmDialog: that one is still experimental in WordPress 7.x.
 *
 * @param {Object}                                                                                                           props               Props.
 * @param {import('./useStatuses').Status}                                                                                   props.status        Status to delete.
 * @param {import('./useStatuses').Status[]}                                                                                 props.statuses      Every custom status, to leave out the ones being deleted.
 * @param {Object<string, string>}                                                                                           props.orderStatuses Labels of every order status, by slug.
 * @param {(slug: string, options?: import('./useStatuses').RemoveOptions) => Promise<import('./useStatuses').RemoveResult>} props.onRemove      Deletes the status (useStatuses().remove).
 * @param {() => void}                                                                                                       props.onClose       Closes the modal.
 * @return {import('react').ReactElement} Modal.
 */
export default function DeleteStatusModal( {
	status,
	statuses,
	orderStatuses,
	onRemove,
	onClose,
} ) {
	const [ orderCount, setOrderCount ] = useState( null );
	const [ target, setTarget ] = useState( '' );
	const [ isBusy, setIsBusy ] = useState( false );

	const excluded = [
		status.slug,
		...statuses
			.filter( ( item ) => item.deleting_to )
			.map( ( item ) => item.slug ),
	];
	const options = statusOptions( orderStatuses, excluded );

	/**
	 * Deletes the status, or switches to the target step when orders use it.
	 */
	const confirm = async () => {
		setIsBusy( true );
		const result = await onRemove( status.slug );

		if ( result.outcome === 'in-use' ) {
			setOrderCount( result.orderCount );
			setIsBusy( false );
			return;
		}

		onClose();
	};

	/**
	 * Moves the orders to the chosen status, then deletes the status in the background.
	 */
	const reassign = async () => {
		setIsBusy( true );
		const result = await onRemove( status.slug, {
			reassignTo: target,
			targetLabel: orderStatuses[ target ] ?? target,
		} );

		if ( result.outcome === 'error' ) {
			setIsBusy( false );
			return;
		}

		onClose();
	};

	return (
		<Modal
			title={ __(
				'Delete status',
				'goodforge-custom-order-status-emails'
			) }
			onRequestClose={ isBusy ? () => {} : onClose }
			size="small"
		>
			{ orderCount === null ? (
				<p>
					{ sprintf(
						/* translators: %s: status label. */
						__(
							'Delete the “%s” status? This can’t be undone.',
							'goodforge-custom-order-status-emails'
						),
						status.label
					) }
				</p>
			) : (
				<SelectControl
					label={ sprintf(
						/* translators: %d: number of orders. */
						_n(
							'%d order uses this status. Move it to:',
							'%d orders use this status. Move them to:',
							orderCount,
							'goodforge-custom-order-status-emails'
						),
						orderCount
					) }
					value={ target }
					options={ [
						{
							label: __(
								'Select a status',
								'goodforge-custom-order-status-emails'
							),
							value: '',
							disabled: true,
						},
						...options,
					] }
					onChange={ setTarget }
					help={ __(
						'The orders move in the background without emails, and each gets an order note. The status is removed when they’re done.',
						'goodforge-custom-order-status-emails'
					) }
					__next40pxDefaultSize
					__nextHasNoMarginBottom
				/>
			) }
			<div className="goodforge-cose-confirm__actions">
				<Button
					variant="tertiary"
					onClick={ onClose }
					disabled={ isBusy }
					__next40pxDefaultSize
				>
					{ __( 'Cancel', 'goodforge-custom-order-status-emails' ) }
				</Button>
				{ orderCount === null ? (
					<Button
						variant="primary"
						isDestructive
						onClick={ confirm }
						isBusy={ isBusy }
						disabled={ isBusy }
						accessibleWhenDisabled
						__next40pxDefaultSize
					>
						{ __(
							'Delete',
							'goodforge-custom-order-status-emails'
						) }
					</Button>
				) : (
					<Button
						variant="primary"
						isDestructive
						onClick={ reassign }
						isBusy={ isBusy }
						disabled={ isBusy || target === '' }
						accessibleWhenDisabled
						__next40pxDefaultSize
					>
						{ __(
							'Move orders and delete',
							'goodforge-custom-order-status-emails'
						) }
					</Button>
				) }
			</div>
		</Modal>
	);
}
