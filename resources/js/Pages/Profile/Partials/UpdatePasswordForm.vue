<template>
    <div>
        <h2 class="text-h6 font-weight-bold mb-2">Update Password</h2>
        <p class="text-body-2 text-medium-emphasis mb-6">
            Ensure your account is using a long, random password to stay secure.
        </p>

        <form @submit.prevent="updatePassword" class="profile-form">
            <div class="form-field mb-4">
                <v-text-field
                    label="Current Password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    :type="currentPasswordVisible ? 'text' : 'password'"
                    :error-messages="form.errors.current_password"
                    prepend-inner-icon="mdi-lock-outline"
                    :append-inner-icon="currentPasswordVisible ? 'mdi-eye-off' : 'mdi-eye'"
                    @click:append-inner="currentPasswordVisible = !currentPasswordVisible"
                    variant="outlined"
                    density="comfortable"
                    class="profile-input"
                />
            </div>

            <div class="form-field mb-4">
                <v-text-field
                    label="New Password"
                    ref="passwordInput"
                    v-model="form.password"
                    :type="passwordVisible ? 'text' : 'password'"
                    :error-messages="form.errors.password"
                    prepend-inner-icon="mdi-lock-plus-outline"
                    :append-inner-icon="passwordVisible ? 'mdi-eye-off' : 'mdi-eye'"
                    @click:append-inner="passwordVisible = !passwordVisible"
                    variant="outlined"
                    density="comfortable"
                    class="profile-input"
                />
            </div>

            <div class="form-field mb-4">
                <v-text-field
                    label="Confirm Password"
                    v-model="form.password_confirmation"
                    :type="confirmPasswordVisible ? 'text' : 'password'"
                    :error-messages="form.errors.password_confirmation"
                    prepend-inner-icon="mdi-lock-check-outline"
                    :append-inner-icon="confirmPasswordVisible ? 'mdi-eye-off' : 'mdi-eye'"
                    @click:append-inner="confirmPasswordVisible = !confirmPasswordVisible"
                    variant="outlined"
                    density="comfortable"
                    class="profile-input"
                />
            </div>

            <div class="d-flex align-center gap-3">
                <v-btn
                    :loading="form.processing"
                    :disabled="form.processing"
                    type="submit"
                    color="primary"
                    size="large"
                    prepend-icon="mdi-content-save"
                    class="save-btn"
                >
                    Save
                </v-btn>
                <transition enter-active-class="transition ease-in-out" enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out" leave-to-class="opacity-0">
                    <p v-if="form.recentlySuccessful" class="text-body-2 text-success mb-0">
                        Saved.
                    </p>
                </transition>
            </div>
        </form>
    </div>
</template>

<script setup>
    import { useForm } from '@inertiajs/vue3';
    import { ref } from 'vue';

    const passwordInput = ref(null);
    const currentPasswordInput = ref(null);

    // Password visibility states
    const currentPasswordVisible = ref(false);
    const passwordVisible = ref(false);
    const confirmPasswordVisible = ref(false);

    const form = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const updatePassword = () => {
        form.put(route('password.update'), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
            onError: () => {
                if (form.errors.password) {
                    form.reset('password', 'password_confirmation');
                    passwordInput.value.focus();
                }
                if (form.errors.current_password) {
                    form.reset('current_password');
                    currentPasswordInput.value.focus();
                }
            },
        });
    };
</script>

<style scoped>
    .profile-form {
        max-width: 450px;
    }

    .profile-input {
        max-width: 450px;
    }

    .save-btn {
        min-width: 120px;
        text-transform: none;
        letter-spacing: 0;
    }

    @media (max-width: 960px) {
        .profile-form {
            max-width: 100%;
        }

        .profile-input {
            max-width: 100%;
        }
    }
</style>
