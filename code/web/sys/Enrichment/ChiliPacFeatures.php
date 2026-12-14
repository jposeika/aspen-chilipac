<?php

/**
 * The parts of ChiliPAC a library can use, which depend on its plan with ChiliFresh. ChiliFresh
 * reports them from GET /api/client. Always check these rather than the name of the plan.
 */
class ChiliPacFeatures {
	const ALL = [
		'reviews',
		'booklists',
		'bookshelves',
		'following',
		'activity',
		'recommendations',
		'profiles',
		'ai_search',
	];

	/** Seconds to use an answer before asking ChiliFresh again */
	const CHECK_INTERVAL = 60 * 60;
	/** Seconds to wait before asking again when ChiliFresh could not be reached */
	const RETRY_INTERVAL = 5 * 60;

	/**
	 * Every feature. Used when ChiliFresh has never said which features a library has.
	 *
	 * @return array<string, bool>
	 */
	public static function full(): array {
		return array_fill_keys(self::ALL, true);
	}

	/**
	 * Read the features from a GET /api/client response. Unknown features are ignored and
	 * missing ones are off.
	 *
	 * @return array<string, bool>|null null if the response does not say which features are on.
	 */
	public static function fromResponse(int $responseCode, ?array $response): ?array {
		$features = $response['data']['features'] ?? null;
		if ($responseCode !== 200 || !is_array($features)) {
			return null;
		}
		return self::normalize($features);
	}

	/**
	 * @param string|null $stored The JSON of an earlier answer.
	 * @return array<string, bool>|null null if there is no earlier answer.
	 */
	public static function fromStored(?string $stored): ?array {
		$features = empty($stored) ? null : json_decode($stored, true);
		return is_array($features) ? self::normalize($features) : null;
	}

	private static function normalize(array $features): array {
		$normalized = [];
		foreach (self::ALL as $feature) {
			$normalized[$feature] = ($features[$feature] ?? false) === true;
		}
		return $normalized;
	}
}
