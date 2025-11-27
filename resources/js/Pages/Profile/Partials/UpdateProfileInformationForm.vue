<template>
    <div>
        <h2 class="text-h6 font-weight-bold mb-2">Profile Information</h2>
        <p class="text-body-2 text-medium-emphasis mb-6">
            Update your account's profile information and email address.
        </p>

        <v-row>
            <!-- Left Column: Avatar Section -->
            <v-col cols="12" md="4" class="d-flex flex-column align-center">
                <div class="avatar-section mb-4">
                    <!-- Avatar Display -->
                    <div 
                        class="avatar-container mb-3" 
                        @mouseenter="avatarHovered = true" 
                        @mouseleave="avatarHovered = false"
                        @click="triggerFileInput"
                    >
                        <v-avatar 
                            size="120" 
                            color="primary" 
                            class="profile-avatar"
                            :class="{ 'avatar-hover': avatarHovered }"
                        >
                            <span v-if="!avatarPreview && !userAvatar" class="text-h3 text-white">
                                {{ getUserInitials }}
                            </span>
                            <v-img v-else :src="avatarPreview || userAvatar" cover></v-img>
                            <!-- Upload Overlay -->
                            <div v-if="avatarHovered && !uploading" class="avatar-overlay">
                                <v-icon color="white" size="32">mdi-camera</v-icon>
                                <span class="text-white text-caption mt-1">Change Photo</span>
                            </div>
                            <!-- Loading Overlay -->
                            <div v-if="uploading" class="avatar-overlay">
                                <v-progress-circular
                                    indeterminate
                                    color="white"
                                    size="32"
                                ></v-progress-circular>
                                <span class="text-white text-caption mt-2">Uploading...</span>
                            </div>
                        </v-avatar>
                        <v-btn
                            icon
                            size="small"
                            color="primary"
                            class="avatar-edit-btn"
                            @click.stop="triggerFileInput"
                            :disabled="uploading"
                        >
                            <v-icon>mdi-camera</v-icon>
                        </v-btn>
                    </div>

                    <!-- Hidden File Input -->
                    <input
                        ref="fileInput"
                        type="file"
                        accept="image/*"
                        style="display: none"
                        @change="handleAvatarChange"
                    />

                    <!-- User Name & Email -->
                    <div class="text-center">
                        <div class="text-subtitle-1 font-weight-bold mb-1">{{ form.name }}</div>
                        <div class="text-caption text-medium-emphasis">{{ form.email }}</div>
                    </div>
                </div>
            </v-col>

            <!-- Right Column: Form Inputs -->
            <v-col cols="12" md="8">
                <form @submit.prevent="form.patch(route('profile.update'))" class="profile-form">
                    <div class="form-field mb-4">
                        <v-text-field
                            label="Name"
                            v-model="form.name"
                            required
                            autofocus
                            prepend-inner-icon="mdi-account-outline"
                            :error-messages="form.errors.name"
                            variant="outlined"
                            density="comfortable"
                            class="profile-input"
                        />
                    </div>

                    <div class="form-field mb-4">
                        <v-text-field
                            label="Email"
                            type="email"
                            v-model="form.email"
                            required
                            prepend-inner-icon="mdi-email-outline"
                            :error-messages="form.errors.email"
                            variant="outlined"
                            density="comfortable"
                            class="profile-input"
                        />
                    </div>

                    <div v-if="mustVerifyEmail && user.email_verified_at === null" class="mb-4">
                        <p class="text-body-2 text-medium-emphasis mb-2">
                            Your email address is unverified.
                            <Link :href="route('verification.send')" method="post" as="button"
                                class="text-primary text-decoration-none font-weight-medium">
                                Click here to re-send the verification email.
                            </Link>
                        </p>
                        <v-alert v-show="status === 'verification-link-sent'" type="success" density="compact" class="mt-2">
                            A new verification link has been sent to your email address.
                        </v-alert>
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
            </v-col>
        </v-row>
    </div>
</template>

