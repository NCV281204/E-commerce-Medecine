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

                        <!-- Logo - responsive sizing -->
                        <Link :href="route('index')" class="header-logo ml-1 ml-sm-2 d-flex align-center">
                            <v-img :src="$page.props.siteSettings?.logoUrl || '/images/logo.png'"
                                :width="$vuetify.display.xs ? 110 : $vuetify.display.sm ? 140 : 160"
                                :height="$vuetify.display.xs ? 38 : $vuetify.display.sm ? 48 : 55"
                                contain class="my-1" alt="MEET HENG Logo"></v-img>
                        </Link>
                    </div>

                    <!-- Center: Search Bar (visible on md and up) -->
                    <v-text-field v-model="search" density="compact" placeholder="Search products..."
                        append-inner-icon="mdi-magnify" single-line hide-details variant="outlined"
                        class="search-field mx-3 mx-md-4 d-none d-md-block" @keyup.enter="searchCallback"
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
                                class="badge-position" :dot="false" :bordered="false"
                                :offset-x="$vuetify.display.xs ? 4 : 3"
                                :offset-y="$vuetify.display.xs ? 4 : 3">
                                <template v-slot:badge>
                                    <span class="badge-content">{{ wishlistCount }}</span>
                                </template>
                            </v-badge>
                        </v-btn>
                        </Link>

                        <!-- Bag Button with Badge - Icon only on xs -->
                        <Link :href="route('cart.index')" class="text-decoration-none">
                        <v-btn :icon="$vuetify.display.xs" variant="text" class="action-btn position-relative"
                            :size="$vuetify.display.xs ? 'small' : 'default'" aria-label="Bag">
                            <v-icon :size="$vuetify.display.xs ? 'default' : 'small'"
                                class="mr-1">mdi-shopping-outline</v-icon>
                            <span class="d-none d-sm-block">BAG</span>
                            <v-badge color="error" :content="cartCount" :model-value="cartCount > 0"
                                class="badge-position" :dot="false" :bordered="false"
                                :offset-x="$vuetify.display.xs ? 4 : 3"
                                :offset-y="$vuetify.display.xs ? 4 : 3">
                                <template v-slot:badge>
                                    <span class="badge-content">{{ cartCount }}</span>
                                </template>
                            </v-badge>
                        </v-btn>
                        </Link>

                        <!-- My Orders Button - if not authenticated, open login dialog -->
                        <template v-if="$page.props.auth.user">
                        <Link :href="route('orders.index')" class="text-decoration-none">
                        <v-btn :icon="$vuetify.display.xs" variant="text" class="action-btn position-relative"
                            :size="$vuetify.display.xs ? 'small' : 'default'" aria-label="My Orders">
                            <v-icon :size="$vuetify.display.xs ? 'default' : 'small'"
                                class="mr-1">mdi-receipt-text-outline</v-icon>
                            <span class="d-none d-sm-block">My Orders</span>
                            <v-badge color="error" :content="ordersCount" :model-value="ordersCount > 0"
                                class="badge-position" :dot="false" :bordered="false"
                                :offset-x="$vuetify.display.xs ? 4 : 3"
                                :offset-y="$vuetify.display.xs ? 4 : 3">
                                <template v-slot:badge>
                                    <span class="badge-content">{{ ordersCount }}</span>
                                </template>
                            </v-badge>
                        </v-btn>
                        </Link>
                        </template>
                        <template v-else>
                            <v-btn :icon="$vuetify.display.xs" variant="text" class="action-btn position-relative"
                                :size="$vuetify.display.xs ? 'small' : 'default'" aria-label="My Orders"
                                @click="() => openLoginDialog(route('orders.index'))">
                                <v-icon :size="$vuetify.display.xs ? 'default' : 'small'"
                                    class="mr-1">mdi-receipt-text-outline</v-icon>
                                <span class="d-none d-sm-block">My Orders</span>
                            </v-btn>
                        </template>


                        <!-- User Account Menu with enhanced touch target -->
                        <template v-if="$page.props.auth.user">
                            <v-menu location="bottom end" :close-on-content-click="true" offset="5">
                                <template v-slot:activator="{ props }">
                                    <v-btn :icon="$vuetify.display.xs" variant="text" v-bind="props" class="action-btn user-account-btn"
                                        :size="$vuetify.display.xs ? 'small' : 'default'" aria-label="Account">
                                        <v-avatar 
                                            :size="$vuetify.display.xs ? 24 : 28" 
                                            :class="$vuetify.display.xs ? '' : 'mr-1'"
                                            color="primary"
                                        >
                                            <v-img 
                                                v-if="$page.props.auth.user.avatar" 
                                                :src="$page.props.auth.user.avatar" 
                                                cover
                                                alt="Profile"
                                            ></v-img>
                                            <span v-else class="text-caption text-white">
                                                {{ getUserInitials($page.props.auth.user.name) }}
                                            </span>
                                        </v-avatar>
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
                            <v-btn v-if="!$vuetify.display.xs && !$vuetify.display.sm" variant="text" class="action-btn"
                                @click="openLoginDialog()">
                                <span>Login</span>
                            </v-btn>
                            <v-btn v-if="!$vuetify.display.xs && !$vuetify.display.sm" color="primary" class="action-btn"
                                @click="openLoginDialog(null, 'register')">
                                <span>Register</span>
                            </v-btn>

                            <!-- Enhanced mobile auth button with better visual prominence -->
                            <v-btn v-else @click="openLoginDialog()"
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
                        <v-icon>mdi-shopping-outline</v-icon>
                    </template>
                    <v-list-item-title>
                        BAG
                        <v-badge v-if="cartCount > 0" color="error" :content="cartCount" inline></v-badge>
                    </v-list-item-title>
                </v-list-item>
                </Link>

                <template v-if="$page.props.auth.user">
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
                </template>
                <template v-else>
                    <v-list-item @click="() => { drawer = false; openLoginDialog(route('orders.index')); }">
                        <template v-slot:prepend>
                            <v-icon>mdi-receipt-text-outline</v-icon>
                        </template>
                        <v-list-item-title>
                            My Orders
                        </v-list-item-title>
                    </v-list-item>
                </template>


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

        <!-- Login/Register Modal with Tabs -->
        <v-dialog v-model="showLoginDialog" max-width="480" persistent scrollable>
            <Head :title="authTab === 'login' ? 'Log in' : 'Register'" />
            <v-card class="auth-dialog-card" rounded="lg">
                <!-- Header with Close Button -->
                <v-card-title class="pa-6 pb-4 d-flex justify-space-between align-center">
                    <span class="text-h5 font-weight-medium">{{ authTab === 'login' ? 'Welcome Back' : 'Create Account' }}</span>
                    <v-btn icon variant="text" size="small" @click="closeAuthDialog" class="ml-auto">
                        <v-icon size="24">mdi-close</v-icon>
                    </v-btn>
                </v-card-title>

                <!-- Tabs for Login/Register -->
                <v-card-text class="pt-0 pb-2 px-6">
                    <v-tabs v-model="authTab" bg-color="transparent" align-tabs="center" class="mb-2">
                        <v-tab value="login" class="text-none font-weight-medium" min-width="120">
                            Login
                        </v-tab>
                        <v-tab value="register" class="text-none font-weight-medium" min-width="120">
                            Register
                        </v-tab>
                    </v-tabs>
                </v-card-text>

                <!-- Form Content -->
                <v-card-text class="pa-6 pt-2">
                    <v-alert v-if="authStatus" :type="authStatusType" class="mb-4" density="compact" rounded="lg">
                        {{ authStatus }}
                    </v-alert>

                    <!-- Login Tab -->
                    <v-window v-model="authTab">
                        <v-window-item value="login">
                            <v-form @submit.prevent="submitLogin" class="auth-form">
                                <v-text-field 
                                    v-model="loginForm.email" 
                                    label="Email" 
                                    type="email" 
                                    required 
                                    autofocus
                                    :error-messages="loginForm.errors.email" 
                                    prepend-inner-icon="mdi-email" 
                                    variant="outlined"
                                    density="comfortable"
                                    class="mb-3"
                                />

                                <v-text-field 
                                    v-model="loginForm.password" 
                                    label="Password" 
                                    type="password" 
                                    required
                                    :error-messages="loginForm.errors.password" 
                                    prepend-inner-icon="mdi-lock" 
                                    variant="outlined"
                                    density="comfortable"
                                    class="mb-3"
                                />

                                <div class="d-flex justify-space-between align-center mb-4">
                                    <v-checkbox 
                                        v-model="loginForm.remember" 
                                        label="Remember me" 
                                        density="compact"
                                        hide-details
                                    />
                                    <Link v-if="canResetPassword" :href="route('password.request')"
                                        class="text-body-2 text-primary text-decoration-none" 
                                        @click="showLoginDialog = false">
                                        Forgot password?
                                    </Link>
                                </div>

                                <v-btn 
                                    :loading="loginForm.processing" 
                                    :disabled="loginForm.processing" 
                                    type="submit" 
                                    color="primary"
                                    size="large"
                                    block
                                    class="mb-4 text-none font-weight-medium"
                                >
                                    Log in
                                </v-btn>

                                <div class="text-center">
                                    <span class="text-body-2 text-medium-emphasis">Don't have an account? </span>
                                    <a href="#" class="text-body-2 text-primary text-decoration-none font-weight-medium" 
                                       @click.prevent="authTab = 'register'">
                                        Register
                                    </a>
                                </div>
                            </v-form>
                        </v-window-item>

                        <!-- Register Tab -->
                        <v-window-item value="register">
                            <v-form @submit.prevent="submitRegister" class="auth-form">
                                <v-text-field 
                                    v-model="registerForm.name" 
                                    label="Name" 
                                    type="text" 
                                    required 
                                    autofocus
                                    :error-messages="registerForm.errors.name" 
                                    prepend-inner-icon="mdi-account" 
                                    variant="outlined"
                                    density="comfortable"
                                    class="mb-3"
                                />

                                <v-text-field 
                                    v-model="registerForm.email" 
                                    label="Email" 
                                    type="email" 
                                    required
                                    :error-messages="registerForm.errors.email" 
                                    prepend-inner-icon="mdi-email" 
                                    variant="outlined"
                                    density="comfortable"
                                    class="mb-3"
                                />

                                <v-text-field 
                                    v-model="registerForm.password" 
                                    label="Password" 
                                    type="password" 
                                    required
                                    :error-messages="registerForm.errors.password" 
                                    prepend-inner-icon="mdi-lock" 
                                    variant="outlined"
                                    density="comfortable"
                                    class="mb-3"
                                />

                                <v-text-field 
                                    v-model="registerForm.password_confirmation" 
                                    label="Confirm Password" 
                                    type="password"
                                    required 
                                    :error-messages="registerForm.errors.password_confirmation"
                                    prepend-inner-icon="mdi-lock-check" 
                                    variant="outlined"
                                    density="comfortable"
                                    class="mb-4"
                                />

                                <v-btn 
                                    :loading="registerForm.processing" 
                                    :disabled="registerForm.processing" 
                                    type="submit"
                                    color="primary"
                                    size="large"
                                    block
                                    class="mb-4 text-none font-weight-medium"
                                >
                                    Register
                                </v-btn>

                                <div class="text-center">
                                    <span class="text-body-2 text-medium-emphasis">Already have an account? </span>
                                    <a href="#" class="text-body-2 text-primary text-decoration-none font-weight-medium" 
                                       @click.prevent="authTab = 'login'">
                                        Login
                                    </a>
                                </div>
                            </v-form>
                        </v-window-item>
                    </v-window>
                </v-card-text>
            </v-card>
        </v-dialog>

        


        <!-- Footer -->
        <v-footer class="modern-footer pt-8 pb-4">
            <v-container>
                <v-row class="footer-content">
                    <v-col cols="12" md="3">
                        <div class="footer-section">
                            <div class="footer-title-wrapper mb-4">
                                <v-icon size="28" class="mr-2 text-primary">mdi-information</v-icon>
                                <h3 class="footer-section-title">Contact</h3>
                            </div>
                            <div class="footer-info">
                                <div class="footer-info-item mb-3">
                                    <v-icon size="18" class="mr-2 text-primary">mdi-map-marker</v-icon>
                                    <span class="text-body-2">{{ $page.props.siteSettings.companyInfo.address }}</span>
                                </div>
                                <div class="footer-info-item mb-3">
                                    <span class="text-body-2 ml-5">{{ $page.props.siteSettings.companyInfo.state }}, {{ $page.props.siteSettings.companyInfo.country }}</span>
                                </div>
                                <div class="footer-info-item mb-3">
                                    <v-icon size="18" class="mr-2 text-primary">mdi-phone</v-icon>
                                    <a :href="`tel:${$page.props.siteSettings.companyInfo.phone}`" class="text-decoration-none text-body-2">{{ $page.props.siteSettings.companyInfo.phone }}</a>
                                </div>
                                <div class="footer-info-item">
                                    <v-icon size="18" class="mr-2 text-primary">mdi-email</v-icon>
                                    <a :href="`mailto:${$page.props.siteSettings.companyInfo.email}`" class="text-decoration-none text-body-2">{{ $page.props.siteSettings.companyInfo.email }}</a>
                                </div>
                            </div>
                        </div>
                    </v-col>

                    <v-col cols="12" md="3">
                        <div class="footer-section">
                            <div class="footer-title-wrapper mb-4">
                                <v-icon size="28" class="mr-2 text-primary">mdi-link-variant</v-icon>
                                <h3 class="footer-section-title">Quick Links</h3>
                            </div>
                            <div class="footer-links">
                                <Link :href="route('about')" class="footer-link">
                                    <v-icon size="small" class="mr-2">mdi-chevron-right</v-icon>
                                    About Us
                                </Link>
                                <Link :href="route('contact')" class="footer-link">
                                    <v-icon size="small" class="mr-2">mdi-chevron-right</v-icon>
                                    Contact
                                </Link>
                                <Link :href="route('terms')" class="footer-link">
                                    <v-icon size="small" class="mr-2">mdi-chevron-right</v-icon>
                                    Terms & Conditions
                                </Link>
                            </div>
                        </div>
                    </v-col>

                    <v-col cols="12" md="3">
                        <div class="footer-section">
                            <div class="footer-title-wrapper mb-4">
                                <v-icon size="28" class="mr-2 text-primary">mdi-grid</v-icon>
                                <h3 class="footer-section-title">Categories</h3>
                            </div>
                            <div class="footer-links">
                                <Link v-for="(category, i) in categories.slice(0, 4)" :key="i" :href="route('categories.show', category.slug)" class="footer-link">
                                    <v-icon size="small" class="mr-2">mdi-chevron-right</v-icon>
                                    {{ category.name }}
                                </Link>
                            </div>
                        </div>
                    </v-col>

                    <v-col cols="12" md="3">
                        <div class="footer-section">
                            <div class="footer-title-wrapper mb-4">
                                <v-icon size="28" class="mr-2 text-primary">mdi-share-variant</v-icon>
                                <h3 class="footer-section-title">Follow Us</h3>
                            </div>
                            <p class="text-body-2 text-medium-emphasis mb-4">Stay connected with us on social media</p>
                            <div class="footer-social-icons">
                                <v-btn icon="mdi-facebook" variant="flat" color="primary" class="social-btn" size="large"
                                    :href="$page.props.siteSettings.companyInfo.social.facebook" target="_blank"></v-btn>
                                <v-btn icon="mdi-twitter" variant="flat" color="info" class="social-btn" size="large"
                                    :href="$page.props.siteSettings.companyInfo.social.twitter" target="_blank"></v-btn>
                                <v-btn icon="mdi-instagram" variant="flat" color="error" class="social-btn" size="large"
                                    :href="$page.props.siteSettings.companyInfo.social.instagram" target="_blank"></v-btn>
                                <v-btn icon="mdi-youtube" variant="flat" color="error" class="social-btn" size="large"
                                    :href="$page.props.siteSettings.companyInfo.social.youtube" target="_blank"></v-btn>
                                <v-btn icon="mdi-music-box-outline" variant="flat" class="social-btn" size="large"
                                    :href="$page.props.siteSettings.companyInfo.social.tiktok" target="_blank"></v-btn>
                                <v-btn icon="mdi-send" variant="flat" color="info" class="social-btn" size="large"
                                    :href="$page.props.siteSettings.companyInfo.social.telegram" target="_blank"></v-btn>
                            </div>
                        </div>
                    </v-col>

                    <v-col cols="12" class="footer-divider mt-8">
                        <v-divider class="mb-4"></v-divider>
                        <div class="footer-copyright d-flex flex-column flex-md-row justify-space-between align-center">
                            <div class="text-body-2 mb-2 mb-md-0">
                                &copy; {{ new Date().getFullYear() }} {{ $page.props.siteSettings.companyInfo.name }}. All rights reserved.
                            </div>
                            <div class="footer-brand d-flex align-center">
                                <v-icon size="small" class="mr-1">mdi-heart</v-icon>
                                <span class="text-body-2">Made with passion</span>
                            </div>
                        </div>
                    </v-col>
                </v-row>
            </v-container>
        </v-footer>
    </v-app>
