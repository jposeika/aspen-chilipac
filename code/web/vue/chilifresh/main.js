import { createApp } from 'vue';
import { createPinia } from 'pinia';
import ChiliPacPanel from './components/ChiliPacPanel.vue';
import InitLists from './components/InitLists.vue';
import BooklistButton from './components/Booklist/BooklistButton.vue';
import BookshelfButton from './components/Bookshelf/BookshelfButton.vue';
import FollowItemButton from './components/Bibs/FollowItemButton.vue';
import MyBooklistsPage from './components/Booklist/MyBooklistsPage.vue';
import MyBooklist from './components/Booklist/MyBooklist.vue';
import MyLatestBooklists from './components/Booklist/MyLatestBooklists.vue';
import BooklistFilter from './components/Booklist/BooklistFilter.vue';
import BooklistSearchResults from './components/Booklist/BooklistSearchResults.vue';
import BooklistSearchSidebar from './components/Booklist/BooklistSearchSidebar.vue';
import PublicBooklist from './components/Booklist/PublicBooklist.vue';
import PublicBooklistSidebar from './components/Booklist/PublicBooklistSidebar.vue';
import MyBookshelfPage from './components/Bookshelf/MyBookshelfPage.vue';
import PublicBookshelf from './components/Bookshelf/PublicBookshelf.vue';
import ConnectionsCard from './components/Connections/ConnectionsCard.vue';
import InitRatings from './components/Reviews/InitRatings.vue';
import RatingWidget from './components/Reviews/RatingWidget.vue';
import RatingFull from './components/Reviews/RatingFull.vue';
import ReviewsPage from './components/Reviews/ReviewsPage.vue';
import EditProfilePage from './components/Profile/EditProfilePage.vue';
import ProfileActivity from './components/Profile/ProfileActivity.vue';
import SidebarUsers from './components/Profile/SidebarUsers.vue';
import SidebarItems from './components/Profile/SidebarItems.vue';
import UserProfile from './components/Profile/UserProfile.vue';
import UserProfileSidebar from './components/Profile/UserProfileSidebar.vue';

const pinia = createPinia();

const components = {
	'chilipac-panel': ChiliPacPanel,
	'init-lists': InitLists,
	'booklist-button': BooklistButton,
	'bookshelf-button': BookshelfButton,
	'follow-item-button': FollowItemButton,
	'my-booklists-page': MyBooklistsPage,
	'my-booklist': MyBooklist,
	'my-latest-booklists': MyLatestBooklists,
	'booklist-filter': BooklistFilter,
	'booklist-search-results': BooklistSearchResults,
	'booklist-search-sidebar': BooklistSearchSidebar,
	'public-booklist': PublicBooklist,
	'public-booklist-sidebar': PublicBooklistSidebar,
	'my-bookshelf-page': MyBookshelfPage,
	'public-bookshelf': PublicBookshelf,
	'connections-card': ConnectionsCard,
	'init-ratings': InitRatings,
	'chilifresh-rating': RatingWidget,
	'chilifresh-rating-full': RatingFull,
	'chilifresh-reviews': ReviewsPage,
	'edit-profile-page': EditProfilePage,
	'profile-activity': ProfileActivity,
	'sidebar-users': SidebarUsers,
	'sidebar-items': SidebarItems,
	'user-profile': UserProfile,
	'user-profile-sidebar': UserProfileSidebar,
};

function mount(element, componentName, props) {
	const component = components[componentName];
	if (!component) {
		console.error('Unknown ChiliFresh component: ' + componentName);
		return null;
	}
	const app = createApp(component, props);
	app.use(pinia);
	app.mount(element);
	return app;
}

function mountAll(root) {
	(root || document).querySelectorAll('[data-chilifresh-component]').forEach(function (element) {
		if (element.dataset.chilifreshMounted) {
			return;
		}
		element.dataset.chilifreshMounted = 'true';
		var props = element.dataset.props ? JSON.parse(element.dataset.props) : {};
		mount(element, element.dataset.chilifreshComponent, props);
	});
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', function () {
		mountAll();
	});
} else {
	mountAll();
}

export { mount, mountAll };
