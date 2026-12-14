/**
 * WordPress dependencies
 */
import { speak } from '@wordpress/a11y';
import {
	Button,
	Card,
	CardBody,
	CardHeader,
	Spinner,
	VisuallyHidden,
} from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import DeleteStatusModal from './DeleteStatusModal';
import { ruleSummary } from './orderStatuses';
import StatusForm, { StatusBadge } from './StatusForm';

/**
 * One action button in a status row.
 *
 * @typedef {Object} RowAction
 * @property {string}     name            Unique name, used as the React key.
 * @property {string}     label           Visible text, or the tooltip and accessible name of an icon button.
 * @property {string}     [ariaLabel]     Longer accessible name for a text button; must start with `label`.
 * @property {string}     [icon]          Dashicon name; when set, the button shows only the icon with `label` as tooltip.
 * @property {() => void} onClick         Click handler.
 * @property {boolean}    [disabled]      Whether the action is unavailable.
 * @property {boolean}    [isDestructive] Whether the action removes data.
 */

/**
 * Returns a copy of the list with one item moved to a new index.
 *
 * @param {Array}  list Items.
 * @param {number} from Current index.
 * @param {number} to   New index.
 * @return {Array} Reordered copy.
 */
function moveItem( list, from, to ) {
	const next = [ ...list ];
	const [ item ] = next.splice( from, 1 );
	next.splice( to, 0, item );
	return next;
}

/**
 * Second line of a status row: "Being deleted" while its orders move, otherwise a summary of
 * its automatic transition, if it has one.
 *
 * @param {Object}                         props               Props.
 * @param {import('./useStatuses').Status} props.status        Status.
 * @param {Object<string, string>}         props.orderStatuses Labels of every order status, by slug.
 * @return {import('react').ReactElement|null} Note.
 */
function StatusNote( { status, orderStatuses } ) {
	if ( status.deleting_to ) {
		return (
			<span className="goodforge-cose-status-row__note goodforge-cose-status-row__note--deleting">
				<span className="dashicons dashicons-update" aria-hidden />
				{ __(
					'Being deleted',
					'goodforge-custom-order-status-emails'
				) }
			</span>
		);
	}

	const summary = ruleSummary( status, orderStatuses );
	if ( ! summary ) {
		return null;
	}

	return (
		<span className="goodforge-cose-status-row__note">
			<span aria-hidden>{ summary.visible }</span>
			<VisuallyHidden>{ summary.accessible }</VisuallyHidden>
		</span>
	);
}

/**
 * Statuses tab: lists the custom statuses and adds, edits, reorders and deletes them.
 * Every change is saved immediately through the REST API.
 *
 * A status that is being deleted (`deleting_to` set) shows an indicator, and its actions are disabled.
 *
 * @param {Object}                                                  props               Props.
 * @param {ReturnType<import('./useStatuses').default>}             props.store         State and actions from useStatuses().
 * @param {string[]}                                                props.icons         Icon names offered in the picker.
 * @param {Object<string, string>}                                  props.orderStatuses Labels of every order status, by slug.
 * @param {(status: import('./useStatuses').Status) => RowAction[]} [props.rowActions]  Extra actions per row, shown before Delete.
 * @return {import('react').ReactElement} Tab content.
 */