<script setup>
    import { useForm, usePage, Link, router } from '@inertiajs/vue3';
    import { ref, computed } from 'vue';

    defineProps({
        mustVerifyEmail: {
            type: Boolean,
        },
        status: {
            type: String,
        },
    });

    const user = usePage().props.auth.user;
    const fileInput = ref(null);
    const avatarPreview = ref(null);
    const avatarHovered = ref(false);
    const uploading = ref(false);

    const form = useForm({
        name: user.name,
        email: user.email,
    });

    // Get user avatar URL (backend already returns full URL via Storage::url())
    const userAvatar = computed(() => {
        if (user.avatar) {
            // Backend already returns full URL, use it directly
            // If it doesn't start with /, it might be a relative path, add /storage/ prefix
            if (user.avatar.startsWith('/') || user.avatar.startsWith('http')) {
                return user.avatar;
            }
            return `/storage/${user.avatar}`;
        }
        return null;
    });

    // Get user initials for avatar placeholder
    const getUserInitials = computed(() => {
        const name = form.name || user.name || '';
        const parts = name.trim().split(' ');
        if (parts.length >= 2) {
            return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
        }
        return name.charAt(0).toUpperCase();
    });

    // Trigger file input click
    const triggerFileInput = () => {
        fileInput.value?.click();
    };

    // Handle avatar file change
    const handleAvatarChange = (event) => {
        const file = event.target.files[0];
        if (!file) {
            console.log('No file selected');
            return;
        }

        console.log('File selected:', file.name, file.type, file.size);

        // Validate file type
        if (!file.type.startsWith('image/')) {
            alert('Please select an image file.');
            // Reset file input
            if (fileInput.value) {
                fileInput.value.value = '';
            }
            return;
        }

        // Validate file size (max 2MB)
        if (file.size > 2 * 1024 * 1024) {
            alert('Image size should be less than 2MB.');
            // Reset file input
            if (fileInput.value) {
                fileInput.value.value = '';
            }
            return;
        }

        // Create preview
        const reader = new FileReader();
        reader.onload = (e) => {
            avatarPreview.value = e.target.result;
        };
        reader.readAsDataURL(file);

        // Set uploading state
        uploading.value = true;

        // Upload to server
        const uploadForm = useForm({
            avatar: file
        });

        console.log('Uploading avatar...');

        uploadForm.post(route('profile.avatar'), {
            preserveScroll: true,
            onSuccess: (page) => {
                console.log('Avatar uploaded successfully');
                uploading.value = false;
                // Reset file input
                if (fileInput.value) {
                    fileInput.value.value = '';
                }
                // The preview (avatarPreview) is already showing immediately after file selection
                // This provides instant visual feedback
                // Now reload only auth data to get the updated avatar URL from server
                router.reload({
                    only: ['auth'],
                    preserveScroll: true,
                    onFinish: () => {
                        // After reload, check if new avatar is available
                        // Keep preview visible for a moment to ensure smooth transition
                        setTimeout(() => {
                            const updatedUser = usePage().props.auth.user;
                            if (updatedUser?.avatar) {
                                // Preload the new avatar image
                                const img = new Image();
                                img.onload = () => {
                                    // New avatar is fully loaded, now clear preview
                                    // This ensures no flash or blank image
                                    avatarPreview.value = null;
                                };
                                img.onerror = () => {
                                    // If new avatar fails to load, keep preview visible
                                    console.warn('New avatar image not yet available, keeping preview');
                                };
                                img.src = updatedUser.avatar;
                            } else {
                                // Keep preview if no avatar URL yet
                                console.warn('Avatar URL not available after reload');
                            }
                        }, 200);
                    }
                });
            },
            onError: (errors) => {
                console.error('Avatar upload error:', errors);
                uploading.value = false;
                // Reset file input
                if (fileInput.value) {
                    fileInput.value.value = '';
                }
                if (errors.avatar) {
                    alert(Array.isArray(errors.avatar) ? errors.avatar[0] : errors.avatar);
                } else if (errors.message) {
                    alert(errors.message);
                } else {
                    alert('Failed to upload avatar. Please try again.');
                }
                avatarPreview.value = null;
            }
        });
    };
</script>

<style scoped>
    .profile-form {
        max-width: 450px;
    }

    .profile-input {
        max-width: 450px;
        transition: all 0.3s ease;
    }

    .profile-input :deep(.v-field) {
        transition: all 0.3s ease;
    }

    .profile-input :deep(.v-field:hover) {
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }

    .profile-input :deep(.v-field--focused) {
        box-shadow: 0 4px 12px rgba(25, 118, 210, 0.15);
        transform: translateY(-1px);
    }

    .avatar-section {
        width: 100%;
    }

    .avatar-container {
        position: relative;
        display: inline-block;
        cursor: pointer;
        transition: transform 0.3s ease;
    }

    .avatar-container:hover {
        transform: scale(1.05);
    }

    .profile-avatar {
        border: 3px solid white;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        transition: all 0.3s ease;
        cursor: pointer;
        overflow: hidden;
    }

    .profile-avatar.avatar-hover {
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        transform: scale(1.02);
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0%, 100% {
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        }
        50% {
            box-shadow: 0 6px 25px rgba(25, 118, 210, 0.4);
        }
    }

    .avatar-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.6);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        transition: opacity 0.3s ease;
        z-index: 1;
    }

    .avatar-edit-btn {
        position: absolute;
        bottom: 0;
        right: 0;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        transition: all 0.3s ease;
        z-index: 2;
    }

    .avatar-edit-btn:hover {
        transform: scale(1.1);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
    }

    .save-btn {
        min-width: 120px;
        text-transform: none;
        letter-spacing: 0;
        transition: all 0.3s ease;
    }

    .save-btn:hover:not(:disabled) {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(25, 118, 210, 0.3);
    }

    .save-btn:active:not(:disabled) {
        transform: translateY(0);
    }

    /* Form field animations */
    .form-field {
        transition: all 0.3s ease;
    }

    .form-field:hover {
        transform: translateX(4px);
    }

    /* Success message animation */
    .text-success {
        animation: fadeInScale 0.3s ease;
    }

    @keyframes fadeInScale {
        from {
            opacity: 0;
            transform: scale(0.9);
        }
        to {
            opacity: 1;
            transform: scale(1);
        }
    }

    /* User info hover effect */
    .text-center {
        transition: all 0.3s ease;
    }

    .text-center:hover .text-subtitle-1 {
        color: rgb(var(--v-theme-primary));
    }

    /* Responsive adjustments */
    @media (max-width: 960px) {
        .profile-form {
            max-width: 100%;
        }

        .profile-input {
            max-width: 100%;
        }

        .avatar-section {
            margin-bottom: 24px;
        }

        .avatar-container:hover {
            transform: scale(1.02);
        }

        .form-field:hover {
            transform: none;
        }
    }
</style>
