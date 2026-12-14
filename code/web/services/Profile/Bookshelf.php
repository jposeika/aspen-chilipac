<?php

require_once ROOT_DIR . '/services/Profile/Profile.php';

class Profile_Bookshelf extends Profile {
	protected ?string $requiredFeature = 'bookshelves';
	private string $shelf = 'completed';

	function launch() : void {
		global $interface;
		$interface->assign('activeProfilePage', 'bookshelf');

		$shelf = $_REQUEST['id'] ?? 'completed';
		if (!in_array($shelf, ['completed', 'in_progress', 'for_later'])) {
			$shelf = 'completed';
		}
		$this->shelf = $shelf;
		$interface->assign('chiliPacShelf', $shelf);

		$this->display('bookshelf.tpl', 'My Bookshelf');
	}

	function getBreadcrumbs(): array {
		$breadcrumbs = [];
		$breadcrumbs[] = new Breadcrumb('/Profile/Home', 'My Profile');
		$breadcrumbs[] = new Breadcrumb('/Profile/Bookshelf', 'Bookshelf');
		return $breadcrumbs;
	}
}
