<?php

require_once ROOT_DIR . '/services/Profile/Profile.php';

class Profile_Home extends Profile {
	function launch() : void {
		global $interface;
		//The overview has nothing to show without booklists and activity
		if (!$interface->hasChiliPacFeature('booklists') && !$interface->hasChiliPacFeature('activity')) {
			header('Location: /Profile/Edit');
			exit();
		}
		$interface->assign('activeProfilePage', 'home');
		$this->display('home.tpl', 'My Profile');
	}

	function getBreadcrumbs(): array {
		$breadcrumbs = [];
		$breadcrumbs[] = new Breadcrumb('/Profile/Home', 'My Profile');
		return $breadcrumbs;
	}
}
