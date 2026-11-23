export default class BookshelfApi {
	constructor(client) {
		this.client = client
	}

	get(shelf, sort = "date", page = 1, query = null) {
		return this.client.get(`bookshelf/${shelf}/items`, {
			params: {
				sort,
				page,
				s: query,
			}
		})
	}

	// Another user's shelf; needs no patron auth. 404 when the user does not
	// exist or has not made their bookshelves public.
	getPublic(userId, shelf, page = 1) {
		return this.client.get(`public/bookshelf/${encodeURIComponent(userId)}/${shelf}`, {
			params: { page },
		})
	}

	addItem(shelf, bibId, source) {
		return this.client.post(`bookshelf/${shelf}/items`, {
			bib_id: bibId,
			event_src: source,
		})
	}

	removeItem(shelf, bibId) {
		return this.client.delete(`bookshelf/${shelf}/items/${bibId}`)
	}

	searchBibs(query, page) {
		return this.client.get(`bookshelf/bibs`, {
			params: {
				query,
				page,
			}
		})
	}

	setPrivacy(isPublic) {
		return this.client.put(`bookshelf/privacy`, {
			public: isPublic,
		})
	}

	bulkMove(shelf, bibs) {
		return this.client.put(`bookshelf/${shelf}/move`, {
			bibs,
		})
	}

	bulkDelete(shelf, bibs) {
		return this.client.put(`bookshelf/${shelf}/delete`, {
			bibs,
		})
	}
}
