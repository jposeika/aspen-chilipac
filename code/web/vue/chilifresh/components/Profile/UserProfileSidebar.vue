<template>
	<div v-if="user" class="userProfileSidebar">
		<span class="userProfileSidebar__avatar">
			<img v-if="user.avatar" :src="user.avatar" alt="" />
			<template v-else>{{ initials(user.nickname) }}</template>
		</span>
		<h2 class="userProfileSidebar__nickname">{{ user.nickname }}</h2>
		<FollowUserButton v-if="hasFeature('following') && user.privacy?.can_follow !== false" :user-id="user.id" />
	</div>
</template>

<script setup>
import { computed } from 'vue';
import { hasFeature } from '@/features';
import { useUserProfileStore } from '@/store/userProfile';
import FollowUserButton from './FollowUserButton.vue';

// Loading is started by the main UserProfile component; this only reads the store.
const store = useUserProfileStore();
const user = computed(() => store.user);

function initials(nickname) {
	return (nickname ?? '')
		.split(/\s+/)
		.filter(Boolean)
		.slice(0, 2)
		.map((part) => part[0].toUpperCase())
		.join('');
}
</script>

<style scoped>
.userProfileSidebar {
	display: flex;
	flex-direction: column;
	align-items: center;
	gap: 0.75em;
	margin: 1.5em 0;
	text-align: center;
}

.userProfileSidebar__avatar {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 120px;
	height: 120px;
	border-radius: 50%;
	overflow: hidden;
	background: #ddd;
	color: #555;
	font-size: 2.5em;
	font-weight: bold;
}

.userProfileSidebar__avatar img {
	width: 100%;
	height: 100%;
	object-fit: cover;
}

.userProfileSidebar__nickname {
	margin: 0;
	font-size: 1.4em;
	overflow-wrap: anywhere;
}
</style>
