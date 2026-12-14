/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { Button, ExternalLink, Modal, Notice } from '@wordpress/components';
import { useDispatch } from '@wordpress/data';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';

/**
 * The status emails, in display order. `type` matches the REST `type` argument and the
 * PHP `EmailType` enum.
 *
 * @return {{type: string, title: string}[]} Email types.
 */
function emailTypes() {
	return [
		{
			type: 'customer',
			title: __(
				'Customer email',
				'goodforge-custom-order-status-emails'
			),
		},
		{
			type: 'admin',
			title: __( 'Admin email', 'goodforge-custom-order-status-emails' ),
		},
	];
}

/**
 * WooCommerce email id of a status email. Mirrors `EmailType::email_id()` in PHP.
 *
 * @param {string} prefix Option and hook prefix, for example `goodforge_cose_`.
 * @param {string} type   `customer` or `admin`.
 * @param {string} slug   Status slug.
 * @return {string} Email id, for example `goodforge_cose_customer_in_production`.
 */
export function emailId( prefix, type, slug ) {
	return `${ prefix }${ type }_${ slug.replace( /-/g, '_' ) }`;
}

/**
 * Sends a test of a status's customer or admin email to the current user, and links to
 * the email's settings under WooCommerce > Settings > Emails.
 *
 * @param {Object}                         props                  Props.
 * @param {import('./useStatuses').Status} props.status           Status.
 * @param {string}                         props.statusesPath     Statuses REST route.
 * @param {string}                         props.recipient        Current user's email address.
 * @param {string}                         props.emailSettingsUrl Email settings URL, ending in `section=`.
 * @param {string}                         props.emailIdPrefix    Email id prefix.
 * @param {() => void}                     props.onClose          Closes the modal.
 * @return {import('react').ReactElement} Modal.
 */
export default function TestEmailModal( {
	status,
	statusesPath,
	recipient,
	emailSettingsUrl,
	emailIdPrefix,
	onClose,
} ) {
	const [ sending, setSending ] = useState( null );
	const [ error, setError ] = useState( null );
	const { createSuccessNotice } = useDispatch( noticesStore );

	const send = async ( type ) => {
		setSending( type );
		setError( null );

		try {
			const result = await apiFetch( {
				path: `${ statusesPath }/${ status.slug }/test-email`,
				method: 'POST',
				data: { type },
			} );
			createSuccessNotice(
				sprintf(
					/* translators: %s: email address. */
					__(
						'Test email sent to %s.',
						'goodforge-custom-order-status-emails'
					),
					result?.recipient ?? recipient
				),
				{ type: 'snackbar' }
			);
			onClose();
		} catch ( requestError ) {
			setError(
				requestError?.message ??
					__(
						'The test email could not be sent.',
						'goodforge-custom-order-status-emails'
					)
			);
			setSending( null );
		}
	};

	return (
		<Modal
			title={ sprintf(
				/* translators: %s: status label. */
				__(
					'Test the “%s” emails',
					'goodforge-custom-order-status-emails'
				),
				status.label
			) }
			onRequestClose={ onClose }
			size="medium"
		>
			<p>
				{ recipient
					? sprintf(
							/* translators: %s: email address. */
							__(
								'The test goes to your address, %s. It uses your newest order, or a sample order if the store has none, and is sent even when the email is turned off.',
								'goodforge-custom-order-status-emails'
							),
							recipient
						)
					: __(
							'Your user profile has no email address, so a test can’t be sent. Add one under Users > Profile.',
							'goodforge-custom-order-status-emails'
						) }
			</p>

			{ error && (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) }

			<ul className="goodforge-cose-test-email__list">
				{ emailTypes().map( ( { type, title } ) => (
					<li
						key={ type }
						className="goodforge-cose-test-email__item"
					>
						<span className="goodforge-cose-test-email__title">
							{ title }
						</span>
						{ emailSettingsUrl && (
							<ExternalLink
								href={
									emailSettingsUrl +
									emailId( emailIdPrefix, type, status.slug )
								}
							>
								{ __(
									'Edit subject and heading',
									'goodforge-custom-order-status-emails'
								) }
							</ExternalLink>
						) }
						<Button
							variant="secondary"
							onClick={ () => send( type ) }
							isBusy={ sending === type }
							disabled={ ! recipient || sending !== null }
							accessibleWhenDisabled
							__next40pxDefaultSize
						>
							{ sprintf(
								/* translators: %s: "Customer email" or "Admin email". */
								__(
									'Send test: %s',
									'goodforge-custom-order-status-emails'
								),
								title
							) }
						</Button>
					</li>
				) ) }
			</ul>
		</Modal>
	);
}
