export default class BibsApi {
	constructor(client) {
		this.client = client
	}

	followed() {
		return this.client.get('bibs/followed')
	}

	// Whether the logged in user follows bibId: { following: { [bibId]: bool } }
	following(bibId) {
		return this.client.get(`bibs/${encodeURIComponent(bibId)}/following`)
	}

	follow(bibId) {
		return this.client.put(`bibs/${encodeURIComponent(bibId)}/following`)
	}

	unfollow(bibId) {
		return this.client.delete(`bibs/${encodeURIComponent(bibId)}/following`)
	}

	recommended() {
		return this.client.get('bibs/recommended')
	}
}
