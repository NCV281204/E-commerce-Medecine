<template>

    <Head title="Profile" />
    <WebLayout>
        <v-container>
            <h1 class="text-h4 font-weight-bold mb-6">Profile</h1>

            <v-row justify="center">
                <v-col cols="12" lg="10" xl="8">
                    <!-- Profile Information Card -->
                    <v-card class="profile-card mb-6" elevation="0">
                        <v-card-text class="pa-6">
                            <UpdateProfileInformationForm :must-verify-email="mustVerifyEmail" :status="status" />
                        </v-card-text>
                    </v-card>

                    <!-- Update Password Card -->
                    <v-card class="profile-card mb-6" elevation="0">
                        <v-card-text class="pa-6">
                            <UpdatePasswordForm />
                        </v-card-text>
                    </v-card>

                    <!-- Delete Account Card -->
                    <v-card class="profile-card" elevation="0">
                        <v-card-text class="pa-6">
                            <DeleteUserForm />
                        </v-card-text>
                    </v-card>
                </v-col>
            </v-row>
        </v-container>
    </WebLayout>
</template>

<script setup>
    import WebLayout from '@/Layouts/WebLayout.vue'
    import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue'
    import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue'
    import DeleteUserForm from './Partials/DeleteUserForm.vue'

    defineProps({
        mustVerifyEmail: {
            type: Boolean,
        },
        status: {
            type: String,
        },
    })
</script>

<style scoped>
    .profile-card {
        border-radius: 15px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
        background: white;
        transition: all 0.3s ease;
        border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .profile-card:hover {
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        transform: translateY(-2px);
    }

    /* Smooth page transitions */
    .v-container {
        animation: fadeIn 0.4s ease;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>
