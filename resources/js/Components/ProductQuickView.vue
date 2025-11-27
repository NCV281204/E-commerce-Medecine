<template>
    <v-dialog v-model="dialog" max-width="1000px" persistent scrollable>
        <v-card class="product-quick-view-card" rounded="lg">
            <!-- Header with Close Button -->
            <v-card-title class="pa-4 pb-2 d-flex justify-space-between align-center">
                <span class="text-h6 font-weight-medium">Product Details</span>
                <v-btn icon variant="text" size="small" @click="dialog = false">
                    <v-icon size="24">mdi-close</v-icon>
                </v-btn>
            </v-card-title>
            <v-divider></v-divider>

            <v-card-text class="pa-0">
                <v-container fluid class="pa-0">
                    <v-row no-gutters>
                        <!-- Product Image -->
                        <v-col cols="12" md="5" class="bg-grey-lighten-5" style="position: relative;">
                            <div style="position: relative; height: 500px;">
                                <v-img 
                                    :src="product.primary_image_url" 
                                    height="500" 
                                    cover
                                    class="h-100"
                                >
                                    <template v-slot:placeholder>
                                        <div class="d-flex align-center justify-center fill-height">
                                            <v-progress-circular indeterminate color="primary"></v-progress-circular>
                                        </div>
                                    </template>
                                    <div class="product-badges">
                                        <v-chip v-if="product.sale_price" color="error" size="small" class="ma-2">
                                            Sale
                                        </v-chip>
                                    </div>
                                </v-img>
                            </div>
                        </v-col>

                        <!-- Product Details -->
                        <v-col cols="12" md="7" class="pa-6">
                            <!-- Stock Status -->
                            <div class="mb-3">
                                <v-chip 
                                    :color="product.stock > 0 ? 'success' : 'error'" 
                                    size="small"
                                    class="text-none font-weight-medium"
                                >
                                    {{ product.stock > 0 ? 'In Stock' : 'Out of Stock' }}
                                </v-chip>
                            </div>

                            <!-- Product Name -->
                            <h2 class="text-h5 mb-3 font-weight-medium">{{ product.name }}</h2>

                            <!-- Price Section -->
                            <div class="d-flex align-center mb-4">
                                <span 
                                    class="text-h5 font-weight-bold" 
                                    :class="{ 'text-decoration-line-through text-medium-emphasis': product.sale_price }"
                                >
                                    {{ formatCurrency(product.price) }}
                                </span>
                                <span v-if="product.sale_price" class="text-h5 font-weight-bold ml-3" style="color: #d32f2f;">
                                    {{ formatCurrency(product.sale_price) }}
                                </span>
                            </div>

                            <!-- Description -->
                            <div class="mb-6">
                                <p class="text-body-1 text-medium-emphasis" v-html="product.description"></p>
                            </div>

                            <!-- Quantity and Actions -->
                            <div class="mb-6">
                                <div class="d-flex align-center mb-4" style="gap: 12px;">
                                    <v-text-field 
                                        v-model.number="quantity" 
                                        type="number" 
                                        label="Quantity" 
                                        min="1"
                                        :max="product.stock" 
                                        hide-details
                                        variant="outlined"
                                        density="comfortable"
                                        style="max-width: 120px"
                                    />
                                    <v-btn 
                                        color="primary" 
                                        :disabled="product.stock === 0" 
                                        @click="handleAddToCart"
                                        prepend-icon="mdi-cart-plus"
                                        size="large"
                                        class="flex-grow-1 text-none font-weight-medium"
                                    >
                                        MOVE TO BAG
                                    </v-btn>
                                    <v-btn 
                                        :color="isInWishlist ? 'error' : 'primary'" 
                                        variant="outlined"
                                        size="large"
                                        @click="toggleWishlist"
                                        icon
                                    >
                                        <v-tooltip activator="parent" location="top">
                                            <span>{{ isInWishlist ? 'Remove from Wishlist' : 'Add to Wishlist' }}</span>
                                        </v-tooltip>
                                        <v-icon size="24">{{ isInWishlist ? 'mdi-heart' : 'mdi-heart-outline' }}</v-icon>
                                    </v-btn>
                                </div>

                                <Link :href="route('products.show', { slug: product.slug })" class="text-decoration-none">
                                    <v-btn 
                                        color="primary" 
                                        variant="outlined" 
                                        block 
                                        prepend-icon="mdi-eye"
                                        size="large"
                                        class="text-none font-weight-medium"
                                    >
                                        View Full Details
                                    </v-btn>
                                </Link>
                            </div>

                            <!-- Product Meta -->
                            <v-divider class="my-4"></v-divider>
                            <div class="product-meta">
                                <div class="d-flex justify-space-between align-center mb-3">
                                    <span class="text-body-2 text-medium-emphasis font-weight-medium">SKU:</span>
                                    <span class="text-body-2 font-weight-medium text-truncate">{{ productSku }}</span>
                                </div>
                                <div v-if="product.brand" class="d-flex justify-space-between align-center mb-3">
                                    <span class="text-body-2 text-medium-emphasis font-weight-medium">Brand:</span>
                                    <span class="text-body-2 font-weight-medium">{{ product.brand?.name || 'N/A' }}</span>
                                </div>
                                <div class="d-flex justify-space-between align-center">
                                    <span class="text-body-2 text-medium-emphasis font-weight-medium">Category:</span>
                                    <span class="text-body-2 font-weight-medium">{{ product.category?.name || 'N/A' }}</span>
                                </div>
                            </div>
                        </v-col>
                    </v-row>
                </v-container>
            </v-card-text>
        </v-card>
    </v-dialog>
