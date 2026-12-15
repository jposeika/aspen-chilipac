<?php
/**
 * Copies Aspen user lists to ChiliPAC booklists. Aspen lists are hidden while a library has
 * ChiliPAC booklists, so this runs in the background the first time a ChiliFresh setting is
 * saved with ChiliPAC enabled, or once booklists are added to the library's plan.
 *
 * Only grouped works that map to an ILS bib are migrated; other list entries are skipped.
 * Migrated lists are kept in Aspen and marked with their ChiliPAC booklist id, so running
 * this again only picks up lists that have not been migrated yet.
 *
 * Parameters (positional)
 * 1) server name
 * 2) background process ID
 * 3) ChiliFresh setting ID
 */

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../bootstrap_aspen.php';

set_time_limit(0);

require_once ROOT_DIR . '/sys/Administration/BackgroundProcess.php';
require_once ROOT_DIR . '/sys/Enrichment/ChiliFreshSetting.php';
require_once ROOT_DIR . '/sys/Enrichment/ChilipacApi.php';

global $aspen_db;

if ($argc <= 2) {
	echo "Usage: migrateListsToChiliPac.php serverName backgroundProcessId chiliFreshSettingId\n";
	die();
}

$backgroundProcess = new BackgroundProcess();
$backgroundProcess->id = $argv[2];
if (!$backgroundProcess->find(true)) {
	echo "Could not find the specified background process\n";
	die();
}
if (!$backgroundProcess->isRunning) {
	$backgroundProcess->addNote('Error, attempted to restart previously completed background process');
	die();
}

if ($argc <= 3) {
	$backgroundProcess->endProcess('The ChiliFresh setting was not provided');
	die();
}

$setting = new ChiliFreshSetting();
$setting->id = (int)$argv[3];
if (!$setting->find(true)) {
	$backgroundProcess->endProcess('Could not find the ChiliFresh setting');
	die();
}
if (!$setting->chiliPacEnabled) {
	$backgroundProcess->endProcess('ChiliPAC is not enabled for this setting');
	die();
}
if (empty($setting->chiliPacClientSecret)) {
	$backgroundProcess->endProcess('The ChiliPAC client secret is not set');
	die();
}
$api = ChilipacApi::forSetting($setting);
if ($api === null || !$api->checkCredentials()) {
	$backgroundProcess->endProcess('The ChiliPAC API key was rejected by ChiliFresh');
	die();
}

$setting->refreshChiliPacFeatures();
if (!$setting->getChiliPacFeatures()['booklists']) {
	$backgroundProcess->endProcess("The library's ChiliPAC plan does not include booklists");
	die();
}

$backgroundProcess->addNote("Migrating lists to ChiliPAC for setting \"$setting->name\"");

//Users whose home library uses this setting and who have lists that have not been migrated yet
$usersStmt = $aspen_db->prepare(
	"SELECT DISTINCT user.id, user.unique_ils_id, user.ils_barcode
	FROM user
	JOIN location ON user.homeLocationId = location.locationId
	JOIN library ON location.libraryId = library.libraryId
	JOIN user_list ON user_list.user_id = user.id
	WHERE library.chiliFreshSettingId = ?
		AND user_list.deleted = 0
		AND user_list.chiliPacBooklistId IS NULL
	ORDER BY user.id"
);
$usersStmt->execute([$setting->id]);
$users = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

$backgroundProcess->addNote('Found ' . count($users) . ' users with lists to migrate');

$listsStmt = $aspen_db->prepare(
	"SELECT id, title, description, public, created
	FROM user_list
	WHERE user_id = ? AND deleted = 0 AND chiliPacBooklistId IS NULL
	ORDER BY id"
);
$entriesStmt = $aspen_db->prepare(
	"SELECT user_list_entry.listId, user_list_entry.source, user_list_entry.sourceId, user_list_entry.notes,
		user_list_entry.title, grouped_work.full_title, grouped_work.author
	FROM user_list_entry
	JOIN user_list ON user_list_entry.listId = user_list.id
	LEFT JOIN grouped_work ON user_list_entry.source = 'GroupedWork' AND grouped_work.permanent_id = user_list_entry.sourceId
	WHERE user_list.user_id = ? AND user_list.deleted = 0 AND user_list.chiliPacBooklistId IS NULL
	ORDER BY user_list_entry.listId, user_list_entry.weight, user_list_entry.id"
);
$markMigratedStmt = $aspen_db->prepare(
	"UPDATE user_list SET chiliPacBooklistId = ? WHERE id = ? AND user_id = ?"
);

