<template>
	<div v-if="loaded" class="latestBooklists">
		<h1>My Booklists</h1>

		<ul v-if="booklists.length > 1" class="nav nav-tabs latestBooklists__tabs">
			<li v-for="(booklist, index) in booklists" :key="booklist.id" :class="{ active: index === selectedIndex }">
				<a href="#" @click.prevent="selectedIndex = index">{{ booklist.name }}</a>
			</li>
		</ul>
		<h3 v-else-if="selectedBooklist" class="latestBooklists__name">{{ selectedBooklist.name }}</h3>

		<div class="btn-toolbar latestBooklists__actions">
			<button class="btn btn-primary" @click.prevent="showCreateDialog = true">
				<i class="fas fa-plus" aria-hidden="true"></i> Create List
			</button>
			<template v-if="selectedBooklist">
				<button class="btn btn-default" @click.prevent="settingsBooklist = selectedBooklist">
					<i class="fas fa-cog" aria-hidden="true"></i> Manage Booklist
				</button>
				<a class="btn btn-default" :href="`/Profile/Booklists/${encodeURIComponent(selectedBooklist.id)}`">
					<i class="fas fa-external-link-alt" aria-hidden="true"></i> Go To Booklist
				</a>
			</template>
		</div>

		<p v-if="!booklists.length">You have not created any booklists yet.</p>
		<p v-else-if="!items.length">This booklist does not have any items yet.</p>

		<!-- Keyed by booklist so switching tabs gives Swiper fresh markup to attach to -->
		<div v-else :key="selectedBooklist.id" ref="carousel" class="swiper latestBooklists__carousel">
			<div class="swiper-navigation-container">
				<div class="swiper-button-prev"></div>
			</div>
			<div class="swiper-wrapper">
				<div v-for="item in items" :key="item.id" class="swiper-slide browse-thumbnail latestBooklists__slide">
					<a :href="itemUrl(item)" :title="label(item)">
						<img :src="coverUrl(item)" :alt="label(item)" loading="lazy" />
					</a>
					<div class="latestBooklists__title">{{ item.data.title }}</div>
					<div class="latestBooklists__author">{{ item.data.author }}</div>
				</div>
			</div>
			<div class="swiper-navigation-container">
				<div class="swiper-button-next"></div>
			</div>
		</div>

		<CreateBooklistDialog
			v-if="showCreateDialog"
			source="profile"
			redirect
			@close="showCreateDialog = false"
		/>
		<BooklistSettingsDialog
			v-if="settingsBooklist"
			:booklist="settingsBooklist"
			@close="settingsBooklist = null"
		/>
	</div>
	<div v-else-if="error" class="alert alert-danger">{{ error }}</div>
	<div v-else>Loading...</div>
</template>

<script setup>
import { ref, computed, watch, nextTick, onMounted, onBeforeUnmount } from 'vue';
import { useBooklistsStore } from '@/store/booklists';
import CreateBooklistDialog from './Modals/CreateBooklistDialog.vue';
import BooklistSettingsDialog from './Modals/BooklistSettingsDialog.vue';

const props = defineProps({
	recordSource: { type: String, default: 'ils' },
	recordUrlComponent: { type: String, default: 'Record' },
});

const booklistsStore = useBooklistsStore();

const loaded = ref(false);
const error = ref(null);
const selectedIndex = ref(0);
const showCreateDialog = ref(false);
const settingsBooklist = ref(null);
const carousel = ref(null);
let swiper = null;

const booklists = computed(() => booklistsStore.latestBooklists ?? []);
const selectedBooklist = computed(() => booklists.value[selectedIndex.value] ?? null);
const items = computed(() => selectedBooklist.value?.items?.data ?? []);

function label(item) {
	const { title, author } = item.data ?? {};
	return author ? `${title} by ${author}` : (title ?? '');
}