</template>

<script setup>
    import { ref, onMounted, computed, watch, onUnmounted } from 'vue'
    import { router, usePage, Link, useForm, Head } from '@inertiajs/vue3'
    import FlashMessage from '@/Components/FlashMessage.vue'
    import axios from 'axios'

    const drawer = ref(false)
    const tab = ref('menu')
    const search = ref('')
    const categories = ref([])

    const message = ref('');
    const showMessage = ref(false);
    const messageType = ref('');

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


    onMounted(() => {
        getCategories();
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

    // Helper function to get user initials
    const getUserInitials = (name) => {
        if (!name) return '';
        const parts = name.trim().split(' ');
        if (parts.length >= 2) {
            return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
        }
        return name.substring(0, 2).toUpperCase();
    };

    // Login/Register modal state and helpers
    const showLoginDialog = ref(false);
    const authTab = ref('login');
    const loginForm = useForm({ email: '', password: '', remember: false });
    const registerForm = useForm({ 
        name: '', 
        email: '', 
        password: '', 
        password_confirmation: '' 
    });
    const authStatus = ref('');
    const authStatusType = ref('success');
    const canResetPassword = computed(() => {
        // Check if password reset route exists (you can make this dynamic)
        return true;
    });

    // Store the intended URL before opening login dialog
    const intendedUrl = ref(null);

    const openLoginDialog = (redirectUrl = null, initialTab = 'login') => {
        // If no redirect URL provided, use the current page URL
        if (redirectUrl) {
            intendedUrl.value = redirectUrl;
        } else {
            // Capture current page URL (without query params to avoid duplicates)
            const currentUrl = window.location.pathname + window.location.search;
            intendedUrl.value = currentUrl;
        }
        authTab.value = initialTab;
        showLoginDialog.value = true;
        // Reset forms when opening
        loginForm.reset('password');
        registerForm.reset('password', 'password_confirmation');
        authStatus.value = '';
    };

    const closeAuthDialog = () => {
        showLoginDialog.value = false;
        loginForm.reset('password');
        registerForm.reset('password', 'password_confirmation');
        authStatus.value = '';
        intendedUrl.value = null;
    };

    const submitLogin = () => {
        // Include intended URL in the request
        const loginData = {
            ...loginForm.data(),
            intended_url: intendedUrl.value || window.location.pathname + window.location.search
        };
        
        loginForm.transform(() => loginData).post(route('login'), {
            preserveScroll: true,
            onSuccess: (page) => {
                closeAuthDialog();
                // Backend will handle redirect via intended URL
            },
            onError: () => {
                // Form errors are automatically handled by Inertia
                authStatus.value = '';
                authStatusType.value = 'error';
            }
        });
    };

    const submitRegister = () => {
        // Include intended URL in the request
        const registerData = {
            ...registerForm.data(),
            intended_url: intendedUrl.value || window.location.pathname + window.location.search
        };
        
        registerForm.transform(() => registerData).post(route('register'), {
            preserveScroll: true,
            onSuccess: (page) => {
                authStatus.value = 'Registration successful! You are now logged in.';
                authStatusType.value = 'success';
                
                // Close dialog after a short delay - backend will handle redirect
                setTimeout(() => {
                    closeAuthDialog();
                }, 1000);
            },
            onError: () => {
                // Form errors are automatically handled by Inertia
                authStatus.value = '';
                authStatusType.value = 'error';
            },
            onFinish: () => {
                registerForm.reset('password', 'password_confirmation');
            }
        });
    };


    // Event handler for opening login dialog
    const handlerLogin = (event) => {
        const redirectUrl = event.detail?.redirectUrl || null;
        openLoginDialog(redirectUrl);
    };

    onMounted(() => {
        window.addEventListener('open-login', handlerLogin);
        
        // Check if there's a redirect query parameter (from checkout or orders redirect)
        const urlParams = new URLSearchParams(window.location.search);
        const showLogin = urlParams.get('show_login');
        if (showLogin === '1') {
            const redirectParam = urlParams.get('redirect');
            let redirectUrl = redirectParam;
            
            // Default redirect based on the URL pattern
            if (redirectParam && redirectParam.includes('checkout')) {
                redirectUrl = redirectParam || route('checkout.index');
            } else if (redirectParam && redirectParam.includes('orders')) {
                redirectUrl = redirectParam || route('orders.index');
            } else {
                redirectUrl = redirectParam || route('checkout.index');
            }
            
            openLoginDialog(redirectUrl);
            // Clean up URL but keep redirect in intendedUrl
            const newUrl = window.location.pathname;
            window.history.replaceState({}, '', newUrl);
        }
    });

    // Cleanup event listener on unmount
    onUnmounted(() => {
        window.removeEventListener('open-login', handlerLogin);
    });
</script>

<style scoped>
    /* Core Layout - Professional responsive optimization */
    .header-logo {
        display: flex;
        align-items: center;
        margin-right: 8px;
    }

    @media (min-width: 960px) {
        .header-logo {
            margin-right: 16px;
        }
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
            gap: 8px;
        }

        .header-actions .action-btn {
            min-width: auto;
            padding: 0 8px;
        }

        .user-account-btn {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .user-account-btn .v-avatar {
            flex-shrink: 0;
        }

        .user-account-btn .account-name {
            display: flex;
            align-items: center;
            line-height: 1.5;
        }

        .social-icons {
            gap: 8px;
        }
    }

    /* Modern Footer Styles */
    .modern-footer {
        background: linear-gradient(180deg, #ffffff 0%, #f8f9fa 100%);
        border-top: 1px solid rgba(0, 0, 0, 0.05);
        box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.02);
    }

    .footer-content {
        max-width: 1200px;
        margin: 0 auto;
    }

    .footer-section {
        padding: 16px 0;
    }

    .footer-title-wrapper {
        display: flex;
        align-items: center;
        margin-bottom: 20px;
    }

    .footer-section-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: #333;
        margin: 0;
        line-height: 1.2;
    }

    .footer-info-item {
        display: flex;
        align-items: flex-start;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        will-change: transform;
    }

    .footer-info-item a {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        will-change: transform;
        cursor: pointer;
    }

    .footer-info-item a:hover {
        color: rgb(var(--v-theme-primary));
        transform: translateX(8px) scale(1.05);
    }

    .footer-links {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .footer-link {
        display: flex;
        align-items: center;
        color: #666;
        text-decoration: none;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        font-size: 0.95rem;
        padding: 4px 0;
        will-change: transform;
    }

    .footer-link:hover {
        color: rgb(var(--v-theme-primary));
        transform: translateX(8px) scale(1.02);
    }

    .footer-social-icons {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .social-btn {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        will-change: transform, box-shadow;
    }

    .social-btn:hover {
        transform: translateY(-5px) scale(1.08);
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
    }

    .footer-divider {
        border-top: 1px solid rgba(0, 0, 0, 0.08);
        padding-top: 24px;
    }

    .footer-copyright {
        color: #777;
    }

    .footer-brand {
        color: #999;
    }

    @media (max-width: 960px) {
        .footer-section {
            margin-bottom: 32px;
        }

        .footer-title-wrapper {
            margin-bottom: 16px;
        }

        .footer-social-icons {
            justify-content: flex-start;
        }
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

    /* Enhanced badge styling for better visibility */
    :deep(.badge-position .v-badge__badge) {
        min-width: 20px !important;
        height: 20px !important;
        font-size: 11px !important;
        font-weight: 600 !important;
        padding: 0 6px !important;
        border-radius: 10px !important;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2) !important;
    }

    .badge-content {
        font-size: 11px;
        font-weight: 600;
        line-height: 1;
    }

    @media (max-width: 600px) {
        :deep(.badge-position .v-badge__badge) {
            min-width: 22px !important;
            height: 22px !important;
            font-size: 12px !important;
        }

        .badge-content {
            font-size: 12px;
        }
    }

    /* Authentication button and dialog styles */
    .auth-btn-mobile {
        min-width: 40px;
        min-height: 40px;
    }

    /* Auth Dialog Styles - Standard UI */
    .auth-dialog-card {
        overflow: hidden;
    }

    .auth-dialog-card :deep(.v-card-title) {
        border-bottom: 1px solid rgba(0, 0, 0, 0.08);
    }

    .auth-dialog-card :deep(.v-tabs) {
        min-height: 48px;
    }

    .auth-dialog-card :deep(.v-tab) {
        text-transform: none;
        letter-spacing: normal;
        font-weight: 500;
        min-width: 120px;
    }

    .auth-dialog-card :deep(.v-tab--selected) {
        color: rgb(var(--v-theme-primary));
    }

    .auth-form {
        max-width: 100%;
    }

    .auth-form :deep(.v-field) {
        background-color: transparent;
    }

    .auth-form :deep(.v-field--focused) {
        border-color: rgb(var(--v-theme-primary));
    }

    .auth-form :deep(.v-btn) {
        text-transform: none;
        letter-spacing: normal;
        font-weight: 500;
        height: 48px;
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
