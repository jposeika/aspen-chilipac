export default class UserApi {
	constructor(client) {
		this.client = client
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
