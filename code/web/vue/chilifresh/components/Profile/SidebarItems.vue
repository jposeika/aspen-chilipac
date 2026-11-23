<template>
	<div v-if="items.length" class="sidebarItems">
		<a
			v-for="item in items"
			:key="item.bib_id"
			class="sidebarItems__cover"
			:href="itemUrl(item)"
			:title="label(item)"
		>
			<img :src="coverUrl(item)" :alt="label(item)" loading="lazy" />
		</a>
	</div>
	<p v-else-if="loaded" class="sidebarItems__empty">{{ emptyText }}</p>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import api from '@/api/chilipac';
import { readCache, writeCache } from '@/localCache';

const props = defineProps({
	// Which item list to show: 'recommended' (bibs/recommended) or 'followed' (bibs/followed)
	list: {
		type: String,
		default: 'recommended',
		validator: (value) => ['recommended', 'followed'].includes(value),
	},
	recordSource: { type: String, default: 'ils' },
	recordUrlComponent: { type: String, default: 'Record' },
});

// Recommendations change slowly, so they are kept per user for two hours
// instead of being fetched on every profile page. The followed list is always
// fetched, so a new follow shows up straight away.
const CACHE_TTL_MS = 2 * 60 * 60 * 1000;
const cacheKey = props.list === 'recommended' ? 'recommendedItems' : null;

const emptyText = props.list === 'followed' ? 'You are not following any items yet.' : 'No recommendations yet.';

const items = ref([]);
const loaded = ref(false);

// ChiliPAC wraps collections in a data envelope
function unwrap(payload) {
	return payload && payload.data !== undefined ? payload.data : payload;
}

// Keep only what the sidebar shows, so the cached value stays small
function normalize(bib) {
	return {
		bib_id: bib?.bib_id ? String(bib.bib_id) : null,
		title: bib?.title ?? '',
		author: bib?.author ?? '',
		isbn: bib?.isbn ?? '',
	};
}

function label(item) {
	return item.author ? `${item.title} by ${item.author}` : item.title;
}

// Use Aspen's cover system and record details page for catalog items.
function coverUrl(item) {
	let url = `/bookcover.php?id=${encodeURIComponent(props.recordSource + ':' + item.bib_id)}&size=small`;
	if (item.isbn) {
		url += `&isn=${encodeURIComponent(item.isbn)}`;
	}
	return url;
}

function itemUrl(item) {
	return `/${props.recordUrlComponent}/${encodeURIComponent(item.bib_id)}/Home`;
}

async function load() {
	const cached = cacheKey ? readCache(cacheKey, CACHE_TTL_MS) : null;
	if (Array.isArray(cached)) {
		items.value = cached;
		loaded.value = true;
		return;
	}
	try {
		const response = await api.bibs()[props.list]();
		const list = unwrap(response.data);
		items.value = (Array.isArray(list) ? list : []).map(normalize).filter((item) => item.bib_id);
		if (cacheKey) {
			writeCache(cacheKey, items.value);
		}
	} catch (e) {
		items.value = [];
	} finally {
		loaded.value = true;
	}
}

onMounted(load);
</script>

<style scoped>
.sidebarItems {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(48px, 1fr));
	gap: 6px;
}

.sidebarItems__cover {
	display: block;
	aspect-ratio: 2 / 3;
	overflow: hidden;
	background: #ddd;
}

.sidebarItems__cover:hover,
.sidebarItems__cover:focus {
	opacity: 0.85;
}

.sidebarItems__cover img {
	width: 100%;
	height: 100%;
	object-fit: cover;
}

.sidebarItems__empty {
	margin: 0;
	color: #767676;
}
</style>
