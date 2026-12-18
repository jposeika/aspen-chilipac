<template>
	<button
		v-if="canLogIn"
		type="button"
		class="btn btn-primary followUserButton"
		@click.prevent="openLoginDialog"
	>
		<i class="fas fa-user-plus" aria-hidden="true"></i> Follow
	</button>
	<template v-else-if="following !== null">
		<button
			type="button"
			class="btn followUserButton"
			:class="following ? 'btn-default' : 'btn-primary'"
			:aria-pressed="following ? 'true' : 'false'"
			:disabled="saving"
			@click.prevent="toggle"
		>
			<template v-if="following"><i class="fas fa-user-minus" aria-hidden="true"></i> Unfollow</template>
			<template v-else><i class="fas fa-user-plus" aria-hidden="true"></i> Follow</template>
		</button>
		<div v-if="error" class="text-danger followUserButton__error" role="alert">{{ error }}</div>
	</template>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { canLogInToChiliPac, hasChiliPacSession } from '@/session';
import api from '@/api/chilipac';

const props = defineProps({
	userId: { type: String, required: true },
});

const hasToken = computed(() => hasChiliPacSession());
const canLogIn = computed(() => canLogInToChiliPac());

// null until we know whether the logged in user follows this one; the button
// stays hidden if that cannot be found out.
const following = ref(null);
const saving = ref(false);
const error = ref(null);

function openLoginDialog() {
	// Shows the Aspen login modal; reloads the page on success so the
	// ChiliPAC session token is picked up
	window.AspenDiscovery.Account.ajaxLogin();
}

// The API does not guard against following twice and errors when unfollowing
// someone not followed, so the button is disabled while a request is in flight
// and only flips once the API confirms.
async function toggle() {
	saving.value = true;
	error.value = null;
	try {
		if (following.value) {
			await api.user().unfollow(props.userId);
			following.value = false;
		} else {
			await api.user().follow(props.userId);
			following.value = true;
		}
	} catch (e) {
		error.value = 'Sorry, that did not work. Please try again.';
	} finally {
		saving.value = false;
	}
}

onMounted(async () => {
	if (!hasToken.value) {
		return;
	}
	try {
		const response = await api.user().following(props.userId);
		following.value = !!response.data?.following?.[props.userId];
	} catch (e) {
		following.value = null;
	}
});
</script>

<style scoped>
.followUserButton__error {
	margin-top: 0.5em;
	font-size: 0.9em;
}
</style>
