<template>
	<div v-if="users.length" class="recommendedUsers">
		<a
			v-for="user in users"
			:key="user.id"
			class="recommendedUsers__avatar"
			:href="`/Profile/${encodeURIComponent(user.id)}`"
			:title="user.nickname"
			:aria-label="user.nickname"
		>
			<img v-if="user.avatar" :src="user.avatar" alt="" />
			<template v-else>{{ initials(user.nickname) }}</template>
		</a>
	</div>
	<p v-else-if="loaded" class="recommendedUsers__empty">No recommendations yet.</p>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import api from '@/api/chilipac';
import { readCache, writeCache } from '@/localCache';

// Recommendations change slowly, so the response is kept per user for two
// hours instead of being fetched on every profile page.
const CACHE_KEY = 'recommendedUsers';
const CACHE_TTL_MS = 2 * 60 * 60 * 1000;

const users = ref([]);
const loaded = ref(false);

function initials(nickname) {
	return (nickname ?? '')
		.split(/\s+/)
		.filter(Boolean)
		.slice(0, 2)
		.map((part) => part[0].toUpperCase())
		.join('');
}

// ChiliPAC wraps collections and nested users in a data envelope
function unwrap(payload) {
	return payload && payload.data !== undefined ? payload.data : payload;
}

function normalize(raw) {
	const user = unwrap(raw) ?? {};
	return {
		id: user.id ?? null,
		nickname: user.nickname || user.name || user.username || '',
		avatar: user.avatar || user.image || '',
	};
}

async function load() {
	const cached = readCache(CACHE_KEY, CACHE_TTL_MS);
	if (Array.isArray(cached)) {
		users.value = cached;
		loaded.value = true;
		return;
	}
	try {
		const response = await api.user().recommended();
		const list = unwrap(response.data);
		users.value = (Array.isArray(list) ? list : []).map(normalize).filter((user) => user.id);
		writeCache(CACHE_KEY, users.value);
	} catch (e) {
		users.value = [];
	} finally {
		loaded.value = true;
	}
}

onMounted(load);
</script>

<style scoped>
.recommendedUsers {
	display: flex;
	flex-wrap: wrap;
	gap: 6px;
}

.recommendedUsers__avatar {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 36px;
	height: 36px;
	border-radius: 50%;
	overflow: hidden;
	background: #ddd;
	color: #555;
	font-size: 0.85em;
	font-weight: bold;
	flex-shrink: 0;
}

.recommendedUsers__avatar:hover,
.recommendedUsers__avatar:focus {
	text-decoration: none;
	opacity: 0.85;
}

.recommendedUsers__avatar img {
	width: 100%;
	height: 100%;
	object-fit: cover;
}

.recommendedUsers__empty {
	margin: 0;
	color: #767676;
}
</style>
