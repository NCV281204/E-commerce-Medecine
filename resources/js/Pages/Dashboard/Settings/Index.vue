<template>

    <Head title="Settings" />

    <DashboardLayout>
        <template #header>
            <div class="d-flex align-center">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Settings
                </h2>
                <v-spacer></v-spacer>
            </div>
        </template>

        <v-container class="py-8 settings-container">
            <!-- Settings Tab Navigation -->
            <v-card class="settings-tabs-card" elevation="3">
                <v-tabs v-model="activeTab" bg-color="primary" class="settings-tabs" slider-color="white">
                    <v-tab v-for="group in formattedGroups" :key="group.value" :value="group.value" class="settings-tab">
                        <v-icon start size="20">{{ getGroupIcon(group.value) }}</v-icon>
                        <span class="tab-text">{{ group.label }}</span>
                    </v-tab>
                </v-tabs>
            </v-card>

            <v-card class="mt-6 settings-content-card" elevation="0">
                <v-card-text class="pa-8">
                    <v-form @submit.prevent="updateSettings" ref="settingsForm">
                        <template v-if="settings.length === 0">
                            <div class="text-center py-8">
                                <v-icon size="large" color="grey" class="mb-4">mdi-alert-circle-outline</v-icon>
                                <p class="text-body-1 text-grey">No settings found for this group.</p>
                            </div>
                        </template>

                        <div v-else>
                            <v-row>
                                <!-- Left Column: Image Settings (Smaller) -->
                                <v-col cols="12" lg="5" v-if="hasImageSettings">
                                    <div class="mb-10">
                                        <div class="section-header mb-4">
                                            <h3 class="section-title">
                                                <v-icon class="mr-2" size="24" color="primary">mdi-image-multiple</v-icon>
                                                Images
                                            </h3>
                                            <p class="section-subtitle">Upload and manage your site images</p>
                                        </div>
                                        <v-row>
                                            <v-col v-for="setting in imageSettings" :key="setting.id" cols="12">
                                                <v-card class="image-upload-card mb-4" elevation="0" :class="{ 'has-image': getImageUrl(setting.key) && getImageUrl(setting.key) !== '/images/placeholder.png' }">
                                                    <v-card-title class="card-title-wrapper">
                                                        <div class="card-title-content">
                                                            <v-icon size="18" class="mr-2" color="primary">mdi-image</v-icon>
                                                            <span class="card-title-text">{{ setting.label }}</span>
                                                        </div>
                                                    </v-card-title>
                                                    <v-card-text class="pa-4">
                                                        <!-- Image Preview Area -->
                                                        <div class="image-preview-container-compact" 
                                                             :class="{ 'has-preview': getImageUrl(setting.key) && getImageUrl(setting.key) !== '/images/placeholder.png' }">
                                                            <div v-if="getImageUrl(setting.key) && getImageUrl(setting.key) !== '/images/placeholder.png'" 
                                                                 class="image-preview-wrapper">
                                                                <v-img 
                                                                    :src="getImageUrl(setting.key)" 
                                                                    max-height="150" 
                                                                    contain
                                                                    class="preview-image"
                                                                    cover
                                                                ></v-img>
                                                                <div class="preview-overlay">
                                                                    <v-btn icon variant="text" color="white" size="small" class="overlay-btn">
                                                                        <v-icon>mdi-eye</v-icon>
                                                                    </v-btn>
                                                                </div>
                                                            </div>
                                                            <div v-else class="image-placeholder">
                                                                <div class="placeholder-icon-wrapper">
                                                                    <v-icon size="40" color="grey-lighten-1">mdi-cloud-upload-outline</v-icon>
                                                                </div>
                                                                <p class="placeholder-text">No image uploaded</p>
                                                                <p class="placeholder-hint">Click below to upload</p>
                                                            </div>
                                                        </div>
                                                        
                                                        <!-- File Input -->
                                                        <div class="file-input-wrapper mt-3">
                                                            <v-file-input 
                                                                :label="`Upload ${setting.label}`"
                                                                v-model="files[setting.key]" 
                                                                accept="image/*" 
                                                                show-size
                                                                prepend-icon="" 
                                                                prepend-inner-icon="mdi-camera" 
                                                                variant="outlined"
                                                                density="compact"
                                                                class="file-input-modern"
                                                                color="primary"
                                                                @update:model-value="(file) => previewImage(file, setting.key)"
                                                            ></v-file-input>
                                                        </div>
                                                        <p class="setting-description mt-2">{{ setting.description }}</p>
                                                    </v-card-text>
                                                </v-card>
                                            </v-col>
                                        </v-row>
                                    </div>
                                </v-col>

                                <!-- Right Column: Text Settings (Larger) -->
                                <v-col cols="12" lg="7" v-if="hasTextSettings">
                                    <div class="mb-10">
                                        <div class="section-header mb-6">
                                            <h3 class="section-title">
                                                <v-icon class="mr-2" size="28" color="primary">mdi-text-box</v-icon>
                                                Text Settings
                                            </h3>
                                            <p class="section-subtitle">Configure your site text and labels</p>
                                        </div>
                                        <v-row>
                                            <v-col v-for="setting in textSettings" :key="setting.id" cols="12">
                                                <v-card class="text-setting-card mb-4" elevation="0">
                                                    <v-card-title class="card-title-wrapper">
                                                        <div class="card-title-content">
                                                            <v-icon size="20" class="mr-2" color="primary">mdi-form-textbox</v-icon>
                                                            <span class="card-title-text">{{ setting.label }}</span>
                                                        </div>
                                                    </v-card-title>
                                                    <v-card-text class="pa-5">
                                                        <v-text-field 
                                                            v-model="setting.value" 
                                                            :label="setting.label"
                                                            variant="outlined" 
                                                            density="comfortable"
                                                            class="modern-text-field"
                                                            color="primary"
                                                            hide-details="auto"
                                                        ></v-text-field>
                                                        <p class="setting-description mt-3">{{ setting.description }}</p>
                                                    </v-card-text>
                                                </v-card>
                                            </v-col>
                                        </v-row>
                                    </div>
                                </v-col>
                            </v-row>
                        </div>

                        <v-divider class="my-6"></v-divider>

                        <div class="d-flex justify-end save-button-wrapper">
                            <v-btn 
                                color="primary" 
                                type="submit" 
                                :loading="processing"
                                size="large"
                                class="save-button"
                                prepend-icon="mdi-content-save"
                                elevation="2"
                            >
                                <span class="save-button-text">Save Settings</span>
                            </v-btn>
                        </div>
                    </v-form>
                </v-card-text>
            </v-card>
        </v-container>
    </DashboardLayout>
