<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PublicHeader from '@/components/PublicHeader.vue';

defineProps<{
    title: string;
}>();

const year = new Date().getFullYear();

const page = usePage<{
    name: string;
    settings: {
        legal_name?: string | null;
        legal_address?: string | null;
        legal_phone?: string | null;
        commercial_registration?: string | null;
        ecommerce_license?: string | null;
        support_email?: string | null;
    };
}>();

const settings = computed(() => page.props.settings);
const sellerName = computed(
    () => settings.value.legal_name || page.props.name,
);
</script>

<template>
    <Head :title="'Terms of Service — ' + $page.props.name" />

    <div class="min-h-screen bg-background text-foreground">
        <PublicHeader />

        <main class="mx-auto w-full max-w-6xl px-6 py-12">
            <div class="mx-auto max-w-3xl">
                <h1
                    class="mb-8 text-4xl font-semibold tracking-tight text-balance"
                >
                    {{ title }}
                </h1>

                <div class="prose max-w-none space-y-4 text-base">
                    <p>
                        These terms govern your use of
                        <a
                            href="https://onenetly.com"
                            class="underline underline-offset-4"
                            >onenetly.com</a
                        >
                        and the {{ $page.props.name }} service. Please read
                        them together with our
                        <Link
                            href="/privacy"
                            class="underline underline-offset-4"
                            >Privacy Policy</Link
                        >
                        and
                        <Link
                            href="/refunds"
                            class="underline underline-offset-4"
                            >Refund and Cancellation Policy</Link
                        >.
                    </p>

                    <div class="rounded-lg border bg-muted/20 p-5 text-sm">
                        <h2 class="text-base font-medium">Seller information</h2>
                        <ul class="mt-3 space-y-1 text-muted-foreground">
                            <li>
                                <span class="font-medium text-foreground"
                                    >Business name:</span
                                >
                                {{ sellerName }}
                            </li>
                            <li v-if="settings.legal_address">
                                <span class="font-medium text-foreground"
                                    >Registered address:</span
                                >
                                {{ settings.legal_address }}
                            </li>
                            <li v-if="settings.legal_phone">
                                <span class="font-medium text-foreground"
                                    >Customer service phone:</span
                                >
                                {{ settings.legal_phone }}
                            </li>
                            <li v-if="settings.support_email">
                                <span class="font-medium text-foreground"
                                    >Email:</span
                                >
                                {{ settings.support_email }}
                            </li>
                            <li v-if="settings.commercial_registration">
                                <span class="font-medium text-foreground"
                                    >Commercial registration:</span
                                >
                                {{ settings.commercial_registration }}
                            </li>
                            <li v-if="settings.ecommerce_license">
                                <span class="font-medium text-foreground"
                                    >E-commerce licence:</span
                                >
                                {{ settings.ecommerce_license }}
                            </li>
                        </ul>
                    </div>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        1. Your statutory rights
                    </h2>
                    <p>
                        Nothing in these terms limits rights you have under
                        Qatari law, including Law No. 8 of 2008 on Consumer
                        Protection and Law No. 16 of 2010 on Electronic Commerce
                        and Transactions. Where a term of these terms conflicts
                        with a mandatory legal right, the law prevails.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        2. The service
                    </h2>
                    <p>
                        {{ $page.props.name }} is a software service for
                        restaurants and small businesses. It provides hosted
                        bio and menu pages, online ordering and reservation
                        pages, messaging automations, click analytics, link
                        management, widgets and related tools. The features
                        included in each plan are shown on the
                        <Link
                            href="/pricing"
                            class="underline underline-offset-4"
                            >pricing page</Link
                        >
                        at the time of your order.
                    </p>
                    <p>
                        Restaurants and other businesses using the service are
                        independent of us. They are responsible for their own
                        licences (including commercial registration, food
                        premises registration and municipality permits), their
                        menu and prices, the accuracy of their content, and the
                        preparation, sale and delivery of their products. We
                        provide software only and are not a restaurant, food
                        business, delivery company or payment institution.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        3. Plans, trials and prices
                    </h2>
                    <ul class="list-disc space-y-1 pl-5 text-sm">
                        <li>
                            Starter is free. Plus and Pro are paid plans billed
                            monthly or yearly.
                        </li>
                        <li>
                            Prices are shown in US dollars (USD) and are the
                            total price of the plan for the billing period you
                            choose. No Qatari VAT is added while VAT is not in
                            force; if a tax becomes payable, it is shown before
                            you pay.
                        </li>
                        <li>
                            Plus and Pro include a 7-day free trial, once per
                            account and without a card. The trial ends
                            automatically and does not convert into a paid plan
                            by itself.
                        </li>
                        <li>
                            Paid plans do not renew automatically. Access ends
                            at the end of the period you paid for unless you
                            place a new order.
                        </li>
                        <li>
                            We may change plan features or prices. A change
                            never affects an order you have already paid for.
                        </li>
                    </ul>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        4. Placing an order
                    </h2>
                    <p>
                        To buy a plan: sign in, choose a plan and billing period
                        on the pricing page, enter a coupon code if you have
                        one, and select checkout. We then show you the plan,
                        billing period, discount and total, and you confirm the
                        order by signing in to PayPal. You can review and
                        correct your order in PayPal before paying. We send an
                        acknowledgement to your account email and show the
                        order on the confirmation page.
                    </p>
                    <p>
                        Coupons are subject to their own conditions (discount,
                        expiry and maximum uses), apply to one order and have no
                        cash value. We may withdraw a coupon at any time before
                        an order is completed. If a payment fails or we suspect
                        fraud, we may decline the order; you are not charged for
                        a declined order.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        5. Payment and activation
                    </h2>
                    <p>
                        Payment is collected by PayPal to the account shown at
                        checkout. PayPal may convert your currency and apply its
                        own fees under its user agreement. Your plan activates
                        automatically when PayPal confirms the payment, usually
                        within a minute; it does not need manual review. If a
                        coupon reduces the price to zero, the plan activates
                        immediately without a payment.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        6. Cancelling an order and refunds
                    </h2>
                    <p>
                        Under Article 57 of Law No. 16 of 2010 you may cancel an
                        order made electronically within three days of the
                        contract if we have not fully performed the service in
                        that time and you have not used it or received any
                        benefit from it. Because your plan activates
                        immediately, once you use the paid features the
                        statutory cancellation right no longer applies.
                    </p>
                    <p>
                        If the service is not as described or is defective, we
                        will correct it or refund the affected amount, as
                        required by Law No. 8 of 2008. Duplicate or
                        unauthorised charges are refunded. The full rules,
                        including how to request a refund, are in our
                        <Link
                            href="/refunds"
                            class="underline underline-offset-4"
                            >Refund and Cancellation Policy</Link
                        >.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        7. Your account
                    </h2>
                    <p>
                        You must give accurate account information, keep your
                        password secure and tell us promptly about unauthorised
                        use. You are responsible for activity under your account
                        and for the users you invite. Accounts are for
                        businesses and professionals; they are not intended for
                        children.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        8. Your content and your customers' data
                    </h2>
                    <p>
                        You keep ownership of the content you upload (menus,
                        photos, text, links). You give us permission to host,
                        display and process it to run the service. If you
                        collect personal data from your own customers through
                        the service (orders, reservations, messages), you are the
                        data controller for that data: you must have a lawful
                        basis, give your own privacy notice and handle access,
                        correction and deletion requests. We process that data on
                        your instructions and as described in our Privacy
                        Policy.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        9. Acceptable use
                    </h2>
                    <ul class="list-disc space-y-1 pl-5 text-sm">
                        <li>
                            Do not send marketing messages without the
                            recipient's prior consent or after they opt out.
                        </li>
                        <li>
                            Do not publish illegal, misleading or prohibited
                            content, or content that infringes another person's
                            rights.
                        </li>
                        <li>
                            Do not attempt to break, overload, scrape or reverse
                            engineer the service, or resell it without our
                            written permission.
                        </li>
                    </ul>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        10. Intellectual property
                    </h2>
                    <p>
                        We and our licensors own the service, its software and
                        its branding. These terms do not transfer any of those
                        rights to you beyond the right to use the service during
                        your plan.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        11. Availability, suspension and termination
                    </h2>
                    <p>
                        We work to keep the service available, but maintenance,
                        security work and failures of third-party providers
                        (PayPal, Meta, hosting, SMS) can interrupt it. We may
                        suspend or end access for a serious breach of these
                        terms or to protect the service or other users. If we
                        permanently discontinue a paid plan before its paid
                        period ends, we refund the unused part.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        12. Liability
                    </h2>
                    <p>
                        We provide the service with reasonable skill and care.
                        We are not responsible for the content, prices, orders,
                        food or delivery of restaurants using the service, or
                        for the acts of third-party providers. Nothing in these
                        terms excludes liability that cannot be excluded under
                        Qatari law, including your rights where a service is
                        defective.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        13. Complaints and disputes
                    </h2>
                    <p>
                        Contact us first at
                        <a
                            v-if="settings.support_email"
                            :href="'mailto:' + settings.support_email"
                            class="underline underline-offset-4"
                            >{{ settings.support_email }}</a
                        >
                        <span v-else>our support address</span>
                        and we will try to resolve the issue. If you are not
                        satisfied, you can file a complaint with the Ministry of
                        Commerce and Industry on 16001, on WhatsApp at +974 6611
                        1400, by email at info@moci.gov.qa or through
                        moci.gov.qa.
                    </p>
                    <p>
                        These terms are governed by the laws of the State of
                        Qatar, and the courts of Qatar have jurisdiction over
                        disputes with consumers in Qatar.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        14. Your order record
                    </h2>
                    <p>
                        We keep a record of every order in your account under
                        Purchases, where you can view, print or save it. We also
                        email an acknowledgement. Keep a copy for your records.
                    </p>

                    <div class="mt-8 rounded-lg bg-muted/20 p-4">
                        <p class="mb-2 text-sm text-muted-foreground">
                            Last updated: November 29, 2026
                        </p>
                        <p class="text-xs text-muted-foreground">
                            We may update these terms; the version published
                            here at the time of your order applies to that
                            order. If you do not agree with these terms, please
                            stop using the service.
                        </p>
                    </div>
                </div>
            </div>
        </main>

        <footer class="border-t pt-6">
            <div
                class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-3 px-6 py-4 text-sm text-muted-foreground"
            >
                <div>
                    <p>© {{ year }} {{ $page.props.name }}</p>
                    <p
                        v-if="$page.props.settings.footer_text"
                        class="text-xs"
                    >
                        {{ $page.props.settings.footer_text }}
                    </p>
                </div>
                <div class="flex gap-4">
                    <Link href="/docs" class="transition hover:text-foreground"
                        >Docs</Link
                    >
                    <Link
                        href="/developers"
                        class="transition hover:text-foreground"
                        >Developers</Link
                    >
                    <Link href="/refunds" class="transition hover:text-foreground"
                        >Refunds</Link
                    >
                    <Link href="/terms" class="transition hover:text-foreground"
                        >Terms</Link
                    >
                    <Link href="/privacy" class="transition hover:text-foreground"
                        >Privacy</Link
                    >
                </div>
            </div>
        </footer>
    </div>
</template>
