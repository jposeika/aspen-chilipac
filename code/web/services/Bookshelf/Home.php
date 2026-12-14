<?php

require_once ROOT_DIR . '/services/Profile/Profile.php';

/**
 * Public facing bookshelf of a ChiliPAC user, e.g. /Bookshelf/4mMAn/in_progress.
 * The items are loaded client side from the ChiliPAC API (which returns a 404 for
 * unknown users and for bookshelves that are not public), so this action only
 * wraps them in Aspen's layout, with the user's profile card in the sidebar.
 */
class Bookshelf_Home extends Profile {
	protected ?string $requiredFeature = 'bookshelves';
	//Public bookshelves can be viewed by anyone.
	protected bool $requireLogin = false;

	private string $userId = '';
	private string $shelf = 'completed';

	function launch() : void {
		global $interface;

		$this->userId = $_REQUEST['id'] ?? '';
		$shelf = $_REQUEST['shelf'] ?? '';
		$this->shelf = in_array($shelf, ['completed', 'in_progress', 'for_later']) ? $shelf : 'completed';

		$interface->assign('publicBookshelfProps', json_encode([
			'userId' => $this->userId,
			'shelf' => $this->shelf,
		] + $this->getRecordLinkSettings(), JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT));
		$this->display('home.tpl', 'Bookshelf', 'Profile/user-sidebar.tpl');
	}

	function getBreadcrumbs(): array {
		$breadcrumbs = [];
		//The nickname is only known once the page loads the user, so show a
		//generic "User Profile" label that the Vue component replaces.
		$breadcrumbs[] = new Breadcrumb('/Profile/' . urlencode($this->userId), 'User Profile');
		$breadcrumbs[] = new Breadcrumb('/Bookshelf/' . urlencode($this->userId) . '/' . $this->shelf, 'Bookshelf');
		return $breadcrumbs;
	}
}
