<template>

    <Head title="Checkout" />
    <WebLayout>
        <v-container>
            <v-row>
                <v-col cols="12">
                    <h1 class="text-h4 mb-6">Checkout</h1>
                </v-col>
            </v-row>

            <v-row>
                <!-- Billing & Shipping Forms -->
                <v-col cols="12" md="8">
                    <v-form ref="formRef" @submit.prevent="submitShipping">
                        <!-- Billing Details -->
                        <v-card class="mb-4" elevation="2" rounded="lg">
                            <v-toolbar color="primary" density="compact" flat>
                                <v-toolbar-title class="text-white text-body-2 font-weight-medium">
                                    <v-icon size="small" class="mr-2">mdi-account-circle</v-icon>
                                Billing Details
                                </v-toolbar-title>
                            </v-toolbar>
                            <v-card-text class="pa-3">
                                <v-row>
                                    <v-col cols="12" md="6">
                                        <v-text-field 
                                            v-model="form.billing_first_name" 
                                            label="First Name" 
                                            variant="outlined"
                                            density="comfortable"
                                            :error-messages="formErrors.billing_first_name || errors.billing_first_name"
                                            required
                                            hide-details="auto"
                                            autofocus
                                        ></v-text-field>
                                    </v-col>
                                    <v-col cols="12" md="6">
                                        <v-text-field 
                                            v-model="form.billing_last_name" 
                                            label="Last Name" 
                                            variant="outlined"
                                            density="comfortable"
                                            :error-messages="formErrors.billing_last_name || errors.billing_last_name"
                                            required
                                            hide-details="auto"
                                        ></v-text-field>
                                    </v-col>
                                    <v-col cols="12">
                                        <v-text-field 
                                            v-model="form.billing_country" 
                                            label="Country / Region" 
                                            variant="outlined"
                                            density="comfortable"
                                            disabled
                                            readonly
                                            hide-details="auto"
                                        ></v-text-field>
                                    </v-col>
                                    <v-col cols="12">
                                        <v-text-field 
                                            v-model="form.billing_street_address" 
                                            label="Street Address" 
                                            variant="outlined"
                                            density="comfortable"
                                            :error-messages="formErrors.billing_street_address || errors.billing_street_address"
                                            required
                                            hide-details="auto"
                                        ></v-text-field>
                                    </v-col>
                                    <v-col cols="12">
                                        <v-select 
                                            v-model="form.billing_state_province" 
                                            :items="cambodiaProvinces" 
                                            item-title="name" 
                                            item-value="name"
                                            label="State / Province" 
                                            variant="outlined"
                                            density="comfortable"
                                            :error-messages="formErrors.billing_state_province || errors.billing_state_province"
                                            required
                                            hide-details="auto"
                                        ></v-select>
                                    </v-col>
                                    <v-col cols="12" md="6">
                                        <v-text-field 
                                            v-model="form.billing_phone" 
                                            label="Phone Number" 
                                            variant="outlined"
                                            density="comfortable"
                                            :error-messages="formErrors.billing_phone || errors.billing_phone"
                                            required
                                            hide-details="auto"
                                        ></v-text-field>
                                    </v-col>
                                    <v-col cols="12" md="6">
                                        <v-text-field 
                                            v-model="form.billing_email" 
                                            label="Email Address" 
                                            type="email"
                                            variant="outlined"
                                            density="comfortable"
                                            :error-messages="formErrors.billing_email || errors.billing_email"
                                            required
                                            hide-details="auto"
                                        ></v-text-field>
                                    </v-col>
                                </v-row>
                            </v-card-text>
                        </v-card>

                        <!-- Submit Button -->
                        <div class="d-flex justify-end mb-4">
                            <v-btn color="primary" size="large" type="submit" :loading="processing">
                                Continue to Payment
                                <v-icon end>mdi-arrow-right</v-icon>
                            </v-btn>
                        </div>
                    </v-form>
                </v-col>

                <!-- Order Summary -->
                <v-col cols="12" md="4">
                    <v-card>
                        <v-card-title>
                            <v-icon start class="mr-2">mdi-cart-outline</v-icon>
                            Order Summary
                        </v-card-title>
                        <v-divider></v-divider>
                        <v-list>
                            <v-list-item v-for="(item, index) in cartItems" :key="index">
                                <template v-slot:prepend>
                                    <v-avatar size="40">
                                        <v-img :src="item.product.primary_image_url" cover></v-img>
                                    </v-avatar>
                                </template>
                                <v-list-item-title class="text-body-2">
                                    {{ item.product.name }} x {{ item.quantity }}
                                </v-list-item-title>
                                <template v-slot:append>
                                    ${{ formatPrice((item.product.sale_price || item.product.price) * item.quantity) }}
                                </template>
                            </v-list-item>
                        </v-list>
                        <v-divider></v-divider>
                        <v-card-text>
                            <div class="d-flex justify-space-between mb-2">
                                <span class="text-body-1">Subtotal:</span>
                                <span class="text-body-1">${{ formatPrice(cartTotal) }}</span>
                            </div>
                            <div class="d-flex justify-space-between">
                                <span class="text-h6 font-weight-bold">Total:</span>
                                <span class="text-h6 font-weight-bold">${{ formatPrice(cartTotal) }}</span>
                            </div>
                        </v-card-text>
                    </v-card>
                </v-col>
            </v-row>
        </v-container>
    </WebLayout>
