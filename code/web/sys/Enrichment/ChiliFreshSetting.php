<?php /** @noinspection PhpMissingFieldTypeInspection */

class ChiliFreshSetting extends DataObject
{
	public $__table = 'chilifresh_settings';    // table name
	public $id;
	public $name;
	public $enabled;
	public $genericArtCode;
	public $chiliPacEnabled;
	public $chiliPacApiKey;
	public $chiliPacImportSecret;
	public $chiliPacListMigrationStarted;

	private $_libraries;

	function getEncryptedFieldNames(): array {
		return ['chiliPacApiKey', 'chiliPacImportSecret'];
	}

	public function getNumericColumnNames(): array {
		return [
			'enabled',
			'chiliPacEnabled',
			'chiliPacListMigrationStarted',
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
				'description' => 'Whether or not ChiliFresh ChiliPAC integration is enabled. When enabled, ChiliFresh ratings and reviews replace Aspen\'s own user ratings and user reviews; syndicated and GoodReads reviews are not affected.',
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
			'chiliPacImportSecret' => [
				'property' => 'chiliPacImportSecret',
				'type' => 'storedPassword',
				'label' => 'ChiliPAC Import Secret',
				'description' => 'The secret supplied by ChiliFresh for importing lists. Patrons\' Aspen lists are copied to ChiliPAC booklists once ChiliPAC is enabled and this is set.',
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
		$ret = parent::update();
		if ($ret !== FALSE) {
			$this->saveLibraries();
			$this->startListMigrationIfNeeded();
		}
		return $ret;
	}

	public function insert(string $context = '') : int|bool {
		$ret = parent::insert();
		if ($ret !== FALSE) {
			$this->saveLibraries();
			$this->startListMigrationIfNeeded();
		}
		return $ret;
	}

	/**
	 * Aspen lists are hidden while ChiliPAC is enabled, so the first time ChiliPAC is turned
	 * on, copy everyone's lists to ChiliPAC booklists in the background. This waits until the
	 * import secret is set, since ChiliFresh rejects imports without it. It only happens once
	 * per setting; the job skips lists that were already migrated.
	 */
	private function startListMigrationIfNeeded() : void {
		if (!$this->chiliPacEnabled || empty($this->chiliPacApiKey) || empty($this->chiliPacImportSecret) || !empty($this->chiliPacListMigrationStarted)) {
			return;
		}
		require_once ROOT_DIR . '/sys/Utils/SystemUtils.php';
		$result = SystemUtils::startBackgroundProcess('migrateListsToChiliPac', [(string)$this->id]);
		if ($result['success']) {
			//Only mark the migration as started once it is running, so a failed start is retried on the next save
			$this->chiliPacListMigrationStarted = time();
			parent::update();
		} else {
			global $logger;
			$logger->log("Could not start the ChiliPAC list migration for setting $this->id: " . $result['message'], Logger::LOG_ERROR);
		}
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