export default function StatusesTab( {
	store,
	icons,
	orderStatuses,
	rowActions,
} ) {
	const [ editing, setEditing ] = useState( null );
	const [ deleting, setDeleting ] = useState( null );
	const [ draggedSlug, setDraggedSlug ] = useState( null );
	const [ dropTarget, setDropTarget ] = useState( null );

	if ( store.isLoading ) {
		return <Spinner />;
	}

	const statuses = store.statuses ?? [];
	const slugs = statuses.map( ( status ) => status.slug );

	/**
	 * Moves a status and announces its new position to screen readers.
	 *
	 * @param {number} from Current index.
	 * @param {number} to   New index.
	 */
	const move = ( from, to ) => {
		if ( from === to || to < 0 || to >= statuses.length ) {
			return;
		}

		store.reorder( moveItem( statuses, from, to ) );
		speak(
			sprintf(
				/* translators: 1: status label, 2: new position, 3: number of statuses. */
				__(
					'%1$s moved to position %2$d of %3$d.',
					'goodforge-custom-order-status-emails'
				),
				statuses[ from ].label,
				to + 1,
				statuses.length
			)
		);
	};

	/**
	 * Marks where a dragged row would land: before or after the hovered row.
	 *
	 * @param {import('react').DragEvent} event Drag event.
	 * @param {number}                    index Index of the hovered row.
	 */
	const onDragOver = ( event, index ) => {
		if ( draggedSlug === null ) {
			return;
		}

		event.preventDefault();
		event.dataTransfer.dropEffect = 'move';

		const rect = event.currentTarget.getBoundingClientRect();
		const position =
			event.clientY < rect.top + rect.height / 2 ? 'before' : 'after';

		if (
			dropTarget?.index !== index ||
			dropTarget?.position !== position
		) {
			setDropTarget( { index, position } );
		}
	};

	/**
	 * Clears the drag state.
	 */
	const endDrag = () => {
		setDraggedSlug( null );
		setDropTarget( null );
	};

	/**
	 * Moves the dragged row to the marked position.
	 *
	 * @param {import('react').DragEvent} event Drop event.
	 */
	const onDrop = ( event ) => {
		event.preventDefault();

		const from = slugs.indexOf( draggedSlug );
		if ( from !== -1 && dropTarget ) {
			let to =
				dropTarget.position === 'before'
					? dropTarget.index
					: dropTarget.index + 1;
			if ( from < to ) {
				to -= 1;
			}
			move( from, to );
		}

		endDrag();
	};

	/**
	 * Actions for one row, in display order.
	 *
	 * @param {import('./useStatuses').Status} status Status.
	 * @param {number}                         index  Row index.
	 * @return {RowAction[]} Actions.
	 */
	const getRowActions = ( status, index ) => {
		const actions = [
			{
				name: 'edit',
				label: __( 'Edit', 'goodforge-custom-order-status-emails' ),
				ariaLabel: sprintf(
					/* translators: %s: status label. */
					__( 'Edit %s', 'goodforge-custom-order-status-emails' ),
					status.label
				),
				onClick: () => setEditing( { status } ),
			},
			{
				name: 'move-up',
				label: sprintf(
					/* translators: %s: status label. */
					__( 'Move %s up', 'goodforge-custom-order-status-emails' ),
					status.label
				),
				icon: 'arrow-up-alt2',
				onClick: () => move( index, index - 1 ),
				disabled: index === 0 || store.isSaving,
			},
			{
				name: 'move-down',
				label: sprintf(
					/* translators: %s: status label. */
					__(
						'Move %s down',
						'goodforge-custom-order-status-emails'
					),
					status.label
				),
				icon: 'arrow-down-alt2',
				onClick: () => move( index, index + 1 ),
				disabled: index === statuses.length - 1 || store.isSaving,
			},
			...( rowActions ? rowActions( status ) : [] ),
			{
				name: 'delete',
				label: __( 'Delete', 'goodforge-custom-order-status-emails' ),
				ariaLabel: sprintf(
					/* translators: %s: status label. */
					__( 'Delete %s', 'goodforge-custom-order-status-emails' ),
					status.label
				),
				onClick: () => setDeleting( status ),
				isDestructive: true,
			},
		];

		return status.deleting_to
			? actions.map( ( action ) => ( { ...action, disabled: true } ) )
			: actions;
	};

	/**
	 * Saves the form values: creates a status, or updates the one being edited.
	 *
	 * @param {Object} values Form values.
	 * @return {Promise<unknown>} Resolves when saved; rejects with the REST error.
	 */
	const submitForm = ( values ) =>
		editing?.status
			? store.update( editing.status.slug, values )
			: store.create( values );

	return (
		<Card className="goodforge-cose-statuses">
			<CardHeader>
				<h2 className="goodforge-cose-statuses__title">
					{ __(
						'Order statuses',
						'goodforge-custom-order-status-emails'
					) }
				</h2>
				<Button
					variant="primary"
					onClick={ () => setEditing( { status: null } ) }
					disabled={ store.hasLoadError }
					accessibleWhenDisabled
					__next40pxDefaultSize
				>
					{ __(
						'Add status',
						'goodforge-custom-order-status-emails'
					) }
				</Button>
			</CardHeader>
			<CardBody>
				{ store.hasLoadError && (
					<p>
						{ __(
							'The statuses could not be loaded. Reload the page to try again.',
							'goodforge-custom-order-status-emails'
						) }
					</p>
				) }

				{ ! store.hasLoadError && statuses.length === 0 && (
					<p className="goodforge-cose-statuses__empty">
						{ __(
							'There are no custom statuses yet. Add one to use it on orders next to the WooCommerce statuses.',
							'goodforge-custom-order-status-emails'
						) }
					</p>
				) }

				{ statuses.length > 0 && (
					<ul className="goodforge-cose-status-list">
						{ statuses.map( ( status, index ) => {
							const classes = [ 'goodforge-cose-status-row' ];
							if ( status.slug === draggedSlug ) {
								classes.push(
									'goodforge-cose-status-row--dragging'
								);
							}
							if ( dropTarget?.index === index ) {
								classes.push(
									`goodforge-cose-status-row--drop-${ dropTarget.position }`
								);
							}

							return (
								<li
									key={ status.slug }
									className={ classes.join( ' ' ) }
									draggable={ ! store.isSaving }
									onDragStart={ ( event ) => {
										event.dataTransfer.effectAllowed =
											'move';
										event.dataTransfer.setData(
											'text/plain',
											status.slug
										);
										setDraggedSlug( status.slug );
									} }
									onDragOver={ ( event ) =>
										onDragOver( event, index )
									}
									onDrop={ onDrop }
									onDragEnd={ endDrag }
								>
									<span
										className="goodforge-cose-status-row__handle dashicons dashicons-menu"
										title={ __(
											'Drag to reorder',
											'goodforge-custom-order-status-emails'
										) }
										aria-hidden
									/>
									<span className="goodforge-cose-status-row__badge">
										<StatusBadge
											label={ status.label }
											color={ status.color }
											icon={ status.icon }
										/>
										<StatusNote
											status={ status }
											orderStatuses={ orderStatuses }
										/>
									</span>
									<code className="goodforge-cose-status-row__slug">
										{ status.slug }
									</code>
									<span className="goodforge-cose-status-row__paid">
										{ status.is_paid && (
											<>
												<span
													className="dashicons dashicons-yes-alt"
													aria-hidden
												/>
												{ __(
													'Counts as paid',
													'goodforge-custom-order-status-emails'
												) }
											</>
										) }
									</span>
									<span className="goodforge-cose-status-row__actions">
										{ getRowActions( status, index ).map(
											( action ) => (
												<Button
													key={ action.name }
													size="compact"
													variant={
														action.icon
															? undefined
															: 'tertiary'
													}
													icon={ action.icon }
													label={
														action.icon
															? action.label
															: undefined
													}
													aria-label={
														action.icon
															? undefined
															: action.ariaLabel
													}
													onClick={ action.onClick }
													disabled={ action.disabled }
													accessibleWhenDisabled
													isDestructive={
														action.isDestructive
													}
												>
													{ action.icon
														? null
														: action.label }
												</Button>
											)
										) }
									</span>
								</li>
							);
						} ) }
					</ul>
				) }
			</CardBody>

			{ editing && (
				<StatusForm
					status={ editing.status }
					existingSlugs={ slugs }
					icons={ icons }
					orderStatuses={ orderStatuses }
					onSubmit={ submitForm }
					onClose={ () => setEditing( null ) }
				/>
			) }

			{ deleting && (
				<DeleteStatusModal
					status={ deleting }
					statuses={ statuses }
					orderStatuses={ orderStatuses }
					onRemove={ store.remove }
					onClose={ () => setDeleting( null ) }
				/>
			) }
		</Card>
	);
}