</template>

<script setup>
    import WebLayout from '@/Layouts/WebLayout.vue';
    import { Head, useForm, router } from '@inertiajs/vue3';
    import { ref } from 'vue';

    const props = defineProps({
        cartItems: Array,
        cartTotal: Number,
        user: Object,
        errors: Object
    });

    const processing = ref(false);
    const formErrors = ref({});
    const formRef = ref(null);

    // Cambodia Provinces list (Phnom Penh first)
    const cambodiaProvinces = ref([
        { name: 'Phnom Penh' },
        { name: 'Banteay Meanchey' },
        { name: 'Battambang' },
        { name: 'Kampong Cham' },
        { name: 'Kampong Chhnang' },
        { name: 'Kampong Speu' },
        { name: 'Kampong Thom' },
        { name: 'Kampot' },
        { name: 'Kandal' },
        { name: 'Kep' },
        { name: 'Koh Kong' },
        { name: 'Kratie' },
        { name: 'Mondulkiri' },
        { name: 'Oddar Meanchey' },
        { name: 'Pailin' },
        { name: 'Preah Sihanouk' },
        { name: 'Preah Vihear' },
        { name: 'Pursat' },
        { name: 'Ratanakiri' },
        { name: 'Siem Reap' },
        { name: 'Stung Treng' },
        { name: 'Svay Rieng' },
        { name: 'Takeo' },
        { name: 'Tbong Khmum' },
        { name: 'Prey Veng' },
    ]);

    // Parse user name if available
    const parseUserName = () => {
        if (!props.user?.name) return { first: '', last: '' };
        const nameParts = props.user.name.trim().split(/\s+/);
        return {
            first: nameParts[0] || '',
            last: nameParts.slice(1).join(' ') || ''
        };
    };

    const userName = parseUserName();

    // Form for billing and shipping details
    const form = useForm({
        // Billing Details
        billing_first_name: userName.first,
        billing_last_name: userName.last,
        billing_country: 'Cambodia',
        billing_street_address: props.user?.address || '',
        billing_state_province: '',
        billing_phone: props.user?.phone || '',
        billing_email: props.user?.email || '',
    });

    // Format price to 2 decimal places
    const formatPrice = (price) => {
        return parseFloat(price).toFixed(2);
    };

    // Submit shipping form
    const submitShipping = () => {
        // Reset form errors
        formErrors.value = {};
        let isValid = true;

        // Validate Billing Details
        if (!form.billing_first_name || form.billing_first_name.trim() === '') {
            formErrors.value.billing_first_name = 'First name is required';
            isValid = false;
        }

        if (!form.billing_last_name || form.billing_last_name.trim() === '') {
            formErrors.value.billing_last_name = 'Last name is required';
            isValid = false;
        }

        if (!form.billing_country || form.billing_country.trim() === '') {
            formErrors.value.billing_country = 'Country/Region is required';
            isValid = false;
        }

        if (!form.billing_street_address || form.billing_street_address.trim() === '') {
            formErrors.value.billing_street_address = 'Street address is required';
            isValid = false;
        }

        if (!form.billing_state_province || form.billing_state_province.trim() === '') {
            formErrors.value.billing_state_province = 'State/Province is required';
            isValid = false;
        }

        if (!form.billing_phone || form.billing_phone.trim() === '') {
            formErrors.value.billing_phone = 'Phone number is required';
            isValid = false;
        }

        if (!form.billing_email || form.billing_email.trim() === '') {
            formErrors.value.billing_email = 'Email address is required';
            isValid = false;
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.billing_email)) {
            formErrors.value.billing_email = 'Please enter a valid email address';
            isValid = false;
        }

        // If validation fails, don't submit
        if (!isValid) {
            return;
        }

        // Prepare form data for submission
        const submitData = {
            billing_first_name: String(form.billing_first_name || '').trim(),
            billing_last_name: String(form.billing_last_name || '').trim(),
            billing_country: String(form.billing_country || '').trim(),
            billing_street_address: String(form.billing_street_address || '').trim(),
            billing_state_province: String(form.billing_state_province || '').trim(),
            billing_phone: String(form.billing_phone || '').trim(),
            billing_email: String(form.billing_email || '').trim(),
        };

        // Form is valid, proceed with submission
        processing.value = true;
        
        // Use Inertia router directly to ensure proper data submission
        router.post(route('checkout.payment'), submitData, {
            onSuccess: () => {
                console.log('Success: Form submitted successfully');
            },
            onError: (errors) => {
                console.error('Validation errors:', errors);
                formErrors.value = errors;
            },
            onFinish: () => {
                processing.value = false;
            },
            preserveScroll: true
        });
    };

</script>
