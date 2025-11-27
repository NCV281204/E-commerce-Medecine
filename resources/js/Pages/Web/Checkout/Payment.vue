<template>

    <Head title="Checkout - Payment" />
    <WebLayout>
        <v-container>
            <v-row>
                <v-col cols="12">
                    <h1 class="text-h4 mb-6">Checkout</h1>
                </v-col>
            </v-row>

            <v-row>
                <!-- Payment Method Selection -->
                <v-col cols="12" md="8">
                    <v-card class="mb-4" elevation="2" rounded="lg">
                        <v-toolbar color="primary" density="compact" flat>
                            <v-toolbar-title class="text-white text-body-2 font-weight-medium">
                                <v-icon size="small" class="mr-2">mdi-credit-card-outline</v-icon>
                                Payment Method
                            </v-toolbar-title>
                        </v-toolbar>
                        <v-card-text class="pa-3">
                            <v-form ref="form" @submit.prevent="submitPayment">
                                <div class="payment-methods">
                                    <!-- Cash on Delivery -->
                                    <div 
                                        class="payment-option" 
                                        :class="{ 'selected': selectedPaymentMethod === 'cash' }"
                                        @click="selectedPaymentMethod = 'cash'"
                                    >
                                        <div class="payment-option-content">
                                            <div class="payment-icon cash-icon">
                                                <v-icon size="16">mdi-cash-multiple</v-icon>
                                            </div>
                                            <div class="payment-details">
                                                <div class="payment-title">Cash on Delivery</div>
                                                <div class="payment-description">Pay when you receive the order</div>
                                            </div>
                                            <div class="payment-radio">
                                                <v-icon 
                                                    v-if="selectedPaymentMethod === 'cash'" 
                                                    color="primary" 
                                                    size="18"
                                                >
                                                    mdi-radiobox-marked
                                                </v-icon>
                                                <v-icon 
                                                    v-else 
                                                    color="grey-lighten-1" 
                                                    size="18"
                                                >
                                                    mdi-radiobox-blank
                                                </v-icon>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Pay with QR -->
                                    <div 
                                        class="payment-option" 
                                        :class="{ 'selected': selectedPaymentMethod === 'bank_transfer' }"
                                        @click="selectedPaymentMethod = 'bank_transfer'"
                                    >
                                        <div class="payment-option-content">
                                            <div class="payment-icon bank-icon">
                                                <v-icon size="16">mdi-qrcode</v-icon>
                                            </div>
                                            <div class="payment-details">
                                                <div class="payment-title">Pay with QR</div>
                                                <div class="payment-description">Scan QR code to pay</div>
                                            </div>
                                            <div class="payment-radio">
                                                <v-icon 
                                                    v-if="selectedPaymentMethod === 'bank_transfer'" 
                                                    color="primary" 
                                                    size="18"
                                                >
                                                    mdi-radiobox-marked
                                                </v-icon>
                                                <v-icon 
                                                    v-else 
                                                    color="grey-lighten-1" 
                                                    size="18"
                                                >
                                                    mdi-radiobox-blank
                                                </v-icon>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Error Message -->
                                <div v-if="errors.payment_method" class="mt-2">
                                    <v-alert type="error" variant="tonal" density="compact">
                                        {{ errors.payment_method }}
                                    </v-alert>
                                </div>

                                <!-- Action Buttons -->
                                <div class="d-flex justify-space-between align-center mt-3 pt-2" style="border-top: 1px solid rgba(0,0,0,0.1);">
                                    <v-btn 
                                        variant="outlined" 
                                        color="primary" 
                                        size="default"
                                        :href="route('checkout.index')"
                                        prepend-icon="mdi-arrow-left"
                                    >
                                        Back to Shipping
                                    </v-btn>
                                    <v-btn 
                                        color="primary" 
                                        type="submit" 
                                        size="x-large"
                                        :loading="processing"
                                        prepend-icon="mdi-check-circle"
                                        elevation="3"
                                        class="place-order-btn"
                                    >
                                        Place Order
                                    </v-btn>
                                </div>
                            </v-form>
                        </v-card-text>
                    </v-card>

                    <!-- Shipping Information Review -->
                    <v-card elevation="2" rounded="lg">
                        <v-toolbar color="success" density="compact" flat>
                            <v-toolbar-title class="text-white text-caption font-weight-medium">
                                <v-icon size="x-small" class="mr-1">mdi-map-marker-check</v-icon>
                                Shipping Information
                            </v-toolbar-title>
                        </v-toolbar>
                        <v-card-text class="pa-2">
                            <div class="d-flex align-start">
                                <v-icon color="success" class="mr-2 mt-1" size="x-small">mdi-map-marker-outline</v-icon>
                                <div class="text-caption">
                                    <div class="font-weight-medium mb-1">Delivery Address:</div>
                                    <div class="text-grey-darken-1" style="font-size: 0.7rem;">{{ shipping_address || 'No address provided' }}</div>
                                </div>
                            </div>
                        </v-card-text>
                    </v-card>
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
                            <template v-for="(item, index) in cartItems" :key="index">
                                <v-list-item v-if="item && item.product">
                                    <template v-slot:prepend>
                                        <v-avatar size="40">
                                            <v-img :src="item.product?.primary_image_url || '/images/placeholder.png'" cover></v-img>
                                        </v-avatar>
                                    </template>
                                    <v-list-item-title class="text-body-2">
                                        {{ item.product?.name || 'Unknown Product' }} x {{ item.quantity || 0 }}
                                    </v-list-item-title>
                                    <template v-slot:append>
                                        ${{ formatPrice(((item.product?.sale_price || item.product?.price || 0) * (item.quantity || 0))) }}
                                    </template>
                                </v-list-item>
                            </template>
                        </v-list>
                        <v-divider></v-divider>
                        <v-card-text>
                            <div class="d-flex justify-space-between mb-2">
                                <span class="text-body-1">Subtotal:</span>
                                <span class="text-body-1">${{ formatPrice(cartTotal || 0) }}</span>
                            </div>
                            <div class="d-flex justify-space-between">
                                <span class="text-h6 font-weight-bold">Total:</span>
                                <span class="text-h6 font-weight-bold">${{ formatPrice(cartTotal || 0) }}</span>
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
    import { Head, useForm, usePage } from '@inertiajs/vue3';
    import { ref, watch, computed } from 'vue';

    const props = defineProps({
        cartItems: {
            type: Array,
            default: () => []
        },
        cartTotal: {
            type: Number,
            default: 0
        },
        shipping_address: {
            type: String,
            default: ''
        },
        errors: {
            type: Object,
            default: () => ({})
        }
    });

    // Defensive defaults so template expressions never try to access properties on undefined
    const errors = props.errors || {};
    
    // Ensure cartItems is always an array - use computed to make it reactive
    const cartItems = computed(() => Array.isArray(props.cartItems) ? props.cartItems : []);

    const processing = ref(false);
    const formRef = ref(null);

    // Use a separate reactive reference for the radio buttons
    const selectedPaymentMethod = ref('cash');

    // Form for payment method
    const form = useForm({
        payment_method: 'cash', // Default payment method
    });

    // Keep form in sync with selectedPaymentMethod
    watch(selectedPaymentMethod, (newValue) => {
        form.payment_method = newValue;
    });

    // Format price to 2 decimal places
    const formatPrice = (price) => {
        return parseFloat(price).toFixed(2);
    };

    // Submit payment form
    const submitPayment = () => {
        // Check if user is authenticated
        const page = usePage();
        if (!page.props.auth || !page.props.auth.user) {
            // Show login modal for guest users
            window.dispatchEvent(new CustomEvent('open-login', {
                detail: { redirectUrl: window.location.href }
            }));
            return;
        }

        processing.value = true;
        form.post(route('checkout.process'), {
            onSuccess: () => {
                console.log('Order placed successfully');
            },
            onError: (errors) => {
                console.error('Error placing order:', errors);
            },
            onFinish: () => {
                processing.value = false;
            },
        });
    };
