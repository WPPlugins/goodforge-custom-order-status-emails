/**
 * WordPress dependencies
 */
import { Card, CardBody, Spinner, ToggleControl } from '@wordpress/components';
import { createRoot, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

/**
 * External dependencies
 */
import {
	AdminShell,
	ProTab,
	SaveBar,
	readConfig,
	useOptionStore,
} from '@goodforge/foundation';
import '@goodforge/foundation/admin-shell.scss';

/**
 * Internal dependencies
 */
import { mergeOrderStatuses } from './statuses/orderStatuses';
import StatusesTab from './statuses/StatusesTab';
import TestEmailModal from './statuses/TestEmailModal';
import useStatuses from './statuses/useStatuses';
import './admin.scss';

const MOUNT_ID = 'goodforge-cose-admin-root';

const PRO_FEATURES = [
	__(
		'Conditional rules by payment method, shipping method, product category or order total',
		'goodforge-custom-order-status-emails'
	),
	__(
		'An order progress block for My Account and the thank-you page',
		'goodforge-custom-order-status-emails'
	),
	__(
		'Webhook notifications per status',
		'goodforge-custom-order-status-emails'
	),
	__(
		'Per-role permission to set each status',
		'goodforge-custom-order-status-emails'
	),
	__(
		'Automatic order exports on a schedule or when an order enters a status',
		'goodforge-custom-order-status-emails'
	),
];

/**
 * General settings tab.
 *
 * @param {Object} props       Props.
 * @param {Object} props.store Option store state from useOptionStore().
 * @return {import('react').ReactElement} Tab content.
 */
function GeneralTab( { store } ) {
	if ( store.isLoading ) {
		return <Spinner />;
	}

	return (
		<Card>
			<CardBody>
				<ToggleControl
					__nextHasNoMarginBottom
					label={ __(
						'Keep data when the plugin is deleted',
						'goodforge-custom-order-status-emails'
					) }
					help={ __(
						'When this is on, deleting the plugin leaves its settings and data in the database.',
						'goodforge-custom-order-status-emails'
					) }
					checked={ Boolean( store.values.keep_data_on_uninstall ) }
					onChange={ ( value ) =>
						store.update( 'keep_data_on_uninstall', value )
					}
				/>
			</CardBody>
		</Card>
	);
}

/**
 * Settings app.
 *
 * @param {Object} props        Props.
 * @param {Object} props.config Boot data from the settings page: `restPath` (settings route), `statusesPath` (statuses route),
 *                              `icons` (Dashicon names without the `dashicons-` prefix, in picker order), `orderStatuses`
 *                              (labels of every order status by slug without `wc-`), `testEmailRecipient`
 *                              (current user's email), `emailSettingsUrl` (ends in `section=`), `emailIdPrefix`, `isProActive` and `proUrl`.
 * @return {import('react').ReactElement} App.
 */
function App( { config } ) {
	const store = useOptionStore( config.restPath );
	const statuses = useStatuses( config.statusesPath );
	const icons = Array.isArray( config.icons ) ? config.icons : [];
	const [ testing, setTesting ] = useState( null );
	const orderStatuses = mergeOrderStatuses(
		config.orderStatuses,
		statuses.statuses,
		statuses.deletedSlugs
	);

	const tabs = [
		{
			name: 'statuses',
			title: __( 'Statuses', 'goodforge-custom-order-status-emails' ),
			render: () => (
				<>
					<StatusesTab
						store={ statuses }
						icons={ icons }
						orderStatuses={ orderStatuses }
						rowActions={ ( status ) => [
							{
								name: 'test-email',
								label: __(
									'Test emails',
									'goodforge-custom-order-status-emails'
								),
								ariaLabel: sprintf(
									/* translators: %s: status label. */
									__(
										'Test emails of %s',
										'goodforge-custom-order-status-emails'
									),
									status.label
								),
								onClick: () => setTesting( status ),
							},
						] }
					/>
					{ testing && (
						<TestEmailModal
							status={ testing }
							statusesPath={ config.statusesPath }
							recipient={ config.testEmailRecipient ?? '' }
							emailSettingsUrl={ config.emailSettingsUrl ?? '' }
							emailIdPrefix={ config.emailIdPrefix ?? '' }
							onClose={ () => setTesting( null ) }
						/>
					) }
				</>
			),
		},
		{
			name: 'general',
			title: __( 'General', 'goodforge-custom-order-status-emails' ),
			// The save bar belongs to this tab's option store only: statuses save on their own.
			render: () => (
				<>
					<GeneralTab store={ store } />
					<SaveBar
						isDirty={ store.isDirty }
						isSaving={ store.isSaving }
						onSave={ store.save }
						onDiscard={ store.discard }
					/>
				</>
			),
		},
	];

	if ( ! config.isProActive ) {
		tabs.push( {
			name: 'pro',
			title: __( 'Pro', 'goodforge-custom-order-status-emails' ),
			render: () => (
				<ProTab
					summary={ __(
						'Rules, customer progress tracking, webhooks and automatic order exports.',
						'goodforge-custom-order-status-emails'
					) }
					features={ PRO_FEATURES }
					url={ config.proUrl }
					isProActive={ config.isProActive }
				/>
			),
		} );
	}

	return (
		<AdminShell
			title={ __(
				'Custom Order Status and Emails',
				'goodforge-custom-order-status-emails'
			) }
			tabs={ tabs }
		/>
	);
}

const root = document.getElementById( MOUNT_ID );

if ( root ) {
	createRoot( root ).render( <App config={ readConfig( root ) } /> );
}