</template>

<script setup>
    import { Link } from '@inertiajs/vue3'
    import { computed, ref } from 'vue'
    import { router, usePage } from '@inertiajs/vue3'

    const props = defineProps({
        modelValue: Boolean,
        product: {
            type: Object,
            required: true
        }
    })

    const emit = defineEmits(['update:modelValue', 'add-to-cart'])

    const dialog = computed({
        get: () => props.modelValue,
        set: (value) => emit('update:modelValue', value)
    })

    const quantity = ref(1)

    // Check if product is in user's wishlist (works for both auth and guest)
    const isInWishlist = computed(() => {
        const items = usePage().props.auth.wishlistItems || [];
        return items.some(item => item.product_id === props.product.id);
    });

    // Computed property for SKU with comprehensive checking
    const productSku = computed(() => {
        const product = props.product;
        if (!product || typeof product !== 'object') return 'N/A';
        
        // Try multiple ways SKU might be stored or accessed
        let sku = null;
        
        // Direct property access
        if (product.sku !== undefined && product.sku !== null) {
            sku = product.sku;
        } else if (product.SKU !== undefined && product.SKU !== null) {
            sku = product.SKU;
        }
        
        // Try via bracket notation (in case of dynamic keys)
        if (!sku && product['sku']) {
            sku = product['sku'];
        } else if (!sku && product['SKU']) {
            sku = product['SKU'];
        }
        
        // Check if it's an empty string or just whitespace
        if (sku !== null && sku !== undefined) {
            const trimmed = String(sku).trim();
            if (trimmed.length > 0) {
                return trimmed;
            }
        }
        
        // Debug logging in development
        if (process.env.NODE_ENV === 'development') {
            console.warn('SKU not found for product:', {
                id: product.id,
                name: product.name,
                availableKeys: Object.keys(product),
                product: product
            });
        }
        
        return 'N/A';
    });

    // Add toggle wishlist function
    const toggleWishlist = () => {
        router.post(route('wishlist.toggle'), {
            product_id: props.product.id
        }, {
            preserveScroll: true,
        });
    };

    const formatCurrency = (value) => {
        try {
            return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(Number(value || 0));
        } catch (e) {
            return `$${Number(value || 0).toFixed(2)}`;
        }
    };


    const handleAddToCart = () => {
        if (quantity.value < 1) {
            quantity.value = 1;
        }
        if (quantity.value > props.product.stock) {
            quantity.value = props.product.stock;
        }
        
        router.post(route('cart.store'), {
            product_id: props.product.id,
            quantity: quantity.value
        }, {
            preserveScroll: true,
            onSuccess: () => {
                dialog.value = false;
                quantity.value = 1; // Reset quantity
            },
        });
    }
</script>

<style scoped>
    .product-quick-view-card {
        overflow: hidden;
    }

    .product-badges {
        position: absolute;
        top: 16px;
        right: 16px;
        z-index: 1;
    }

    .product-meta {
        font-size: 0.875rem;
    }

    :deep(.v-card-title) {
        padding: 16px 24px;
    }

    :deep(.v-card-text) {
        padding: 0;
    }

    :deep(.text-medium-emphasis) {
        opacity: 0.7;
    }

    /* Ensure description HTML renders properly */
    :deep(p) {
        margin-bottom: 0.5rem;
    }

    :deep(ul), :deep(ol) {
        padding-left: 1.5rem;
        margin: 0.5rem 0;
    }

    :deep(li) {
        margin: 0.25rem 0;
    }
</style>
