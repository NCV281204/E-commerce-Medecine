<template>
    <WebLayout>

        <Head title="My Orders" />

        <v-container>
            <v-row>
                <v-col cols="12">
                    <h1 class="text-h4 font-weight-bold mb-6">My Orders</h1>

                    <div v-if="orders.data.length > 0">
                        <v-card 
                            v-for="order in orders.data" 
                            :key="order.id" 
                            class="mb-4 order-card"
                            elevation="0"
                        >
                            <v-card-text class="pa-4">
                                <v-row align="center" no-gutters>
                                    <!-- Left: Product Thumbnails + Order Info -->
                                    <v-col cols="12" md="5">
                                        <div class="d-flex align-center">
                                            <!-- Product Thumbnails -->
                                            <div class="product-thumbnails mr-3">
                                                <template v-if="(order.order_items && order.order_items.length > 0) || (order.orderItems && order.orderItems.length > 0)">
                                                    <div 
                                                        v-for="(item, idx) in getOrderThumbnails(order.order_items || order.orderItems)" 
                                                        :key="idx"
                                                        class="thumbnail-item"
                                                    >
                                                        <v-img 
                                                            :src="item.image_url || '/images/placeholder.png'" 
                                                            :alt="item.product_name"
                                                            cover
                                                            class="thumbnail-image"
                                                        ></v-img>
                                                    </div>
                                                </template>
                                                <div v-else class="thumbnail-placeholder">
                                                    <v-icon size="22" color="#3B82F6">mdi-shopping</v-icon>
                                                </div>
                                            </div>
                                            
                                            <!-- Order Number + Date -->
                                            <div>
                                                <div class="d-flex align-center mb-1">
                                                    <v-icon size="22" color="#3B82F6" class="mr-2">mdi-shopping</v-icon>
                                                    <div class="text-h6 font-weight-bold">Order #{{ order.uuid.slice(-8).toUpperCase() }}</div>
                                                </div>
                                                <div class="text-caption text-medium-emphasis">{{ formatDate(order.created_at) }}</div>
                                            </div>
                                        </div>
                                    </v-col>

                                    <!-- Center: Total Amount -->
                                    <v-col cols="12" md="2" class="text-center">
                                        <div class="text-caption text-medium-emphasis mb-1">Total Amount</div>
                                        <div class="text-subtitle-1 font-weight-bold">${{ formatCurrency(order.total_amount) }}</div>
                                    </v-col>

                                    <!-- Right: Status + View Details -->
                                    <v-col cols="12" md="5" class="d-flex align-center justify-end">
                                        <div class="mr-4">
                                            <div class="text-caption text-medium-emphasis mb-1">Status</div>
                                            <v-chip 
                                                :style="getStatusBadgeStyle(order.status)"
                                                size="small"
                                                class="status-badge"
                                            >
                                                {{ formatOrderStatus(order.status) }}
                                            </v-chip>
                                        </div>
                                        <Link :href="route('orders.show', order.uuid)" class="text-decoration-none">
                                            <v-btn 
                                                color="primary" 
                                                size="small" 
                                                variant="text"
                                                class="view-details-btn"
                                            >
                                                View Details
                                                <v-icon end size="small">mdi-chevron-right</v-icon>
                                            </v-btn>
                                        </Link>
                                    </v-col>
                                </v-row>
                            </v-card-text>
                        </v-card>

                        <!-- Pagination -->
                        <div class="d-flex justify-center mt-6">
                            <v-pagination v-model="page" :length="orders.last_page" @update:model-value="changePage"
                                rounded :total-visible="7"></v-pagination>
                        </div>
                    </div>

                    <v-card v-else class="order-card" elevation="0">
                        <v-card-text class="text-center py-10">
                            <v-icon size="64" color="grey-lighten-1" class="mb-4">mdi-receipt-text-outline</v-icon>
                            <h3 class="text-h6 font-weight-bold mb-2">No Orders Yet</h3>
                            <p class="mb-4">You haven't placed any orders yet.</p>
                            <Link :href="route('index')" class="text-decoration-none">
                            <v-btn color="primary">
                                Browse Products
                            </v-btn>
                            </Link>
                        </v-card-text>
                    </v-card>
                </v-col>
            </v-row>
        </v-container>
    </WebLayout>
