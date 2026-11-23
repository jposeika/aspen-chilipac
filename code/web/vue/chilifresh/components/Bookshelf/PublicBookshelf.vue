<template>
	<div class="publicBookshelf">
		<h1>{{ userStore.user?.nickname ? `${userStore.user.nickname}'s Bookshelf` : 'Bookshelf' }}</h1>

		<div v-if="!loaded">Loading bookshelf&hellip;</div>

		<div v-else-if="errorStatus === 404">
			<p>This bookshelf does not exist, or its owner has not shared it publicly.</p>
		</div>

		<div v-else-if="errorStatus !== null">
			<p>This bookshelf could not be loaded right now. Please try again later.</p>
		</div>

		<template v-else>
			<ul class="nav nav-tabs" style="margin-bottom: 1em;">
				<li v-for="tab in allShelves" :key="tab.id" :class="{ active: shelf === tab.id }">
					<a :href="shelfUrl(tab.id)">{{ tab.name }} ({{ meta.item_count?.[tab.id] ?? 0 }})</a>
				</li>
			</ul>

			<template v-if="items.length">
				<div class="listGrid">
					<div class="listCard" v-for="item in items" :key="item.bib_id">
						<a :href="itemUrl(item)" class="listCard__image" tabindex="-1">
							<img :src="coverUrl(item)" alt="" />
						</a>
						<div class="listCard__content">
							<a :href="itemUrl(item)" class="listCard__title">{{ item.title }}</a>
							<div class="listCard__info">{{ item.author }}</div>
						</div>
					</div>
				</div>

				<nav v-if="totalPages > 1" class="text-center" style="margin-top: 1em;">
					<button class="btn btn-default btn-sm" :disabled="currentPage <= 1" @click.prevent="goPage(currentPage - 1)">
						Previous
					</button>
					<span style="margin: 0 1em;">Page {{ currentPage }} of {{ totalPages }}</span>
					<button class="btn btn-default btn-sm" :disabled="currentPage >= totalPages" @click.prevent="goPage(currentPage + 1)">
						Next
					</button>
				</nav>
			</template>

			<p v-else class="text-muted text-center" style="margin-top: 1.5em; font-size: 1.6em;">
				This shelf is empty.
			</p>
		</template>
	</div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import api from '@/api/chilipac';
import { useUserProfileStore } from '@/store/userProfile';

const props = defineProps({
	userId: { type: String, required: true },
	shelf: { type: String, default: 'completed' },
	recordSource: { type: String, default: 'ils' },
	recordUrlComponent: { type: String, default: 'Record' },
});

const allShelves = [
	{ id: 'completed', name: 'Completed' },
	{ id: 'in_progress', name: 'In progress' },
	{ id: 'for_later', name: 'For later' },
];

// The sidebar (avatar, nickname and Follow button) reads the same store.
const userStore = useUserProfileStore();

const loaded = ref(false);
// HTTP status of the failed request; null while the shelf loaded fine. The API
// answers 404 both for unknown users and for bookshelves that are not public.
const errorStatus = ref(null);
const items = ref([]);
const meta = ref({});

const currentPage = computed(() => meta.value.pagination?.current_page ?? 1);
const totalPages = computed(() => meta.value.pagination?.total_pages ?? 1);

function shelfUrl(shelf) {
	return `/Bookshelf/${encodeURIComponent(props.userId)}/${shelf}`;
}

// Use Aspen's cover system and record details page for catalog items.
function coverUrl(item) {
	let url = `/bookcover.php?id=${encodeURIComponent(props.recordSource + ':' + item.bib_id)}&size=medium`;
	if (item.isbn) {
		url += `&isn=${encodeURIComponent(item.isbn)}`;
	}
	return url;
}

function itemUrl(item) {
	return `/${props.recordUrlComponent}/${encodeURIComponent(item.bib_id)}/Home`;
}

function goPage(target) {
	window.location.search = target > 1 ? `page=${target}` : '';
}

// The breadcrumb is rendered server side as a generic "User Profile" label since
// the nickname is only known once the user is loaded.
watch(() => userStore.user?.nickname, (nickname) => {
	if (!nickname) {
		return;
	}
	const crumb = document.querySelector(`.breadcrumbs .breadcrumb a[href="/Profile/${encodeURIComponent(props.userId)}"]`);
	if (crumb) {
		crumb.textContent = nickname;
	}
});

onMounted(() => {
	userStore.load(props.userId);

	const page = Number(new URLSearchParams(window.location.search).get('page')) || 1;
	api.bookshelf()
		.getPublic(props.userId, props.shelf, page)
		.then((response) => {
			items.value = response.data.data;
			meta.value = response.data.meta;
		})
		.catch((error) => {
			errorStatus.value = error.response ? error.response.status : 0;
		})
		.finally(() => {
			loaded.value = true;
		});
});
</script>

<style scoped>
.listGrid {
	display: flex;
	flex-direction: column;
	gap: 10px;
}

.listCard {
	display: flex;
	align-items: flex-start;
	gap: 12px;
	padding: 10px;
	border: 1px solid #ddd;
	border-radius: 4px;
}

.listCard__image img {
	width: 60px;
	height: auto;
}

.listCard__content {
	flex: 1;
}

.listCard__title {
	font-weight: bold;
}
</style>