</template>

<script setup>
    import { ref, computed, watch } from 'vue';
    import { Head, router } from '@inertiajs/vue3';
    import DashboardLayout from '@/Layouts/DashboardLayout.vue';

    const props = defineProps({
        settings: Array,
        groups: Array,
        currentGroup: String,
        errors: Object,
        flash: Object
    });

    const settingsForm = ref(null);
    const activeTab = ref(props.currentGroup);
    const formData = ref([...props.settings]);
    const files = ref({});
    const imagePreviews = ref({});
    const processing = ref(false);
    // Format group names for display
    const formattedGroups = computed(() => {
        return props.groups.map(group => ({
            value: group,
            label: formatGroupName(group)
        }));
    });

    const imageSettings = computed(() => {
        return formData.value.filter(setting => setting.type === 'image');
    });

    const hasImageSettings = computed(() => {
        return imageSettings.value.length > 0;
    });

    // Text settings computed properties
    const textSettings = computed(() => {
        return formData.value.filter(setting => setting.type === 'text');
    });

    const hasTextSettings = computed(() => {
        return textSettings.value.length > 0;
    });
    // Preview uploaded image
    const previewImage = (file, key) => {
        if (!file) {
            imagePreviews.value[key] = null;
            return;
        }

        const reader = new FileReader();
        reader.onload = (e) => {
            imagePreviews.value[key] = e.target.result;
        };
        reader.readAsDataURL(file);
    };

    // Helper method to safely get a setting
    function getSetting(key) {
        const setting = formData.value?.find(s => s.key === key);
        return setting || { value: '', key: key };
    }

    // Get image URL for settings
    function getImageUrl(key) {
        const setting = formData.value?.find(s => s.key === key);
        if (setting) {
            // For images, return the preview if available, otherwise the stored value
            if (imagePreviews.value[key]) {
                return imagePreviews.value[key];
            }

            // Check if we have a value
            if (setting.value) {
                // Handle both formats: with and without storage/ prefix
                if (setting.value.startsWith('settings/') ||
                    setting.value.startsWith('banners/') ||
                    setting.value.startsWith('brands/')) {
                    return `/storage/${setting.value}`;
                } else if (setting.value.startsWith('/storage/')) {
                    return setting.value;
                } else {
                    return `/storage/${setting.value}`; // Assume it's a storage path
                }
            }
        }

        // Return a placeholder image if nothing is available
        return '/images/placeholder.png';
    }

    // Add a method to handle form submission
    function submitForm() {
        updateSettings();
    }

    // Handle tab change
    watch(activeTab, (newValue) => {
        if (newValue !== props.currentGroup) {
            router.get(route('dashboard.settings.index', { group: newValue }), {}, {
                preserveScroll: true,
                replace: true
            });
        }
    });

    // Format group name for display
    function formatGroupName(name) {
        return name.split('_')
            .map(word => word.charAt(0).toUpperCase() + word.slice(1))
            .join(' ');
    }

    // Get icon for group
    function getGroupIcon(group) {
        const icons = {
            'general': 'mdi-cog',
            'about_page': 'mdi-information',
            'contact': 'mdi-phone',
            'social': 'mdi-share-variant',
            'seo': 'mdi-google',
            'legal': 'mdi-gavel'
        };

        return icons[group] || 'mdi-cog';
    }

    // Submit the form
    function updateSettings() {
        processing.value = true;

        // Create FormData for file uploads
        const form = new FormData();

        // Add settings data - make sure to use the current state of formData
        form.append('settings', JSON.stringify(formData.value));

        // Add files with proper naming
        Object.entries(files.value).forEach(([key, file]) => {
            if (file) {
                // Make sure we have the right property name for files
                form.append(`files[${key}]`, file);
            }
        });

        // Output form data for debugging (fixed)
        console.log('Submitting settings with files:', files.value);

        router.post(route('dashboard.settings.update'), form, {
            onFinish: () => {
                processing.value = false;
                // Clear file inputs after successful submission
                files.value = {};
                // Clear image previews
                imagePreviews.value = {};
            },
            preserveScroll: true,
            forceFormData: true
        });
    }
