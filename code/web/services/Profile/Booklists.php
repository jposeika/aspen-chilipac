<?php

require_once ROOT_DIR . '/services/Profile/Profile.php';

class Profile_Booklists extends Profile {
	protected ?string $requiredFeature = 'booklists';
	private string $booklistId = '';

	function launch() : void {
		global $interface;
		$interface->assign('activeProfilePage', 'booklists');

		$this->booklistId = $_REQUEST['id'] ?? '';
		if ($this->booklistId !== '') {
			$interface->assign('chiliPacBooklistId', $this->booklistId);
			$this->display('booklist.tpl', 'My Booklist');
		} else {
			$this->display('booklists.tpl', 'My Booklists');
		}
	}

	function getBreadcrumbs(): array {
		$breadcrumbs = [];
		$breadcrumbs[] = new Breadcrumb('/Profile/Home', 'My Profile');
		$breadcrumbs[] = new Breadcrumb('/Profile/Booklists', 'Booklists');
		if ($this->booklistId !== '') {
			$breadcrumbs[] = new Breadcrumb('/Profile/Booklists/' . urlencode($this->booklistId), 'Booklist');
		}
		return $breadcrumbs;
	}
}
