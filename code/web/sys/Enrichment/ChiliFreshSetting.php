<?php /** @noinspection PhpMissingFieldTypeInspection */

require_once ROOT_DIR . '/sys/Enrichment/ChiliPacFeatures.php';

class ChiliFreshSetting extends DataObject
{
	public $__table = 'chilifresh_settings';    // table name
	public $id;
	public $name;
	public $enabled;
	public $genericArtCode;
	public $chiliPacEnabled;
	public $chiliPacApiKey;
	public $chiliPacClientSecret;
	/**
	 * When the list migration was started. 0 while the plan has no booklists, which makes the
	 * migration start once it does. Null if it never started or has to wait for the next save.
	 */
	public $chiliPacListMigrationStarted;
	/** JSON of the last known features, see getChiliPacFeatures() */
	public $chiliPacFeatures;
	public $chiliPacFeaturesNextCheck;

	private $_libraries;

	function getEncryptedFieldNames(): array {
		return ['chiliPacApiKey', 'chiliPacClientSecret'];
	}

	public function getNumericColumnNames(): array {
		return [
			'enabled',
			'chiliPacEnabled',
			'chiliPacListMigrationStarted',
			'chiliPacFeaturesNextCheck',
		];
	}

	static $_objectStructure = [];

	static function getObjectStructure(string $context = ''): array
	{
		if (isset(self::$_objectStructure[$context]) && self::$_objectStructure[$context] !== null) {
			return self::$_objectStructure[$context];
		}

		$libraryList = Library::getLibraryList(!UserAccount::userHasPermission('Administer All Libraries'));
		$structure = [
			'id' => [
				'property' => 'id',
				'type' => 'label',
				'label' => 'Id',
				'description' => 'The unique id',
			],
			'name' => [
				'property' => 'name',
				'type' => 'text',
				'label' => 'Name',
				'description' => 'A name to identify these settings',
				'maxlength' => 50,
			],
			'enabled' => [
				'property' => 'enabled',
				'type' => 'checkbox',
				'label' => 'Cover Art Integration Enabled',
				'description' => 'Whether or not ChiliFresh cover art integration is enabled',
				'default' => 1,
			],
			'genericArtCode' => [
				'property' => 'genericArtCode',
				'type' => 'text',
				'label' => 'Generic Art Code',
				'description' => 'Optional code supplied by ChiliFresh to specify fallback image to use',
				'maxlength' => 255,
				'required' => false,
			],
			'chiliPacEnabled' => [
				'property' => 'chiliPacEnabled',
				'type' => 'checkbox',
				'label' => 'ChiliPAC Enabled',
				'description' => 'Whether or not ChiliFresh ChiliPAC integration is enabled. When enabled, ChiliFresh ratings and reviews replace Aspen\'s own user ratings and user reviews; syndicated and GoodReads reviews are not affected. The other ChiliPAC features depend on the plan the library has with ChiliFresh. If the plan includes booklists, they replace Aspen lists. If booklists are later removed from the plan, patrons see their Aspen lists again, but booklists made or changed in ChiliPAC are not copied back.',
				'default' => 0,
			],
			'chiliPacApiKey' => [
				'property' => 'chiliPacApiKey',
				'type' => 'storedPassword',
				'label' => 'ChiliPAC API Key',
				'description' => 'The API key supplied by ChiliFresh for ChiliPAC',
				'required' => false,
				'hideInLists' => true,
				'serverValidation' => 'validateChiliPacApiKey',
			],
			'chiliPacClientSecret' => [
				'property' => 'chiliPacClientSecret',
				'type' => 'storedPassword',
				'label' => 'ChiliPAC Client Secret',
				'description' => 'The secret supplied by ChiliFresh along with the API key. Aspen\'s server sends it for requests that act on behalf of a patron, such as copying patrons\' Aspen lists to ChiliPAC booklists once ChiliPAC is enabled and the library\'s plan includes booklists.',
				'required' => false,
				'hideInLists' => true,
			],
			'libraries' => [
				'property' => 'libraries',
				'type' => 'multiSelect',
				'listStyle' => 'checkboxSimple',
				'label' => 'Libraries',
				'description' => 'Define libraries that use these settings',
				'values' => $libraryList,
				'hideInLists' => true,
			],
		];

		self::$_objectStructure[$context] = $structure;
		return self::$_objectStructure[$context];
	}

	public function __get($name) {
		if ($name == "libraries") {
			if (!isset($this->_libraries) && $this->id) {
				$this->_libraries = [];
				$obj = new Library();
				$obj->chiliFreshSettingId = $this->id;
				$obj->find();
				while ($obj->fetch()) {
					$this->_libraries[$obj->libraryId] = $obj->libraryId;
				}
			}
			return $this->_libraries;
		} else {
			return parent::__get($name);
		}
	}

