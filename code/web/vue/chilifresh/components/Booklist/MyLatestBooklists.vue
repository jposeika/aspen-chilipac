<template>
	<div v-if="loaded">
		<h1>My Booklists</h1>

		<LatestBooklistsCarousel
			:booklists="booklistsStore.latestBooklists ?? []"
			empty-text="You have not created any booklists yet."
			:record-source="recordSource"
			:record-url-component="recordUrlComponent"
		>
			<template #actions="{ booklist }">
				<div class="btn-toolbar myLatestBooklists__actions">
					<button class="btn btn-primary" @click.prevent="showCreateDialog = true">
						<i class="fas fa-plus" aria-hidden="true"></i> Create List
					</button>
					<template v-if="booklist">
						<button class="btn btn-default" @click.prevent="settingsBooklist = booklist">
							<i class="fas fa-cog" aria-hidden="true"></i> Manage Booklist
						</button>
						<a class="btn btn-default" :href="`/Profile/Booklists/${encodeURIComponent(booklist.id)}`">
							<i class="fas fa-external-link-alt" aria-hidden="true"></i> Go To Booklist
						</a>
					</template>
				</div>
			</template>
		</LatestBooklistsCarousel>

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
import { ref, onMounted } from 'vue';
import { useBooklistsStore } from '@/store/booklists';
import LatestBooklistsCarousel from './LatestBooklistsCarousel.vue';
import CreateBooklistDialog from './Modals/CreateBooklistDialog.vue';
import BooklistSettingsDialog from './Modals/BooklistSettingsDialog.vue';

defineProps({
	recordSource: { type: String, default: 'ils' },
	recordUrlComponent: { type: String, default: 'Record' },
});

const booklistsStore = useBooklistsStore();

const loaded = ref(false);
const error = ref(null);
const showCreateDialog = ref(false);
const settingsBooklist = ref(null);

onMounted(async () => {
	try {
		await booklistsStore.getLatestBooklists();
		loaded.value = true;
	} catch (e) {
		error.value = 'Sorry, your booklists could not be loaded. Please try again later.';
	}
});
</script>

<style scoped>
.myLatestBooklists__actions {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
	margin: 0 0 1em;
}

/* Spacing comes from the gap; drop Bootstrap's toolbar margins */
.myLatestBooklists__actions > .btn {
	margin: 0;
}
</style>
