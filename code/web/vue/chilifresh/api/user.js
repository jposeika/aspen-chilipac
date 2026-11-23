export default class UserApi {
	constructor(client) {
		this.client = client
	}

	// Public profile of any user; 404 when the user does not exist, 403 when the profile is not public
	get(userId) {
		return this.client.get(`user/${encodeURIComponent(userId)}`)
	}

	connections(params) {
		return this.client.get('user/connections', { params })
	}

	followed() {
		return this.client.get('user/followed')
	}

	recommended() {
		return this.client.get('user/recommended')
	}
}
