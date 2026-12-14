<template>
	<div class="userProfile">
		<div v-if="!store.loaded">Loading profile&hellip;</div>

		<div v-else-if="store.notFound">
			<h1>User not found</h1>
			<p>This user does not exist, or their account has been removed.</p>
		</div>

		<div v-else-if="store.notPublic">
			<h1>This profile is private</h1>
			<p>This user has not shared their profile publicly.</p>
		</div>

		<div v-else-if="store.errorStatus !== null">
			<h1>Profile unavailable</h1>
			<p>This profile could not be loaded right now. Please try again later.</p>
		</div>

		<template v-else-if="store.user">
			<UsersLatestBooklists
				v-if="hasFeature('booklists')"
				:user="store.user.id"
				:nickname="store.user.nickname"
				:record-source="recordSource"
				:record-url-component="recordUrlComponent"
			/>

			<template v-if="hasFeature('activity')">
				<h1>{{ store.user.nickname ? `What's new with ${store.user.nickname}?` : "What's new?" }}</h1>
				<p v-if="!activities.length">There is no recent activity yet.</p>
				<ActivityList v-else :activities="activities" />
			</template>
		</template>
	</div>
</template>

<script setup>
import { computed, watch, onMounted } from 'vue';
import { hasFeature } from '@/features';
import { useUserProfileStore } from '@/store/userProfile';
import UsersLatestBooklists from '@/components/Booklist/UsersLatestBooklists.vue';
import ActivityList from './ActivityList.vue';

const props = defineProps({
	id: { type: String, required: true },
	recordSource: { type: String, default: 'ils' },
	recordUrlComponent: { type: String, default: 'Record' },
});

const store = useUserProfileStore();

// The activity feed comes included with the user (first page only, no pagination)
const activities = computed(() => store.user?.activity?.data ?? []);

// The breadcrumb is rendered server side as a generic "User Profile" label since the
// nickname is only known once the user is loaded.
watch(() => store.user?.nickname, (nickname) => {
	if (!nickname) {
		return;
	}
	const crumb = document.querySelector('.breadcrumbs .breadcrumb li:last-child a');
	if (crumb) {
		crumb.textContent = nickname;
	}
});

onMounted(() => store.load(props.id));
</script>
