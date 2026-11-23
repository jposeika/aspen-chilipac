<template>
	<div v-if="items.length" class="recommendedItems">
		<a
			v-for="item in items"
			:key="item.bib_id"
			class="recommendedItems__cover"
			:href="itemUrl(item)"
			:title="label(item)"
		>
			<img :src="coverUrl(item)" :alt="label(item)" loading="lazy" />
		</a>
	</div>
	<p v-else-if="loaded" class="recommendedItems__empty">No recommendations yet.</p>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import api from '@/api/chilipac';
import { readCache, writeCache } from '@/localCache';

const props = defineProps({
	recordSource: { type: String, default: 'ils' },
	recordUrlComponent: { type: String, default: 'Record' },
});

// Recommendations change slowly, so the response is kept per user for two
// hours instead of being fetched on every profile page.
const CACHE_KEY = 'recommendedItems';
const CACHE_TTL_MS = 2 * 60 * 60 * 1000;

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
	const cached = readCache(CACHE_KEY, CACHE_TTL_MS);
	if (Array.isArray(cached)) {
		items.value = cached;
		loaded.value = true;
		return;
	}
	try {
		const response = await api.bibs().recommended();
		const list = unwrap(response.data);
		items.value = (Array.isArray(list) ? list : []).map(normalize).filter((item) => item.bib_id);
		writeCache(CACHE_KEY, items.value);
	} catch (e) {
		items.value = [];
	} finally {
		loaded.value = true;
	}
}

onMounted(load);
</script>

<style scoped>
.recommendedItems {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(48px, 1fr));
	gap: 6px;
}

.recommendedItems__cover {
	display: block;
	aspect-ratio: 2 / 3;
	overflow: hidden;
	background: #ddd;
}

.recommendedItems__cover:hover,
.recommendedItems__cover:focus {
	opacity: 0.85;
}

.recommendedItems__cover img {
	width: 100%;
	height: 100%;
	object-fit: cover;
}

.recommendedItems__empty {
	margin: 0;
	color: #767676;
}
</style>
