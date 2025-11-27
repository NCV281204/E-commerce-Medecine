<template>
    <Head title="Pay with QR" />
    <WebLayout>
        <v-container>
            <v-row>
                <v-col cols="12">
                    <h1 class="text-h4 mb-4">Complete Your Payment</h1>
                </v-col>
            </v-row>

            <v-row>
                <v-col cols="12" md="8">
                    <v-card class="mb-4" elevation="2" rounded="lg">
                        <v-toolbar color="primary" density="comfortable" flat>
                            <v-toolbar-title class="text-white">
                                <v-icon size="small" class="mr-2">mdi-qrcode</v-icon>
                                Pay with QR
                            </v-toolbar-title>
                            <v-spacer></v-spacer>
                            <v-chip :color="paymentStatusChip.color" variant="flat" class="text-white text-caption">
                                {{ paymentStatusChip.label }}
                            </v-chip>
                        </v-toolbar>

                        <v-card-text>
                            <v-row>
                                <v-col cols="12" md="6">
                                    <div class="qr-wrapper pa-4">
                                        <div v-if="qr?.data_uri" class="qr-image mb-3">
                                            <img :src="qr.data_uri" alt="Bakong QR Code" />
                                        </div>
                                        <div v-else class="qr-placeholder d-flex align-center justify-center">
                                            <v-progress-circular indeterminate color="primary"></v-progress-circular>
                                        </div>
                                        <p class="text-center text-caption mb-0">Scan with Bakong app to pay</p>
                                    </div>
                                </v-col>
                                <v-col cols="12" md="6">
                                    <div class="mb-4">
                                        <h3 class="text-subtitle-1 font-weight-bold mb-1">Order Reference</h3>
                                        <p class="mb-0 text-body-2 monospace">{{ order.transaction_id || order.payment_reference }}</p>
                                    </div>
                                    <div class="mb-4">
                                        <h3 class="text-subtitle-1 font-weight-bold mb-1">Amount Due</h3>
                                        <p class="text-h5 font-weight-bold text-primary">${{ formatPrice(order.total_amount) }}</p>
                                    </div>
                                    <div class="mb-4">
                                        <h3 class="text-subtitle-1 font-weight-bold mb-1">Instructions</h3>
                                        <ol class="instruction-list">
                                            <li>Open your Bakong mobile application.</li>
                                            <li>Choose <strong>Scan QR</strong> and point your camera at the code.</li>
                                            <li>Verify the amount and confirm the payment.</li>
                                        </ol>
                                    </div>
                                    <div class="mb-2 d-flex align-center" v-if="lastChecked">
                                        <v-icon size="small" color="grey" class="mr-1">mdi-clock-check-outline</v-icon>
                                        <span class="text-caption text-grey-darken-1">
                                            Last checked: {{ formatDateTime(lastChecked) }}
                                        </span>
                                    </div>
                                    <div class="d-flex align-center">
                                        <v-btn
                                            color="primary"
                                            :loading="checking"
                                            variant="elevated"
                                            prepend-icon="mdi-refresh"
                                            @click="checkStatus"
                                        >
                                            Check Status Now
                                        </v-btn>
                                        <v-tooltip activator="parent" location="bottom">
                                            Automatically checks every {{ pollInterval }} seconds
                                        </v-tooltip>
                                    </div>
                                    <v-alert
                                        v-if="errorMessage"
                                        type="error"
                                        variant="tonal"
                                        density="compact"
                                        class="mt-3"
                                    >
                                        {{ errorMessage }}
                                    </v-alert>
                                </v-col>
                            </v-row>
                        </v-card-text>
                    </v-card>

                    <v-card elevation="2" rounded="lg">
                        <v-card-title>
                            <v-icon start class="mr-2">mdi-information</v-icon>
                            What happens next?
                        </v-card-title>
                        <v-divider></v-divider>
                        <v-card-text class="text-body-2">
                            <p class="mb-2">
                                Once your payment is confirmed, we will move your order to processing and send you a confirmation email. You will be redirected automatically to the confirmation page.
                            </p>
                            <p class="mb-0">
                                If you encounter any issues, please contact our support team with your order reference.
                            </p>
                        </v-card-text>
                    </v-card>
                </v-col>

                <v-col cols="12" md="4">
                    <v-card>
                        <v-card-title>
                            <v-icon start class="mr-2">mdi-cart-outline</v-icon>
                            Order Summary
                        </v-card-title>
                        <v-divider></v-divider>
                        <v-list>
                            <v-list-item v-for="(item, index) in order.order_items" :key="index">
                                <template #prepend>
                                    <v-avatar size="40">
                                        <v-img :src="item.product.primary_image_url" cover></v-img>
                                    </v-avatar>
                                </template>
                                <v-list-item-title>{{ item.product.name }}</v-list-item-title>
                                <v-list-item-subtitle>
                                    Qty: {{ item.quantity }} × ${{ formatPrice(item.price) }}
                                </v-list-item-subtitle>
                                <template #append>
                                    <span class="text-body-2 font-weight-medium">
                                        ${{ formatPrice(item.price * item.quantity) }}
                                    </span>
                                </template>
                            </v-list-item>
                        </v-list>
                        <v-divider></v-divider>
                        <v-card-text>
                            <div class="d-flex justify-space-between mb-2">
                                <span>Subtotal:</span>
                                <span>${{ formatPrice(order.total_amount) }}</span>
                            </div>
                            <div class="d-flex justify-space-between text-h6 font-weight-bold">
                                <span>Total:</span>
                                <span>${{ formatPrice(order.total_amount) }}</span>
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
import { Head, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    order: Object,
    qr: Object,
    pollUrl: String,
    confirmationUrl: String,
    pollInterval: {
        type: Number,
        default: 20,
    },
});

