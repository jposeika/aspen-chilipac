import { defineStore } from 'pinia';
import api from '@/api/chilipac';

// Follow state per bib id, shared by every Follow button on the page so a
// record shown in several variations only asks the API once and stays in sync.
export const useFollowedItemsStore = defineStore('followedItems', {
	state: () => ({
		// bibId => true/false once known, null if it could not be found out
		following: {},
		saving: {},
		inFlight: {},
	}),

	getters: {
		isFollowing: (state) => (bibId) => state.following[bibId],
		isSaving: (state) => (bibId) => !!state.saving[bibId],
	},

	actions: {
		load(bibId) {
			if (bibId in this.following) {
				return Promise.resolve();
			}
			if (!this.inFlight[bibId]) {
				this.inFlight[bibId] = api.bibs().following(bibId)
					.then((response) => {
						this.following[bibId] = !!response.data?.following?.[bibId];
					})
					.catch(() => {
						// Bibs ChiliFresh does not know about 404 here
						this.following[bibId] = null;
					})
					.finally(() => {
						delete this.inFlight[bibId];
					});
			}
			return this.inFlight[bibId];
		},

		// The API does not guard against following twice and errors when
		// unfollowing something not followed, so callers disable the button
		// while saving and the state only flips once the API confirms.
		async toggle(bibId) {
			this.saving[bibId] = true;
			try {
				if (this.following[bibId]) {
					await api.bibs().unfollow(bibId);
					this.following[bibId] = false;
				} else {
					await api.bibs().follow(bibId);
					this.following[bibId] = true;
				}
			} finally {
				this.saving[bibId] = false;
			}
		},
	},
});
