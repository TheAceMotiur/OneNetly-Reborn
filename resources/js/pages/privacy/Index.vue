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
    <Head :title="'Privacy Policy — ' + $page.props.name" />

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
                        This policy explains how {{ sellerName }} processes
                        personal data when you use
                        <a
                            href="https://onenetly.com"
                            class="underline underline-offset-4"
                            >onenetly.com</a
                        >
                        and the {{ $page.props.name }} service. It follows Law
                        No. 13 of 2016 on Protecting Personal Data Privacy
                        (PDPL) and is supervised by the National Cyber Security
                        Agency (NCSA).
                    </p>

                    <div class="rounded-lg border bg-muted/20 p-5 text-sm">
                        <h2 class="text-base font-medium">
                            Data controller
                        </h2>
                        <ul class="mt-3 space-y-1 text-muted-foreground">
                            <li>
                                <span class="font-medium text-foreground"
                                    >Controller:</span
                                >
                                {{ sellerName }}
                            </li>
                            <li v-if="settings.legal_address">
                                <span class="font-medium text-foreground"
                                    >Address:</span
                                >
                                {{ settings.legal_address }}
                            </li>
                            <li v-if="settings.legal_phone">
                                <span class="font-medium text-foreground"
                                    >Phone:</span
                                >
                                {{ settings.legal_phone }}
                            </li>
                            <li v-if="settings.support_email">
                                <span class="font-medium text-foreground"
                                    >Privacy contact:</span
                                >
                                {{ settings.support_email }}
                            </li>
                        </ul>
                    </div>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        1. Data we collect
                    </h2>
                    <ul class="list-disc space-y-1 pl-5 text-sm">
                        <li>
                            <span class="font-medium text-foreground"
                                >Account data:</span
                            >
                            name, email address, password hash, language and
                            appearance preferences.
                        </li>
                        <li>
                            <span class="font-medium text-foreground"
                                >Billing data:</span
                            >
                            plan, order history, amounts, discounts, billing
                            period and the PayPal transaction reference. Card
                            details are entered on PayPal's site and are never
                            stored by us.
                        </li>
                        <li>
                            <span class="font-medium text-foreground"
                                >Business content:</span
                            >
                            the pages, menus, links, photos, opening hours and
                            messages you create.
                        </li>
                        <li>
                            <span class="font-medium text-foreground"
                                >Your customers' data:</span
                            >
                            orders, reservations, contact details and messages
                            collected through your pages. For this data you are
                            the controller and we act as your processor (see
                            section 6).
                        </li>
                        <li>
                            <span class="font-medium text-foreground"
                                >Technical data:</span
                            >
                            IP address, browser and device information, pages
                            requested, security logs and click statistics.
                        </li>
                        <li>
                            <span class="font-medium text-foreground"
                                >Communications:</span
                            >
                            support requests and the emails or messages you send
                            us.
                        </li>
                    </ul>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        2. Why we process it
                    </h2>
                    <ul class="list-disc space-y-1 pl-5 text-sm">
                        <li>
                            To create your account, provide the service and
                            activate your plan (performance of our contract).
                        </li>
                        <li>
                            To process payments, keep order records and meet
                            accounting and legal duties (legal obligation).
                        </li>
                        <li>
                            To secure the service, prevent abuse and fix faults
                            (our legitimate interest in running a safe service,
                            as permitted by the PDPL).
                        </li>
                        <li>
                            To send service emails such as activation, expiry
                            reminders and security notices (contract and legal
                            duty).
                        </li>
                        <li>
                            To send marketing emails or messages only with your
                            prior consent, or to existing customers about
                            similar services with an easy opt-out in every
                            message (consent and the PDPL direct marketing
                            rules).
                        </li>
                    </ul>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        3. Marketing and messaging
                    </h2>
                    <p>
                        We do not sell your data and we do not send marketing to
                        people who have not agreed to receive it. You can
                        withdraw consent at any time from the unsubscribe link
                        in an email or by contacting us. If you use our
                        messaging tools to contact your own customers, you are
                        responsible for obtaining their consent and honouring
                        their opt-outs.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        4. Cookies
                    </h2>
                    <p>
                        We use only cookies needed to run the service: your
                        session and security (CSRF) cookies, your language and
                        appearance choice, and the sidebar state. We do not set
                        advertising or cross-site tracking cookies. Third-party
                        pages we link to, such as PayPal, set their own cookies
                        under their policies.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        5. Who we share data with
                    </h2>
                    <ul class="list-disc space-y-1 pl-5 text-sm">
                        <li>
                            PayPal, to collect plan payments and confirm them.
                        </li>
                        <li>
                            Our hosting, email and SMS providers, which store
                            and deliver data on our instructions.
                        </li>
                        <li>
                            Meta (WhatsApp, Facebook, Instagram) or X when you
                            connect those accounts and use the automations.
                        </li>
                        <li>
                            Professional advisers, auditors or authorities where
                            the law requires it.
                        </li>
                    </ul>
                    <p>
                        Every provider is bound to use the data only for the
                        service it provides to us. We do not sell personal data.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        6. Your customers' data
                    </h2>
                    <p>
                        When your restaurant page takes orders, reservations or
                        messages, you decide why and how that data is used. You
                        must give your own privacy notice, obtain any consent
                        the law requires, and answer your customers' requests.
                        We process the data only to run the features you use,
                        keep it secure and delete it when you delete it or close
                        your account, unless the law requires us to keep it.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        7. Transfers outside Qatar
                    </h2>
                    <p>
                        Our servers and some providers are located outside
                        Qatar. Where the PDPL restricts a transfer, we rely on
                        your consent, on a transfer the law permits, or on
                        appropriate safeguards with the recipient. You can ask
                        us for details of the safeguards that apply to your
                        data.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        8. How long we keep data
                    </h2>
                    <p>
                        Account and business content is kept while your account
                        is open. Order and payment records are kept for as long
                        as tax and accounting rules require. Security logs are
                        kept for a short period. When data is no longer needed,
                        we delete or anonymise it.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        9. Security and breach notification
                    </h2>
                    <p>
                        We use access controls, encryption in transit, hashed
                        passwords and least-privilege access for administrators.
                        If a breach is likely to cause harm to your personal
                        data or privacy, we notify the NCSA and the affected
                        people without undue delay and within 72 hours of
                        becoming aware, as the PDPL requires.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        10. Your rights
                    </h2>
                    <p>You may at any time:</p>
                    <ul class="list-disc space-y-1 pl-5 text-sm">
                        <li>ask whether we hold your data and get a copy;</li>
                        <li>correct inaccurate or incomplete data;</li>
                        <li>ask us to erase data we no longer need;</li>
                        <li>
                            object to processing, or withdraw consent you gave
                            earlier;
                        </li>
                        <li>
                            ask us to stop sending marketing messages at any
                            time.
                        </li>
                    </ul>
                    <p>
                        Contact us to exercise a right; we reply within 30 days.
                        If you are not satisfied, you can complain to the
                        National Cyber Security Agency through
                        <a
                            href="https://www.ncsa.gov.qa"
                            class="underline underline-offset-4"
                            rel="noopener"
                            target="_blank"
                            >ncsa.gov.qa</a
                        >.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        11. Children
                    </h2>
                    <p>
                        The service is for businesses and professionals and is
                        not directed to children under 18. We do not knowingly
                        collect their data; if we learn we have, we delete it.
                    </p>

                    <h2 class="mt-8 mb-4 text-xl font-medium">
                        12. Changes and contact
                    </h2>
                    <p>
                        We may update this policy and will publish the new
                        version here with a new date. Questions or requests:
                        <a
                            v-if="settings.support_email"
                            :href="'mailto:' + settings.support_email"
                            class="underline underline-offset-4"
                            >{{ settings.support_email }}</a
                        >
                        <span v-else>our support address</span>.
                    </p>

                    <div class="mt-8 rounded-lg bg-muted/20 p-4">
                        <p class="mb-2 text-sm text-muted-foreground">
                            Last updated: November 29, 2026
                        </p>
                        <p class="text-xs text-muted-foreground">
                            This policy is published in line with Qatar's
                            personal data privacy law and does not limit any
                            right the law gives you.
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
