<template>
	<div v-if="loaded">
		<h1>{{ heading }}</h1>

		<LatestBooklistsCarousel
			:booklists="booklists"
			:empty-text="emptyText"
			:record-source="recordSource"
			:record-url-component="recordUrlComponent"
		/>
	</div>
	<div v-else-if="error" class="alert alert-danger">{{ error }}</div>
	<div v-else>Loading...</div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import api from '@/api/chilipac';
import LatestBooklistsCarousel from './LatestBooklistsCarousel.vue';

// Another user's latest public booklists, shown on their profile (/Profile/{id}).
const props = defineProps({
	user: { type: String, required: true },
	nickname: { type: String, default: '' },
	recordSource: { type: String, default: 'ils' },
	recordUrlComponent: { type: String, default: 'Record' },
});

const loaded = ref(false);
const error = ref(null);
const booklists = ref([]);

const heading = computed(() => (props.nickname ? `${props.nickname}'s Booklists` : 'Booklists'));
const emptyText = computed(() => `${props.nickname || 'This user'} has not shared any booklists yet.`);

onMounted(async () => {
	try {
		const response = await api.booklist().getLatest(props.user);
		booklists.value = response.data.data ?? [];
		loaded.value = true;
	} catch (e) {
		error.value = 'Sorry, these booklists could not be loaded. Please try again later.';
	}
});
</script>
