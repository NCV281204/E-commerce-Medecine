<template>
    <v-app>
        <!-- Flash messages component -->
        <FlashMessage />

        <v-snackbar v-model="showMessage" :color="messageType" :timeout="3000" location="top">
            {{ message }}
        </v-snackbar>

        <!-- Top Bar with Contact Info -->
        <v-app-bar class="bg-primary" density="compact" :elevation="0">
            <v-container class="d-flex align-center justify-space-between py-1">
                <div class="d-none d-sm-flex align-center">
                    <span class="text-white mr-4 text-caption">
                        <v-icon size="small" class="mr-1">mdi-phone</v-icon>
                        {{ $page.props.siteSettings.companyInfo.phone }}
                    </span>
                    <span class="text-white text-caption">
                        <v-icon size="small" class="mr-1">mdi-email</v-icon>
                        {{ $page.props.siteSettings.companyInfo.email }}
                    </span>
                </div>
                <!-- Social icons with better spacing for touch targets -->
                <div class="d-flex align-center social-icons">
                    <v-btn variant="text" class="text-white icon-btn"
                        :href="$page.props.siteSettings.companyInfo.social.facebook" target="_blank">
                        <v-icon size="small">mdi-facebook</v-icon>
                    </v-btn>
                    <v-btn variant="text" class="text-white icon-btn"
                        :href="$page.props.siteSettings.companyInfo.social.tiktok" target="_blank">
                        <v-icon size="small">mdi-music-box-outline</v-icon>
                    </v-btn>
                    <v-btn variant="text" class="text-white icon-btn"
                        :href="$page.props.siteSettings.companyInfo.social.instagram" target="_blank">
                        <v-icon size="small">mdi-instagram</v-icon>
                    </v-btn>
                    <v-btn variant="text" class="text-white icon-btn"
                        :href="$page.props.siteSettings.companyInfo.social.telegram" target="_blank">
                        <v-icon size="small">mdi-send</v-icon>
                    </v-btn>
                    <v-btn variant="text" class="text-white icon-btn"
                        :href="$page.props.siteSettings.companyInfo.social.youtube" target="_blank">
                        <v-icon size="small">mdi-youtube</v-icon>
                    </v-btn>
                </div>
            </v-container>
        </v-app-bar>

        <!-- Main Header with Logo and Search -->
        <v-app-bar class="bg-white" :height="$vuetify.display.xs ? 70 : 80" :elevation="1">
            <v-container class="px-1 px-sm-2 px-md-4 py-0">
                <div class="d-flex align-center justify-space-between w-100">
                    <!-- Left Side: Mobile Menu Button + Logo + Site Name -->
                    <div class="d-flex align-center">
                        <!-- Mobile Menu Button - More compact on xs -->
                        <v-app-bar-nav-icon class="d-flex d-md-none" @click="drawer = !drawer" density="compact"
                            :size="$vuetify.display.xs ? 'small' : 'default'" aria-label="Menu"></v-app-bar-nav-icon>

                        <!-- Logo with company name - responsive sizing -->
                        <Link :href="route('index')" class="header-logo ml-1 ml-sm-2 d-flex align-center">
                            <v-img :src="$page.props.siteSettings?.logoUrl || '/images/logo.png'"
                                :width="$vuetify.display.xs ? 100 : $vuetify.display.sm ? 130 : 150"
                                :height="$vuetify.display.xs ? 35 : $vuetify.display.sm ? 45 : 50"
                                contain class="my-1" alt="Tech Store Logo"></v-img>
                            <span class="site-name text-truncate d-none d-sm-block ml-2">{{ siteName }}</span>
                        </Link>
                    </div>

                    <!-- Center: Search Bar (visible on md and up) -->
                    <v-text-field v-model="search" density="compact" placeholder="Search products..."
                        append-inner-icon="mdi-magnify" single-line hide-details variant="outlined"
                        class="search-field mx-2 mx-md-4 d-none d-md-block" @keyup.enter="searchCallback"
                        @click:append-inner="searchCallback"></v-text-field>

                    <!-- Right Side: Action buttons - Better spacing & touch targets -->
                    <div class="d-flex align-center header-actions">
                        <!-- Mobile search button with better touch target -->
                        <v-btn icon class="d-md-none action-btn-touch" @click="showMobileSearch = true"
                            :size="$vuetify.display.xs ? 'small' : 'default'" aria-label="Search">
                            <v-icon>mdi-magnify</v-icon>
                        </v-btn>

                        <!-- Action buttons with improved spacing and responsive badges -->
                        <!-- Wishlist Button with Badge - Icon only on xs -->
                        <Link :href="route('wishlist.index')" class="text-decoration-none">
                        <v-btn :icon="$vuetify.display.xs" variant="text" class="action-btn position-relative"
                            :size="$vuetify.display.xs ? 'small' : 'default'" aria-label="Wishlist">
                            <v-icon :size="$vuetify.display.xs ? 'default' : 'small'"
                                class="mr-1">mdi-heart-outline</v-icon>
                            <span class="d-none d-sm-block">Wishlist</span>
                            <v-badge color="error" :content="wishlistCount" :model-value="wishlistCount > 0"
                                class="badge-position" dot-size="18" :offset-x="$vuetify.display.xs ? 3 : 2"
                                :offset-y="$vuetify.display.xs ? 3 : 2"></v-badge>
                        </v-btn>
                        </Link>

                        <!-- Cart Button with Badge - Icon only on xs -->
                        <Link :href="route('cart.index')" class="text-decoration-none">
                        <v-btn :icon="$vuetify.display.xs" variant="text" class="action-btn position-relative"
                            :size="$vuetify.display.xs ? 'small' : 'default'" aria-label="Cart">
                            <v-icon :size="$vuetify.display.xs ? 'default' : 'small'"
                                class="mr-1">mdi-cart-outline</v-icon>
                            <span class="d-none d-sm-block">Cart</span>
                            <v-badge color="error" :content="cartCount" :model-value="cartCount > 0"
                                class="badge-position" dot-size="18" :offset-x="$vuetify.display.xs ? 3 : 2"
                                :offset-y="$vuetify.display.xs ? 3 : 2"></v-badge>
                        </v-btn>
                        </Link>

                        <!-- My Orders Button - Icon only on xs -->
                        <Link :href="route('orders.index')" class="text-decoration-none">
                        <v-btn :icon="$vuetify.display.xs" variant="text" class="action-btn position-relative"
                            :size="$vuetify.display.xs ? 'small' : 'default'" aria-label="My Orders">
                            <v-icon :size="$vuetify.display.xs ? 'default' : 'small'"
                                class="mr-1">mdi-receipt-text-outline</v-icon>
                            <span class="d-none d-sm-block">My Orders</span>
                            <v-badge color="error" :content="ordersCount" :model-value="ordersCount > 0"
                                class="badge-position" dot-size="18" :offset-x="$vuetify.display.xs ? 3 : 2"
                                :offset-y="$vuetify.display.xs ? 3 : 2"></v-badge>
                        </v-btn>
                        </Link>

                        <!-- Messages Button - Icon only on xs -->
                        <Link :href="route('messages.index')" class="text-decoration-none">
                        <v-btn :icon="$vuetify.display.xs" variant="text" class="action-btn position-relative"
                            :size="$vuetify.display.xs ? 'small' : 'default'" aria-label="Messages">
                            <v-icon :size="$vuetify.display.xs ? 'default' : 'small'"
                                class="mr-1">mdi-email-outline</v-icon>
                            <span class="d-none d-sm-block">Messages</span>
                            <v-badge color="error" :content="messagesCount" :model-value="messagesCount > 0"
                                class="badge-position" dot-size="18" :offset-x="$vuetify.display.xs ? 3 : 2"
                                :offset-y="$vuetify.display.xs ? 3 : 2"></v-badge>
                        </v-btn>
                        </Link>

                        <!-- User Account Menu with enhanced touch target -->
                        <template v-if="$page.props.auth.user">
                            <v-menu location="bottom end" :close-on-content-click="true" offset="5">
                                <template v-slot:activator="{ props }">
                                    <v-btn :icon="$vuetify.display.xs" variant="text" v-bind="props" class="action-btn"
                                        :size="$vuetify.display.xs ? 'small' : 'default'" aria-label="Account">
                                        <v-icon :size="$vuetify.display.xs ? 'default' : 'small'"
                                            class="mr-1">mdi-account-circle</v-icon>
                                        <span class="d-none d-sm-block text-truncate account-name">
                                            {{ $page.props.auth.user.name }}
                                        </span>
                                    </v-btn>
                                </template>
                                <v-card min-width="200" class="mt-1">
                                    <v-list density="compact">
                                        <Link :href="route('profile.edit')" class="text-decoration-none">
                                        <v-list-item link prepend-icon="mdi-account-edit">
                                            <v-list-item-title>Profile</v-list-item-title>
                                        </v-list-item>
                                        </Link>
                                        <v-list-item @click="logout" link prepend-icon="mdi-logout">
                                            <v-list-item-title>Logout</v-list-item-title>
                                        </v-list-item>
                                    </v-list>
                                </v-card>
                            </v-menu>
                        </template>

                        <!-- Auth buttons with better mobile design -->
                        <template v-else>
                            <!-- Visible on medium screens and up -->
                            <Link v-if="!$vuetify.display.xs && !$vuetify.display.sm" :href="route('login')" class="text-decoration-none">
                                <v-btn variant="text" class="action-btn">
                                    <span>Login</span>
                                </v-btn>
                            </Link>
                            <Link v-if="!$vuetify.display.xs && !$vuetify.display.sm" :href="route('register')" class="text-decoration-none">
                                <v-btn color="primary" class="action-btn">
                                    <span>Register</span>
                                </v-btn>
                            </Link>

                            <!-- Enhanced mobile auth button with better visual prominence -->
                            <v-btn v-else @click="showAuthOptions = true"
                                class="auth-btn-mobile"
                                :icon="$vuetify.display.xs"
                                :size="$vuetify.display.xs ? 'x-small' : 'default'"
                                :class="{'rounded-circle': $vuetify.display.xs, 'px-2': !$vuetify.display.xs}"
                                :color="$vuetify.display.xs ? 'primary' : 'primary'"
                                :variant="$vuetify.display.xs ? 'flat' : 'tonal'"
                                aria-label="Account options">
                                <v-icon :size="$vuetify.display.xs ? 'small' : 'default'">mdi-account</v-icon>
                                <span v-if="!$vuetify.display.xs" class="ml-1">Account</span>
                            </v-btn>
                        </template>
                    </div>
                </div>
            </v-container>
        </v-app-bar>

        <!-- Navigation Bar with Categories - Hide on xs and improved scrolling -->
        <v-app-bar class="bg-grey-lighten-4 d-none d-sm-flex" height="48" :elevation="0">
            <v-container class="d-flex align-center px-2 px-sm-4">
                <!-- All Categories Dropdown -->
                <v-menu open-on-hover>
                    <template v-slot:activator="{ props }">
                        <v-btn color="primary" v-bind="props" class="text-none mr-4" prepend-icon="mdi-menu">
                            All Categories
                        </v-btn>
                    </template>
                    <v-list width="250">
                        <template v-for="(category, index) in categories" :key="index">
                            <Link v-if="!category.children?.length" :href="route('categories.show', category.slug)"
                                :title="category.name">
                            <v-list-item link>
                                {{ category.name }}
                            </v-list-item>
                            </Link>

                            <v-list-group v-else>
                                <template v-slot:activator="{ props }">
                                    <v-list-item v-bind="props" :title="category.name">
                                        <template v-slot:append>
                                            <v-icon>mdi-chevron-right</v-icon>
                                        </template>
                                    </v-list-item>
                                </template>
                                <Link v-for="child in category.children" :key="child.id"
                                    :href="route('categories.show', child.slug)" :title="child.name">
                                <v-list-item link density="compact">
                                    {{ child.name }}
                                </v-list-item>
                                </Link>
                            </v-list-group>
                        </template>
                    </v-list>
                </v-menu>

                <!-- Main Navigation Links - Scrollable on sm -->
                <div class="d-none d-sm-flex nav-links-container">
                    <v-btn variant="text" class="text-none nav-link">
                        <Link :href="route('index')">
                        Home
                        </Link>
                    </v-btn>
                    <template v-for="(category, index) in categories.slice(0, 6)" :key="index">
                        <v-btn variant="text" class="text-none nav-link">
                            <Link :href="route('categories.show', category.slug)">
                            {{ category.name }}
                            </Link>
                        </v-btn>
                    </template>
                </div>
            </v-container>
        </v-app-bar>

        <!-- Navigation Drawer - Enhanced for mobile -->
        <v-navigation-drawer v-model="drawer" temporary :width="280">
            <v-list>
                <v-list-item :prepend-avatar="$page.props.siteSettings?.logoUrl || '/images/logo.png'"
                    :title="'Tech Store'"></v-list-item>
            </v-list>

            <v-divider></v-divider>

            <!-- Main Menu -->
            <v-list density="compact" nav>
                <v-list-item v-for="(item, i) in menuItems" :key="i" :value="item" :to="item.route" link>
                    <template v-slot:prepend>
                        <v-icon :icon="item.icon"></v-icon>
                    </template>
                    <v-list-item-title>{{ item.text }}</v-list-item-title>
                </v-list-item>

                <Link :href="route('wishlist.index')" class="text-decoration-none">
                <v-list-item>
                    <template v-slot:prepend>
                        <v-icon>mdi-heart-outline</v-icon>
                    </template>
                    <v-list-item-title>
                        Wishlist
                        <v-badge v-if="wishlistCount > 0" color="error" :content="wishlistCount" inline></v-badge>
                    </v-list-item-title>
                </v-list-item>
                </Link>

                <Link :href="route('cart.index')" class="text-decoration-none">
                <v-list-item>
                    <template v-slot:prepend>
                        <v-icon>mdi-cart-outline</v-icon>
                    </template>
                    <v-list-item-title>
                        Cart
                        <v-badge v-if="cartCount > 0" color="error" :content="cartCount" inline></v-badge>
                    </v-list-item-title>
                </v-list-item>
                </Link>

                <Link :href="route('orders.index')" class="text-decoration-none">
                <v-list-item>
                    <template v-slot:prepend>
                        <v-icon>mdi-receipt-text-outline</v-icon>
                    </template>
                    <v-list-item-title>
                        My Orders
                        <v-badge v-if="ordersCount > 0" color="error" :content="ordersCount" inline></v-badge>
                    </v-list-item-title>
                </v-list-item>
                </Link>

                <Link :href="route('messages.index')" class="text-decoration-none">
                <v-list-item>
                    <template v-slot:prepend>
                        <v-icon>mdi-email-outline</v-icon>
                    </template>
                    <v-list-item-title>
                        Messages
                        <v-badge v-if="messagesCount > 0" color="error" :content="messagesCount" inline></v-badge>
                    </v-list-item-title>
                </v-list-item>
                </Link>

            </v-list>

            <v-divider class="my-2"></v-divider>

            <!-- All Categories Menu -->
            <v-list nav>
                <v-list-subheader>Shop By Category</v-list-subheader>
                <template v-for="(category, index) in categories" :key="index">
                    <Link v-if="!category.children?.length" :href="route('categories.show', category.slug)"
                        :title="category.name">
                    <v-list-item link>
                        {{ category.name }}
                    </v-list-item>
                    </Link>

                    <v-list-group v-else>
                        <template v-slot:activator="{ props }">
                            <v-list-item v-bind="props" :title="category.name">
                                <template v-slot:append>
                                    <v-icon>mdi-chevron-right</v-icon>
                                </template>
                            </v-list-item>
                        </template>
                        <Link v-for="child in category.children" :key="child.id"
                            :href="route('categories.show', child.slug)" :title="child.name">
                        <v-list-item link density="compact">
                            {{ child.name }}
                        </v-list-item>
                        </Link>
                    </v-list-group>
                </template>
            </v-list>
        </v-navigation-drawer>

        <!-- Main Content -->
        <v-main>
            <slot />
        </v-main>

        <!-- Mobile search modal - Improved & optimized -->
        <v-dialog v-model="showMobileSearch" fullscreen transition="dialog-bottom-transition"
            class="mobile-search-dialog">
            <v-card>
                <v-toolbar color="primary" dark>
                    <v-text-field v-model="searchTerm" placeholder="Search products..." variant="outlined"
                        density="compact" hide-details bg-color="white" class="mobile-search-field" autofocus
                        @keyup.enter="searchMobile"></v-text-field>

                    <v-btn icon @click="showMobileSearch = false" aria-label="Close search">
                        <v-icon>mdi-close</v-icon>
                    </v-btn>
                </v-toolbar>
            </v-card>
        </v-dialog>

        <!-- Enhanced Mobile auth options dialog with better UX -->
        <v-dialog v-model="showAuthOptions" max-width="350" transition="dialog-bottom-transition">
            <v-card rounded="lg" class="auth-dialog">
                <v-card-title class="d-flex justify-center pb-1">
                    <v-icon size="large" color="primary" class="mb-2">mdi-account-circle</v-icon>
                </v-card-title>
                <v-card-subtitle class="text-center pb-4">Sign in or create an account</v-card-subtitle>
                <v-card-text>
                    <v-row>
                        <v-col cols="12" class="py-2">
                            <v-btn block color="primary" variant="elevated" size="large"
                                :height="56" :href="route('login')" class="text-none font-weight-medium">
                                <v-icon start>mdi-login-variant</v-icon>
                                Login
                            </v-btn>
                        </v-col>
                        <v-col cols="12" class="py-2">
                            <v-btn block color="secondary" variant="elevated" size="large"
                                :height="56" :href="route('register')" class="text-none font-weight-medium">
                                <v-icon start>mdi-account-plus</v-icon>
                                Register
                            </v-btn>
                        </v-col>
                    </v-row>
                </v-card-text>
                <v-card-actions class="justify-center pb-4">
                    <v-btn variant="text" @click="showAuthOptions = false">
                        Close
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Footer -->
        <v-footer class="bg-grey-lighten-3">
            <v-container>
                <v-row>
                    <v-col cols="12" md="3">
                        <h3>Contact</h3>
                        <p class="text-body-2">
                            {{ $page.props.siteSettings.companyInfo.address }}<br>
                            {{ $page.props.siteSettings.companyInfo.state }}, {{
                                $page.props.siteSettings.companyInfo.country
                            }}<br>
                            Phone: {{ $page.props.siteSettings.companyInfo.phone }}<br>
                            Email: {{ $page.props.siteSettings.companyInfo.email }}
                        </p>
                    </v-col>

                    <v-col cols="12" md="3">
                        <h3>Quick Links</h3>
                        <v-list density="compact" nav>
                            <v-list-item>
                                <Link :href="route('about')" class="text-decoration-none">About Us</Link>
                            </v-list-item>
                            <v-list-item>
                                <Link :href="route('contact')" class="text-decoration-none">Contact</Link>
                            </v-list-item>
                            <v-list-item>
                                <Link :href="route('terms')" class="text-decoration-none">Terms & Conditions</Link>
                            </v-list-item>
                        </v-list>
                    </v-col>

                    <v-col cols="12" md="3">
                        <h3>Categories</h3>
                        <v-list density="compact" nav>
                            <v-list-item v-for="(category, i) in categories.slice(0, 4)" :key="i">
                                {{ category.name }}
                            </v-list-item>
                        </v-list>
                    </v-col>

                    <v-col cols="12" md="3">
                        <h3>Follow Us</h3>
                        <div class="d-flex gap-2 mt-2">
                            <v-btn icon="mdi-facebook" variant="text"
                                :href="$page.props.siteSettings.companyInfo.social.facebook" target="_blank"></v-btn>
                            <v-btn icon="mdi-twitter" variant="text"
                                :href="$page.props.siteSettings.companyInfo.social.twitter" target="_blank"></v-btn>
                            <v-btn icon="mdi-instagram" variant="text"
                                :href="$page.props.siteSettings.companyInfo.social.instagram" target="_blank"></v-btn>
                            <v-btn icon="mdi-youtube" variant="text"
                                :href="$page.props.siteSettings.companyInfo.social.youtube" target="_blank"></v-btn>
                            <v-btn icon="mdi-music-box-outline" variant="text"
                                :href="$page.props.siteSettings.companyInfo.social.tiktok" target="_blank"></v-btn>
                            <v-btn icon="mdi-send" variant="text"
                                :href="$page.props.siteSettings.companyInfo.social.telegram" target="_blank"></v-btn>
                        </div>
                    </v-col>

                    <v-col cols="12" class="text-center mt-4">
                        <small>&copy; {{ new Date().getFullYear() }} {{ $page.props.siteSettings.companyInfo.name }}.
                            All rights
                            reserved.</small>
                    </v-col>
                </v-row>
            </v-container>
        </v-footer>
    </v-app>
