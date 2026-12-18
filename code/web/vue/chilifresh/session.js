/**
 * Whether the patron has a ChiliPAC session, i.e. logged in to Aspen with their library card.
 */
export function hasChiliPacSession() {
	return !!window.ChiliPAC?.token;
}

/**
 * Whether a button that needs a ChiliPAC session should offer Aspen's login instead. Users who are
 * logged in to Aspen without a library card (e.g. Aspen admin accounts) have no ChiliPAC account,
 * and logging in again would not give them one, so those buttons are hidden from them.
 */
export function canLogInToChiliPac() {
	return !hasChiliPacSession() && window.ChiliPAC?.accountAvailable !== false;
}
