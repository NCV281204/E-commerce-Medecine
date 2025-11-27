<template>

    <Head title="Shopping Bag" />
    <WebLayout>
        <v-container class="py-8">
            <div class="d-flex align-center mb-6">
                <v-icon size="32" class="mr-3 text-primary">mdi-shopping-outline</v-icon>
                <h1 class="text-h4 font-weight-bold">Shopping Bag</h1>
                <v-chip class="ml-3" color="primary" variant="flat" size="small">{{ itemsCount }} items</v-chip>
            </div>

            <v-row v-if="cartItems.length && cartItems.some(item => item.product)">
                <v-col cols="12" md="8">
                    <!-- Column Headers -->
                    <v-row class="mb-3 d-none d-md-flex px-3">
                        <v-col cols="3">
                            <span class="text-subtitle-2 text-grey-darken-1 font-weight-medium">Product</span>
                        </v-col>
                        <v-col cols="3">
                            <span class="text-subtitle-2 text-grey-darken-1 font-weight-medium">Price</span>
                        </v-col>
                        <v-col cols="3">
                            <span class="text-subtitle-2 text-grey-darken-1 font-weight-medium">Quantity</span>
                        </v-col>
                        <v-col cols="3" class="text-right">
                            <span class="text-subtitle-2 text-grey-darken-1 font-weight-medium">Subtotal</span>
                        </v-col>
                    </v-row>
                    <template v-for="item in cartItems" :key="item.id">
                    <div v-if="item.product">
                        <v-card class="mb-3 cart-item-card" elevation="0" border>
                            <v-card-text class="py-4">
                                <v-row align="center">
                                    <v-col cols="12" md="3">
                                        <div class="d-flex align-center">
                                            <v-img 
                                                :src="item.product?.primary_image_url || ''" 
                                                width="80" 
                                                height="80" 
                                                cover 
                                                class="rounded-lg mr-4"
                                                style="border: 1px solid rgba(0,0,0,0.1);">
                                            </v-img>
                                            <div>
                                                <div class="text-subtitle-1 font-weight-medium mb-1">{{ item.product?.name || 'Unknown Product' }}</div>
                                                <div class="text-caption text-grey-darken-1">Per unit</div>
                                            </div>
                                        </div>
                                    </v-col>

                                    <v-col cols="12" md="3" class="mt-2 mt-md-0">
                                        <div class="text-h6 font-weight-bold text-primary">{{ formatCurrency(item.product?.sale_price || item.product?.price || 0) }}</div>
                                    </v-col>

                                    <v-col cols="12" md="3" class="mt-2 mt-md-0">
                                        <div class="d-flex align-center justify-start justify-md-center">
                                            <v-btn 
                                                size="small" 
                                                variant="outlined" 
                                                class="qty-btn"
                                                density="compact"
                                                aria-label="Decrease quantity"
                                                :disabled="item.quantity <= 1"
                                                @click="decrementQuantity(item.id)">
                                                <v-icon size="small">mdi-minus</v-icon>
                                            </v-btn>
                                            <v-text-field
                                                class="mx-2 qty-input"
                                                variant="outlined"
                                                density="compact"
                                                hide-details
                                                type="number"
                                                :min="1"
                                                :model-value="item.quantity"
                                                @change="onQuantityChange(item.id, $event)"
                                                @blur="onQuantityChange(item.id, $event)"
                                                @keyup.enter="onQuantityChange(item.id, $event)"
                                                style="max-width:70px; text-align:center;">
                                            </v-text-field>
                                            <v-btn 
                                                size="small" 
                                                variant="outlined" 
                                                class="qty-btn"
                                                density="compact"
                                                aria-label="Increase quantity"
                                                @click="incrementQuantity(item.id)">
                                                <v-icon size="small">mdi-plus</v-icon>
                                            </v-btn>
                                        </div>
                                    </v-col>

                                    <v-col cols="12" md="3" class="mt-2 mt-md-0">
                                        <div class="d-flex justify-space-between justify-md-end align-center">
                                            <div class="text-h6 font-weight-bold">{{ formatCurrency((item.product?.sale_price || item.product?.price || 0) * item.quantity) }}</div>
                                            <v-btn 
                                                color="error" 
                                                size="small" 
                                                variant="text" 
                                                class="ml-2"
                                                icon="mdi-delete-outline"
                                                @click="removeFromCart(item.id)">
                                            </v-btn>
                                        </div>
                                    </v-col>
                                </v-row>
                            </v-card-text>
                        </v-card>
                    </div>
                    </template>
                </v-col>

                <v-col cols="12" md="4">
                    <v-card class="summary-card" elevation="2">
                        <v-card-title class="py-4">
                            <v-icon size="24" class="mr-2">mdi-receipt-text-outline</v-icon>
                            <span class="text-h6 font-weight-bold">Order Summary</span>
                        </v-card-title>
                        <v-divider></v-divider>
                        <v-card-text class="py-4">
                            <div class="d-flex justify-space-between align-center mb-3">
                                <span class="text-body-1 text-grey-darken-1">Items ({{ itemsCount }})</span>
                                <span class="text-body-1 font-weight-medium">{{ formatCurrency(cartTotal) }}</span>
                            </div>
                            <v-divider class="my-3"></v-divider>
                            <div class="d-flex justify-space-between align-center mb-4">
                                <span class="text-h6 font-weight-bold">Subtotal</span>
                                <span class="text-h6 font-weight-bold text-primary">{{ formatCurrency(cartTotal) }}</span>
                            </div>
                            <v-btn 
                                color="primary" 
                                size="large" 
                                block 
                                prepend-icon="mdi-lock-outline" 
                                @click="proceedToCheckout"
                                class="mt-2">
                                Proceed to Checkout
                            </v-btn>
                            <div class="text-center mt-4">
                                <Link :href="route('index')" class="text-decoration-none">
                                    <v-btn variant="text" prepend-icon="mdi-arrow-left">
                                        Continue Shopping
                                    </v-btn>
                                </Link>
                            </div>
                        </v-card-text>
                    </v-card>

                    <!-- Security Badge -->
                    <v-card class="mt-4" variant="tonal" color="success">
                        <v-card-text class="d-flex align-center py-3">
                            <v-icon color="success" size="24" class="mr-2">mdi-shield-check-outline</v-icon>
                            <span class="text-caption">Secure checkout guaranteed</span>
                        </v-card-text>
                    </v-card>
                </v-col>
            </v-row>

            <v-row v-else>
                <v-col cols="12">
                    <v-card class="text-center pa-12 empty-cart-card">
                        <v-icon size="120" color="grey-lighten-1" class="mb-4">mdi-shopping-outline</v-icon>
                        <h2 class="text-h5 font-weight-bold mb-2">Your bag is empty</h2>
                        <p class="text-body-1 text-grey-darken-1 mb-6">Looks like you haven't added anything to your bag yet</p>
                        <Link :href="route('index')" class="text-decoration-none">
                            <v-btn color="primary" size="large" prepend-icon="mdi-shopping">
                                Start Shopping
                            </v-btn>
                        </Link>
                    </v-card>
                </v-col>
            </v-row>
        </v-container>
    </WebLayout>