</script>

<style scoped>
    /* Container */
    .settings-container {
        max-width: 1400px;
        margin: 0 auto;
    }

    /* Section Headers */
    .section-header {
        margin-bottom: 2rem;
    }

    .section-title {
        font-size: 1.75rem;
        font-weight: 700;
        color: #1a1a1a;
        letter-spacing: -0.03em;
        display: flex;
        align-items: center;
        margin-bottom: 0.5rem;
        line-height: 1.2;
    }

    .section-subtitle {
        font-size: 0.95rem;
        color: #6b7280;
        font-weight: 400;
        margin-top: 0.25rem;
        margin-left: 2.5rem;
    }

    /* Tabs Card */
    .settings-tabs-card {
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        background: linear-gradient(135deg, rgb(var(--v-theme-primary)) 0%, rgb(var(--v-theme-primary)) 100%);
    }

    /* Tab Styling */
    .settings-tabs :deep(.v-tabs-container) {
        padding: 0.5rem;
    }

    .settings-tabs :deep(.v-tab) {
        text-transform: none;
        font-weight: 500;
        letter-spacing: 0.01em;
        min-width: 140px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 10px;
        margin: 0 0.25rem;
        padding: 0.75rem 1.25rem;
    }

    .settings-tabs :deep(.v-tab:not(.v-tab--selected)) {
        color: rgba(255, 255, 255, 0.7) !important;
        background-color: rgba(255, 255, 255, 0.1);
    }

    .settings-tabs :deep(.v-tab:not(.v-tab--selected):hover) {
        color: rgba(255, 255, 255, 0.9) !important;
        background-color: rgba(255, 255, 255, 0.15);
        transform: translateY(-2px);
    }

    .settings-tabs :deep(.v-tab--selected) {
        color: white !important;
        font-weight: 600;
        background-color: rgba(255, 255, 255, 0.2);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    }

    .tab-text {
        font-size: 0.95rem;
    }

    /* Content Card */
    .settings-content-card {
        border-radius: 16px;
        background: linear-gradient(to bottom, #ffffff 0%, #fafbfc 100%);
        border: 1px solid rgba(0, 0, 0, 0.06);
        box-shadow: 0 2px 16px rgba(0, 0, 0, 0.04);
    }

    /* Card Title Wrapper */
    .card-title-wrapper {
        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
        border-bottom: 2px solid #f0f0f0;
        padding: 1.25rem 1.5rem !important;
    }

    .card-title-content {
        display: flex;
        align-items: center;
    }

    .card-title-text {
        font-size: 1.05rem;
        font-weight: 600;
        color: #1a1a1a;
        letter-spacing: -0.01em;
    }

    /* Image Upload Cards */
    .image-upload-card {
        border-radius: 16px;
        background: white;
        border: 1px solid #e5e7eb;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        overflow: hidden;
        position: relative;
    }

    .image-upload-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, rgb(var(--v-theme-primary)), rgba(var(--v-theme-primary), 0.5));
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .image-upload-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.12) !important;
        border-color: rgb(var(--v-theme-primary));
    }

    .image-upload-card:hover::before {
        opacity: 1;
    }

    .image-upload-card.has-image {
        border-color: #d1d5db;
    }

    /* Image Preview Container */
    .image-preview-container {
        border-radius: 12px;
        background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
        padding: 1.5rem;
        min-height: 220px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px dashed #d1d5db;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }

    /* Compact Image Preview Container */
    .image-preview-container-compact {
        border-radius: 10px;
        background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
        padding: 1rem;
        min-height: 160px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px dashed #d1d5db;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }

    .image-preview-container-compact:hover {
        border-color: rgb(var(--v-theme-primary));
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        transform: scale(1.01);
    }

    .image-preview-container-compact.has-preview {
        border-style: solid;
        border-color: #e5e7eb;
        background: white;
        padding: 0.5rem;
        min-height: auto;
    }

    .image-preview-container::before {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, rgba(var(--v-theme-primary), 0.03) 0%, transparent 100%);
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .image-preview-container:hover {
        border-color: rgb(var(--v-theme-primary));
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        transform: scale(1.01);
    }

    .image-preview-container:hover::before {
        opacity: 1;
    }

    .image-preview-container.has-preview {
        border-style: solid;
        border-color: #e5e7eb;
        background: white;
        padding: 0.5rem;
    }

    /* Image Preview */
    .image-preview-wrapper {
        position: relative;
        width: 100%;
        height: 100%;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .preview-image {
        width: 100%;
        height: 200px;
        object-fit: contain;
        background: white;
        border-radius: 10px;
    }

    .image-preview-container-compact .preview-image {
        height: 150px;
        max-height: 150px;
    }

    .image-preview-container-compact .image-placeholder {
        min-height: 140px;
    }

    .image-preview-container-compact .placeholder-icon-wrapper {
        width: 60px;
        height: 60px;
        margin-bottom: 0.75rem;
    }

    .preview-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(to bottom, rgba(0, 0, 0, 0) 0%, rgba(0, 0, 0, 0.4) 100%);
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
        padding: 1rem;
        opacity: 0;
        transition: opacity 0.3s ease;
        border-radius: 10px;
    }

    .image-preview-wrapper:hover .preview-overlay {
        opacity: 1;
    }

    .overlay-btn {
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(8px);
    }

    /* Image Placeholder */
    .image-placeholder {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100%;
        min-height: 180px;
    }

    .placeholder-icon-wrapper {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1rem;
        transition: transform 0.3s ease;
    }

    .image-preview-container:hover .placeholder-icon-wrapper {
        transform: scale(1.1);
    }

    .placeholder-text {
        font-size: 0.95rem;
        font-weight: 500;
        color: #6b7280;
        margin: 0.5rem 0 0.25rem;
    }

    .placeholder-hint {
        font-size: 0.8rem;
        color: #9ca3af;
    }

    /* File Input */
    .file-input-wrapper {
        position: relative;
    }

    .file-input-modern :deep(.v-field) {
        border-radius: 10px;
        background: white;
        transition: all 0.3s ease;
    }

    .file-input-modern :deep(.v-field--focused) {
        box-shadow: 0 0 0 3px rgba(var(--v-theme-primary), 0.1);
    }

    .file-input-modern :deep(.v-field__input) {
        min-height: 52px;
        padding: 0.75rem 1rem;
    }

    /* Text Setting Cards */
    .text-setting-card {
        border-radius: 16px;
        background: white;
        border: 1px solid #e5e7eb;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }

    .text-setting-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, rgb(var(--v-theme-primary)), rgba(var(--v-theme-primary), 0.5));
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .text-setting-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1) !important;
        border-color: rgb(var(--v-theme-primary));
    }

    .text-setting-card:hover::before {
        opacity: 1;
    }

    /* Modern Text Field */
    .modern-text-field :deep(.v-field) {
        border-radius: 10px;
        transition: all 0.3s ease;
    }

    .modern-text-field :deep(.v-field--focused) {
        box-shadow: 0 0 0 3px rgba(var(--v-theme-primary), 0.1);
    }

    /* Setting Description */
    .setting-description {
        font-size: 0.85rem;
        color: #6b7280;
        line-height: 1.5;
        font-weight: 400;
    }

    /* Save Button */
    .save-button-wrapper {
        padding-top: 1rem;
    }

    .save-button {
        min-width: 160px;
        height: 48px;
        font-weight: 600;
        letter-spacing: 0.02em;
        border-radius: 12px;
        text-transform: none;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .save-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(var(--v-theme-primary), 0.3) !important;
    }

    .save-button:active {
        transform: translateY(0);
    }

    .save-button-text {
        font-size: 0.95rem;
    }

    /* Responsive adjustments */
    @media (max-width: 960px) {
        .settings-container {
            padding: 1rem;
        }

        .section-title {
            font-size: 1.5rem;
        }

        .section-subtitle {
            margin-left: 2rem;
        }

        .image-preview-container {
            min-height: 180px;
            padding: 1rem;
        }

        .settings-tabs :deep(.v-tab) {
            min-width: 120px;
            padding: 0.625rem 1rem;
        }
    }

    @media (max-width: 600px) {
        .settings-tabs :deep(.v-tab) {
            min-width: 100px;
            font-size: 0.875rem;
            padding: 0.5rem 0.75rem;
        }

        .tab-text {
            font-size: 0.85rem;
        }

        .image-preview-container {
            min-height: 160px;
            padding: 0.75rem;
        }

        .section-title {
            font-size: 1.25rem;
        }

        .section-subtitle {
            font-size: 0.85rem;
            margin-left: 1.5rem;
        }

        .card-title-wrapper {
            padding: 1rem !important;
        }

        .settings-content-card :deep(.v-card-text) {
            padding: 1.5rem !important;
        }
    }
</style>
