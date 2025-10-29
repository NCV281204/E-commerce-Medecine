<template>

    <Head title="About Us - Meet Heng (Cambodia) Ltd" />

    <WebLayout>
        <v-container class="py-10">
            <v-row>
                <v-col cols="12">
                    <h1 class="text-h3 font-weight-bold mb-6">About Meet Heng (Cambodia) Ltd</h1>
                </v-col>
            </v-row>

            <v-row>
                <v-col cols="12" md="6">
                    <v-img :src="aboutUsImage" height="400" cover class="rounded-lg"></v-img>
                </v-col>
                <v-col cols="12" md="6">
                    <h2 class="text-h5 mb-4">Our Story</h2>
                    <p class="text-body-1 mb-4">
                        MEET HENG (Cambodia), Ltd  is a full service provider for the healthcare industry and for companies that take an interest in making their products available in Cambodia either ethical pharmaceuticals or OTC.
                        We are offering distribution and market expansion services for Pharmaceuticals. At MEET HENG we combine extensive local market knowledge with international professionalism and highest ethical standards.
                        We support the entire go-to-market process from product registration, launch preparation to sales & distribution.
                        We strive to expand our product portfolio in a number of therapeutic areas where we feel a high medical need prevails in Cambodia. If you are interested to find out how MEET HENG can help you in accessing an increasingly attractive healthcare market.
                    </p>
                    <p class="text-body-1 mb-4">
                        Our mission is simple: to provide high-quality  products at competitive prices with
                        exceptional customer service. 
                    </p>
                    <p class="text-body-1">
                        At Meet Heng, we're not just selling products - we're building a community 
                        who share our passion for innovation and excellence.
                    </p>
                </v-col>
            </v-row>

            <v-row class="mt-12">
                <v-col cols="12">
                    <h2 class="text-h4 font-weight-bold mb-6">Our Values</h2>
                </v-col>
            </v-row>

            <v-row>
                <v-col cols="12" md="4">
                    <v-card height="100%" class="pa-4">
                        <v-icon size="large" color="primary" class="mb-4">mdi-star-circle</v-icon>
                        <h3 class="text-h6 mb-2">Quality</h3>
                        <p class="text-body-2">
                            We strive to expand our product portfolio in a number of therapeutic areas where we feel a high medical need prevails in Cambodia. If you are interested to find out how MEET HENG can help you in accessing an increasingly attractive healthcare market,
                        </p>
                    </v-card>
                </v-col>

                <v-col cols="12" md="4">
                    <v-card height="100%" class="pa-4">
                        <v-icon size="large" color="primary" class="mb-4">mdi-shield-check</v-icon>
                        <h3 class="text-h6 mb-2">Trust</h3>
                        <p class="text-body-2">
                            Trust is the foundation of our business. We provide transparent information about
                            our products, honest pricing, and reliable customer support. Your satisfaction is
                            our top priority.
                        </p>
                    </v-card>
                </v-col>

                <v-col cols="12" md="4">
                    <v-card height="100%" class="pa-4">
                        <v-icon size="large" color="primary" class="mb-4">mdi-lightbulb-on</v-icon>
                        <h3 class="text-h6 mb-2">Innovation</h3>
                        <p class="text-body-2">
                            We constantly stay ahead of Medicine, bringing the latest innovations to our
                            customers. We embrace change and are always looking for new ways to improve
                            both our product offerings.
                        </p>
                    </v-card>
                </v-col>
            </v-row>

            <v-row class="mt-12">
                <v-col cols="12">
                    <h2 class="text-h4 font-weight-bold mb-6">Our Team</h2>
                    <p class="text-body-1 mb-8">
                        Our dedicated team of  enthusiasts, customer service specialists, and logistics
                        experts work together to deliver an exceptional shopping experience. We're united by
                        our passion for Medicine and our commitment to customer satisfaction.
                    </p>
                </v-col>
            </v-row>

            <v-row>
                <v-col cols="12" sm="6" md="3">
                    <v-card class="text-center pa-4">
                        <v-avatar size="100" class="mb-4">
                            <v-img :src="teamImages.ceo" cover></v-img>
                        </v-avatar>
                        <h3 class="text-h6">{{ teamNames.ceo }}</h3>
                        <p class="text-subtitle-1 text-grey">{{ teamPositions.ceo }}</p>
                    </v-card>
                </v-col>

                <v-col cols="12" sm="6" md="3">
                    <v-card class="text-center pa-4">
                        <v-avatar size="100" class="mb-4">
                            <v-img :src="teamImages.cto" cover></v-img>
                        </v-avatar>
                        <h3 class="text-h6">{{ teamNames.cto }}</h3>
                        <p class="text-subtitle-1 text-grey">{{ teamPositions.cto }}</p>
                    </v-card>
                </v-col>

                <v-col cols="12" sm="6" md="3">
                    <v-card class="text-center pa-4">
                        <v-avatar size="100" class="mb-4">
                            <v-img :src="teamImages.marketing" cover></v-img>
                        </v-avatar>
                        <h3 class="text-h6">{{ teamNames.marketing }}</h3>
                        <p class="text-subtitle-1 text-grey">{{ teamPositions.marketing }}</p>
                    </v-card>
                </v-col>

                <v-col cols="12" sm="6" md="3">
                    <v-card class="text-center pa-4">
                        <v-avatar size="100" class="mb-4">
                            <v-img :src="teamImages.support" cover></v-img>
                        </v-avatar>
                        <h3 class="text-h6">{{ teamNames.support }}</h3>
                        <p class="text-subtitle-1 text-grey">{{ teamPositions.support }}</p>
                    </v-card>
                </v-col>
            </v-row>
        </v-container>
    </WebLayout>
</template>

<script setup>
    import { Head } from '@inertiajs/vue3';
    import WebLayout from '@/Layouts/WebLayout.vue';

    // Define props with defaults in case the controller doesn't provide them
    const props = defineProps({
        aboutUsImage: {
            type: String,
            default: '/storage/settings/about-us.jpg'
        },
        teamImages: {
            type: Object,
            default: () => ({
                ceo: '/storage/settings/team-ceo.jpg',
                cto: '/storage/settings/team-cto.jpg',
                marketing: '/storage/settings/team-marketing.jpg',
                support: '/storage/settings/team-support.jpg'
            })
        },
        teamNames: {
            type: Object,
            default: () => ({
                ceo: 'Heng Vicheth',
                cto: 'Chrung Kimchheang',
                marketing: 'Leang Seda',
                support: 'Meang Sreyleap'
            })
        },
        teamPositions: {
            type: Object,
            default: () => ({
                ceo: 'Managing Director',
                cto: 'HR',
                marketing: 'Marketing Managers',
                support: 'Sales Managers'
            })
        }
    });
</script>
