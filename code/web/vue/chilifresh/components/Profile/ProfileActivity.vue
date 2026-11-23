<template>
	<div v-if="loaded">
		<p v-if="!activities.length">There is no recent activity yet.</p>
		<ActivityList v-else :activities="activities" />
		<button v-if="currentPage < totalPages" class="btn btn-default" :disabled="loading" @click.prevent="loadMore">
			Show more
		</button>
	</div>
	<div v-else-if="error" class="alert alert-danger">{{ error }}</div>
	<div v-else>Loading...</div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import api from '@/api/chilipac';
import ActivityList from './ActivityList.vue';

const loaded = ref(false);
const loading = ref(false);
const error = ref(null);
const activities = ref([]);
const pagination = ref(null);

const currentPage = computed(() => pagination.value?.current_page ?? 1);
const totalPages = computed(() => pagination.value?.total_pages ?? pagination.value?.last_page ?? 1);

async function load(page) {
	loading.value = true;
	try {
		const response = await api.profile().activity(page);
		activities.value = page === 1 ? response.data.data : [...activities.value, ...response.data.data];
		pagination.value = response.data.meta?.pagination ?? response.data.meta ?? null;
		loaded.value = true;
	} catch (e) {
		error.value = 'Sorry, recent activity could not be loaded. Please try again later.';
	} finally {
		loading.value = false;
	}
}

function loadMore() {
	load(currentPage.value + 1);
}

onMounted(() => load(1));
</script>
