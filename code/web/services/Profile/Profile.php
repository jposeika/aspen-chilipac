<?php

/**
 * Base class for the custom ChiliPAC profile pages (booklist and bookshelf management).
 * Mirrors the MyAccount layout: requires a logged in user and shows a left hand menu.
 */
abstract class Profile extends Action {
	protected bool $requireLogin = true;
	//The ChiliPAC feature a page belongs to, or null if every plan includes it.
	protected ?string $requiredFeature = null;

	function __construct($isStandalonePage = false) {
		parent::__construct($isStandalonePage);

		global $interface;
		//These pages only exist when ChiliPAC is enabled and the library's plan includes them.
		if (empty($interface->getVariable('chiliPacEnabled')) || ($this->requiredFeature !== null && !$interface->hasChiliPacFeature($this->requiredFeature))) {
			$this->showNotFound();
		}

		if ($this->requireLogin) {
			if (!UserAccount::isLoggedIn()) {
				require_once ROOT_DIR . '/services/MyAccount/Login.php';
				$loginAction = new MyAccount_Login($isStandalonePage);
				$loginAction->launch();
				exit();
			}
			//Users who did not log in with a library card (e.g. Aspen admin accounts) have no ChiliPAC account.
			if (empty($interface->getVariable('chiliPacAccountAvailable'))) {
				$this->showNotFound();
			}
		}
	}

	private function showNotFound(): never {
		global $interface;
		$interface->assign('module', 'Error');
		$interface->assign('action', 'Handle404');
		require_once ROOT_DIR . '/services/Error/Handle404.php';
		$actionClass = new Error_Handle404();
		$actionClass->launch();
		die();
	}

	private ?array $recordLinkSettings = null;

	/**
	 * The indexing profile provides the source for Aspen cover URLs (e.g. polaris:12345)
	 * and the record URL component for links to the record details page.
	 *
	 * @return array{recordSource: string, recordUrlComponent: string}
	 */
	protected function getRecordLinkSettings(): array {
		if ($this->recordLinkSettings === null) {
			require_once ROOT_DIR . '/sys/Indexing/IndexingProfile.php';
			$indexingProfile = new IndexingProfile();
			$this->recordLinkSettings = [
				'recordSource' => 'ils',
				'recordUrlComponent' => 'Record',
			];
			if ($indexingProfile->find(true)) {
				$this->recordLinkSettings = [
					'recordSource' => $indexingProfile->name,
					'recordUrlComponent' => $indexingProfile->recordUrlComponent,
				];
			}
		}
		return $this->recordLinkSettings;
	}

	/**
	 * @param string $mainContentTemplate Name of the Smarty template for the main content of the page.
	 * @param string $pageTitle What to display in the html title tag; run through the translator.
	 * @param string|null $sidebar The sidebar template to display on the left.
	 * @param bool $translateTitle
	 */
	function display($mainContentTemplate, $pageTitle = 'My Profile', $sidebar = 'Profile/profile-sidebar.tpl', $translateTitle = true) {
		global $interface;
		//Every profile page needs these for the Recommended Items sidebar section.
		$recordLinkSettings = $this->getRecordLinkSettings();
		$interface->assign('chiliPacRecordSource', $recordLinkSettings['recordSource']);
		$interface->assign('chiliPacRecordUrlComponent', $recordLinkSettings['recordUrlComponent']);

		parent::display($mainContentTemplate, $pageTitle, $sidebar, $translateTitle);
	}
}