</template>

<script setup>
    import { Link, router, Head, usePage } from '@inertiajs/vue3';
    import WebLayout from '@/Layouts/WebLayout.vue';
    import { computed } from 'vue';

    const props = defineProps({
        cartItems: {
            type: Array,
            default: () => [],
        },
    });

    const page = usePage();

    const cartTotal = computed(() => {
        return props.cartItems.reduce((total, item) => {
            if (!item.product) return total;
            return total + (item.quantity * (item.product?.sale_price || item.product?.price || 0));
        }, 0);
    });

    const formatCurrency = (value) => {
        try {
            return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(Number(value || 0));
        } catch (e) {
            return `$${Number(value || 0).toFixed(2)}`;
        }
    };

    const itemsCount = computed(() => {
        return props.cartItems.reduce((sum, item) => sum + item.quantity, 0);
    });

    const removeFromCart = (cartItemId) => {
        router.delete(route('cart.destroy', cartItemId), {
            preserveScroll: true,
            onSuccess: () => {
                // This will keep the response fresh with updated data
            },
            onError: (errors) => {
                console.error('Failed to remove item from cart:', errors);
            },
        });
    };

    const incrementQuantity = (cartItemId) => {
        router.patch(route('cart.update', cartItemId), { action: 'increment' }, {
            preserveScroll: true,
        });
    };

    const decrementQuantity = (cartItemId) => {
        router.patch(route('cart.update', cartItemId), { action: 'decrement' }, {
            preserveScroll: true,
        });
    };

    const onQuantityChange = (cartItemId, event) => {
        const rawValue = typeof event === 'object' && event?.target ? event.target.value : event;
        let next = parseInt(rawValue, 10);
        if (isNaN(next) || next < 1) next = 1;
        router.patch(route('cart.update', cartItemId), { quantity: next }, {
            preserveScroll: true,
        });
    };

    const proceedToCheckout = () => {
        // Check if user is authenticated
        if (page.props.auth?.user) {
            router.visit(route('checkout.index'));
        } else {
            // Dispatch event to open login dialog with checkout redirect
            window.dispatchEvent(new CustomEvent('open-login', {
                detail: { redirectUrl: route('checkout.index') }
            }));
        }
    };
</script>

<style scoped>
.cart-item-card {
    transition: all 0.3s ease;
}

.cart-item-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08) !important;
}

.summary-card {
    position: sticky;
    top: 20px;
}

.empty-cart-card {
    background: linear-gradient(135deg, #f5f7fa 0%, #ffffff 100%);
}

.qty-btn {
    min-width: 32px !important;
    padding: 0 !important;
}

:deep(.v-text-field .v-input__details) {
    display: none !important;
}
</style>
