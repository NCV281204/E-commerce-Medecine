<template>
    <v-menu location="bottom end">
        <template v-slot:activator="{ props }">
            <v-btn variant="text" v-bind="props" class="d-flex align-center">
                <v-avatar size="28" color="primary" class="mr-2">
                    <v-img 
                        v-if="user.avatar" 
                        :src="user.avatar" 
                        cover
                        alt="Profile"
                    ></v-img>
                    <span v-else class="text-white text-caption">{{ getUserInitials(user.name) }}</span>
                </v-avatar>
                <span class="d-none d-sm-block">{{ user.name }}</span>
            </v-btn>
        </template>
        <v-list>
            <v-list-item :href="route('profile.edit')" link>
                <v-list-item-title>Profile</v-list-item-title>
            </v-list-item>
            <v-list-item @click="logout" link>
                <v-list-item-title>Logout</v-list-item-title>
            </v-list-item>
        </v-list>
    </v-menu>
</template>

<script setup>
    import { router } from '@inertiajs/vue3'

    const props = defineProps({
        user: {
            type: Object,
            required: true
        }
    })

    const logout = () => {
        router.post(route('logout'));
    }

    // Helper function to get user initials
    const getUserInitials = (name) => {
        if (!name) return '';
        const parts = name.trim().split(' ');
        if (parts.length >= 2) {
            return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
        }
        return name.substring(0, 2).toUpperCase();
    }
</script>
