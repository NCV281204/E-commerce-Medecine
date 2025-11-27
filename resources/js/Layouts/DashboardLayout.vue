<script setup>
    import { ref, computed } from 'vue';
    import ApplicationLogo from '@/Components/ApplicationLogo.vue';
    import { Link, usePage, router } from '@inertiajs/vue3';
    import FlashMessage from '@/Components/FlashMessage.vue';
    import NotificationDropdown from '@/Components/Dashboard/NotificationDropdown.vue';

    const rail = ref(false);
    const drawer = ref(true);
    const page = usePage();
    const user = page.props.auth.user;

    // Permissions array shared from backend (Spatie)
    const permissions = computed(() => user?.permissions || []);

    const can = (permission) => {
        return permissions.value.includes(permission);
    };

    const toggleDrawer = () => {
        if (drawer.value) {
            rail.value = !rail.value;
        } else {
            drawer.value = true;
            rail.value = false;
        }
    };

    const logout = () => {
        router.post(route('logout'));
    };

    // Add computed property for site name
    const siteName = computed(() => {
        const baseName = usePage().props.siteSettings?.siteName ||
                         usePage().props.siteSettings?.companyInfo?.name ||
                         'MEET HENG';
        // For dashboard, append (CAMBODIA) LTD
        return baseName === 'MEET HENG' ? 'MEET HENG (CAMBODIA) LTD' : baseName;
    });

    // Helper function to get user initials
    const getUserInitials = (name) => {
        if (!name) return '';
        const parts = name.trim().split(' ');
        if (parts.length >= 2) {
            return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
        }
        return name.substring(0, 2).toUpperCase();
    };
</script>

