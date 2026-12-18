import { ref, computed } from 'vue';
import { hasChiliPacSession, canLogInToChiliPac } from '@/session';

/**
 * The summary line under the stars is how a patron starts a review. Reviewing needs a ChiliPAC
 * session, so a logged out patron gets Aspen's login modal instead; the page reloads on success
 * and picks the token up, the same way the booklist and bookshelf buttons work. Users logged in
 * without a library card cannot review, so canReview turns the summary back into plain text.
 */
export function useReviewPrompt() {
	const showReviewModal = ref(false);
	const hasToken = computed(() => hasChiliPacSession());
	const canReview = computed(() => hasToken.value || canLogInToChiliPac());

	function promptForReview() {
		if (!hasToken.value) {
			window.AspenDiscovery.Account.ajaxLogin();
			return;
		}
		showReviewModal.value = true;
	}

	return {
		showReviewModal,
		canReview,
		promptForReview,
	};
}
