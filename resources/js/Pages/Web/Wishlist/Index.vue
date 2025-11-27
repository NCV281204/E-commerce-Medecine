<template>
    <Head title="Wishlist" />
    <WebLayout>
        <v-container class="py-8">
            <div class="d-flex align-center mb-6">
                <v-icon size="32" class="mr-3 text-primary">mdi-heart-circle</v-icon>
                <h1 class="text-h4 font-weight-bold">My Wishlist</h1>
                <v-chip class="ml-3" color="primary" variant="flat" size="small">{{ wishlistItems.length }} items</v-chip>
            </div>

            <v-row v-if="wishlistItems.length">
                <v-col cols="12">
                    <!-- Column Headers -->
                    <v-row class="mb-3 d-none d-md-flex px-3">
                        <v-col cols="3">
                            <span class="text-subtitle-2 text-grey-darken-1 font-weight-medium">Product</span>
                        </v-col>
                        <v-col cols="2">
                            <span class="text-subtitle-2 text-grey-darken-1 font-weight-medium">Price</span>
                        </v-col>
                        <v-col cols="3">
                            <span class="text-subtitle-2 text-grey-darken-1 font-weight-medium">Status</span>
                        </v-col>
                        <v-col cols="4" class="text-right">
                            <span class="text-subtitle-2 text-grey-darken-1 font-weight-medium">Actions</span>
                        </v-col>
                    </v-row>
                    <div v-for="item in wishlistItems" :key="item.id">
                        <v-card class="mb-3 wishlist-item-card" elevation="0" border>
                            <v-card-text class="py-4">
                                <v-row align="center">
                                    <v-col cols="12" md="3">
                                        <Link :href="route('products.show', { slug: item.product.slug })" class="text-decoration-none">
                                            <div class="d-flex align-center">
                                                <v-img 
                                                    :src="item.product.primary_image_url" 
                                                    width="80" 
                                                    height="80" 
                                                    cover 
                                                    class="rounded-lg mr-4"
                                                    style="border: 1px solid rgba(0,0,0,0.1);">
                                                </v-img>
                                                <div>
                                                    <div class="text-subtitle-1 font-weight-medium mb-1">{{ item.product.name }}</div>
                                                    <div class="text-caption text-grey-darken-1">View Details</div>
                                                </div>
                                            </div>
                                        </Link>
                                    </v-col>

                                    <v-col cols="12" md="2" class="mt-2 mt-md-0">
                                        <div class="text-h6 font-weight-bold text-primary">{{ formatCurrency(item.product.sale_price || item.product.price) }}</div>
                                    </v-col>

                                    <v-col cols="12" md="3" class="mt-2 mt-md-0">
                                        <v-chip 
                                            :color="item.product.stock > 0 ? 'success' : 'error'" 
                                            size="small" 
                                            variant="flat"
                                            prepend-icon="mdi-circle"
                                        >
                                            {{ item.product.stock > 0 ? 'In Stock' : 'Out of Stock' }}
                                        </v-chip>
                                    </v-col>

                                    <v-col cols="12" md="4" class="mt-2 mt-md-0">
                                        <div class="d-flex justify-end align-center gap-2">
                                            <v-btn 
                                                color="primary" 
                                                size="default"
                                                :disabled="item.product.stock === 0"
                                                prepend-icon="mdi-cart-plus"
                                                @click="addToCart(item.product.id)"
                                                class="flex-grow-0"
                                            >
                                                MOVE TO BAG
                                            </v-btn>
                                            <v-btn 
                                                color="error" 
                                                size="default"
                                                variant="text" 
                                                icon="mdi-delete-outline"
                                                @click="removeFromWishlist(item.id)"
                                            >
                                            </v-btn>
                                        </div>
                                    </v-col>
                                </v-row>
                            </v-card-text>
                        </v-card>
                    </div>
                </v-col>
            </v-row>

            <v-row v-else>
                <v-col cols="12">
                    <v-card class="text-center pa-12 empty-wishlist-card">
                        <v-icon size="120" color="grey-lighten-1" class="mb-4">mdi-heart-off</v-icon>
                        <h2 class="text-h5 font-weight-bold mb-2">Your wishlist is empty</h2>
                        <p class="text-body-1 text-grey-darken-1 mb-6">Start adding products you love to your wishlist</p>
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
    import { Link, router, Head } from '@inertiajs/vue3';
    import WebLayout from '@/Layouts/WebLayout.vue';

    const props = defineProps({
        wishlistItems: {
            type: Array,
            default: () => [],
        },
    });

    const formatCurrency = (value) => {
        try {
            return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(Number(value || 0));
        } catch (e) {
            return `$${Number(value || 0).toFixed(2)}`;
        }
    };

    const addToCart = (productId) => {
        router.post(route('cart.store'), {
            product_id: productId,
            quantity: 1
        }, {
            preserveScroll: true,
            onSuccess: () => {
                // Optionally show success message
            },
            onError: (errors) => {
                console.error('Failed to add item to cart:', errors);
            },
        });
    };

    const removeFromWishlist = (wishlistItemId) => {
        router.delete(route('wishlist.destroy', wishlistItemId), {
            preserveScroll: true,
            onSuccess: () => {
                // This will keep the response fresh with updated data
            },
            onError: (errors) => {
                console.error('Failed to remove item from wishlist:', errors);
            },
        });
    };
</script>

<style scoped>
.wishlist-item-card {
    transition: all 0.3s ease;
}

.wishlist-item-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08) !important;
}

.empty-wishlist-card {
    background: linear-gradient(135deg, #fff5f7 0%, #ffffff 100%);
}

:deep(.v-text-field .v-input__details) {
    display: none !important;
}
</style>