</script>

<style scoped>
.payment-methods {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.payment-option {
    border: 2px solid rgba(0, 0, 0, 0.12);
    border-radius: 8px;
    padding: 0;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    background: #fff;
    overflow: hidden;
}

.payment-option:hover {
    transform: translateY(-1px);
    box-shadow: 0 3px 6px rgba(0, 0, 0, 0.1);
    border-color: rgba(var(--v-theme-primary), 0.5);
}

.payment-option.selected {
    border-color: rgb(var(--v-theme-primary));
    background: linear-gradient(135deg, rgba(var(--v-theme-primary), 0.05) 0%, rgba(var(--v-theme-primary), 0.02) 100%);
    box-shadow: 0 2px 6px rgba(var(--v-theme-primary), 0.15);
}

.payment-option-content {
    display: flex;
    align-items: center;
    padding: 8px;
    gap: 10px;
}

.payment-icon {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: all 0.3s ease;
}

.cash-icon {
    background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
    color: white;
}

.bank-icon {
    background: linear-gradient(135deg, #059669 0%, #10B981 100%);
    color: white;
}

.payment-option.selected .payment-icon {
    transform: scale(1.03);
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
}

.payment-details {
    flex: 1;
    min-width: 0;
}

.payment-title {
    font-size: 0.875rem;
    font-weight: 600;
    color: rgba(0, 0, 0, 0.87);
    margin-bottom: 1px;
    transition: color 0.3s ease;
    line-height: 1.2;
}

.payment-option.selected .payment-title {
    color: rgb(var(--v-theme-primary));
}

.payment-description {
    font-size: 0.7rem;
    color: rgba(0, 0, 0, 0.6);
    line-height: 1.2;
}

.payment-radio {
    flex-shrink: 0;
    transition: all 0.3s ease;
}

.payment-option.selected .payment-radio {
    transform: scale(1.03);
}

.place-order-btn {
    min-width: 180px;
    font-weight: 600;
    letter-spacing: 0.5px;
    padding: 12px 24px;
}

@media (max-width: 600px) {
    .payment-option-content {
        padding: 8px;
        gap: 8px;
    }

    .payment-icon {
        width: 32px;
        height: 32px;
    }

    .payment-icon :deep(.v-icon) {
        font-size: 14px !important;
    }

    .payment-title {
        font-size: 0.8rem;
    }

    .payment-description {
        font-size: 0.65rem;
    }
}
</style>
