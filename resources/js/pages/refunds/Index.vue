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
    <Head :title="'Refund and Cancellation Policy — ' + $page.props.name" />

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
                        This policy explains when you can cancel an order, when
                        a refund is due, and how to ask for one. It applies to
                        plan purchases on
                        <a
                            href="https://onenetly.com"
                            class="underline underline-offset-4"
                            >onenetly.com</a
                        >
                        and forms part of our
                        <Link
                            href="/terms"
                            class="underline underline-offset-4"
                            >Terms of Service</Link
                        >. It does not limit your rights under Qatari law.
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
                        </ul>
                    </div>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        1. Free trials
                    </h2>
                    <p>
                        The Plus and Pro trials are free and no payment method
                        is required, so there is nothing to refund. The trial
                        ends automatically and never turns into a paid plan on
                        its own.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        2. Cancelling within three days
                    </h2>
                    <p>
                        Under Article 57 of Law No. 16 of 2010 on Electronic
                        Commerce and Transactions, you may cancel a contract you
                        concluded electronically within three days of the
                        contract date if we have not fully performed the service
                        in that period and you have not used it or received any
                        benefit from it. In practice: if you buy a plan, do not
                        use the paid features, and ask us within three days of
                        payment, we cancel the order and refund the full amount.
                    </p>
                    <p>
                        Because access starts immediately after payment, using
                        the paid features (for example publishing a page,
                        running an automation, or using a paid plan's
                        analytics) ends this cancellation right, as the law
                        provides.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        3. Service not as described or defective
                    </h2>
                    <p>
                        If the plan you paid for does not work as described on
                        the pricing page or is defective, tell us. We will
                        correct the problem or refund the affected amount, as
                        required by Law No. 8 of 2008 on Consumer Protection.
                        This applies even after the three-day period.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        4. Duplicate or unauthorised payments
                    </h2>
                    <p>
                        If you were charged twice for the same order, charged
                        after cancelling, or charged without authorising the
                        payment, contact us and we will investigate and refund
                        the amount.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        5. How to request a cancellation or refund
                    </h2>
                    <ol class="list-decimal space-y-1 pl-5 text-sm">
                        <li>
                            Email
                            <a
                                v-if="settings.support_email"
                                :href="'mailto:' + settings.support_email"
                                class="underline underline-offset-4"
                                >{{ settings.support_email }}</a
                            >
                            <span v-else>our support address</span>
                            from the account email, with your order number
                            (shown on the confirmation page and under
                            Purchases).
                        </li>
                        <li>
                            Tell us whether you are cancelling within three days
                            or reporting a problem with the service.
                        </li>
                        <li>
                            We reply within three business days and, when a
                            refund is due, return the money to the same PayPal
                            account used for the payment.
                        </li>
                    </ol>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        6. After a refund
                    </h2>
                    <p>
                        When an order is refunded, the plan it paid for ends.
                        Content you created stays in your account on the free
                        Starter plan, subject to its limits. Coupons used on a
                        refunded order are not restored unless we cancelled the
                        order ourselves.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        7. Renewals
                    </h2>
                    <p>
                        Plans do not renew automatically and we do not store
                        your PayPal credentials. There is nothing to cancel: your
                        access simply ends at the end of the period you paid
                        for.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        8. Complaints
                    </h2>
                    <p>
                        If we cannot resolve your complaint, you can contact the
                        Ministry of Commerce and Industry on 16001, on WhatsApp
                        at +974 6611 1400, by email at info@moci.gov.qa or
                        through moci.gov.qa.
                    </p>

                    <div class="mt-8 rounded-lg bg-muted/20 p-4">
                        <p class="mb-2 text-sm text-muted-foreground">
                            Last updated: November 29, 2026
                        </p>
                        <p class="text-xs text-muted-foreground">
                            This policy is published in line with Qatar's
                            consumer protection and e-commerce rules and does
                            not replace those rights.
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