	public function __set($name, $value) {
		if ($name == "libraries") {
			$this->_libraries = $value;
		} else {
			parent::__set($name, $value);
		}
	}

	public function validateChiliPacApiKey(): array {
		$result = [
			'validatedOk' => true,
			'errors' => [],
		];
		if (!$this->chiliPacEnabled) {
			return $result;
		}
		if (empty($this->chiliPacApiKey)) {
			$result['validatedOk'] = false;
			$result['errors'][] = translate([
				'text' => 'A ChiliPAC API key is required when ChiliPAC is enabled.',
				'isAdminFacing' => true,
			]);
			return $result;
		}
		require_once ROOT_DIR . '/sys/Enrichment/ChilipacApi.php';
		$api = new ChilipacApi(ChilipacApi::getBaseUrl(), $this->chiliPacApiKey);
		if (!$api->checkCredentials()) {
			$result['validatedOk'] = false;
			$result['errors'][] = translate([
				'text' => 'The ChiliPAC API key was rejected by ChiliFresh.',
				'isAdminFacing' => true,
			]);
		}
		return $result;
	}

	public function update(string $context = '') : int|bool {
		$apiKeyChanged = in_array('chiliPacApiKey', $this->_changedFields ?? []);
		$ret = parent::update();
		if ($ret !== FALSE) {
			$this->saveLibraries();
			if ($apiKeyChanged) {
				//The known features belong to the previous key
				$this->saveChiliPacState(['chiliPacFeatures' => null]);
			}
			$this->startListMigrationAfterSave();
		}
		return $ret;
	}

	public function insert(string $context = '') : int|bool {
		$ret = parent::insert();
		if ($ret !== FALSE) {
			$this->saveLibraries();
			$this->startListMigrationAfterSave();
		}
		return $ret;
	}

	/**
	 * The ChiliPAC features the plan of the library includes. ChiliFresh is asked again when the
	 * last answer is too old. If it can't be reached the last known features are used, or all of
	 * them if they were never known, as is the case with a server that does not have plans yet.
	 *
	 * @return array<string, bool> Every feature in ChiliPacFeatures::ALL, all off if ChiliPAC is disabled.
	 */
	public function getChiliPacFeatures() : array {
		if (!$this->chiliPacEnabled) {
			return array_fill_keys(ChiliPacFeatures::ALL, false);
		}
		if ($this->claimFeaturesCheck()) {
			$this->refreshChiliPacFeatures();
		}
		return ChiliPacFeatures::fromStored($this->chiliPacFeatures) ?? ChiliPacFeatures::full();
	}

	/**
	 * Ask ChiliFresh for the features now and remember the answer.
	 *
	 * @return int The HTTP status of the request, 0 if it could not be made.
	 */
	public function refreshChiliPacFeatures() : int {
		require_once ROOT_DIR . '/sys/Enrichment/ChilipacApi.php';
		$api = ChilipacApi::forSetting($this);
		if ($api === null) {
			return 0;
		}
		$response = $api->getClient();
		$responseCode = $api->getResponseCode();
		$features = ChiliPacFeatures::fromResponse($responseCode, $response);
		if ($features !== null) {
			$state = [
				'chiliPacFeatures' => json_encode($features),
				'chiliPacFeaturesNextCheck' => time() + ChiliPacFeatures::CHECK_INTERVAL,
			];
			if (!$features['booklists']) {
				//Patrons use their Aspen lists for now, so migrate what they add if booklists are turned on later
				$state['chiliPacListMigrationStarted'] = 0;
			}
			$this->saveChiliPacState($state);
		} else {
			$retryIn = $responseCode == 404 ? ChiliPacFeatures::CHECK_INTERVAL : ChiliPacFeatures::RETRY_INTERVAL;
			$this->saveChiliPacState(['chiliPacFeaturesNextCheck' => time() + $retryIn]);
		}
		return $responseCode;
	}

	/**
	 * Whether the features have to be checked, and by this request. Pushing the next check back
	 * before making it keeps other requests from waiting on ChiliFresh at the same time.
	 */
	private function claimFeaturesCheck() : bool {
		$now = time();
		if (empty($this->id) || (int)$this->chiliPacFeaturesNextCheck > $now) {
			return false;
		}
		global $aspen_db;
		try {
			$stmt = $aspen_db->prepare("UPDATE chilifresh_settings SET chiliPacFeaturesNextCheck = ? WHERE id = ? AND (chiliPacFeaturesNextCheck IS NULL OR chiliPacFeaturesNextCheck <= ?)");
			$stmt->execute([$now + ChiliPacFeatures::RETRY_INTERVAL, $this->id, $now]);
			return $stmt->rowCount() == 1;
		} catch (PDOException) {
			//The database update that adds the columns has not been run yet
			return false;
		}
	}