<template>
    <v-app>
        <!-- Flash messages component -->
        <FlashMessage />

        <!-- Enhanced Main Toolbar -->
        <v-app-bar elevation="2" color="white" class="border-b">
            <v-app-bar-nav-icon @click="toggleDrawer"
                :aria-label="rail ? 'Expand menu' : 'Collapse menu'"></v-app-bar-nav-icon>

            <v-toolbar-title class="d-flex align-center">
                <Link :href="route('dashboard.index')" class="text-decoration-none d-flex align-center">
                <ApplicationLogo :width="rail ? 40 : 125" height="40" class="ml-2" />
                <span class="ml-2 site-name" :class="{'d-none d-sm-block': rail}">{{ siteName }}</span>
                </Link>
            </v-toolbar-title>

            <v-spacer></v-spacer>

            <div class="d-flex align-center">
                <!-- Notification Dropdown -->
                <NotificationDropdown :initial-notifications="$page.props.notifications"
                    :initial-unread-count="$page.props.unreadNotificationsCount" />
            </div>

            <!-- User Menu - Enhanced -->
            <v-menu transition="slide-y-transition" location="bottom end">
                <template v-slot:activator="{ props }">
                    <v-btn v-bind="props" variant="text" rounded="pill" class="text-none px-2 px-sm-3">
                        <v-avatar size="32" color="primary" class="mr-1 mr-sm-2">
                            <v-img 
                                v-if="user.avatar" 
                                :src="user.avatar" 
                                cover
                                alt="Profile"
                            ></v-img>
                            <span v-else class="text-white text-subtitle-2">{{ getUserInitials(user.name) }}</span>
                        </v-avatar>
                        <span class="d-none d-sm-block text-truncate user-name">{{ user.name }}</span>
                        <v-icon size="small" class="ml-1 ml-sm-2">mdi-chevron-down</v-icon>
                    </v-btn>
                </template>
                <v-list density="compact" width="200">
                    <Link :href="route('profile.edit')" class="text-decoration-none">
                    <v-list-item link>
                        <template v-slot:prepend>
                            <v-icon>mdi-account-circle</v-icon>
                        </template>
                        <v-list-item-title>Profile</v-list-item-title>
                    </v-list-item>
                    </Link>
                    <Link :href="route('index')" class="text-decoration-none">
                    <v-list-item link>
                        <template v-slot:prepend>
                            <v-icon>mdi-web</v-icon>
                        </template>
                        <v-list-item-title>Visit Site</v-list-item-title>
                    </v-list-item>
                    </Link>
                    <v-divider class="my-1"></v-divider>
                    <v-list-item @click="logout" link>
                        <template v-slot:prepend>
                            <v-icon>mdi-logout</v-icon>
                        </template>
                        <v-list-item-title>Log Out</v-list-item-title>
                    </v-list-item>
                </v-list>
            </v-menu>
        </v-app-bar>

        <!-- Responsive Sidebar Navigation with Rail Mode -->
        <v-navigation-drawer v-model="drawer" :rail="rail" permanent :width="240" @click="rail = false">
            <v-list>
                <v-list-item v-if="rail" class="justify-center mb-2">
                    <v-btn size="small" icon variant="text" @click.stop="rail = false">
                        <v-icon>mdi-chevron-right</v-icon>
                    </v-btn>
                </v-list-item>
                <v-list-item v-else>
                    <v-list-item-title class="text-center text-subtitle-2 font-weight-bold">
                        Dashboard Menu
                    </v-list-item-title>
                    <template v-slot:append>
                        <v-btn size="small" icon variant="text" @click.stop="rail = true">
                            <v-icon>mdi-chevron-left</v-icon>
                        </v-btn>
                    </template>
                </v-list-item>

                <v-divider class="mb-2"></v-divider>

                <Link :href="route('dashboard.index')" class="text-decoration-none">
                <v-list-item :active="route().current('dashboard.index')" rounded="lg" class="mb-1">
                    <template v-slot:prepend>
                        <v-icon>mdi-view-dashboard</v-icon>
                    </template>
                    <v-list-item-title>Dashboard</v-list-item-title>
                    <v-tooltip v-if="rail" activator="parent" location="right">Dashboard</v-tooltip>
                </v-list-item>
                </Link>

                <!-- Products Menu Item -->
                <Link v-if="can('view any product')" :href="route('dashboard.products.index')" class="text-decoration-none">
                <v-list-item :active="route().current('dashboard.products.*')" rounded="lg" class="mb-1">
                    <template v-slot:prepend>
                        <v-icon>mdi-package-variant-closed</v-icon>
                    </template>
                    <v-list-item-title>Products</v-list-item-title>
                    <v-tooltip v-if="rail" activator="parent" location="right">Products</v-tooltip>
                </v-list-item>
                </Link>

                <!-- Categories Menu Item -->
                <Link v-if="can('view any category')" :href="route('dashboard.categories.index')" class="text-decoration-none">
                <v-list-item :active="route().current('dashboard.categories.*')" rounded="lg" class="mb-1">
                    <template v-slot:prepend>
                        <v-icon>mdi-format-list-bulleted</v-icon>
                    </template>
                    <v-list-item-title>Categories</v-list-item-title>
                    <v-tooltip v-if="rail" activator="parent" location="right">Categories</v-tooltip>
                </v-list-item>
                </Link>

                <!-- Brands Menu Item -->
                <Link v-if="can('view any brand')" :href="route('dashboard.brands.index')" class="text-decoration-none">
                <v-list-item :active="route().current('dashboard.brands.*')" rounded="lg" class="mb-1">
                    <template v-slot:prepend>
                        <v-icon>mdi-label</v-icon>
                    </template>
                    <v-list-item-title>Brands</v-list-item-title>
                    <v-tooltip v-if="rail" activator="parent" location="right">Brands</v-tooltip>
                </v-list-item>
                </Link>

                <!-- Banners Menu Item -->
                <Link v-if="can('view any banner')" :href="route('dashboard.banners.index')" class="text-decoration-none">
                <v-list-item :active="route().current('dashboard.banners.*')" rounded="lg" class="mb-1">
                    <template v-slot:prepend>
                        <v-icon>mdi-image-multiple</v-icon>
                    </template>
                    <v-list-item-title>Banners</v-list-item-title>
                    <v-tooltip v-if="rail" activator="parent" location="right">Banners</v-tooltip>
                </v-list-item>
                </Link>

                <!-- Orders Menu Item -->
                <Link v-if="can('view any order')" :href="route('dashboard.orders.index')" class="text-decoration-none">
                <v-list-item :active="route().current('dashboard.orders.*')" rounded="lg" class="mb-1">
                    <template v-slot:prepend>
                        <v-icon>mdi-cart</v-icon>
                    </template>
                    <v-list-item-title>Orders</v-list-item-title>
                    <v-tooltip v-if="rail" activator="parent" location="right">Orders</v-tooltip>
                </v-list-item>
                </Link>

                <!-- Customers Menu Item -->
                <!-- Customers: allow for users who can manage orders -->
                <Link v-if="can('view any order')" :href="route('dashboard.customers.index')" class="text-decoration-none">
                <v-list-item :active="route().current('dashboard.customers.*')" rounded="lg" class="mb-1">
                    <template v-slot:prepend>
                        <v-icon>mdi-account-group</v-icon>
                    </template>
                    <v-list-item-title>Customers</v-list-item-title>
                    <v-tooltip v-if="rail" activator="parent" location="right">Customers</v-tooltip>
                </v-list-item>
                </Link>

                <!-- Users Menu Item -->
                <!-- Users: only for roles that can manage users -->
                <Link v-if="can('create user') || can('update user')" :href="route('dashboard.users.index')" class="text-decoration-none">
                <v-list-item :active="route().current('dashboard.users.*')" rounded="lg" class="mb-1">
                    <template v-slot:prepend>
                        <v-icon>mdi-account-multiple</v-icon>
                    </template>
                    <v-list-item-title>Users</v-list-item-title>
                    <v-tooltip v-if="rail" activator="parent" location="right">Users</v-tooltip>
                </v-list-item>
                </Link>

                <!-- Roles Menu Item -->
                <!-- Roles & Permissions: only for users who can manage roles -->
                <Link v-if="can('view any role')" :href="route('dashboard.roles.index')" class="text-decoration-none">
                <v-list-item :active="route().current('dashboard.roles.*')" rounded="lg" class="mb-1">
                    <template v-slot:prepend>
                        <v-icon>mdi-shield-account</v-icon>
                    </template>
                    <v-list-item-title>Roles & Permissions</v-list-item-title>
                    <v-tooltip v-if="rail" activator="parent" location="right">Roles & Permissions</v-tooltip>
                </v-list-item>
                </Link>

                <!-- Settings Menu Item -->
                <!-- Settings: only for users who can manage settings -->
                <Link v-if="can('view any setting')" :href="route('dashboard.settings.index')" class="text-decoration-none">
                <v-list-item :active="route().current('dashboard.settings.*')" rounded="lg" class="mb-1">
                    <template v-slot:prepend>
                        <v-icon>mdi-cog</v-icon>
                    </template>
                    <v-list-item-title>Settings</v-list-item-title>
                    <v-tooltip v-if="rail" activator="parent" location="right">Settings</v-tooltip>
                </v-list-item>
                </Link>


                <v-divider class="my-2"></v-divider>

                <!-- Profile Menu Item -->
                <Link :href="route('profile.edit')" class="text-decoration-none">
                <v-list-item :active="route().current('profile.edit')" rounded="lg" class="mb-1">
                    <template v-slot:prepend>
                        <v-icon>mdi-account-circle</v-icon>
                    </template> <v-list-item-title>My Profile</v-list-item-title>
                    <v-tooltip v-if="rail" activator="parent" location="right">My Profile</v-tooltip>
                </v-list-item>
                </Link>
            </v-list>
        </v-navigation-drawer>

        <!-- Main Content -->
        <v-main>
            <!-- Page Header -->
            <v-container fluid class="py-3 bg-grey-lighten-4" v-if="$slots.header">
                <slot name="header" />
            </v-container>

            <!-- Page Content -->
            <slot />
        </v-main>
    </v-app>
</template>

<style scoped>
    :deep(.v-btn) {
        text-transform: none;
        letter-spacing: 0;
    }

    .v-list-item--active {
        background-color: rgba(var(--v-theme-primary), 0.1);
        color: rgb(var(--v-theme-primary));
    }

    .border-b {
        border-bottom: 1px solid rgba(0, 0, 0, 0.12);
    }

    .v-navigation-drawer {
        transition: width 0.3s ease;
    }

    /* Hover effect on list items */
    .v-list-item:not(.v-list-item--active):hover {
        background-color: rgba(var(--v-theme-primary), 0.05);
    }

    /* Site name styling */
    .site-name {
        font-size: 1.1rem;
        font-weight: 500;
        max-width: 300px;
        white-space: nowrap;
    }

    /* User name responsiveness */
    .user-name {
        max-width: 120px;
    }

    /* Responsive adjustments */
    @media (max-width: 960px) {
        .site-name {
            font-size: 1rem;
            max-width: 250px;
        }
    }

    @media (max-width: 600px) {
        .site-name {
            font-size: 0.95rem;
            max-width: 200px;
        }
    }

    @media (max-width: 400px) {
        .site-name {
            font-size: 0.9rem;
            max-width: 150px;
        }
    }
</style>
