/**
 * WordPress dependencies
 */
import { TabPanel } from '@wordpress/components';
import { useCallback, useMemo } from '@wordpress/element';

/**
 * Internal dependencies
 */
import NoticesArea from './NoticesArea';

/**
 * Reads the `tab` query argument.
 *
 * @return {string|null} Tab name from the URL.
 */
function getTabFromUrl() {
	return new URL( window.location.href ).searchParams.get( 'tab' );
}

/**
 * Writes the `tab` query argument without reloading, so a reload or a shared link
 * opens the same tab.
 *
 * @param {string} tab Tab name.
 */
function setTabInUrl( tab ) {
	const url = new URL( window.location.href );
	url.searchParams.set( 'tab', tab );
	window.history.replaceState( null, '', url );
}

/**
 * Page layout shared by every GoodForge settings screen: header, notices and tabs.
 *
 * @param {Object}                                                                        props          Props.
 * @param {string}                                                                        props.title    Page heading.
 * @param {Array<{name: string, title: string, render: () => import('react').ReactNode}>} props.tabs     Tabs. Each `render` returns the tab content.
 * @param {import('react').ReactNode}                                                     props.children Optional content below the tabs, such as a SaveBar.
 * @return {import('react').ReactElement} Shell.
 */
export default function AdminShell( { title, tabs, children } ) {
	const initialTabName = useMemo( () => {
		const requested = getTabFromUrl();
		return tabs.some( ( tab ) => tab.name === requested )
			? requested
			: tabs[ 0 ]?.name;
	}, [ tabs ] );

	const renderTab = useCallback(
		( tab ) => tabs.find( ( { name } ) => name === tab.name )?.render(),
		[ tabs ]
	);

	return (
		<div className="goodforge-admin-shell">
			<header className="goodforge-admin-shell__header">
				<h1 className="goodforge-admin-shell__title">{ title }</h1>
			</header>
			<NoticesArea />
			{ tabs.length > 1 ? (
				<TabPanel
					className="goodforge-admin-shell__tabs"
					tabs={ tabs.map( ( { name, title: tabTitle } ) => ( {
						name,
						title: tabTitle,
					} ) ) }
					initialTabName={ initialTabName }
					onSelect={ setTabInUrl }
				>
					{ renderTab }
				</TabPanel>
			) : (
				<div className="goodforge-admin-shell__content">
					{ tabs[ 0 ]?.render() }
				</div>
			) }
			{ children }
		</div>
	);
}