	/**
	 * Save values that Aspen keeps track of itself, without the side effects of update().
	 *
	 * @param array $values Column name => value.
	 */
	private function saveChiliPacState(array $values) : void {
		global $aspen_db;
		$assignments = implode(', ', array_map(function ($column) {
			return "$column = ?";
		}, array_keys($values)));
		try {
			$stmt = $aspen_db->prepare("UPDATE chilifresh_settings SET $assignments WHERE id = ?");
			$stmt->execute(array_merge(array_values($values), [$this->id]));
		} catch (PDOException $e) {
			global $logger;
			$logger->log("Could not save the ChiliPAC state of setting $this->id: " . $e->getMessage(), Logger::LOG_ERROR);
			return;
		}
		foreach ($values as $column => $value) {
			$this->$column = $value;
		}
	}

	private function canMigrateLists() : bool {
		return $this->chiliPacEnabled && !empty($this->chiliPacApiKey) && !empty($this->chiliPacClientSecret) && empty($this->chiliPacListMigrationStarted);
	}

	/**
	 * Aspen lists are hidden while ChiliPAC booklists are available, so the first time they are,
	 * copy everyone's lists to ChiliPAC booklists in the background. This waits until the client
	 * secret is set, since ChiliFresh rejects imports without it. It only happens again if the
	 * plan loses booklists and gets them back; the job skips lists that were already migrated.
	 */
	private function startListMigrationAfterSave() : void {
		if (!$this->chiliPacEnabled || empty($this->chiliPacApiKey)) {
			return;
		}
		$responseCode = $this->refreshChiliPacFeatures();
		$features = ChiliPacFeatures::fromStored($this->chiliPacFeatures);
		if ($features === null && $responseCode == 404) {
			//The server does not have plans yet, so every library has booklists
			$features = ChiliPacFeatures::full();
		}
		if (!empty($features['booklists']) && $this->canMigrateLists()) {
			$this->startListMigration();
		}
	}

	/**
	 * Whether the plan did not include booklists before but does now, so the lists have to be
	 * migrated without waiting for an administrator to save the settings.
	 */
	public function isListMigrationPending() : bool {
		return $this->canMigrateLists()
			&& $this->chiliPacListMigrationStarted !== null
			&& !empty(ChiliPacFeatures::fromStored($this->chiliPacFeatures)['booklists']);
	}

	/** Start a pending list migration. Does nothing unless the active user is staff. */
	public function startPendingListMigration() : void {
		if ($this->isListMigrationPending() && UserAccount::isStaff()) {
			$this->startListMigration();
		}
	}

	private function startListMigration() : void {
		//Mark it as started first, and only once, so that simultaneous requests can't start it twice
		global $aspen_db;
		$now = time();
		$stmt = $aspen_db->prepare("UPDATE chilifresh_settings SET chiliPacListMigrationStarted = ? WHERE id = ? AND (chiliPacListMigrationStarted IS NULL OR chiliPacListMigrationStarted = 0)");
		$stmt->execute([$now, $this->id]);
		if ($stmt->rowCount() != 1) {
			return;
		}
		$this->chiliPacListMigrationStarted = $now;

		require_once ROOT_DIR . '/sys/Utils/SystemUtils.php';
		$result = SystemUtils::startBackgroundProcess('migrateListsToChiliPac', [(string)$this->id]);
		if (!$result['success']) {
			$this->retryListMigrationOnSave();
			global $logger;
			$logger->log("Could not start the ChiliPAC list migration for setting $this->id: " . $result['message'], Logger::LOG_ERROR);
		}
	}

	/** Forget that the list migration was started, so it starts again the next time the settings are saved. */
	public function retryListMigrationOnSave() : void {
		$this->saveChiliPacState(['chiliPacListMigrationStarted' => null]);
	}

	public function saveLibraries() : void {
		if (isset ($this->_libraries) && is_array($this->_libraries)) {
			$libraryList = Library::getLibraryList(!UserAccount::userHasPermission('Administer All Libraries'));
			foreach ($libraryList as $libraryId => $displayName) {
				$library = new Library();
				$library->libraryId = $libraryId;
				$library->find(true);
				if (in_array($libraryId, $this->_libraries)) {
					//We want to apply the scope to this library
					if ($library->chiliFreshSettingId != $this->id) {
						$library->chiliFreshSettingId = $this->id;
						$library->update();
					}
				} else {
					//It should not be applied to this scope. Only change if it was applied to the scope
					if ($library->chiliFreshSettingId == $this->id) {
						$library->chiliFreshSettingId = -1;
						$library->update();
					}
				}
			}
			unset($this->_libraries);
		}
	}
}
