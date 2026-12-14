// Whether the library's ChiliPAC plan includes a feature. Aspen gets these from the
// ChiliPAC API; calls that belong to a feature that is off are rejected with a 403.
export function hasFeature(feature) {
	return window.ChiliPAC?.features?.[feature] === true
}
