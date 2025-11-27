<template>
    <div>
        <h2 class="text-h6 font-weight-bold mb-2">Delete Account</h2>
        <p class="text-body-2 text-medium-emphasis mb-6">
            Once your account is deleted, all of its resources and data will be permanently deleted.
            Before deleting your account, please download any data or information that you wish to retain.
        </p>

        <v-btn
            color="error"
            size="large"
            @click="confirmUserDeletion"
            prepend-icon="mdi-delete"
            class="delete-btn"
        >
            Delete Account
        </v-btn>

        <v-dialog v-model="confirmingUserDeletion" max-width="500">
            <v-card>
                <v-card-title class="text-h6 font-weight-bold">
                    Are you sure you want to delete your account?
                </v-card-title>
                <v-card-text>
                    <p class="text-body-2 text-medium-emphasis mb-4">
                        Once your account is deleted, all of its resources and data will be permanently deleted. Please
                        enter your password to confirm you would like to permanently delete your account.
                    </p>
                    <v-text-field
                        label="Password"
                        ref="passwordInput"
                        v-model="form.password"
                        :type="passwordVisible ? 'text' : 'password'"
                        :error-messages="form.errors.password"
                        prepend-inner-icon="mdi-key-outline"
                        :append-inner-icon="passwordVisible ? 'mdi-eye-off' : 'mdi-eye'"
                        @click:append-inner="passwordVisible = !passwordVisible"
                        variant="outlined"
                        density="comfortable"
                        @keyup.enter="deleteUser"
                    />
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn variant="text" @click="closeModal" prepend-icon="mdi-close">Cancel</v-btn>
                    <v-btn
                        color="error"
                        :loading="form.processing"
                        @click="deleteUser"
                        prepend-icon="mdi-delete-forever"
                    >
                        Delete Account
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
</template>

<script setup>
    import { useForm } from '@inertiajs/vue3';
    import { nextTick, ref } from 'vue';

    const confirmingUserDeletion = ref(false);
    const passwordInput = ref(null);
    const passwordVisible = ref(false);

    const form = useForm({
        password: '',
    });

    const confirmUserDeletion = () => {
        confirmingUserDeletion.value = true;

        nextTick(() => passwordInput.value.focus());
    };

    const deleteUser = () => {
        form.delete(route('profile.destroy'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
            onError: () => passwordInput.value.focus(),
            onFinish: () => form.reset(),
        });
    };

    const closeModal = () => {
        confirmingUserDeletion.value = false;
        passwordVisible.value = false;

        form.clearErrors();
        form.reset();
    };
</script>

<style scoped>
    .delete-btn {
        text-transform: none;
        letter-spacing: 0;
    }
</style>