</template>

<script setup>
    import { ref, onMounted, computed, watch, onUnmounted } from 'vue'
    import { router, usePage, Link } from '@inertiajs/vue3'
    import FlashMessage from '@/Components/FlashMessage.vue'
    import axios from 'axios'

    const drawer = ref(false)
    const tab = ref('menu')
    const search = ref('')
    const categories = ref([])
    const showAuthOptions = ref(false)

    // Add smooth transitions for auth dialog
    const transitionProps = {
        'transition-show': 'fade-transition',
        'transition-hide': 'fade-transition'
    };

    const unreadMessagesCount = ref(0);
    const message = ref('');
    const showMessage = ref(false);
    const messageType = ref('');
    const messagesCount = computed(() => {
        return unreadMessagesCount.value || usePage().props.messagesCount || 0;
    });

    // Updated menu items (removed categories since they'll be dynamic)
    const menuItems = [
        { text: 'New Arrivals', icon: 'mdi-star', route: '/new' },
        { text: 'Best Sellers', icon: 'mdi-fire', route: '/best' },
        { text: 'Special Offers', icon: 'mdi-tag', route: '/offers' },
        { text: 'Brands', icon: 'mdi-tag-multiple', route: '/brands' },
    ]

    // Get categories
    const getCategories = async () => {
        try {
            const { data } = await axios.get(route("data.categories"));
            if (data.success) {
                categories.value = data.data;
            }
        } catch (error) {
            console.error(error);
        }
    };

    // Function to fetch unread messages count
    const fetchUnreadMessagesCount = async () => {
        try {
            const response = await axios.get(route('messages.unread.count'));
            if (response.data && response.data.count !== undefined) {
                unreadMessagesCount.value = response.data.count;
            }
        } catch (error) {
            console.error('Error fetching unread messages count:', error);
        }
    };

    onMounted(() => {
        getCategories();
        fetchUnreadMessagesCount(); // Initial fetch

        // Set up periodic checking for new messages
        const messagesInterval = setInterval(() => {
            fetchUnreadMessagesCount();
        }, 30000); // Check every 30 seconds

        // Clean up interval on component unmount
        onUnmounted(() => {
            clearInterval(messagesInterval);
        });
    });

    const searchCallback = () => {
        if (!search.value.trim()) return  // Check for empty or whitespace-only search
        router.visit(route('search', {
            searchTerm: search.value.trim()
        }), {
            preserveScroll: true
        })
    }

    const cartCount = computed(() => {
        return usePage().props.cartCount || 0;
    });

    const wishlistCount = computed(() => {
        return usePage().props.wishlistCount || 0;
    });

    const ordersCount = computed(() => {
        return usePage().props.ordersCount || 0;
    });

    // Add logout function
    const logout = () => {
        router.post(route('logout'));
    };

    const searchTerm = ref('');
    const showMobileSearch = ref(false);

    // Function to handle searching
    const searchProducts = () => {
        if (searchTerm.value.trim()) {
            router.visit(`/search?searchTerm=${encodeURIComponent(searchTerm.value.trim())}`);
        }
    };

    // Function to handle mobile search
    const searchMobile = () => {
        if (searchTerm.value.trim()) {
            showMobileSearch.value = false;
            router.visit(`/search?searchTerm=${encodeURIComponent(searchTerm.value.trim())}`);
        }
    };

    // Add computed property for site name
    const siteName = computed(() => {
        return usePage().props.siteSettings?.siteName ||
               usePage().props.siteSettings?.companyInfo?.name ||
               'Tech Store';
    });
