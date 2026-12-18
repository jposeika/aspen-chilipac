<template>
	<div class="chilipac-follow-item">
		<button
			v-if="canLogIn"
			type="button"
			class="btn btn-sm btn-default btn-wrap btn-block"
			@click.prevent="openLoginDialog"
		>
			<i class="fas fa-bell" aria-hidden="true"></i> Follow
		</button>
		<template v-else-if="following === true || following === false">
			<button
				type="button"
				class="btn btn-sm btn-default btn-wrap btn-block"
				:aria-pressed="following ? 'true' : 'false'"
				:disabled="saving"
				@click.prevent="toggle"
			>
				<template v-if="following"><i class="fas fa-bell-slash" aria-hidden="true"></i> Unfollow</template>
				<template v-else><i class="fas fa-bell" aria-hidden="true"></i> Follow</template>
			</button>
			<div v-if="error" class="text-danger chilipac-follow-item__error" role="alert">{{ error }}</div>
		</template>
	</div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { canLogInToChiliPac, hasChiliPacSession } from '@/session';
import { useFollowedItemsStore } from '@/store/followedItems';

const props = defineProps({
	id: { type: String, required: true },
	source: String,
});

const store = useFollowedItemsStore();
const hasToken = computed(() => hasChiliPacSession());
const canLogIn = computed(() => canLogInToChiliPac());

// Undefined while loading and null if it could not be found out; the button
// stays hidden in both cases.
const following = computed(() => store.isFollowing(props.id));
const saving = computed(() => store.isSaving(props.id));
const error = ref(null);

function openLoginDialog() {
	// Shows the Aspen login modal; reloads the page on success so the
	// ChiliPAC session token is picked up
	window.AspenDiscovery.Account.ajaxLogin();
}

async function toggle() {
	error.value = null;
	try {
		await store.toggle(props.id);
	} catch (e) {
		error.value = 'Sorry, that did not work. Please try again.';
	}
}

onMounted(() => {
	if (hasToken.value) {
		store.load(props.id);
	}
});
</script>

<style scoped>
.chilipac-follow-item__error {
	margin-top: 0.25em;
	font-size: 0.9em;
}
</style>