$numUsersProcessed = 0;
$numUsersSkipped = 0;
$numUsersFailed = 0;
$numListsMigrated = 0;
$numEntriesMigrated = 0;
$numEntriesSkipped = 0;

foreach ($users as $user) {
	$numUsersProcessed++;
	try {
		if (empty($user['unique_ils_id'])) {
			//Not an ILS patron (e.g. an admin-only account), so ChiliPAC has no user to give the lists to
			$numUsersSkipped++;
			continue;
		}

		$listsStmt->execute([$user['id']]);
		$booklists = [];
		foreach ($listsStmt->fetchAll(PDO::FETCH_ASSOC) as $list) {
			$booklists[$list['id']] = [
				'external_id' => (string)$list['id'],
				'name' => $list['title'],
				'description' => $list['description'] ?? '',
				'privacy' => $list['public'] ? 'public' : 'private',
				'created_at' => empty($list['created']) ? null : gmdate('Y-m-d\TH:i:s\Z', (int)$list['created']),
				'items' => [],
			];
		}
		if (empty($booklists)) {
			continue;
		}

		$entriesStmt->execute([$user['id']]);
		$entries = $entriesStmt->fetchAll(PDO::FETCH_ASSOC);
		$permanentIds = [];
		foreach ($entries as $entry) {
			if ($entry['source'] == 'GroupedWork') {
				$permanentIds[] = $entry['sourceId'];
			}
		}
		$bibMap = ChilipacApi::getBibMapForGroupedWorks($permanentIds);
		foreach ($entries as $entry) {
			if ($entry['source'] != 'GroupedWork' || empty($bibMap[$entry['sourceId']]) || !isset($booklists[$entry['listId']])) {
				$numEntriesSkipped++;
				continue;
			}
			$booklists[$entry['listId']]['items'][] = [
				'bib_id' => $bibMap[$entry['sourceId']],
				'title' => $entry['title'] ?: ($entry['full_title'] ?? ''),
				'author' => $entry['author'] ?? '',
				'annotation' => $entry['notes'] ?? '',
			];
		}

		$userFailed = false;
		foreach (ChilipacApi::batchBooklists($booklists) as $batch) {
			$imported = $api->importBooklists($user['unique_ils_id'], $user['ils_barcode'], $batch);
			if ($imported === null && $api->isFeatureUnavailable()) {
				//The plan changed while this was running. Checking it again makes the migration start over
				//if booklists come back; if that fails, it can be started by saving the setting.
				$setting->retryListMigrationOnSave();
				$setting->refreshChiliPacFeatures();
				$backgroundProcess->endProcess("Stopped: the library's ChiliPAC plan no longer includes booklists. Migrated $numListsMigrated lists before stopping.");
				die();
			}
			if ($imported === null && $api->getResponseCode() == 403) {
				//The client secret is wrong, so every other user would fail too. Clear the started
				//marker so the migration starts again once the setting is saved with the right secret.
				$setting->retryListMigrationOnSave();
				$backgroundProcess->endProcess("Stopped: ChiliFresh rejected the ChiliPAC client secret. Migrated $numListsMigrated lists before stopping. Correct the secret in the ChiliFresh settings and save to start again.");
				die();
			}
			if ($imported === null) {
				$userFailed = true;
				$backgroundProcess->addNote("Could not import " . count($batch) . " lists for user {$user['id']} (HTTP {$api->getResponseCode()})");
				continue;
			}
			$numImported = 0;
			foreach ($batch as $booklist) {
				$listId = $booklist['external_id'];
				if (isset($imported[$listId])) {
					$markMigratedStmt->execute([$imported[$listId], $listId, $user['id']]);
					$numImported++;
					$numEntriesMigrated += count($booklist['items']);
				}
			}
			$numListsMigrated += $numImported;
			if ($numImported < count($batch)) {
				$userFailed = true;
				$backgroundProcess->addNote("ChiliPAC imported $numImported of " . count($batch) . " lists for user {$user['id']}");
			}
		}
		if ($userFailed) {
			$numUsersFailed++;
		}
	} catch (Exception $e) {
		$numUsersFailed++;
		$backgroundProcess->addNote("Error migrating lists for user {$user['id']}: " . $e->getMessage());
	}

	if ($numUsersProcessed % 100 == 0) {
		$backgroundProcess->addNote("Processed $numUsersProcessed users, migrated $numListsMigrated lists");
	}
}

$backgroundProcess->endProcess(
	"Finished. Processed $numUsersProcessed users ($numUsersSkipped without an ILS patron id, $numUsersFailed with errors). " .
	"Migrated $numListsMigrated lists with $numEntriesMigrated titles; skipped $numEntriesSkipped entries that are not catalog titles or have no ILS record."
);
