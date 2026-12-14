<?php

require_once ROOT_DIR . '/services/Profile/Profile.php';

/**
 * Public profile of another ChiliPAC user, e.g. /Profile/4mMAn.
 * The user is loaded client side from the ChiliPAC API (which returns a 404 for
 * unknown users and a 403 for profiles that are not public), so this action only
 * wraps it in Aspen's layout.
 */
class Profile_User extends Profile {
	protected ?string $requiredFeature = 'profiles';
	//ChiliPAC profiles are public, so anyone can view them.
	protected bool $requireLogin = false;

	private string $userId = '';

	function launch() : void {
		global $interface;

		$this->userId = $_REQUEST['id'] ?? '';
		if ($this->userId === '') {
			header('Location: /Profile/Home');
			die();
		}

		//The logged in user's own profile lives at /Profile/Home.
		$ownId = $interface->getVariable('chiliPacHashId');
		if (!empty($ownId) && $ownId === $this->userId) {
			header('Location: /Profile/Home');
			die();
		}

		$interface->assign('chiliPacUserProps', json_encode(['id' => $this->userId] + $this->getRecordLinkSettings(), JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT));
		$this->display('user.tpl', 'User Profile', 'Profile/user-sidebar.tpl');
	}

	function getBreadcrumbs(): array {
		$breadcrumbs = [];
		//The nickname is only known once the page loads the user, so show a
		//generic "User Profile" label that the Vue component replaces.
		$breadcrumbs[] = new Breadcrumb('/Profile/' . urlencode($this->userId), 'User Profile');
		return $breadcrumbs;
	}
}