// Use Aspen's cover system for catalog items; other item types (e.g. websites)
// keep the image supplied by ChiliPAC.
function coverUrl(item) {
	if (item.type === 'item' && item.data.bib_id) {
		let url = `/bookcover.php?id=${encodeURIComponent(props.recordSource + ':' + item.data.bib_id)}&size=medium`;
		if (item.data.isbn) {
			url += `&isn=${encodeURIComponent(item.data.isbn)}`;
		}
		return url;
	}
	return item.data.image;
}

// Catalog items link to Aspen's record details page; other item types (e.g.
// websites) keep the URL supplied by ChiliPAC.
function itemUrl(item) {
	if (item.type === 'item' && item.data.bib_id) {
		return `/${props.recordUrlComponent}/${encodeURIComponent(item.data.bib_id)}/Home`;
	}
	return item.data.url;
}

function destroyCarousel() {
	if (swiper) {
		swiper.destroy(true, true);
		swiper = null;
	}
}

// Same Swiper setup as Aspen's browse carousels; Swiper is bundled into aspen.js.
// The slide widths in the styles below mirror these breakpoints; keep them in sync.
async function initCarousel() {
	destroyCarousel();
	await nextTick();
	if (!carousel.value || typeof window.Swiper === 'undefined') {
		return;
	}
	swiper = new window.Swiper(carousel.value, {
		slidesPerView: 5,
		slidesPerGroup: 5,
		breakpoints: {
			1: { slidesPerView: 2, slidesPerGroup: 2 },
			480: { slidesPerView: 3, slidesPerGroup: 3 },
			640: { slidesPerView: 4, slidesPerGroup: 4 },
			1024: { slidesPerView: 5, slidesPerGroup: 5 },
		},
		spaceBetween: 20,
		a11y: { enabled: true },
		navigation: {
			nextEl: carousel.value.querySelector('.swiper-button-next'),
			prevEl: carousel.value.querySelector('.swiper-button-prev'),
		},
	});
}

watch(selectedIndex, initCarousel);

onMounted(async () => {
	try {
		await booklistsStore.getLatestBooklists();
		loaded.value = true;
		initCarousel();
	} catch (e) {
		error.value = 'Sorry, your booklists could not be loaded. Please try again later.';
	}
});

onBeforeUnmount(destroyCarousel);
</script>

<style scoped>
.latestBooklists {
	margin-bottom: 2em;
}

.latestBooklists__tabs {
	margin-bottom: 1em;
}

.latestBooklists__name {
	margin-top: 0;
}

.latestBooklists__actions {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
	margin: 0 0 1em;
}

/* Spacing comes from the gap; drop Bootstrap's toolbar margins */
.latestBooklists__actions > .btn {
	margin: 0;
}

/* Aspen makes every swiper slide a row flexbox; stack the cover and its text instead */
.latestBooklists__slide {
	flex-direction: column;
	align-items: stretch;
	justify-content: flex-start;
}

/*
 * Give slides their final size before Swiper starts, so covers don't render
 * full width and then shrink on load or when switching booklists. These must
 * match the slidesPerView breakpoints and spaceBetween in initCarousel();
 * once Swiper runs, its inline sizes take over.
 */
.latestBooklists__slide {
	width: calc((100% - 20px) / 2);
	margin-right: 20px;
}

@media (min-width: 480px) {
	.latestBooklists__slide {
		width: calc((100% - 2 * 20px) / 3);
	}
}

@media (min-width: 640px) {
	.latestBooklists__slide {
		width: calc((100% - 3 * 20px) / 4);
	}
}

@media (min-width: 1024px) {
	.latestBooklists__slide {
		width: calc((100% - 4 * 20px) / 5);
	}
}

.latestBooklists__title,
.latestBooklists__author {
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
	font-size: 0.9em;
}

.latestBooklists__title {
	margin-top: 0.4em;
	font-weight: bold;
}

.latestBooklists__author {
	color: #767676;
}
</style>