</script>

<style scoped>
    /* Core Layout - Professional responsive optimization */
    .header-logo {
        display: flex;
        align-items: center;
    }

    /* Site name styling */
    .site-name {
        font-size: 1rem;
        font-weight: 500;
        color: #333;
        max-width: 150px;
    }

    /* Top bar styles - Optimized for touch */
    .icon-btn {
        min-width: 36px;
        height: 36px;
        padding: 0;
    }

    /* Improve spacing for social icons */
    .social-icons {
        gap: 2px;
    }

    /* Modern search field with consistent styling */
    .search-field {
        flex-grow: 1;
        max-width: 600px;
        border-radius: 8px;
        margin: 0 8px;
    }

    .search-field :deep(.v-field__outline__start) {
        border-radius: 20px 0 0 20px;
    }

    .search-field :deep(.v-field__outline__end) {
        border-radius: 0 20px 20px 0;
    }

    /* Header action buttons - Optimized spacing */
    .header-actions {
        gap: 4px;
    }

    .action-btn {
        margin: 0;
        min-width: unset;
    }

    /* Action button touch areas - Improved for all devices */
    .action-btn-touch {
        margin: 0;
        width: 44px;
        height: 44px;
    }

    /* Account name truncation */
    .account-name {
        max-width: 100px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* Navigation styles - Improved scrolling */
    .nav-links-container {
        display: flex;
        overflow-x: auto;
        scrollbar-width: none;
        -ms-overflow-style: none;
        -webkit-overflow-scrolling: touch;
        gap: 8px;
        padding: 0 8px;
    }

    .nav-links-container::-webkit-scrollbar {
        display: none;
    }

    .nav-link {
        white-space: nowrap;
        color: #333;
        text-transform: none;
        font-weight: 400;
        margin-right: 4px;
        height: 38px;
    }

    /* Mobile search styles - Improved UI */
    .mobile-search-field {
        flex: 1;
        margin-right: 8px;
    }

    .mobile-search-field :deep(.v-field__outline__start),
    .mobile-search-field :deep(.v-field__outline__end) {
        border-radius: 8px;
    }

    /* Global button styles */
    :deep(.v-btn) {
        text-transform: none;
        letter-spacing: 0;
    }

    /* Enhanced badge visibility for mobile */
    :deep(.v-badge__badge) {
        font-weight: bold;
    }

    @media (max-width: 599px) {
        :deep(.v-badge__badge) {
            transform: scale(1.1);
            min-width: 20px;
            height: 20px;
            font-size: 12px;
        }

        /* Improve tap targets for mobile */
        .action-btn.v-btn--icon {
            margin: 0 2px;
            height: 40px;
            width: 40px;
            position: relative;
        }
    }

    /* Enhanced responsive breakpoints */
    @media (max-width: 599px) {
        .v-container {
            padding-left: 8px !important;
            padding-right: 8px !important;
        }

        .header-actions {
            gap: 1px;
        }

        .action-btn.v-btn--icon {
            margin: 0;
            height: 40px;
            width: 40px;
            min-width: 40px;
        }

        /* Better badge position on very small screens */
        :deep(.v-badge__badge) {
            transform: scale(1.1);
            top: 0 !important;
            right: 0 !important;
        }
    }

    @media (min-width: 600px) {
        .site-name {
            max-width: 120px;
        }

        .header-actions {
            gap: 6px;
        }

        .action-btn {
            margin: 0 2px;
        }

        .account-name {
            max-width: 120px;
        }
    }

    @media (min-width: 960px) {
        .site-name {
            max-width: 150px;
            font-size: 1.1rem;
        }

        .search-field {
            margin: 0 16px;
        }

        .account-name {
            max-width: 150px;
        }

        .header-actions {
            gap: 8px;
        }
    }

    @media (min-width: 1264px) {
        .site-name {
            max-width: 200px;
            font-size: 1.2rem;
        }

        .search-field {
            margin: 0 24px;
            max-width: 600px;
        }

        .account-name {
            max-width: 200px;
        }

        .header-actions {
            gap: 12px;
        }

        .social-icons {
            gap: 8px;
        }
    }

    /* Footer Styles */
    .v-footer {
        background: #f8f9fa;
        border-top: 1px solid #eee;
    }

    /* Category Menu Styles */
    :deep(.v-list-group__items) {
        margin-left: 12px;
    }

    :deep(.v-list-item--density-compact) {
        min-height: 32px;
    }

    /* Badge position styles */
    .badge-position {
        position: absolute;
        top: 0;
        right: 0;
    }

    /* Authentication button and dialog styles */
    .auth-btn-mobile {
        min-width: 40px;
        min-height: 40px;
    }

    .auth-dialog :deep(.v-card-title) {
        font-size: 1.5rem;
        padding-top: 24px;
    }

    /* Ensure proper sizing on different devices */
    @media (max-width: 400px) {
        /* Galaxy S8+ optimization */
        .auth-btn-mobile {
            min-width: 36px;
            min-height: 36px;
        }
    }

    @media (min-width: 401px) and (max-width: 600px) {
        /* General phone optimization */
        .auth-btn-mobile {
            min-width: 40px;
            min-height: 40px;
        }
    }

    @media (min-width: 600px) and (max-width: 960px) {
        /* iPad Mini and Galaxy Z Fold 5 (unfolded) */
        .auth-dialog {
            max-width: 400px;
            margin: 0 auto;
        }
    }

    /* Enhanced touch targets for foldables and tablets */
    @media (min-width: 768px) {
        .auth-dialog :deep(.v-btn) {
            padding: 0 24px;
        }
    }
</style>
