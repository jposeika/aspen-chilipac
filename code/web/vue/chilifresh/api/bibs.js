export default class BibsApi {
	constructor(client) {
		this.client = client
	}

	followed() {
		return this.client.get('bibs/followed')
	}

	recommended() {
		return this.client.get('bibs/recommended')
	}
}
