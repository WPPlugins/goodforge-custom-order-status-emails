/**
 * WordPress dependencies
 */
import { NoticeList, SnackbarList } from '@wordpress/components';
import { useDispatch, useSelect } from '@wordpress/data';
import { store as noticesStore } from '@wordpress/notices';

/**
 * Renders notices from the `core/notices` store inside our own page only.
 * Inline notices appear at the top; snackbars appear at the bottom left.
 *
 * @return {import('react').ReactElement} Notices.
 */
export default function NoticesArea() {
	const notices = useSelect(
		( select ) => select( noticesStore ).getNotices(),
		[]
	);
	const { removeNotice } = useDispatch( noticesStore );

	const inline = notices.filter( ( notice ) => notice.type !== 'snackbar' );
	const snackbars = notices.filter(
		( notice ) => notice.type === 'snackbar'
	);

	return (
		<>
			<NoticeList
				className="goodforge-admin-shell__notices"
				notices={ inline }
				onRemove={ removeNotice }
			/>
			<SnackbarList
				className="goodforge-admin-shell__snackbars"
				notices={ snackbars }
				onRemove={ removeNotice }
			/>
		</>
	);
}
