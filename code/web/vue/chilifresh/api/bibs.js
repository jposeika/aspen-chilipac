export default class BibsApi {
	constructor(client) {
		this.client = client
	}

	recommended() {
		return this.client.get('bibs/recommended')
	}
}
