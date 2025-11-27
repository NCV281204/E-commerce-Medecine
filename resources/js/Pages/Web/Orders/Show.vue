<template>
    <WebLayout>

        <Head :title="`Order #${order.uuid.slice(-8).toUpperCase()}`" />

        <v-container>
            <v-row>
                <v-col cols="12">
                    <!-- Back Button -->
                    <Link :href="route('orders.index')" class="text-decoration-none mb-6 d-block">
                    <v-btn variant="text" prepend-icon="mdi-arrow-left" color="primary">
                        Back to Orders
                    </v-btn>
                    </Link>

                    <!-- Order Header -->
                    <v-card class="mb-6 order-header-card" elevation="2" rounded="lg">
                        <v-card-text class="pa-6">
                            <v-row align="center" no-gutters>
                                <!-- Left: Order Info -->
                                <v-col cols="12" md="4" class="order-info-section">
                                    <div class="d-flex align-center">
                                        <div class="order-icon-wrapper">
                                            <v-icon size="x-large" color="primary" class="order-icon">mdi-shopping</v-icon>
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-h5 font-weight-bold mb-1 order-number">
                                                Order #{{ order.uuid.slice(-8).toUpperCase() }}
                                            </div>
                                            <div class="d-flex align-center text-caption text-grey-darken-1 order-date">
                                                <v-icon size="small" class="mr-1">mdi-calendar-clock</v-icon>
                                                {{ formatDate(order.created_at) }}
                                            </div>
                                        </div>
                                    </div>
                                </v-col>

                                <!-- Center: Status Info -->
                                <v-col cols="12" md="5" class="status-section">
                                    <div class="d-flex flex-wrap status-container">
                                        <!-- Order Status -->
                                        <div class="status-item mr-4 mb-2">
                                            <div class="text-caption text-grey-darken-1 mb-2 font-weight-medium">Order Status</div>
                                            <v-chip 
                                                :color="getOrderStatusColor(order.status)" 
                                                size="default"
                                                variant="flat"
                                                class="status-chip"
                                                :prepend-icon="getOrderStatusIcon(order.status)"
                                            >
                                                {{ formatOrderStatus(order.status) }}
                                            </v-chip>
                                        </div>

                                        <!-- Payment Status -->
                                        <div class="status-item">
                                            <div class="text-caption text-grey-darken-1 mb-2 font-weight-medium">Payment Status</div>
                                            <div class="d-flex align-center">
                                                <v-chip 
                                                    :color="getPaymentStatusColor(order.payment_status)" 
                                                    size="default"
                                                    variant="flat"
                                                    class="status-chip mr-2"
                                                    :prepend-icon="getPaymentStatusIcon(order.payment_status)"
                                                >
                                                    {{ formatPaymentStatus(order.payment_status) }}
                                                </v-chip>
                                                <v-btn 
                                                    size="small" 
                                                    color="primary" 
                                                    variant="elevated"
                                                    @click="showPaymentDialog = true"
                                                    prepend-icon="mdi-eye"
                                                    class="view-payment-btn"
                                                >
                                                    View Payment
                                                </v-btn>
                                            </div>
                                        </div>
                                    </div>
                                </v-col>

                                <!-- Right: Total Amount -->
                                <v-col cols="12" md="3" class="amount-section">
                                    <div class="text-right">
                                        <div class="text-caption text-grey-darken-1 mb-2 font-weight-medium">Total Amount</div>
                                        <div class="text-h4 font-weight-bold text-primary amount-value">
                                            ${{ formatCurrency(order.total_amount) }}
                                        </div>
                                    </div>
                                </v-col>
                            </v-row>
                        </v-card-text>
                    </v-card>
                </v-col>

                <!-- Order Progress -->
                <v-col cols="12">
                    <v-card class="mb-6">
                        <v-card-title>
                            <v-icon class="mr-2">mdi-truck-delivery</v-icon>
                            Order Progress
                        </v-card-title>
                        <v-divider></v-divider>
                        <v-card-text>
                            <v-stepper :value="getOrderStepValue(order.status)" class="elevation-0">
                                <v-stepper-header>
                                    <v-stepper-item value="1" title="Order Placed"
                                        :complete="['pending', 'processing', 'completed'].includes(order.status)"
                                        :color="getOrderStatusColor(order.status)">
                                    </v-stepper-item>

                                    <v-divider></v-divider>

                                    <v-stepper-item value="2" title="Processing"
                                        :complete="['processing', 'completed'].includes(order.status)"
                                        :color="getOrderStatusColor(order.status)">
                                    </v-stepper-item>

                                    <v-divider></v-divider>

                                    <v-stepper-item value="3" title="Completed" :complete="order.status === 'completed'"
                                        :color="getOrderStatusColor(order.status)">
                                    </v-stepper-item>
                                </v-stepper-header>
                            </v-stepper>
                        </v-card-text>
                    </v-card>
                </v-col>

                <!-- Order Items -->
                <v-col cols="12" md="8">
                    <v-card>
                        <v-card-title>
                            <v-icon class="mr-2">mdi-cart-outline</v-icon>
                            Order Items
                        </v-card-title>
                        <v-divider></v-divider>
                        <v-card-text>
                            <!-- Column Headers -->
                            <v-row class="mb-3 d-none d-md-flex px-3">
                                <v-col cols="3">
                                    <span class="text-subtitle-2 text-grey-darken-1 font-weight-medium">Product</span>
                                </v-col>
                                <v-col cols="2">
                                    <span class="text-subtitle-2 text-grey-darken-1 font-weight-medium">Price</span>
                                </v-col>
                                <v-col cols="2">
                                    <span class="text-subtitle-2 text-grey-darken-1 font-weight-medium">Quantity</span>
                                </v-col>
                                <v-col cols="5" class="text-right">
                                    <span class="text-subtitle-2 text-grey-darken-1 font-weight-medium">Subtotal</span>
                                </v-col>
                            </v-row>
                            <!-- Order Items List -->
                            <div v-for="item in order.order_items" :key="item.id">
                                <v-card class="mb-3 order-item-card" elevation="0" border>
                                    <v-card-text class="py-4">
                                        <v-row align="center">
                                            <v-col cols="12" md="3">
                                                <Link :href="route('products.show', { slug: item.product?.slug })" class="text-decoration-none">
                                                    <div class="d-flex align-center">
                                                        <v-img 
                                                            :src="item.product?.primary_image_url" 
                                                            width="80" 
                                                            height="80" 
                                                            cover 
                                                            class="rounded-lg mr-4"
                                                            style="border: 1px solid rgba(0,0,0,0.1);">
                                                        </v-img>
                                                        <div>
                                                            <div class="text-subtitle-1 font-weight-medium mb-1">{{ item.product?.name }}</div>
                                                            <div class="text-caption text-grey-darken-1">View Details</div>
                                                        </div>
                                                    </div>
                                                </Link>
                                            </v-col>

                                            <v-col cols="12" md="2" class="mt-2 mt-md-0">
                                                <div class="text-h6 font-weight-bold text-primary">${{ formatCurrency(item.price) }}</div>
                                            </v-col>

                                            <v-col cols="12" md="2" class="mt-2 mt-md-0">
                                                <div class="text-body-1 font-weight-medium">{{ item.quantity }}</div>
                                            </v-col>

                                            <v-col cols="12" md="5" class="mt-2 mt-md-0 text-right">
                                                <div class="text-h6 font-weight-bold">${{ formatCurrency(item.price * item.quantity) }}</div>
                                            </v-col>
                                        </v-row>
                                    </v-card-text>
                                </v-card>
                            </div>
                            <!-- Total Row -->
                            <v-divider class="my-4"></v-divider>
                            <div class="d-flex justify-space-between align-center px-3">
                                <div class="text-h6 font-weight-bold">Total:</div>
                                <div class="text-h6 font-weight-bold">${{ formatCurrency(order.total_amount) }}</div>
                            </div>
                        </v-card-text>
                    </v-card>
                </v-col>

                <!-- Order Information -->
                <v-col cols="12" md="4">
                    <!-- Shipping Information -->
                    <v-card class="mb-4">
                        <v-card-title>
                            <v-icon class="mr-2">mdi-map-marker</v-icon>
                            Shipping Address
                        </v-card-title>
                        <v-divider></v-divider>
                        <v-card-text>
                            <p class="white-space-pre-line mb-4">{{ order.shipping_address }}</p>

                            <div class="d-flex align-center">
                                <v-icon size="small" color="primary" class="mr-2">mdi-phone</v-icon>
                                <span>{{ order.phone }}</span>
                            </div>
                        </v-card-text>
                    </v-card>

                    <!-- Payment Information -->
                    <v-card>
                        <v-card-title>
                            <v-icon class="mr-2">mdi-credit-card</v-icon>
                            Payment Information
                        </v-card-title>
                        <v-divider></v-divider>
                        <v-card-text>
                            <div class="d-flex justify-space-between mb-4">
                                <span>Payment Method</span>
                                <span class="font-weight-medium">{{ formatPaymentMethod(order.payment_method) }}</span>
                            </div>
                            <div class="d-flex justify-space-between">
                                <span>Payment Status</span>
                                <v-chip :color="getPaymentStatusColor(order.payment_status)" size="small">
                                    {{ formatPaymentStatus(order.payment_status) }}
                                </v-chip>
                            </div>
                        </v-card-text>
                    </v-card>
                </v-col>
            </v-row>
        </v-container>

        <!-- Payment Details Dialog -->
        <v-dialog v-model="showPaymentDialog" max-width="700" scrollable>
            <v-card class="payment-details-dialog">
                <v-card-title class="d-flex align-center pa-4 bg-primary text-white">
                    <v-icon class="mr-2" color="white">mdi-credit-card-outline</v-icon>
                    <span class="text-h6 font-weight-bold">Payment Details</span>
                    <v-spacer></v-spacer>
                    <v-btn icon variant="text" color="white" @click="showPaymentDialog = false">
                        <v-icon>mdi-close</v-icon>
                    </v-btn>
                </v-card-title>
                
                <v-card-text class="pa-0">
                    <!-- Main Payment Information -->
                    <div class="pa-6">
                        <v-row>
                            <!-- Payment Method -->
                            <v-col cols="12" md="6">
                                <div class="payment-info-item">
                                    <div class="d-flex align-center mb-2">
                                        <v-icon size="small" color="primary" class="mr-2">mdi-wallet-outline</v-icon>
                                        <span class="text-caption text-grey-darken-1 font-weight-medium">Payment Method</span>
                                    </div>
                                    <div class="text-body-1 font-weight-bold">{{ formatPaymentMethod(order.payment_method) }}</div>
                                </div>
                            </v-col>

                            <!-- Payment Status -->
                            <v-col cols="12" md="6">
                                <div class="payment-info-item">
                                    <div class="d-flex align-center mb-2">
                                        <v-icon size="small" color="primary" class="mr-2">mdi-information-outline</v-icon>
                                        <span class="text-caption text-grey-darken-1 font-weight-medium">Payment Status</span>
                                    </div>
                                    <v-chip 
                                        :color="getPaymentStatusColor(order.payment_status)" 
                                        size="small"
                                        variant="flat"
                                        class="font-weight-medium"
                                    >
                                        <v-icon start size="small">{{ getPaymentStatusIcon(order.payment_status) }}</v-icon>
                                        {{ formatPaymentStatus(order.payment_status) }}
                                    </v-chip>
                                </div>
                            </v-col>

                            <!-- Total Amount -->
                            <v-col cols="12">
                                <v-card variant="outlined" color="primary" class="mb-4">
                                    <v-card-text class="pa-4">
                                        <div class="d-flex align-center justify-space-between">
                                            <div class="d-flex align-center">
                                                <v-icon size="large" color="primary" class="mr-3">mdi-currency-usd</v-icon>
                                                <div>
                                                    <div class="text-caption text-grey-darken-1 mb-1">Total Amount</div>
                                                    <div class="text-h5 font-weight-bold text-primary">${{ formatCurrency(order.total_amount) }}</div>
                                                </div>
                                            </div>
                                        </div>
                                    </v-card-text>
                                </v-card>
                            </v-col>
                        </v-row>

                        <v-divider class="my-4"></v-divider>

                        <!-- Order Tracking -->
                        <div class="mb-4">
                            <div class="text-subtitle-2 font-weight-bold mb-3 d-flex align-center">
                                <v-icon size="small" color="primary" class="mr-2">mdi-truck-delivery</v-icon>
                                Order Tracking
                            </div>
                            
                            <v-card variant="outlined" color="primary" class="mb-2">
                                <v-card-text class="pa-4">
                                    <div class="mb-3">
                                        <div class="d-flex align-center justify-space-between mb-2">
                                            <span class="text-caption text-grey-darken-1">Current Status</span>
                                            <v-chip 
                                                :color="getOrderStatusColor(order.status)" 
                                                size="small"
                                                variant="flat"
                                                class="font-weight-medium"
                                            >
                                                <v-icon start size="small">{{ getOrderStatusIcon(order.status) }}</v-icon>
                                                {{ formatOrderStatus(order.status) }}
                                            </v-chip>
                                        </div>
                                        
                                        <div class="d-flex align-center justify-space-between">
                                            <span class="text-caption text-grey-darken-1">Order Date</span>
                                            <span class="text-body-2 font-weight-medium">{{ formatDate(order.created_at) }}</span>
                                        </div>
                                    </div>
                                    
                                    <v-divider class="my-3"></v-divider>
                                    
                                    <!-- Order Progress Stepper -->
                                    <div class="order-tracking-stepper">
                                        <div class="custom-stepper">
                                            <!-- Order Placed -->
                                            <div class="stepper-step" :class="{ 'active': ['pending', 'processing', 'completed'].includes(order.status), 'completed': ['processing', 'completed'].includes(order.status) }">
                                                <div class="step-icon-wrapper">
                                                    <div class="step-icon">
                                                        <v-icon color="white">mdi-cart</v-icon>
                                                    </div>
                                                </div>
                                                <div class="step-label">Order Placed</div>
                                            </div>

                                            <!-- Connector 1 -->
                                            <div class="step-connector" :class="{ 'active': ['processing', 'completed'].includes(order.status) }"></div>

                                            <!-- Processing -->
                                            <div class="stepper-step" :class="{ 'active': ['processing', 'completed'].includes(order.status), 'completed': order.status === 'completed' }">
                                                <div class="step-icon-wrapper">
                                                    <div class="step-icon">
                                                        <v-icon color="white">mdi-cog</v-icon>
                                                    </div>
                                                </div>
                                                <div class="step-label">Processing</div>
                                            </div>

                                            <!-- Connector 2 -->
                                            <div class="step-connector" :class="{ 'active': order.status === 'completed' }"></div>

                                            <!-- Completed -->
                                            <div class="stepper-step" :class="{ 'active': order.status === 'completed', 'completed': order.status === 'completed' }">
                                                <div class="step-icon-wrapper">
                                                    <div class="step-icon">
                                                        <v-icon color="white">mdi-check-circle</v-icon>
                                                    </div>
                                                </div>
                                                <div class="step-label">Completed</div>
                                            </div>
                                        </div>
                                    </div>
                                </v-card-text>
                            </v-card>
                        </div>

                        <v-divider class="my-4"></v-divider>

                        <!-- QR Code Payment Details -->
                        <template v-if="order.payment_method === 'bank_transfer'">
                            <v-divider class="my-4"></v-divider>
                            
                            <div class="text-subtitle-2 font-weight-bold mb-3 d-flex align-center">
                                <v-icon size="small" color="primary" class="mr-2">mdi-qrcode</v-icon>
                                QR Code Payment Information
                            </div>
                            
                            <v-card variant="outlined" color="primary" class="mb-4">
                                <v-card-text class="pa-4">
                                    <!-- QR Code Display (when payment is pending) -->
                                    <div v-if="order.payment_status === 'pending' && qrDataUri" class="mb-4">
                                        <div class="text-center">
                                            <div class="qr-code-wrapper mb-3">
                                                <img :src="qrDataUri" alt="Bakong QR Code" class="qr-code-image" />
                                            </div>
                                            <div class="mb-3">
                                                <p class="text-body-2 font-weight-medium mb-2">
                                                    <v-icon size="small" color="primary" class="mr-1">mdi-qrcode-scan</v-icon>
                                                    How to Pay:
                                                </p>
                                                <ol class="text-body-2 text-left payment-instructions">
                                                    <li>Open your Bakong mobile app</li>
                                                    <li>Tap on "Scan QR" or the QR scanner icon</li>
                                                    <li>Point your camera at this QR code</li>
                                                    <li>Confirm the payment amount and complete the transaction</li>
                                                </ol>
                                            </div>
                                            <v-btn 
                                                color="primary" 
                                                variant="elevated"
                                                size="default"
                                                :loading="checkingPayment"
                                                @click="checkPaymentStatus"
                                                prepend-icon="mdi-refresh"
                                                class="mb-2"
                                            >
                                                Check Payment Status
                                            </v-btn>
                                            <p class="text-caption text-grey-darken-1 mb-0">
                                                <v-icon size="small" class="mr-1">mdi-information</v-icon>
                                                Payment status is checked automatically every 20 seconds
                                            </p>
                                        </div>
                                        <v-divider class="my-4"></v-divider>
                                    </div>

                                    <!-- MD5 Hash -->
                                    <div v-if="order.bakong_md5" class="mb-4">
                                        <div class="d-flex align-center justify-space-between mb-2">
                                            <div class="d-flex align-center">
                                                <v-icon size="small" color="primary" class="mr-2">mdi-key</v-icon>
                                                <span class="text-caption text-grey-darken-1 font-weight-medium">MD5 Hash</span>
                                            </div>
                                            <v-btn 
                                                size="small" 
                                                variant="elevated" 
                                                color="primary"
                                                @click="copyToClipboard(order.bakong_md5, 'MD5 Hash')"
                                                prepend-icon="mdi-content-copy"
                                            >
                                                Copy MD5
                                            </v-btn>
                                        </div>
                                        <v-card variant="tonal" color="grey-lighten-4" class="pa-3">
                                            <code class="md5-hash">{{ order.bakong_md5 }}</code>
                                        </v-card>
                                    </div>

                                    <!-- Payment Timeline -->
                                    <v-timeline density="compact" side="end" class="mt-4">
                                        <!-- Paid At -->
                                        <v-timeline-item
                                            v-if="order.bakong_paid_at"
                                            dot-color="success"
                                            size="small"
                                        >
                                            <div class="d-flex align-center">
                                                <v-icon size="small" color="success" class="mr-2">mdi-check-circle</v-icon>
                                                <div>
                                                    <div class="text-caption text-grey-darken-1">Payment Confirmed</div>
                                                    <div class="text-body-2 font-weight-medium">{{ formatDate(order.bakong_paid_at) }}</div>
                                                </div>
                                            </div>
                                        </v-timeline-item>

                                        <!-- Last Checked -->
                                        <v-timeline-item
                                            v-if="order.payment_meta && order.payment_meta.bakong && order.payment_meta.bakong.last_checked_at"
                                            dot-color="info"
                                            size="small"
                                        >
                                            <div class="d-flex align-center">
                                                <v-icon size="small" color="info" class="mr-2">mdi-clock-outline</v-icon>
                                                <div>
                                                    <div class="text-caption text-grey-darken-1">Last Checked</div>
                                                    <div class="text-body-2 font-weight-medium">{{ formatDate(order.payment_meta.bakong.last_checked_at) }}</div>
                                                </div>
                                            </div>
                                        </v-timeline-item>
                                    </v-timeline>
                                </v-card-text>
                            </v-card>
                        </template>

                        <!-- Payment Method Specific Info -->
                        <template v-if="order.payment_method === 'cash'">
                            <v-divider class="my-4"></v-divider>
                            <v-alert type="info" variant="tonal" density="comfortable" class="mb-0">
                                <template v-slot:prepend>
                                    <v-icon>mdi-cash-multiple</v-icon>
                                </template>
                                <div class="font-weight-medium mb-1">Cash on Delivery</div>
                                <div class="text-body-2">Payment will be collected upon delivery of your order.</div>
                            </v-alert>
                        </template>

                        <template v-if="order.payment_method === 'card'">
                            <v-divider class="my-4"></v-divider>
                            <v-alert type="success" variant="tonal" density="comfortable" class="mb-0">
                                <template v-slot:prepend>
                                    <v-icon>mdi-credit-card</v-icon>
                                </template>
                                <div class="font-weight-medium mb-1">Card Payment</div>
                                <div class="text-body-2">Payment has been processed via credit/debit card.</div>
                            </v-alert>
                        </template>
                    </div>
                </v-card-text>
                
                <v-divider></v-divider>
                <v-card-actions class="pa-4">
                    <v-spacer></v-spacer>
                    <v-btn 
                        color="primary" 
                        variant="elevated" 
                        size="large"
                        @click="showPaymentDialog = false"
                        prepend-icon="mdi-check"
                    >
                        Close
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Copy Success Snackbar -->
        <v-snackbar 
            v-model="showCopySnackbar" 
            :timeout="2000" 
            color="success" 
            location="top"
        >
            <div class="d-flex align-center">
                <v-icon class="mr-2">mdi-check-circle</v-icon>
                {{ copyMessage }}
            </div>
            <template v-slot:actions>
                <v-btn variant="text" @click="showCopySnackbar = false">
                    <v-icon>mdi-close</v-icon>
                </v-btn>
            </template>
        </v-snackbar>
    </WebLayout>
