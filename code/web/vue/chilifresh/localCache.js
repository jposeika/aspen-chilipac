// Small per-user localStorage cache for ChiliPAC responses that change slowly.
// Storage being unavailable, full or corrupt is never an error: callers just
// fetch again.

function storageKey(key) {
	return `chilipac.${key}.${window.ChiliPAC?.hashId ?? ''}`;
}

export function readCache(key, ttlMs) {
	try {
		const cached = JSON.parse(window.localStorage.getItem(storageKey(key)));
		if (cached && Date.now() - cached.time < ttlMs) {
			return cached.value;
		}
	} catch (e) {
		// Fall through to a fresh request
	}
	return null;
}

export function writeCache(key, value) {
	try {
		window.localStorage.setItem(storageKey(key), JSON.stringify({ time: Date.now(), value }));
	} catch (e) {
		// The next page load just fetches again
	}
}