const paymentStatus = ref(props.order.payment_status);
const orderStatus = ref(props.order.status);
const checking = ref(false);
const errorMessage = ref(null);
const lastChecked = ref(null);
const pollingHandle = ref(null);

const isPaid = computed(() => paymentStatus.value === 'paid');

const paymentStatusChip = computed(() => {
    switch (paymentStatus.value) {
        case 'paid':
            return { color: 'success', label: 'Payment received' };
        case 'failed':
            return { color: 'error', label: 'Payment failed' };
        default:
            return { color: 'warning', label: 'Awaiting payment' };
    }
});

const formatPrice = (price) => parseFloat(price).toFixed(2);

const formatDateTime = (dateTime) => {
    if (!dateTime) {
        return '';
    }
    const date = new Date(dateTime);
    return date.toLocaleString();
};

const checkStatus = async () => {
    if (!props.pollUrl || checking.value) {
        return;
    }

    checking.value = true;
    errorMessage.value = null;

    try {
        const response = await window.axios.get(props.pollUrl);
        const data = response.data;

        paymentStatus.value = data.payment_status;
        orderStatus.value = data.order_status;
        lastChecked.value = data.timestamp ?? new Date().toISOString();

        if (data.paid) {
            stopPolling();
            setTimeout(() => {
                router.visit(props.confirmationUrl);
            }, 1200);
        }
    } catch (error) {
        errorMessage.value =
            error?.response?.data?.message ||
            error?.message ||
            'Unable to check payment status. Please try again.';
    } finally {
        checking.value = false;
    }
};

const startPolling = () => {
    if (!props.pollUrl) {
        return;
    }

    stopPolling();
    pollingHandle.value = setInterval(checkStatus, (props.pollInterval || 20) * 1000);
    checkStatus();
};

const stopPolling = () => {
    if (pollingHandle.value) {
        clearInterval(pollingHandle.value);
        pollingHandle.value = null;
    }
};

onMounted(() => {
    if (!isPaid.value) {
        startPolling();
    }
});

onBeforeUnmount(() => {
    stopPolling();
});

</script>

<style scoped>
.qr-wrapper {
    border: 1px dashed rgba(0, 0, 0, 0.1);
    border-radius: 12px;
    text-align: center;
    background: rgba(59, 130, 246, 0.05);
}

.qr-image img {
    width: 100%;
    max-width: 260px;
    border-radius: 8px;
}

.qr-placeholder {
    height: 240px;
    border-radius: 8px;
    background: rgba(0, 0, 0, 0.03);
}

.instruction-list {
    padding-left: 18px;
    margin: 0;
}

.monospace {
    font-family: 'Fira Code', 'Courier New', monospace;
}
</style>

