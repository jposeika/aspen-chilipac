import { defineStore } from 'pinia';
import api from '@/api/chilipac';

// Shared source of truth for another user's profile page (/Profile/{id}). The
// sidebar (avatar and name) and the main content area are mounted as separate
// Vue apps but share this store through the single pinia instance, so one
// request to the API populates both.
export const useUserProfileStore = defineStore('userProfile', {
	state: () => ({
		loaded: false,
		user: null,
		// HTTP status of the failed request; null while the user loaded fine.
		// The API returns 404 when the user does not exist and 403 when the
		// profile is not public. Requests that never reached the API are 0.
		errorStatus: null,
	}),

	getters: {
		notFound: (state) => state.errorStatus === 404,
		notPublic: (state) => state.errorStatus === 403,
	},

	actions: {
		async load(userId) {
			this.errorStatus = null;
			try {
				const response = await api.user().get(userId);
				this.user = response.data.data;
			} catch (error) {
				this.user = null;
				this.errorStatus = error.response ? error.response.status : 0;
			} finally {
				this.loaded = true;
			}
		},
	},
});