</template>

<script setup>
    import WebLayout from '@/Layouts/WebLayout.vue';
    import { Head, Link, router } from '@inertiajs/vue3';
    import { ref, onMounted, onBeforeUnmount, watch } from 'vue';
    import axios from 'axios';

    const props = defineProps({
        order: Object,
        qrDataUri: String,
    });

    const showPaymentDialog = ref(false);
    const showCopySnackbar = ref(false);
    const copyMessage = ref('');
    const checkingPayment = ref(false);
    const paymentPollInterval = ref(null);

    // Format currency
    function formatCurrency(amount) {
        return parseFloat(amount).toFixed(2);
    }

    // Format date
    function formatDate(dateString) {
        const options = { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' };
        return new Date(dateString).toLocaleDateString(undefined, options);
    }

    // Format order status
    function formatOrderStatus(status) {
        return status.charAt(0).toUpperCase() + status.slice(1);
    }

    // Format payment status
    function formatPaymentStatus(status) {
        return status.charAt(0).toUpperCase() + status.slice(1);
    }

    // Format payment method
    function formatPaymentMethod(method) {
        switch (method) {
            case 'cash': return 'Cash on Delivery';
            case 'card': return 'Credit/Debit Card';
            case 'bank_transfer': return 'Pay with QR';
            default: return method;
        }
    }

    // Get order status color
    function getOrderStatusColor(status) {
        switch (status) {
            case 'pending': return 'warning';
            case 'processing': return 'info';
            case 'completed': return 'success';
            case 'cancelled': return 'error';
            default: return 'grey';
        }
    }

    // Get payment status color
    function getPaymentStatusColor(status) {
        switch (status) {
            case 'paid': return 'success';
            case 'pending': return 'warning';
            case 'unpaid': return 'grey';
            case 'failed': return 'error';
            default: return 'grey';
        }
    }

    // Get payment status icon
    function getPaymentStatusIcon(status) {
        switch (status) {
            case 'paid': return 'mdi-check-circle';
            case 'pending': return 'mdi-clock-outline';
            case 'unpaid': return 'mdi-alert-circle';
            case 'failed': return 'mdi-close-circle';
            default: return 'mdi-help-circle';
        }
    }

    // Get order status icon
    function getOrderStatusIcon(status) {
        switch (status) {
            case 'pending': return 'mdi-clock-outline';
            case 'processing': return 'mdi-cog';
            case 'completed': return 'mdi-check-circle';
            case 'cancelled': return 'mdi-close-circle';
            default: return 'mdi-help-circle';
        }
    }

    // Get order stepper value
    function getOrderStepValue(status) {
        switch (status) {
            case 'pending': return '1';
            case 'processing': return '2';
            case 'completed': return '3';
            case 'cancelled': return '1'; // Stay at step 1 for cancelled orders
            default: return '1';
        }
    }

    // Copy to clipboard with feedback
    async function copyToClipboard(text, label = 'Text') {
        try {
            await navigator.clipboard.writeText(text);
            copyMessage.value = `${label} copied to clipboard!`;
            showCopySnackbar.value = true;
        } catch (err) {
            console.error('Failed to copy:', err);
            copyMessage.value = 'Failed to copy. Please try again.';
            showCopySnackbar.value = true;
        }
    }

    // Check payment status automatically
    async function checkPaymentStatus() {
        if (checkingPayment.value || props.order.payment_method !== 'bank_transfer' || props.order.payment_status === 'paid') {
            return;
        }
        
        checkingPayment.value = true;
        
        try {
            const response = await axios.get(route('checkout.bank-transfer.status', props.order.uuid));
            
            if (response.data.paid) {
                // Payment confirmed, stop polling and reload
                stopPaymentPolling();
                router.reload({
                    only: ['order', 'qrDataUri'],
                    preserveScroll: true,
                    onSuccess: () => {
                        copyMessage.value = 'Payment confirmed! Your order is being processed.';
                        showCopySnackbar.value = true;
                    }
                });
            } else {
                // Payment still pending, just update last checked time
                // The page will reload on next poll if needed
            }
        } catch (error) {
            console.error('Error checking payment:', error);
            // Don't show error to user on automatic checks, only log it
        } finally {
            checkingPayment.value = false;
        }
    }

    // Start automatic payment polling
    function startPaymentPolling() {
        // Only poll if payment is pending and dialog is open
        if (props.order.payment_status === 'pending' && 
            props.order.payment_method === 'bank_transfer' && 
            showPaymentDialog.value) {
            
            // Check immediately
            checkPaymentStatus();
            
            // Then check every 20 seconds
            paymentPollInterval.value = setInterval(() => {
                if (showPaymentDialog.value && props.order.payment_status === 'pending') {
                    checkPaymentStatus();
                } else {
                    stopPaymentPolling();
                }
            }, 20000); // 20 seconds
        }
    }

    // Stop payment polling
    function stopPaymentPolling() {
        if (paymentPollInterval.value) {
            clearInterval(paymentPollInterval.value);
            paymentPollInterval.value = null;
        }
    }

    // Watch for dialog open/close and payment status changes
    watch(showPaymentDialog, (isOpen) => {
        if (isOpen && props.order.payment_status === 'pending' && props.order.payment_method === 'bank_transfer') {
            startPaymentPolling();
        } else {
            stopPaymentPolling();
        }
    });

    // Cleanup on unmount
    onBeforeUnmount(() => {
        stopPaymentPolling();
    });
</script>

<style scoped>
    .white-space-pre-line {
        white-space: pre-line;
    }

    .order-item-card {
        transition: all 0.3s ease;
    }

    .order-item-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08) !important;
    }

    .font-monospace {
        font-family: 'Courier New', Courier, monospace;
    }

    /* Order Header Card Styles */
    .order-header-card {
        border: 1px solid rgba(var(--v-border-color), 0.12);
        overflow: hidden;
    }

    /* Order Icon */
    .order-icon-wrapper {
        width: 64px;
        height: 64px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, 
            rgba(var(--v-theme-primary), 0.1) 0%, 
            rgba(var(--v-theme-primary), 0.05) 100%);
        border-radius: 16px;
    }

    /* Order Number */
    .order-number {
        background: linear-gradient(135deg, 
            rgb(var(--v-theme-on-surface)) 0%, 
            rgba(var(--v-theme-on-surface), 0.8) 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    /* Status Section */
    .status-section {
        padding: 0 16px;
    }

    .status-container {
        gap: 16px;
    }

    .status-item {
        min-width: 140px;
    }

    .status-chip {
        font-weight: 600;
        letter-spacing: 0.5px;
    }

    /* View Payment Button */
    .view-payment-btn {
        font-weight: 600;
        letter-spacing: 0.5px;
    }

    /* Amount Section */
    .amount-section {
        padding-left: 16px;
        border-left: 2px solid rgba(var(--v-border-color), 0.12);
    }

    .amount-value {
        background: linear-gradient(135deg, 
            rgb(var(--v-theme-primary)) 0%, 
            rgba(var(--v-theme-primary), 0.8) 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    /* Responsive adjustments */
    @media (max-width: 960px) {
        .status-section {
            padding: 16px 0 0 0;
            margin-top: 16px;
            border-top: 2px solid rgba(var(--v-border-color), 0.12);
            border-left: none;
        }

        .amount-section {
            padding: 16px 0 0 0;
            margin-top: 16px;
            border-left: none;
            border-top: 2px solid rgba(var(--v-border-color), 0.12);
            text-align: left !important;
        }

        .order-info-section {
            margin-bottom: 16px;
        }
    }

    .payment-details-dialog {
        border-radius: 12px;
    }

    .payment-info-item {
        padding: 8px 0;
    }

    .reference-card {
        transition: all 0.2s ease;
    }

    .reference-card:hover {
        border-color: rgb(var(--v-theme-primary)) !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .reference-code {
        font-family: 'Courier New', Courier, monospace;
        font-size: 0.875rem;
        background-color: rgba(var(--v-theme-surface-variant), 0.5);
        padding: 4px 8px;
        border-radius: 4px;
        flex: 1;
        word-break: break-all;
        color: rgb(var(--v-theme-on-surface));
    }

    .md5-hash {
        font-family: 'Courier New', Courier, monospace;
        font-size: 0.875rem;
        word-break: break-all;
        color: rgb(var(--v-theme-on-surface));
        display: block;
        line-height: 1.6;
    }

    code {
        font-family: 'Courier New', Courier, monospace;
    }

    /* QR Code Styles */
    .qr-code-wrapper {
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 16px;
        background-color: white;
        border-radius: 8px;
        border: 2px solid rgba(var(--v-theme-primary), 0.2);
    }

    .qr-code-image {
        max-width: 250px;
        width: 100%;
        height: auto;
        display: block;
    }

    .order-tracking-stepper {
        margin-top: 8px;
    }

    /* Custom Stepper Styles */
    .custom-stepper {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        padding: 12px 0;
        position: relative;
    }

    .stepper-step {
        flex: 1 1 0;
        min-width: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
        z-index: 2;
    }

    .step-icon-wrapper {
        margin-bottom: 8px;
        position: relative;
    }

    .step-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: rgba(var(--v-theme-primary), 0.2);
        border: none;
    }

    .stepper-step.active .step-icon,
    .stepper-step.completed .step-icon {
        background-color: rgb(var(--v-theme-primary));
    }

    .step-icon :deep(.v-icon) {
        font-size: 20px !important;
    }

    .step-label {
        font-size: 0.8125rem;
        font-weight: 500;
        color: rgba(var(--v-theme-on-surface), 0.4);
        text-align: center;
        margin-top: 0;
        white-space: nowrap;
    }

    .stepper-step.active .step-label,
    .stepper-step.completed .step-label {
        color: rgb(var(--v-theme-primary));
        font-weight: 600;
    }

    .step-connector {
        flex: 1;
        height: 2px;
        margin: 0 8px;
        margin-top: -28px;
        background-color: rgba(var(--v-theme-primary), 0.2);
        position: relative;
        z-index: 1;
        min-width: 0;
    }

    .step-connector.active {
        background-color: rgb(var(--v-theme-primary));
    }

    /* Responsive */
    @media (max-width: 600px) {
        .custom-stepper {
            padding: 8px 0;
        }

        .step-icon {
            width: 36px;
            height: 36px;
        }

        .step-icon :deep(.v-icon) {
            font-size: 18px !important;
        }

        .step-label {
            font-size: 0.75rem;
        }

        .step-connector {
            margin: 0 4px;
            margin-top: -24px;
        }
    }
</style>