</template>

<script setup>
    import WebLayout from '@/Layouts/WebLayout.vue';
    import { Head, Link, router } from '@inertiajs/vue3';
    import { ref } from 'vue';

    const props = defineProps({
        orders: Object
    });

    const page = ref(props.orders.current_page);

    // Format currency
    function formatCurrency(amount) {
        return parseFloat(amount).toFixed(2);
    }

    // Format date
    function formatDate(dateString) {
        const options = { year: 'numeric', month: 'short', day: 'numeric' };
        return new Date(dateString).toLocaleDateString(undefined, options);
    }

    // Format order status
    function formatOrderStatus(status) {
        return status.charAt(0).toUpperCase() + status.slice(1);
    }

    // Get order status badge style with custom colors
    function getStatusBadgeStyle(status) {
        const statusStyles = {
            'pending': {
                backgroundColor: '#FEF3C7',
                color: '#B45309',
            },
            'confirmed': {
                backgroundColor: '#DBEAFE',
                color: '#1E40AF',
            },
            'processing': {
                backgroundColor: '#E9D5FF',
                color: '#6B21A8',
            },
            'shipped': {
                backgroundColor: '#E0E7FF',
                color: '#4338CA',
            },
            'delivered': {
                backgroundColor: '#D1FAE5',
                color: '#065F46',
            },
            'completed': {
                backgroundColor: '#D1FAE5',
                color: '#065F46',
            },
            'cancelled': {
                backgroundColor: '#FEE2E2',
                color: '#991B1B',
            },
            'canceled': {
                backgroundColor: '#FEE2E2',
                color: '#991B1B',
            },
        };

        return statusStyles[status.toLowerCase()] || {
            backgroundColor: '#F3F4F6',
            color: '#6B7280',
        };
    }

    // Get order thumbnails (max 3)
    function getOrderThumbnails(orderItems) {
        if (!orderItems || orderItems.length === 0) return [];
        
        const thumbnails = [];
        const maxThumbnails = 3;
        
        for (let i = 0; i < Math.min(orderItems.length, maxThumbnails); i++) {
            const item = orderItems[i];
            if (item.product) {
                const primaryImage = item.product.primary_image || item.product.primaryImage;
                if (primaryImage) {
                    thumbnails.push({
                        image_url: primaryImage.image_url || primaryImage.image || '/images/placeholder.png',
                        product_name: item.product.name || 'Product'
                    });
                }
            }
        }
        
        return thumbnails;
    }

    // Change page
    function changePage(newPage) {
        router.get(route('orders.index', { page: newPage }), {}, {
            preserveState: true,
            replace: true
        });
    }
</script>

<style scoped>
    /* Order Card Styling */
    .order-card {
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
        transition: box-shadow 0.2s ease;
    }

    .order-card:hover {
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
    }

    /* Product Thumbnails */
    .product-thumbnails {
        display: flex;
        gap: 4px;
        align-items: center;
    }

    .thumbnail-item {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid rgba(0, 0, 0, 0.08);
        flex-shrink: 0;
    }

    .thumbnail-image {
        width: 100%;
        height: 100%;
    }

    .thumbnail-placeholder {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        background-color: #F3F4F6;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(0, 0, 0, 0.08);
    }

    /* Status Badge */
    .status-badge {
        padding: 6px 12px !important;
        border-radius: 20px !important;
        font-size: 13px !important;
        font-weight: 500;
        text-transform: capitalize;
    }

    /* View Details Button */
    .view-details-btn {
        text-transform: none;
        letter-spacing: 0;
    }

    /* Responsive adjustments */
    @media (max-width: 960px) {
        .product-thumbnails {
            margin-bottom: 8px;
        }
        
        .order-card .v-card-text {
            padding: 16px !important;
        }
    }
</style>
