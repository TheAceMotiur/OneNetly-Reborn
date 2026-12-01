<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ChevronDown, ExternalLink } from '@lucide/vue';
import { computed } from 'vue';
import PublicHeader from '@/components/PublicHeader.vue';
import CodeBlock from '@/components/docs/CodeBlock.vue';

const props = defineProps<{
    apiBase: string;
    homeUrl: string;
    dashboardUrl: string;
    loginUrl: string;
    termsUrl: string;
    privacyUrl: string;
}>();

const page = usePage<{ auth?: { user?: { name?: string } | null } }>();

const appName = computed(() => String(page.props.name ?? 'OneNetly'));

const navGroups = [
    {
        title: 'Start here',
        items: [
            { id: 'overview', title: 'Overview' },
            { id: 'concepts', title: 'Core concepts' },
            { id: 'getting-started', title: 'Getting started' },
        ],
    },
    {
        title: 'Restaurant',
        items: [
            { id: 'dashboard', title: 'Dashboard' },
            { id: 'menu-builder', title: 'Menu builder' },
            { id: 'templates', title: 'Menu templates' },
            { id: 'public-menu', title: 'Public menu' },
            { id: 'orders', title: 'Orders' },
            { id: 'qr', title: 'QR codes' },
            { id: 'service-requests', title: 'Guest requests' },
            { id: 'pos-overview', title: 'POS integration' },
            { id: 'pos-auth', title: 'Tokens & auth' },
            { id: 'api-menu', title: 'API: menu' },
            { id: 'api-orders', title: 'API: orders' },
            { id: 'api-order-update', title: 'API: order status' },
            { id: 'api-items', title: 'API: availability' },
            { id: 'webhooks', title: 'Webhooks' },
            { id: 'signatures', title: 'Signatures' },
            { id: 'errors', title: 'API errors' },
        ],
    },
    {
        title: 'BioLink',
        items: [
            { id: 'biolink-overview', title: 'Overview' },
            { id: 'biolink-page', title: 'Page settings' },
            { id: 'biolink-links', title: 'Links' },
            { id: 'biolink-templates', title: 'Templates & themes' },
            { id: 'biolink-social', title: 'Social icons & vCard' },
            { id: 'biolink-contact', title: 'Contact form' },
            { id: 'biolink-privacy', title: 'Password & SEO' },
            { id: 'biolink-domain', title: 'Custom domain' },
            { id: 'biolink-analytics', title: 'Analytics & QR' },
        ],
    },
    {
        title: 'WhatsApp',
        items: [
            { id: 'whatsapp-setup', title: 'Cloud API setup' },
            { id: 'whatsapp-webhook', title: 'Webhook & verification' },
            { id: 'whatsapp-limits', title: 'Templates & limits' },
        ],
    },
    {
        title: 'Automations',
        items: [
            { id: 'automations', title: 'Overview' },
            { id: 'automation-rules', title: 'Keyword rules' },
            { id: 'automation-flows', title: 'Flows' },
            { id: 'automation-hours', title: 'Quiet hours & pause' },
            { id: 'automation-ai', title: 'AI fallback & agent' },
            { id: 'automation-actions', title: 'Post-run actions' },
        ],
    },
    {
        title: 'Reference',
        items: [
            { id: 'reference', title: 'Reference tables' },
            { id: 'security', title: 'Security & limits' },
            { id: 'faq', title: 'FAQ' },
        ],
    },
];

const curlMenu = `curl -H "Authorization: Bearer pos_your_token" \\
  ${props.apiBase}/menu`;

const curlOrders = `curl -H "Authorization: Bearer pos_your_token" \\
  "${props.apiBase}/orders?status=new&limit=25"`;

const curlOrderUpdate = `curl -X PATCH \\
  -H "Authorization: Bearer pos_your_token" \\
  -H "Content-Type: application/json" \\
  -d '{"status":"preparing"}' \\
  ${props.apiBase}/orders/ORD-AB12CD`;

const curlItemUpdate = `curl -X PATCH \\
  -H "Authorization: Bearer pos_your_token" \\
  -H "Content-Type: application/json" \\
  -d '{"is_available":false}' \\
  ${props.apiBase}/items/10`;

const menuResponse = `{
  "restaurant": {
    "username": "joes-pizza",
    "name": "Joe's Pizza",
    "currency": "USD",
    "ordering_enabled": true,
    "accepting_orders": true,
    "menu_url": "https://your-app.test/restaurant/joes-pizza"
  },
  "categories": [
    {
      "id": 1,
      "name": "Pizza",
      "description": "Wood-fired, 12 inch",
      "is_active": true,
      "items": [
        {
          "id": 10,
          "name": "Margherita",
          "description": "Tomato, mozzarella, basil",
          "price": "12.50",
          "price_cents": 1250,
          "dietary": "V",
          "allergens": ["gluten", "milk"],
          "is_available": true,
          "is_featured": true,
          "option_groups": [
            {
              "id": 3,
              "name": "Size",
              "is_required": true,
              "allow_multiple": false,
              "options": [
                {
                  "id": 8,
                  "name": "Large",
                  "price": "2.00",
                  "price_cents": 200,
                  "is_available": true
                }
              ]
            }
          ]
        }
      ]
    }
  ]
}`;

const ordersResponse = `{
  "data": [
    {
      "id": 42,
      "reference": "ORD-AB12CD",
      "status": "new",
      "status_label": "New",
      "type": "dine_in",
      "type_label": "Dine in",
      "table_number": "7",
      "delivery_address": null,
      "customer_name": "Maya Patel",
      "customer_phone": "+1 555 0102",
      "customer_email": "maya@example.com",
      "notes": "No parmesan",
      "subtotal_cents": 2500,
      "coupon_code": null,
      "discount_cents": 0,
      "delivery_fee_cents": 0,
      "service_cents": 0,
      "tax_cents": 0,
      "tip_cents": 0,
      "total_cents": 2500,
      "currency": "USD",
      "created_at": "2026-11-25T12:00:00+00:00",
      "updated_at": "2026-11-25T12:00:00+00:00",
      "items": [
        {
          "menu_item_id": 10,
          "name": "Margherita",
          "quantity": 2,
          "unit_price_cents": 1250,
          "line_total_cents": 2500,
          "notes": null,
          "options": [
            { "group": "Size", "name": "Large", "price_cents": 200 }
          ]
        }
      ]
    }
  ]
}`;

const itemResponse = `{
  "data": {
    "id": 10,
    "name": "Margherita",
    "description": "Tomato, mozzarella, basil",
    "price": "12.50",
    "price_cents": 1250,
    "dietary": "V",
    "allergens": ["gluten", "milk"],
    "is_available": false,
    "is_featured": true
  }
}`;

const webhookPayload = `{
  "event": "order.created",
  "sent_at": "2026-11-25T12:00:03+00:00",
  "restaurant": {
    "username": "joes-pizza",
    "name": "Joe's Pizza",
    "currency": "USD",
    "menu_url": "https://your-app.test/restaurant/joes-pizza"
  },
  "order": {
    "id": 42,
    "reference": "ORD-AB12CD",
    "status": "new",
    "status_label": "New",
    "type": "dine_in",
    "type_label": "Dine in",
    "table_number": "7",
    "delivery_address": null,
    "customer_name": "Maya Patel",
    "customer_phone": "+1 555 0102",
    "customer_email": "maya@example.com",
    "notes": "No parmesan",
    "subtotal_cents": 2500,
    "coupon_code": null,
    "discount_cents": 0,
    "delivery_fee_cents": 0,
    "service_cents": 0,
    "tax_cents": 0,
    "tip_cents": 0,
    "total_cents": 2500,
    "currency": "USD",
    "created_at": "2026-11-25T12:00:00+00:00",
    "updated_at": "2026-11-25T12:00:00+00:00",
    "items": [
      {
        "menu_item_id": 10,
        "name": "Margherita",
        "quantity": 2,
        "unit_price_cents": 1250,
        "line_total_cents": 2500,
        "notes": null,
        "options": [
          { "group": "Size", "name": "Large", "price_cents": 200 }
        ]
      }
    ]
  }
}`;

const verifyPhp = `$rawBody = file_get_contents('php://input');
$secret = 'your_webhook_signing_secret';

$expected = hash_hmac('sha256', $rawBody, $secret);
$received = $_SERVER['HTTP_X_ONENETLY_SIGNATURE'] ?? '';

if (! hash_equals($expected, $received)) {
    http_response_code(401);
    exit('Invalid signature');
}

$event = json_decode($rawBody, true);

if (($event['event'] ?? null) === 'order.created') {
    // Push $event['order'] into your POS.
}

http_response_code(200);
echo 'ok';`;

const automationWebhookPayload = `{
  "event": "automation.sent",
  "profile": "joes-pizza",
  "tool": "whatsapp",
  "automation": "keyword",
  "trigger": "inbound_message",
  "contact": "+974 5550 1234",
  "contact_name": "Maya",
  "rule": "Opening hours",
  "detail": null,
  "sent_at": "2026-12-01T09:12:44+00:00"
}`;

const verifyNode = `const crypto = require('node:crypto');
const express = require('express');

const app = express();
const secret = 'your_webhook_signing_secret';

app.post(
    '/hooks/onenetly',
    express.raw({ type: 'application/json' }),
    (req, res) => {
        const expected = crypto
            .createHmac('sha256', secret)
            .update(req.body)
            .digest('hex');

        const received = req.get('X-OneNetly-Signature') ?? '';

        const valid =
            expected.length === received.length &&
            crypto.timingSafeEqual(
                Buffer.from(expected),
                Buffer.from(received),
            );

        if (!valid) {
            return res.status(401).send('Invalid signature');
        }

        const event = JSON.parse(req.body.toString());

        // Push event.order into your POS here.

        res.status(200).send('ok');
    },
);`;
</script>

<template>
    <Head title="Documentation" />

    <div class="min-h-screen bg-background text-foreground">
        <PublicHeader />

        <div class="mx-auto w-full max-w-6xl px-5 py-10">
            <div class="max-w-3xl">
                <p
                    class="text-[11px] font-semibold tracking-[0.2em] text-muted-foreground uppercase"
                >
                    {{ appName }} documentation
                </p>
                <h1 class="mt-2 text-4xl font-semibold tracking-tight">
                    Product &amp; POS API docs
                </h1>
                <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
                    Everything in the restaurant workspace, the public menu, the
                    open REST + webhook API any POS or integration can use, and
                    the automations that answer customers on every connected
                    channel. Field names below match the JSON the application
                    returns.
                </p>
                <div class="mt-5 flex flex-wrap gap-2 text-xs">
                    <span class="rounded-full border px-3 py-1 font-medium">
                        POS API v1
                    </span>
                    <span class="rounded-full border px-3 py-1 font-medium">
                        Signed webhooks
                    </span>
                    <span class="rounded-full border px-3 py-1 font-medium">
                        JSON over HTTPS
                    </span>
                    <a
                        href="#automations"
                        class="rounded-full border px-3 py-1 font-medium"
                    >
                        Channel automations
                    </a>
                    <a
                        href="#getting-started"
                        class="rounded-full bg-foreground px-3 py-1 font-medium text-background"
                    >
                        Quick start →
                    </a>
                </div>
            </div>

            <div
                class="mt-10 grid gap-10 lg:grid-cols-[220px_minmax(0,1fr)] lg:items-start"
            >
                <aside
                    class="hidden lg:sticky lg:top-24 lg:block lg:max-h-[calc(100vh-8rem)] lg:overflow-y-auto lg:pr-4"
                >
                    <p
                        class="text-[11px] font-semibold tracking-[0.2em] text-muted-foreground uppercase"
                    >
                        On this page
                    </p>
                    <nav class="mt-3 space-y-2 text-sm">
                        <details
                            v-for="group in navGroups"
                            :key="group.title"
                            open
                            class="group"
                        >
                            <summary
                                class="flex cursor-pointer list-none items-center justify-between rounded-md px-2 py-1.5 text-[11px] font-semibold tracking-[0.16em] text-muted-foreground uppercase transition hover:text-foreground [&::-webkit-details-marker]:hidden"
                            >
                                {{ group.title }}
                                <ChevronDown
                                    class="size-3.5 transition group-open:rotate-180"
                                />
                            </summary>
                            <ul class="mt-1 ml-2 space-y-0.5 border-l pl-2">
                                <li v-for="item in group.items" :key="item.id">
                                    <a
                                        :href="`#${item.id}`"
                                        class="block rounded-md px-2 py-1.5 text-sm text-muted-foreground transition hover:bg-muted hover:text-foreground"
                                    >
                                        {{ item.title }}
                                    </a>
                                </li>
                            </ul>
                        </details>
                    </nav>
                </aside>

                <main class="min-w-0 space-y-14 pb-24">
                    <section id="overview" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Overview
                        </h2>
                        <p
                            class="mt-3 text-sm leading-relaxed text-muted-foreground"
                        >
                            {{ appName }} has two independent products that share
                            one account: <strong>biolinks</strong> for people and
                            brands, and <strong>restaurants</strong> for menus,
                            table ordering and POS sync. A user can run several
                            restaurants, and each restaurant keeps its own menu,
                            orders, guest requests, templates and API tokens.
                        </p>
                        <div
                            class="mt-5 grid gap-3 sm:grid-cols-3 text-sm"
                        >
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Guest menu</p>
                                <p
                                    class="mt-1 text-xs leading-relaxed text-muted-foreground"
                                >
                                    A mobile page at
                                    <code class="text-xs"
                                        >/restaurant/{username}</code
                                    >
                                    with templates, search, allergen filters and
                                    cart ordering.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Kitchen workspace</p>
                                <p
                                    class="mt-1 text-xs leading-relaxed text-muted-foreground"
                                >
                                    The authenticated dashboard at
                                    <code class="text-xs">/restaurant</code>:
                                    menus, orders, requests, QR codes, analytics.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Open integration</p>
                                <p
                                    class="mt-1 text-xs leading-relaxed text-muted-foreground"
                                >
                                    Bearer-token REST API plus signed webhooks.
                                    No vendor lock-in: any POS that speaks HTTP
                                    can connect.
                                </p>
                            </div>
                        </div>
                    </section>

                    <section id="concepts" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Core concepts
                        </h2>
                        <dl class="mt-4 space-y-4 text-sm">
                            <div>
                                <dt class="font-semibold">Profile</dt>
                                <dd class="mt-1 text-muted-foreground">
                                    One public page record. It powers either a
                                    biolink or a restaurant. Restaurant pages use
                                    <code class="text-xs"
                                        >business_type = "restaurant"</code
                                    >
                                    and redirect their biolink URL to the menu
                                    page.
                                </dd>
                            </div>
                            <div>
                                <dt class="font-semibold">
                                    Restaurant / username
                                </dt>
                                <dd class="mt-1 text-muted-foreground">
                                    The public address of a restaurant, e.g.
                                    <code class="text-xs">joes-pizza</code>. It
                                    is unique across the platform, lowercase
                                    letters, numbers, dashes and underscores, and
                                    reserved words such as
                                    <code class="text-xs">restaurant</code> are
                                    blocked.
                                </dd>
                            </div>
                            <div>
                                <dt class="font-semibold">Menu section</dt>
                                <dd class="mt-1 text-muted-foreground">
                                    A category (Starters, Mains, Drinks). Sections
                                    can be hidden without deleting them.
                                </dd>
                            </div>
                            <div>
                                <dt class="font-semibold">Menu item</dt>
                                <dd class="mt-1 text-muted-foreground">
                                    A dish with a free-form price label, optional
                                    photo, dietary label and structured allergens.
                                    Availability and “chef's pick” are separate
                                    flags.
                                </dd>
                            </div>
                            <div>
                                <dt class="font-semibold">Order</dt>
                                <dd class="mt-1 text-muted-foreground">
                                    A cart submitted from the public menu. Prices
                                    are recalculated server-side in cents; the
                                    order keeps its own currency snapshot.
                                </dd>
                            </div>
                            <div>
                                <dt class="font-semibold">Guest request</dt>
                                <dd class="mt-1 text-muted-foreground">
                                    A waiter call, bill request or table clean-up
                                    sent from a table QR code.
                                </dd>
                            </div>
                            <div>
                                <dt class="font-semibold">POS token</dt>
                                <dd class="mt-1 text-muted-foreground">
                                    A per-restaurant bearer credential for the
                                    integration API. Stored hashed, shown once,
                                    revocable.
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section id="getting-started" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Getting started
                        </h2>
                        <ol
                            class="mt-4 space-y-3 text-sm text-muted-foreground"
                        >
                            <li>
                                <span class="font-semibold text-foreground"
                                    >1. Create an account</span
                                >
                                — verify your email, then open
                                <strong>Restaurant</strong> in the sidebar.
                            </li>
                            <li>
                                <span class="font-semibold text-foreground"
                                    >2. Add a restaurant</span
                                >
                                — name, public address, description, address and
                                phone. It is published immediately with ordering
                                off.
                            </li>
                            <li>
                                <span class="font-semibold text-foreground"
                                    >3. Build the menu</span
                                >
                                — add sections and items, prices, photos,
                                allergens and chef's picks.
                            </li>
                            <li>
                                <span class="font-semibold text-foreground"
                                    >4. Enable ordering</span
                                >
                                — choose a currency in the menu settings. Guests
                                can now add items to a cart and send orders.
                            </li>
                            <li>
                                <span class="font-semibold text-foreground"
                                    >5. Print QR codes</span
                                >
                                — one code per table, from the hub or the menu
                                builder.
                            </li>
                            <li>
                                <span class="font-semibold text-foreground"
                                    >6. Connect a POS (optional)</span
                                >
                                — save a webhook URL and generate API keys in
                                the <strong>Developer</strong> section.
                            </li>
                        </ol>
                    </section>

                    <section id="dashboard" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Dashboard guide
                        </h2>
                        <div class="mt-4 space-y-4 text-sm">
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Overview</p>
                                <p
                                    class="mt-1 text-muted-foreground leading-relaxed"
                                >
                                    Restaurant switcher, totals (restaurants,
                                    orders today, waiting orders, menu views
                                    today), selected-restaurant cards (orders
                                    today, sales today, new orders, menu size),
                                    recent orders, the guest-request inbox,
                                    restaurant details + template, and table QR
                                    download. API keys and webhooks now live in
                                    the separate Developer section.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Menu</p>
                                <p
                                    class="mt-1 text-muted-foreground leading-relaxed"
                                >
                                    Sections and items with ordering settings,
                                    currency, availability toggles, chef's pick
                                    flag, allergen chips and image upload
                                    (JPEG/PNG/WebP, max 2 MB). Every action is
                                    scoped to the restaurant in the URL.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Orders</p>
                                <p
                                    class="mt-1 text-muted-foreground leading-relaxed"
                                >
                                    Paginated order inbox with customer contact,
                                    table, line items, notes, totals and status
                                    controls. New orders are also emailed to the
                                    account address.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Guest requests</p>
                                <p
                                    class="mt-1 text-muted-foreground leading-relaxed"
                                >
                                    Pending waiter/bill/cleaning calls with table
                                    and age. The hub refreshes them every 20
                                    seconds; resolving one marks it done.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">QR codes</p>
                                <p
                                    class="mt-1 text-muted-foreground leading-relaxed"
                                >
                                    SVG QR codes that deep-link to the public
                                    menu and carry the table number into the
                                    order.
                                </p>
                            </div>
                        </div>
                    </section>

                    <section id="menu-builder" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Menu builder reference
                        </h2>
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Field
                                        </th>
                                        <th class="py-2 pr-4 font-medium">
                                            Rules
                                        </th>
                                        <th class="py-2 font-medium">Notes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Section name
                                        </td>
                                        <td class="py-2 pr-4">Required, 80 chars</td>
                                        <td class="py-2 text-muted-foreground">
                                            Ordered by creation.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Section description
                                        </td>
                                        <td class="py-2 pr-4">Optional, 255</td>
                                        <td class="py-2 text-muted-foreground">
                                            Shown under the section heading.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Item name
                                        </td>
                                        <td class="py-2 pr-4">Required, 80</td>
                                        <td class="py-2 text-muted-foreground">
                                            Shown in the menu and cart.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Price
                                        </td>
                                        <td class="py-2 pr-4">Optional, 30</td>
                                        <td class="py-2 text-muted-foreground">
                                            Display text; numeric values are
                                            parsed to cents for ordering.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Description
                                        </td>
                                        <td class="py-2 pr-4">Optional, 500</td>
                                        <td class="py-2 text-muted-foreground">
                                            Visible to guests.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Dietary label
                                        </td>
                                        <td class="py-2 pr-4">Optional, 80</td>
                                        <td class="py-2 text-muted-foreground">
                                            Free text such as V, GF, vegan.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Allergens
                                        </td>
                                        <td class="py-2 pr-4">
                                            Fixed list, multi-select
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Guests can filter items out by
                                            allergen.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Image
                                        </td>
                                        <td class="py-2 pr-4">
                                            JPEG/PNG/WebP, max 2 MB
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Optional per item; replaced on upload.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Available
                                        </td>
                                        <td class="py-2 pr-4">Boolean</td>
                                        <td class="py-2 text-muted-foreground">
                                            Hides the item from guests and blocks
                                            ordering it.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Option groups
                                        </td>
                                        <td class="py-2 pr-4">
                                            Per item; required or optional, single
                                            or multiple choices
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Choices can add a price delta in
                                            cents; guests must pick every
                                            required group before ordering.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Chef's pick
                                        </td>
                                        <td class="py-2 pr-4">Boolean</td>
                                        <td class="py-2 text-muted-foreground">
                                            Adds the item to the featured row.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section id="templates" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Menu templates
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Set per restaurant in
                            <strong>Restaurant details → Menu template</strong>.
                            Templates change layout, typography and palette; they
                            do not change the data.
                        </p>
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Key
                                        </th>
                                        <th class="py-2 pr-4 font-medium">
                                            Name
                                        </th>
                                        <th class="py-2 font-medium">Look</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">classic</code>
                                        </td>
                                        <td class="py-2 pr-4">Classic</td>
                                        <td class="py-2 text-muted-foreground">
                                            Warm cream, serif headings, centred.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">modern</code>
                                        </td>
                                        <td class="py-2 pr-4">Modern</td>
                                        <td class="py-2 text-muted-foreground">
                                            White cards, emerald accent, left
                                            aligned.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">dark</code>
                                        </td>
                                        <td class="py-2 pr-4">Midnight</td>
                                        <td class="py-2 text-muted-foreground">
                                            Dark stone surfaces with amber accents.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">elegant</code>
                                        </td>
                                        <td class="py-2 pr-4">Elegant</td>
                                        <td class="py-2 text-muted-foreground">
                                            Editorial off-white, serif, thin rules.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">fresh</code>
                                        </td>
                                        <td class="py-2 pr-4">Fresh</td>
                                        <td class="py-2 text-muted-foreground">
                                            Emerald palette, left aligned.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">minimal</code>
                                        </td>
                                        <td class="py-2 pr-4">Minimal</td>
                                        <td class="py-2 text-muted-foreground">
                                            Monochrome list layout without photos.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section id="public-menu" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Public menu
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            URL:
                            <code class="text-xs"
                                >/restaurant/{username}</code
                            >. Only items in active sections that are available
                            are shown. The page includes:
                        </p>
                        <ul
                            class="mt-4 space-y-2 text-sm text-muted-foreground"
                        >
                            <li>
                                <span class="font-medium text-foreground"
                                    >Chef's picks</span
                                >
                                — featured items in a horizontal row.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Options</span
                                >
                                — required or optional groups such as size,
                                milk or extras, priced server-side when the
                                order is placed.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Live search</span
                                >
                                — matches name, description and dietary label.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Allergen filters</span
                                >
                                — only allergens present in the menu are offered;
                                selected ones hide matching items.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Cart</span
                                >
                                — quantities and per-line notes, persisted in
                                localStorage per restaurant, cleared after an
                                order.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Checkout</span
                                >
                                — dine in, takeaway or delivery (when enabled),
                                delivery address, tip, promo code, minimum order
                                and server-calculated service charge, tax and
                                delivery fee. Guests with a phone number earn
                                loyalty points they can see on the tracking page.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Daypart menus</span
                                >
                                — sections can be tagged breakfast, lunch,
                                dinner, drinks or all day; guests switch menu
                                with the daypart tabs.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Reservations</span
                                >
                                — guests request a table with party size, date,
                                time and notes; owners confirm or cancel from the
                                Reservations tab.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Order tracking</span
                                >
                                — after ordering, guests can follow the status
                                at
                                <code class="text-xs"
                                    >/restaurant/{username}/order/{reference}</code
                                >; the page refreshes every 20 seconds.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Share menu</span
                                >
                                — native share sheet or copy link.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Table service</span
                                >
                                — when the URL has a table number:
                                <code class="text-xs">?table=7</code>.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Opening hours</span
                                >
                                — ordering follows the restaurant's weekly
                                hours in its own timezone; outside them the menu
                                stays browsable and shows today's hours.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Paused notice</span
                                >
                                — ordering can be paused while the menu stays
                                online.
                            </li>
                        </ul>
                    </section>

                    <section id="orders" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Orders
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            A guest order is created with server-calculated
                            totals, a unique reference
                            (<code class="text-xs">ORD-XXXXXX</code>), the
                            restaurant's currency and a starting status of
                            <code class="text-xs">new</code>. The restaurant
                            owner receives an email, and the configured POS
                            webhook is called after the response.
                        </p>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Restaurant settings control the checkout charges:
                            <strong>tax rate</strong>,
                            <strong>service charge</strong>,
                            <strong>delivery fee</strong>,
                            <strong>minimum order</strong> and whether delivery
                            is offered. Totals are always recalculated on the
                            server from the menu prices and chosen options;
                            optional tips and promo-code discounts are applied
                            server-side. The same tab controls TextBee SMS
                            updates and the loyalty points ledger.
                        </p>
                        <p class="mt-3 text-sm text-muted-foreground">
                            The <strong>Reports</strong> tab summarises revenue,
                            average order value, items sold, daily sales, order
                            types and best sellers, with a CSV export. The
                            restaurant <strong>Team</strong> card lets the owner
                            add managers (full menu and settings access) and
                            staff (orders and reservations). Contact-form
                            messages appear in the workspace
                            <strong>Inbox</strong> as well as being emailed.
                        </p>
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Status
                                        </th>
                                        <th class="py-2 font-medium">Meaning</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">new</code>
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Received, not started.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs"
                                                >preparing</code
                                            >
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            In the kitchen.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">ready</code>
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Ready to serve or collect.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs"
                                                >completed</code
                                            >
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Delivered and closed.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs"
                                                >cancelled</code
                                            >
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Cancelled; kept for history.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-4 text-sm text-muted-foreground">
                            Order types:
                            <code class="text-xs">dine_in</code>,
                            <code class="text-xs">takeaway</code>,
                            <code class="text-xs">delivery</code>. A table number
                            is required for dine-in. Totals:
                            <code class="text-xs">subtotal_cents</code> and
                            <code class="text-xs">total_cents</code> (currently
                            equal), plus a currency snapshot.
                        </p>
                    </section>

                    <section id="qr" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            QR codes
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            The dashboard renders an SVG QR code at
                            <code class="text-xs"
                                >/restaurant/{username}/qr</code
                            >. Add
                            <code class="text-xs">?table=7</code>
                            to bake the table into the link, and
                            <code class="text-xs">&amp;download=1</code>
                            for an attachment. Scanning opens the public menu with
                            <code class="text-xs">table=7</code>, which pre-fills
                            the order form and enables guest service buttons.
                        </p>
                    </section>

                    <section id="service-requests" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Guest requests
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Guests at a table can call a waiter, request the bill
                            or ask for a clean table. Requests are stored with the
                            restaurant, table number, type and status, shown in
                            the hub inbox, and marked done by staff.
                        </p>
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Type
                                        </th>
                                        <th class="py-2 pr-4 font-medium">
                                            Label
                                        </th>
                                        <th class="py-2 font-medium">Notes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">waiter</code>
                                        </td>
                                        <td class="py-2 pr-4">Call waiter</td>
                                        <td class="py-2 text-muted-foreground">
                                            Guest needs assistance.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">bill</code>
                                        </td>
                                        <td class="py-2 pr-4">Request bill</td>
                                        <td class="py-2 text-muted-foreground">
                                            Ready to pay.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">cleaning</code>
                                        </td>
                                        <td class="py-2 pr-4">Clean table</td>
                                        <td class="py-2 text-muted-foreground">
                                            Table needs clearing.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-3 text-xs text-muted-foreground">
                            The public form is throttled to 6 requests per minute
                            per client and includes a honeypot field.
                        </p>
                    </section>

                    <section id="pos-overview" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            POS integration
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            There is no per-vendor plugin to install. A POS
                            connects in one of two ways, or both:
                        </p>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <div class="rounded-xl border p-4 text-sm">
                                <p class="font-semibold">1. Push (webhooks)</p>
                                <p
                                    class="mt-1 text-xs leading-relaxed text-muted-foreground"
                                >
                                    Save an HTTPS endpoint in the hub. Every new
                                    order is POSTed there as signed JSON. Best
                                    when your POS or middleware can receive HTTP
                                    requests.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4 text-sm">
                                <p class="font-semibold">2. Pull (REST API)</p>
                                <p
                                    class="mt-1 text-xs leading-relaxed text-muted-foreground"
                                >
                                    Issue a bearer token and poll
                                    <code class="text-xs">/orders</code>, post
                                    new orders, then push status changes and
                                    sold-out flags back. Best for POS software
                                    with an outbound HTTP client.
                                </p>
                            </div>
                        </div>
                        <p class="mt-4 text-sm text-muted-foreground">
                            Typical flow: guest orders → order stored → signed
                            webhook sent after the guest response → POS replies
                            2xx → POS patches status → guest-facing status
                            reflects the change. Every webhook attempt is logged
                            with status, error and attempt count.
                        </p>
                    </section>

                    <section id="pos-auth" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            API tokens &amp; authentication
                        </h2>
                        <ol
                            class="mt-4 list-decimal space-y-2 pl-5 text-sm text-muted-foreground"
                        >
                            <li>
                                Open <strong>Developer</strong> in the sidebar
                                and select the restaurant.
                            </li>
                            <li>
                                Under <strong>API keys</strong>, enter a name
                                (for example “Bar POS”) and choose
                                <strong>Generate key</strong>.
                            </li>
                            <li>
                                Copy the token immediately. It is shown once and
                                stored only as a SHA-256 hash.
                            </li>
                            <li>
                                Send it on every request:
                                <code class="text-xs"
                                    >Authorization: Bearer pos_…</code
                                >.
                            </li>
                        </ol>
                        <p class="mt-3 text-sm text-muted-foreground">
                            A token is scoped to one restaurant: it can only read
                            and update that restaurant's menu and orders. Tokens
                            record their last use and can be revoked at any time;
                            revocation takes effect immediately.
                        </p>
                        <div class="mt-4">
                            <CodeBlock :code="curlMenu" language="bash" />
                        </div>
                    </section>

                    <section id="api-menu" class="scroll-mt-24">
                        <div
                            class="flex flex-wrap items-center gap-2 text-xs"
                        >
                            <span
                                class="rounded-md bg-emerald-500/15 px-2 py-1 font-mono font-semibold text-emerald-700 dark:text-emerald-300"
                            >
                                GET
                            </span>
                            <code class="text-sm">{{ props.apiBase }}/menu</code>
                        </div>
                        <h2 class="mt-3 text-2xl font-semibold tracking-tight">
                            Read the menu
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Returns the restaurant, its ordering state and the
                            full catalog, including hidden sections and
                            unavailable items so the POS can stay in sync.
                            <code class="text-xs">price_cents</code> is null when
                            the price cannot be parsed; such items cannot be
                            ordered.
                        </p>
                        <div class="mt-4">
                            <CodeBlock :code="menuResponse" language="json" />
                        </div>
                    </section>

                    <section id="api-orders" class="scroll-mt-24">
                        <div
                            class="flex flex-wrap items-center gap-2 text-xs"
                        >
                            <span
                                class="rounded-md bg-sky-500/15 px-2 py-1 font-mono font-semibold text-sky-700 dark:text-sky-300"
                            >
                                GET
                            </span>
                            <code class="text-sm">{{ props.apiBase }}/orders</code>
                        </div>
                        <h2 class="mt-3 text-2xl font-semibold tracking-tight">
                            Pull orders
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Newest first. Returns at most 100 orders per call.
                        </p>
                        <p class="mt-2 text-sm text-muted-foreground">
                            <strong>POST</strong>
                            <code class="text-xs">/orders</code> creates an
                            order from the POS. Send customer details, order
                            type and items (with optional option IDs); prices,
                            charges and promo codes are calculated by the same
                            server logic as guest checkout. Delivery orders
                            require an address.
                        </p>
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Query
                                        </th>
                                        <th class="py-2 pr-4 font-medium">
                                            Type
                                        </th>
                                        <th class="py-2 font-medium">Notes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">status</code>
                                        </td>
                                        <td class="py-2 pr-4">
                                            order status
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Filter by new, preparing, ready,
                                            completed or cancelled.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">since</code>
                                        </td>
                                        <td class="py-2 pr-4">ISO date</td>
                                        <td class="py-2 text-muted-foreground">
                                            Only orders updated at or after this
                                            timestamp — ideal for polling.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">limit</code>
                                        </td>
                                        <td class="py-2 pr-4">1–100</td>
                                        <td class="py-2 text-muted-foreground">
                                            Defaults to 50.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4">
                            <CodeBlock :code="curlOrders" language="bash" />
                        </div>
                        <div class="mt-3">
                            <CodeBlock
                                :code="ordersResponse"
                                language="json"
                            />
                        </div>
                    </section>

                    <section id="api-order-update" class="scroll-mt-24">
                        <div
                            class="flex flex-wrap items-center gap-2 text-xs"
                        >
                            <span
                                class="rounded-md bg-amber-500/15 px-2 py-1 font-mono font-semibold text-amber-700 dark:text-amber-300"
                            >
                                PATCH
                            </span>
                            <code class="text-sm"
                                >{{ props.apiBase }}/orders/{reference}</code
                            >
                        </div>
                        <h2 class="mt-3 text-2xl font-semibold tracking-tight">
                            Update an order status
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Body:
                            <code class="text-xs">{"status": "preparing"}</code>.
                            The status is required and must be one of the five
                            values. Returns the full order, same shape as the
                            list endpoint.
                        </p>
                        <div class="mt-4">
                            <CodeBlock
                                :code="curlOrderUpdate"
                                language="bash"
                            />
                        </div>
                        <p class="mt-3 text-xs text-muted-foreground">
                            A reference that belongs to another restaurant
                            returns 404, not 403 — references are never leaked
                            across tenants.
                        </p>
                    </section>

                    <section id="api-items" class="scroll-mt-24">
                        <div
                            class="flex flex-wrap items-center gap-2 text-xs"
                        >
                            <span
                                class="rounded-md bg-amber-500/15 px-2 py-1 font-mono font-semibold text-amber-700 dark:text-amber-300"
                            >
                                PATCH
                            </span>
                            <code class="text-sm"
                                >{{ props.apiBase }}/items/{id}</code
                            >
                        </div>
                        <h2 class="mt-3 text-2xl font-semibold tracking-tight">
                            Mark items sold out
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Send
                            <code class="text-xs">is_available</code>
                            (boolean) and/or
                            <code class="text-xs">price</code>
                            (string, max 30). Everything else about the item is
                            unchanged. Items outside the token's restaurant return
                            404.
                        </p>
                        <div class="mt-4">
                            <CodeBlock :code="curlItemUpdate" language="bash" />
                        </div>
                        <div class="mt-3">
                            <CodeBlock :code="itemResponse" language="json" />
                        </div>
                    </section>

                    <section id="webhooks" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Webhooks
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Configure one HTTPS URL per restaurant. Save it in
                            <strong>Developer → Webhooks</strong>; a 40-character
                            signing secret is generated on first save and can be
                            copied once. Use
                            <strong>Send test webhook</strong>
                            to verify reachability.
                        </p>
                        <h3 class="mt-6 text-lg font-semibold">Events</h3>
                        <div class="mt-3 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Event
                                        </th>
                                        <th class="py-2 font-medium">When</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs"
                                                >order.created</code
                                            >
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            After a guest order is stored.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs"
                                                >order.updated</code
                                            >
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            After the order status changes, with
                                            the previous status in the payload.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">ping</code>
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Only when you press “Send test
                                            webhook”.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <h3 class="mt-6 text-lg font-semibold">Headers</h3>
                        <div class="mt-3 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Header
                                        </th>
                                        <th class="py-2 font-medium">Value</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs"
                                                >Content-Type</code
                                            >
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            application/json
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs"
                                                >X-OneNetly-Event</code
                                            >
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            order.created or ping
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs"
                                                >X-OneNetly-Signature</code
                                            >
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Lowercase hex HMAC-SHA256 of the raw
                                            body
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs"
                                                >X-OneNetly-Delivery</code
                                            >
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Delivery id, useful for logs
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <h3 class="mt-6 text-lg font-semibold">Payload</h3>
                        <div class="mt-3">
                            <CodeBlock
                                :code="webhookPayload"
                                language="json"
                            />
                        </div>

                        <h3 class="mt-6 text-lg font-semibold">
                            Delivery &amp; retries
                        </h3>
                        <ul
                            class="mt-3 space-y-2 text-sm text-muted-foreground"
                        >
                            <li>
                                Respond with any 2xx within 4 seconds to
                                acknowledge.
                            </li>
                            <li>
                                Non-2xx responses and network errors are retried
                                once, about 300 ms later.
                            </li>
                            <li>
                                Each attempt records status code, error, attempt
                                count and time; the last six appear in the hub.
                            </li>
                            <li>
                                Deliveries run after the guest response, so a slow
                                endpoint never delays ordering.
                            </li>
                            <li>
                                Clear the webhook URL to stop deliveries; the
                                signing secret is kept for later reuse.
                            </li>
                        </ul>
                    </section>

                    <section id="signatures" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Verifying signatures
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Compute HMAC-SHA256 over the <em>raw</em> request
                            body with the signing secret and compare with
                            <code class="text-xs">X-OneNetly-Signature</code>
                            using a timing-safe comparison. Do not re-serialize
                            the JSON before hashing.
                        </p>
                        <div class="mt-4 space-y-3">
                            <CodeBlock :code="verifyPhp" language="php" />
                            <CodeBlock :code="verifyNode" language="javascript" />
                        </div>
                    </section>

                    <section id="errors" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Errors
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Errors are JSON with a
                            <code class="text-xs">message</code>; validation
                            errors also include an
                            <code class="text-xs">errors</code>
                            object keyed by field.
                        </p>
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Status
                                        </th>
                                        <th class="py-2 pr-4 font-medium">
                                            When
                                        </th>
                                        <th class="py-2 font-medium">
                                            Example message
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4">401</td>
                                        <td class="py-2 pr-4">
                                            Missing or invalid bearer token
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            <code class="text-xs"
                                                >Invalid POS API token.</code
                                            >
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">404</td>
                                        <td class="py-2 pr-4">
                                            Order or item outside this
                                            restaurant, or unknown reference
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            <code class="text-xs">Not Found</code>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">422</td>
                                        <td class="py-2 pr-4">
                                            Invalid status, price or availability
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            <code class="text-xs"
                                                >The selected status is
                                                invalid.</code
                                            >
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section id="whatsapp-setup" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Connecting WhatsApp (Cloud API)
                        </h2>
                        <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
                            Your own Meta WhatsApp Business number sends every
                            message — campaign, automation or inbox reply. There
                            are two ways to connect it: the
                            <strong>Connect with Meta</strong> card when the
                            administrator has enabled Embedded Signup, or the
                            manual fields in
                            <strong>WhatsApp → Settings</strong>. Both end on the
                            same saved credentials.
                        </p>

                        <h3 class="mt-6 text-lg font-semibold">
                            Get the credentials from Meta
                        </h3>
                        <ol
                            class="mt-3 space-y-2 text-sm text-muted-foreground"
                        >
                            <li>
                                <span class="font-medium text-foreground"
                                    >1. Open the WhatsApp API setup.</span
                                >
                                In
                                <code class="text-xs"
                                    >developers.facebook.com</code
                                >
                                → your Meta app → WhatsApp → API setup, or Meta
                                Business Suite → Settings → Business settings →
                                Accounts → WhatsApp Business account → API setup.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >2. Add the sending number.</span
                                >
                                Register and verify the business phone number
                                and get its display name approved. It must not be
                                active in the normal WhatsApp app at the same
                                time.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >3. Copy the Phone number ID.</span
                                >
                                It is the long numeric ID next to the number on
                                the API setup page — not the phone number
                                itself. OneNetly posts messages to this ID.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >4. Copy the WhatsApp Business Account
                                    ID.</span
                                >
                                WhatsApp Manager → Account overview. Optional
                                for sending; required to sync approved
                                templates.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >5. Create a permanent token.</span
                                >
                                Business settings → Users → System users → Add,
                                give it your app and the WhatsApp account as
                                assets, then Generate new token with
                                <code class="text-xs"
                                    >whatsapp_business_messaging</code
                                >
                                and
                                <code class="text-xs"
                                    >whatsapp_business_management</code
                                >. It is shown once, so store it safely. The
                                temporary token on the API setup page expires in
                                24 hours and is only useful for testing.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >6. Paste it all in OneNetly.</span
                                >
                                WhatsApp → Settings: tick
                                <strong>Enable WhatsApp</strong>, fill Display
                                number, Phone number ID, WhatsApp Business
                                Account ID and Access token, choose whether Order
                                updates and Booking updates send, then
                                <strong>Save settings</strong>.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >7. Test the connection.</span
                                >
                                OneNetly reads the phone number from Graph API
                                and reports the verified business name and
                                number. A failure shows Meta's own reason — an
                                expired token, the wrong phone number ID or a
                                missing permission.
                            </li>
                        </ol>
                        <p class="mt-3 text-sm text-muted-foreground">
                            An administrator also has to keep WhatsApp enabled
                            platform-wide in
                            <strong>Admin → Settings → WhatsApp</strong>; the
                            workspace switch alone cannot send anything while it
                            is off. Inbound messages and STOP handling also need
                            the webhook below to be reachable.
                        </p>

                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Field
                                        </th>
                                        <th class="py-2 pr-4 font-medium">
                                            Where it comes from
                                        </th>
                                        <th class="py-2 font-medium">Notes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Display number
                                        </td>
                                        <td class="py-2 pr-4">
                                            Your business number in E.164
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            A label for the workspace. Meta uses
                                            the phone number ID, not this.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Phone number ID
                                        </td>
                                        <td class="py-2 pr-4">
                                            API setup page
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Routes sending and matches inbound
                                            webhooks to this workspace, so it
                                            must be the same number.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            WhatsApp Business Account ID
                                        </td>
                                        <td class="py-2 pr-4">
                                            WhatsApp Manager → Account overview
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Optional. Without it template sync
                                            returns an empty list.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Access token
                                        </td>
                                        <td class="py-2 pr-4">
                                            System user token
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Stored encrypted and never sent back
                                            to the browser. Leave blank to keep
                                            the saved token; 
                                            <strong>Remove the saved token</strong>
                                            clears it.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Order / Booking updates
                                        </td>
                                        <td class="py-2 pr-4">
                                            Your choice per workspace
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Turn each group of built-in
                                            automations on or off without
                                            editing every message.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Meta's own help for these steps:
                            <a
                                href="https://developers.facebook.com/docs/whatsapp/cloud-api/get-started"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="font-medium text-foreground underline underline-offset-4"
                            >
                                WhatsApp Cloud API — get started
                            </a>
                            and
                            <a
                                href="https://developers.facebook.com/docs/whatsapp/business-management-api/get-started"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="font-medium text-foreground underline underline-offset-4"
                            >
                                Business Management API tokens
                            </a>
                            .
                        </p>
                    </section>

                    <section id="whatsapp-webhook" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Webhook &amp; verification
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Inbound messages, button replies, delivery receipts
                            and STOP requests all arrive by webhook. Nothing
                            inbound works until Meta can reach your installation.
                        </p>
                        <ol
                            class="mt-3 space-y-2 text-sm text-muted-foreground"
                        >
                            <li>
                                <span class="font-medium text-foreground"
                                    >1. Callback URL.</span
                                >
                                <code class="text-xs"
                                    >https://your-domain/webhooks/whatsapp</code
                                >
                                — GET for the handshake, POST for events. Use
                                HTTPS with a valid certificate; local development
                                needs a public tunnel.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >2. Verify token.</span
                                >
                                Set by the administrator in
                                <strong>Admin → Settings → WhatsApp</strong>. Meta
                                echoes it as
                                <code class="text-xs">hub.verify_token</code>
                                and the application answers with
                                <code class="text-xs">hub.challenge</code> as
                                plain text. A wrong or missing token is refused
                                with 403.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >3. App secret.</span
                                >
                                Also in the admin WhatsApp settings, and it must
                                match the Meta app secret. Every POST is checked
                                against
                                <code class="text-xs"
                                    >X-Hub-Signature-256</code
                                >
                                (HMAC-SHA256 of the raw body) and rejected with
                                401 when it does not match.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >4. Subscribe the fields.</span
                                >
                                Meta app → WhatsApp → Configuration → Edit: paste
                                the callback URL and verify token, then subscribe
                                to <code class="text-xs">messages</code>. Add
                                <code class="text-xs"
                                    >message_template_status_update</code
                                >
                                if you want approval changes recorded.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >5. Send a test message.</span
                                >
                                From a phone, message the business number. The
                                contact opens in Inbox and Contacts, the message
                                is stored, and the reply order runs: opt-out,
                                pause, flows, keyword rule, AI fallback, then the
                                welcome message for a brand new contact.
                            </li>
                        </ol>
                    </section>

                    <section id="whatsapp-limits" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Templates &amp; limits
                        </h2>
                        <div class="mt-4 space-y-4 text-sm">
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">
                                    The 24-hour service window
                                </p>
                                <p
                                    class="mt-1 leading-relaxed text-muted-foreground"
                                >
                                    Free-form text is allowed for 24 hours after
                                    the contact's last message. Outside that
                                    window Meta only delivers approved templates,
                                    so use a campaign or a built-in automation
                                    that points at a template name.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Templates</p>
                                <p
                                    class="mt-1 leading-relaxed text-muted-foreground"
                                >
                                    <strong>Templates → Sync</strong> pulls the
                                    approved templates from your WhatsApp
                                    Business Account — name, category, language,
                                    header, body, footer and buttons — and needs
                                    the account ID and a token with
                                    <code class="text-xs"
                                        >whatsapp_business_management</code
                                    >. Templates created here still go through
                                    Meta approval before they can be sent.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Daily sending limit</p>
                                <p
                                    class="mt-1 leading-relaxed text-muted-foreground"
                                >
                                    WhatsApp → Settings → Daily sending limit caps
                                    outbound messages per account per day across
                                    campaigns, flows and automations. 0 removes
                                    the cap. It protects your bill; Meta's own
                                    messaging tier still applies on top.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Failures and consent</p>
                                <p
                                    class="mt-1 leading-relaxed text-muted-foreground"
                                >
                                    A rejected send stores Meta's error on the
                                    message and keeps it visible in the inbox and
                                    Recent activity. Campaigns only send to
                                    opted-in contacts, an inbound message opts a
                                    contact in, and STOP opts them out until they
                                    reply START.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Media</p>
                                <p
                                    class="mt-1 leading-relaxed text-muted-foreground"
                                >
                                    Images, videos and documents are sent by
                                    public HTTPS link, so the file must be
                                    reachable without a login. Keep each file
                                    under Meta's size limit for its type.
                                </p>
                            </div>
                        </div>
                    </section>

                    <section id="automations" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Automations
                        </h2>
                        <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
                            Every connected channel has an
                            <strong>Automations</strong> tab built from the same
                            pieces: keyword rules, conversation flows, quiet
                            hours, an optional AI fallback and a pause switch.
                            Consent is shared, so a contact who replies
                            <code class="text-xs">STOP</code> on one channel is
                            left alone everywhere.
                        </p>
                        <div class="mt-5 grid gap-3 text-sm sm:grid-cols-3">
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">WhatsApp</p>
                                <p
                                    class="mt-1 text-xs leading-relaxed text-muted-foreground"
                                >
                                    Six built-in updates (welcome, orders,
                                    bookings), keyword rules,
                                    message/delay/tag flows and the AI agent.
                                    Open
                                    <code class="text-xs">/whatsapp</code> →
                                    Automations.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Facebook &amp; Instagram</p>
                                <p
                                    class="mt-1 text-xs leading-relaxed text-muted-foreground"
                                >
                                    Keyword rules plus multi-step flows for DMs,
                                    comments and new messages, from
                                    <code class="text-xs">/facebook</code> and
                                    <code class="text-xs">/instagram</code>.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Twitter</p>
                                <p
                                    class="mt-1 text-xs leading-relaxed text-muted-foreground"
                                >
                                    Keyword rules and mention flows, from
                                    <code class="text-xs">/twitter</code>.
                                    Replies are trimmed to 280 characters, and
                                    opt-out confirmations go out as a reply.
                                </p>
                            </div>
                        </div>

                        <h3 class="mt-6 text-lg font-semibold">
                            What answers first
                        </h3>
                        <ol
                            class="mt-3 space-y-2 text-sm text-muted-foreground"
                        >
                            <li>
                                <span class="font-medium text-foreground"
                                    >1. Opt-out.</span
                                >
                                STOP, unsubscribe, remove me, إلغاء, detener and
                                similar phrases record a block and send one
                                confirmation. START, resume, اشترك or continuar
                                turn automated messages back on. A blocked
                                contact never receives an automation.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >2. Human takeover.</span
                                >
                                A conversation a person replied in stays paused
                                until you resume automations on that thread.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >3. Channel pause.</span
                                >
                                The pause switch stops every automation on that
                                platform without deleting any of them.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >4. Conversation flow.</span
                                >
                                A contact already inside a flow has their answer
                                matched to the options the flow offered, and
                                moves to the step that option points at.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >5. New flow.</span
                                >
                                Otherwise the first active flow whose trigger
                                matches the message sends its first step.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >6. Keyword rule.</span
                                >
                                The enabled rule with the highest priority that
                                matches the text replies.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >7. AI fallback.</span
                                >
                                WhatsApp only, and only when it is switched on
                                and still under its daily cap.
                            </li>
                        </ol>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Quiet hours sit across the conversational steps: the
                            welcome message, keyword rules and the AI fallback
                            hold back inside the window, while flows and
                            order/booking updates keep running. Every sent or
                            skipped run is written to the activity feed with the
                            reason, so silence is always explainable.
                        </p>

                        <h3 class="mt-6 text-lg font-semibold">
                            Built-in WhatsApp updates
                        </h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            These six rows exist for every page. Turn each on,
                            edit its message, or point it at an approved
                            template from Meta. Placeholders:
                            <code class="text-xs">{customer}</code>
                            <code class="text-xs">{restaurant}</code>
                            <code class="text-xs">{reference}</code>
                            <code class="text-xs">{total}</code>
                            <code class="text-xs">{track_url}</code>
                            <code class="text-xs">{status}</code>
                            <code class="text-xs">{party}</code>
                            <code class="text-xs">{date}</code>
                            <code class="text-xs">{time}</code>.
                        </p>
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Key
                                        </th>
                                        <th class="py-2 pr-4 font-medium">
                                            Sent when
                                        </th>
                                        <th class="py-2 font-medium">Notes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">welcome</code>
                                        </td>
                                        <td class="py-2 pr-4">
                                            A new contact messages you
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Skipped during quiet hours.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs"
                                                >order_received</code
                                            >
                                        </td>
                                        <td class="py-2 pr-4">
                                            A guest places an order
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Includes the reference, total and
                                            tracking link.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs"
                                                >order_status</code
                                            >
                                        </td>
                                        <td class="py-2 pr-4">
                                            An order changes status
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Fires for new, preparing, ready,
                                            completed and cancelled.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs"
                                                >reservation_received</code
                                            >
                                        </td>
                                        <td class="py-2 pr-4">
                                            A guest requests a table
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Requires reservation updates to be on.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs"
                                                >reservation_status</code
                                            >
                                        </td>
                                        <td class="py-2 pr-4">
                                            A booking is confirmed or cancelled
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Sends once per status change.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs"
                                                >reservation_reminder</code
                                            >
                                        </td>
                                        <td class="py-2 pr-4">
                                            Before an upcoming confirmed booking
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Only for confirmed bookings.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section id="automation-rules" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Keyword rules
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            A keyword rule replies when an inbound message
                            contains one of its keywords. Rules are per channel
                            and per page, and the same matcher powers live
                            replies, the simulated test in the dashboard and the
                            activity reasons, so all three always agree.
                        </p>
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Field
                                        </th>
                                        <th class="py-2 pr-4 font-medium">
                                            Rules
                                        </th>
                                        <th class="py-2 font-medium">Notes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Name
                                        </td>
                                        <td class="py-2 pr-4">Required, 80</td>
                                        <td class="py-2 text-muted-foreground">
                                            Shown in the activity feed and the
                                            test result.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Keywords
                                        </td>
                                        <td class="py-2 pr-4">
                                            Required, 500, comma separated
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Matching ignores case and collapses
                                            repeated spaces; any keyword is
                                            enough.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Match mode
                                        </td>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">contains</code>,
                                            <code class="text-xs"
                                                >starts_with</code
                                            >
                                            or
                                            <code class="text-xs">exact</code>
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            <code class="text-xs">contains</code>
                                            is the default.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Priority
                                        </td>
                                        <td class="py-2 pr-4">0&ndash;100</td>
                                        <td class="py-2 text-muted-foreground">
                                            Highest wins; the older rule wins a
                                            tie. Give “prices” a higher number
                                            than “menu”.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Cooldown
                                        </td>
                                        <td class="py-2 pr-4">0&ndash;1440 minutes</td>
                                        <td class="py-2 text-muted-foreground">
                                            Per contact. After a reply, the same
                                            rule stays quiet for that contact
                                            until the cooldown passes. 0 answers
                                            every time.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Message
                                        </td>
                                        <td class="py-2 pr-4">Required, 1000</td>
                                        <td class="py-2 text-muted-foreground">
                                            Placeholders
                                            <code class="text-xs"
                                                >{customer}</code
                                            >
                                            and
                                            <code class="text-xs"
                                                >{restaurant}</code
                                            >
                                            are replaced before sending.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Enabled
                                        </td>
                                        <td class="py-2 pr-4">Boolean</td>
                                        <td class="py-2 text-muted-foreground">
                                            Disabled rules keep their settings
                                            but never match.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Use <strong>Test a message</strong> to see which rule
                            would answer. The result says whether quiet hours
                            hold it back, how long the cooldown still has to
                            run, or that the AI fallback would take over.
                        </p>
                    </section>

                    <section id="automation-flows" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Flows
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Flows send several messages in order. There are two
                            builders: the WhatsApp flow builder, where a
                            condition step branches the flow, and social flows
                            with branching options.
                        </p>

                        <h3 class="mt-6 text-lg font-semibold">WhatsApp flows</h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            A WhatsApp flow starts either when an inbound message
                            matches its trigger keywords, or on a contact's very
                            first message. It then runs up to 20 steps:
                        </p>
                        <ul class="mt-3 space-y-2 text-sm text-muted-foreground">
                            <li>
                                <span class="font-medium text-foreground"
                                    >Message</span
                                >
                                — up to 1000 characters, with
                                <code class="text-xs">{name}</code> and
                                <code class="text-xs">{restaurant}</code>
                                placeholders.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Delay</span
                                >
                                — 1 to 10080 minutes (7 days). The scheduler
                                advances due flows every minute, so a 24-hour
                                delay really waits a day.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Tag</span
                                >
                                — adds a tag to the contact's conversation, so
                                you can filter the inbox afterwards.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Condition</span
                                >
                                — checks whether the message that started the
                                flow contains a phrase, or whether the
                                conversation already carries a tag. Pick a step
                                for the matched outcome and another for the
                                otherwise outcome, or end the flow on either.
                            </li>
                        </ul>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Steps keep a stable id, so reordering or editing a
                            branch never sends a contact to the wrong step. A
                            branch can only point at a step in the same flow,
                            and a saved flow that would loop is stopped after a
                            few hops and marked failed instead of running
                            forever. The
                            <strong>Edit</strong> button on a saved flow reopens
                            it in the builder.
                        </p>
                        <p class="mt-3 text-sm text-muted-foreground">
                            A contact can be inside a flow only once at a time;
                            starting it again while it is active is ignored. A
                            failed send stops the flow and stores the error
                            instead of skipping ahead. A new-contact flow sends
                            the greeting, so the built-in welcome automation is
                            skipped for that contact.
                        </p>

                        <h3 class="mt-6 text-lg font-semibold">
                            Social flows (Facebook, Instagram, Twitter)
                        </h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            A social flow sends its first step when its trigger
                            matches. Every step can offer options; the contact's
                            next message is matched to an option label (or its
                            number) and the flow jumps to the step that option
                            points at. Facebook and Instagram keep the
                            conversation going in a DM; comment and mention flows
                            send only their first step. A session expires after
                            24 hours, and an answer that matches no option hands
                            the message to the keyword rules.
                        </p>
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Platform
                                        </th>
                                        <th class="py-2 font-medium">
                                            Triggers
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4">Facebook</td>
                                        <td class="py-2 text-muted-foreground">
                                            <code class="text-xs"
                                                >keyword</code
                                            >
                                            (keyword in a message),
                                            <code class="text-xs">dm</code>
                                            (any incoming message),
                                            <code class="text-xs"
                                                >comment</code
                                            >
                                            (new comment; keywords optional).
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">Instagram</td>
                                        <td class="py-2 text-muted-foreground">
                                            Same three triggers as Facebook.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">Twitter</td>
                                        <td class="py-2 text-muted-foreground">
                                            <code class="text-xs"
                                                >mention</code
                                            >
                                            (new mention) and
                                            <code class="text-xs"
                                                >keyword</code
                                            >
                                            (keyword in a mention).
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Placeholders:
                            <code class="text-xs">{customer}</code> /
                            <code class="text-xs">{username}</code> for the
                            contact, <code class="text-xs">{page}</code> for the
                            Facebook page name and
                            <code class="text-xs">{account}</code> for the
                            Instagram or Twitter handle. The builder's
                            <strong>Simulate</strong> panel walks the flow without
                            sending anything and warns about empty steps, options
                            that point nowhere, unreachable steps and Twitter
                            messages that will be trimmed to 280 characters.
                        </p>
                    </section>

                    <section id="automation-hours" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Quiet hours &amp; pause
                        </h2>
                        <div class="mt-4 space-y-4 text-sm">
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Quiet hours</p>
                                <p
                                    class="mt-1 leading-relaxed text-muted-foreground"
                                >
                                    Off by default. Set a start and end time to
                                    keep conversational auto-replies inside your
                                    working day. Windows that cross midnight work
                                    (22:00 to 08:00), and the times use the
                                    page's own timezone. The welcome message,
                                    keyword replies and the AI fallback stay
                                    silent inside the window and log the reason;
                                    flows and order/booking updates still run.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Channel pause</p>
                                <p
                                    class="mt-1 leading-relaxed text-muted-foreground"
                                >
                                    One switch per platform stops every
                                    automation on it — rules, flows and the AI
                                    fallback. Nothing is deleted, and switching it
                                    back on resumes immediately. Use it during a
                                    service rush or an outage.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Conversation pause</p>
                                <p
                                    class="mt-1 leading-relaxed text-muted-foreground"
                                >
                                    Replying to a customer in the inbox pauses
                                    automations for that one conversation, so
                                    nobody talks over your staff.
                                    <strong>Resume</strong> on the conversation
                                    hands it back to the automations.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Opt-in and opt-out</p>
                                <p
                                    class="mt-1 leading-relaxed text-muted-foreground"
                                >
                                    Opt-outs are stored per contact and channel
                                    and are checked before anything else, so a
                                    stopped contact receives no campaign or
                                    automation. Campaigns only send to opted-in
                                    WhatsApp contacts, and a STOP also clears the
                                    contact's opt-in flag.
                                </p>
                            </div>
                        </div>
                    </section>

                    <section id="automation-ai" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            AI fallback &amp; agent
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            Both features use the Google AI Studio keys and models
                            configured by an administrator in
                            <strong>Admin → Settings → AI assistant</strong>.
                            They are off unless you switch them on.
                        </p>
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Feature
                                        </th>
                                        <th class="py-2 pr-4 font-medium">
                                            When it answers
                                        </th>
                                        <th class="py-2 font-medium">Limits</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            AI fallback
                                        </td>
                                        <td class="py-2 pr-4">
                                            WhatsApp, only after no enabled
                                            keyword rule matched
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Daily cap 0&ndash;200 replies per
                                            page (0 turns it off). Follows quiet
                                            hours; the cap resets at midnight.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            AI agent
                                        </td>
                                        <td class="py-2 pr-4">
                                            Chats you hand to it, or inbound
                                            messages when auto-reply is on
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Name, tone, persona and instructions
                                            are per page; handoff keywords pass
                                            the conversation back to a person.
                                            <strong
                                                >AI replies per conversation</strong
                                            >
                                            caps one thread (0 = no limit), so a
                                            loop cannot talk to a single customer
                                            all day.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Rule suggestions
                                        </td>
                                        <td class="py-2 pr-4">
                                            On demand, from recent inbound
                                            questions
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Six requests a minute. Review every
                                            suggestion before adding it as a
                                            rule.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-3 text-sm text-muted-foreground">
                            The agent can use the help-centre articles when
                            knowledge is enabled, must follow the brand voice and
                            claims-to-avoid settings, and never sends a message
                            to an opted-out contact. Per-customer daily limits on
                            AI drafts apply as well; the request counter is in
                            <strong>Settings → Usage</strong>. The
                            per-conversation cap counts the AI replies sent to
                            that contact in the last 24 hours, so it frees the
                            thread again the next day.
                        </p>
                    </section>

                    <section id="automation-actions" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Post-run actions
                        </h2>
                        <p class="mt-3 text-sm text-muted-foreground">
                            <strong>Settings → Automations</strong> adds three
                            optional actions that run once for every automated
                            reply, on every channel. They never delay the reply
                            itself.
                        </p>
                        <ul class="mt-4 space-y-2 text-sm text-muted-foreground">
                            <li>
                                <span class="font-medium text-foreground"
                                    >Capture the lead</span
                                >
                                — adds the contact to the WhatsApp CRM and opens
                                a deal titled “New lead from …”, tagged with the
                                channel that started it.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Email me</span
                                >
                                — sends a short summary to the account email with
                                a link to the dashboard.
                            </li>
                            <li>
                                <span class="font-medium text-foreground"
                                    >Webhook</span
                                >
                                — POSTs the run to your URL with a 3 second
                                timeout. Clear the URL to stop deliveries.
                            </li>
                        </ul>
                        <div class="mt-4 space-y-3">
                            <CodeBlock
                                :code="automationWebhookPayload"
                                language="json"
                            />
                        </div>
                        <p class="mt-3 text-sm text-muted-foreground">
                            The body is signed with
                            <code class="text-xs"
                                >X-Automation-Signature</code
                            >: HMAC-SHA256 of the raw body keyed with the
                            application key. Compare it with a timing-safe check
                            before trusting the payload, the same way the POS
                            webhook signature is verified.
                        </p>
                    </section>

                    <section id="reference" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Reference tables
                        </h2>

                        <h3 class="mt-6 text-lg font-semibold">
                            Order statuses
                        </h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            <code class="text-xs"
                                >new · preparing · ready · completed ·
                                cancelled</code
                            >
                        </p>

                        <h3 class="mt-6 text-lg font-semibold">Order types</h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            <code class="text-xs"
                                >dine_in · takeaway · delivery</code
                            >
                        </p>

                        <h3 class="mt-6 text-lg font-semibold">
                            Allergen codes
                        </h3>
                        <div class="mt-3 flex flex-wrap gap-2 text-xs">
                            <span
                                v-for="allergen in [
                                    'gluten',
                                    'crustaceans',
                                    'eggs',
                                    'fish',
                                    'peanuts',
                                    'soybeans',
                                    'milk',
                                    'nuts',
                                    'celery',
                                    'mustard',
                                    'sesame',
                                    'sulphites',
                                    'lupin',
                                    'molluscs',
                                ]"
                                :key="allergen"
                                class="rounded-full border px-2.5 py-1 font-mono"
                            >
                                {{ allergen }}
                            </span>
                        </div>

                        <h3 class="mt-6 text-lg font-semibold">
                            Menu currencies
                        </h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            <code class="text-xs"
                                >USD · EUR · GBP · CAD · AUD · INR · NGN · KES ·
                                ZAR · AED</code
                            >
                        </p>

                        <h3 class="mt-6 text-lg font-semibold">
                            Throttles &amp; upload limits
                        </h3>
                        <div class="mt-3 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Action
                                        </th>
                                        <th class="py-2 font-medium">Limit</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4">
                                            Public order submit
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            10 / minute
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            Guest service request
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            6 / minute
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            Contact message
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            5 / minute
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            Page password attempts
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            6 / minute
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            Menu item image
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            2 MB, JPEG/PNG/WebP
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            Webhook delivery
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            4s timeout, 2 attempts
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section id="security" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Security &amp; limits
                        </h2>
                        <ul class="mt-4 space-y-2 text-sm text-muted-foreground">
                            <li>
                                Tokens are hashed with SHA-256 and shown once; the
                                plain value is never stored or listed.
                            </li>
                            <li>
                                Every API request is scoped to the token's
                                restaurant. Cross-tenant resources return 404.
                            </li>
                            <li>
                                A POS token cannot delete the menu, delete orders
                                or change restaurant settings.
                            </li>
                            <li>
                                Webhooks are signed with HMAC-SHA256; verify with
                                a timing-safe comparison before trusting a
                                payload.
                            </li>
                            <li>
                                Order payloads contain customer contact details.
                                Store them only where you already store POS
                                customer data.
                            </li>
                            <li>
                                Revoke a token immediately if a device is lost;
                                revocation takes effect on the next request.
                            </li>
                        </ul>
                    </section>

                    <section id="biolink-overview" class="scroll-mt-24">
                        <p
                            class="text-[11px] font-semibold tracking-[0.2em] text-muted-foreground uppercase"
                        >
                            Product guide
                        </p>
                        <h2 class="mt-1 text-2xl font-semibold tracking-tight">
                            BioLink
                        </h2>
                        <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
                            The BioLink product is completely separate from
                            restaurants. Every account gets one biolink profile at
                            <code class="text-xs">/{username}</code>, managed
                            from <strong>My page</strong> and
                            <strong>Links</strong> in the sidebar. A restaurant
                            profile never appears as a biolink — opening its
                            biolink URL redirects to the menu page.
                        </p>
                        <div class="mt-5 grid gap-3 sm:grid-cols-3 text-sm">
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Profile</p>
                                <p
                                    class="mt-1 text-xs leading-relaxed text-muted-foreground"
                                >
                                    Avatar, name, bio, accent colour and one of
                                    eight page templates.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Links</p>
                                <p
                                    class="mt-1 text-xs leading-relaxed text-muted-foreground"
                                >
                                    Reorderable link buttons with icons, active
                                    toggles, scheduling and click tracking.
                                </p>
                            </div>
                            <div class="rounded-xl border p-4">
                                <p class="font-semibold">Sharing</p>
                                <p
                                    class="mt-1 text-xs leading-relaxed text-muted-foreground"
                                >
                                    Social icons, contact form, vCard download,
                                    SEO metadata, QR code and optional password.
                                </p>
                            </div>
                        </div>
                    </section>

                    <section id="biolink-page" class="scroll-mt-24">
                        <h3 class="text-xl font-semibold tracking-tight">
                            Page settings
                        </h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            These fields live under <strong>My page</strong>. The
                            editor shows a live preview beside the form and saves
                            with <strong>Save changes</strong>.
                        </p>
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Field
                                        </th>
                                        <th class="py-2 pr-4 font-medium">
                                            Rules
                                        </th>
                                        <th class="py-2 font-medium">Notes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Username
                                        </td>
                                        <td class="py-2 pr-4">
                                            Unique, shortened to the public URL
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Reserved words (admin, docs, restaurant,
                                            …) are rejected.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Display name
                                        </td>
                                        <td class="py-2 pr-4">Optional</td>
                                        <td class="py-2 text-muted-foreground">
                                            Falls back to the account name.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">Bio</td>
                                        <td class="py-2 pr-4">280 characters</td>
                                        <td class="py-2 text-muted-foreground">
                                            Shown under the name; also the default
                                            meta description.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Avatar
                                        </td>
                                        <td class="py-2 pr-4">
                                            PNG/JPEG/WebP, max 2 MB
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Initials are shown when empty; also used
                                            as the share image.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Template
                                        </td>
                                        <td class="py-2 pr-4">8 layouts</td>
                                        <td class="py-2 text-muted-foreground">
                                            Background, typography and card style.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Accent colour
                                        </td>
                                        <td class="py-2 pr-4">6 themes</td>
                                        <td class="py-2 text-muted-foreground">
                                            Indigo, emerald, rose, amber, sky or
                                            slate accents.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Business type
                                        </td>
                                        <td class="py-2 pr-4">
                                            Personal, Creator, Professional, Shop /
                                            retail, Service business, Nonprofit
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Descriptive only.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Business profile
                                        </td>
                                        <td class="py-2 pr-4">All optional</td>
                                        <td class="py-2 text-muted-foreground">
                                            Company, job title, contact email,
                                            phone, website, address — these power
                                            the vCard.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Page is public
                                        </td>
                                        <td class="py-2 pr-4">Boolean</td>
                                        <td class="py-2 text-muted-foreground">
                                            Off hides the page and every link
                                            (404).
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Contact form
                                        </td>
                                        <td class="py-2 pr-4">Boolean</td>
                                        <td class="py-2 text-muted-foreground">
                                            Adds a message form; messages are
                                            emailed to the account address.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            SEO title / description
                                        </td>
                                        <td class="py-2 pr-4">70 / 160</td>
                                        <td class="py-2 text-muted-foreground">
                                            Default to display name and bio.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section id="biolink-links" class="scroll-mt-24">
                        <h3 class="text-xl font-semibold tracking-tight">
                            Links
                        </h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            <strong>Links</strong> in the sidebar manages the
                            buttons on the page. Every link belongs to the
                            account's biolink profile and appears in the order
                            shown there.
                        </p>
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Field
                                        </th>
                                        <th class="py-2 pr-4 font-medium">
                                            Rules
                                        </th>
                                        <th class="py-2 font-medium">Notes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Title
                                        </td>
                                        <td class="py-2 pr-4">Required, 255</td>
                                        <td class="py-2 text-muted-foreground">
                                            Button label.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">URL</td>
                                        <td class="py-2 pr-4">
                                            Required http(s) or mailto
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Opened through a tracked redirect.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Icon
                                        </td>
                                        <td class="py-2 pr-4">
                                            17 icon keys, optional
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Auto-detected from well-known hosts
                                            (GitHub, YouTube, Spotify, …) when
                                            left blank.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Active
                                        </td>
                                        <td class="py-2 pr-4">Boolean</td>
                                        <td class="py-2 text-muted-foreground">
                                            Off pauses the link without deleting
                                            it.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4 font-medium">
                                            Starts / ends
                                        </td>
                                        <td class="py-2 pr-4">
                                            Optional date-times
                                        </td>
                                        <td class="py-2 text-muted-foreground">
                                            Schedules a link to appear and
                                            disappear automatically.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-3 text-xs text-muted-foreground">
                            Statuses: <code class="text-xs">live</code>,
                            <code class="text-xs">paused</code>,
                            <code class="text-xs">scheduled</code> and
                            <code class="text-xs">expired</code>. Actions: add,
                            edit, duplicate, drag to reorder, delete. Plan limits
                            are enforced when adding or duplicating; a limit hit
                            shows an upgrade message.
                        </p>
                        <div class="mt-3 space-y-2 text-sm text-muted-foreground">
                            <p>
                                Every click goes through
                                <code class="text-xs">/l/{link}</code>, which checks
                                that the page is published and the link is live,
                                records the click for real visitors, then
                                redirects to the destination. Bursts are capped at
                                60 recorded clicks per IP per minute, and the
                                redirect itself is never blocked.
                            </p>
                            <p>
                                Icon keys:
                                <code class="text-xs"
                                    >link · globe · mail · calendar · video ·
                                    music · camera · store · briefcase · book ·
                                    mic · podcast · gamepad · heart · star ·
                                    download · code</code
                                >.
                            </p>
                        </div>
                    </section>

                    <section id="biolink-templates" class="scroll-mt-24">
                        <h3 class="text-xl font-semibold tracking-tight">
                            Templates &amp; themes
                        </h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            The template controls the page background, shape and
                            typography; the theme controls the accent colour used
                            by the avatar ring, social icons and buttons. Both are
                            independent of restaurant menu templates.
                        </p>
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="py-2 pr-4 font-medium">
                                            Key
                                        </th>
                                        <th class="py-2 pr-4 font-medium">
                                            Name
                                        </th>
                                        <th class="py-2 font-medium">Look</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">classic</code>
                                        </td>
                                        <td class="py-2 pr-4">Classic</td>
                                        <td class="py-2 text-muted-foreground">
                                            Soft neutral gradient, rounded cards.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">gradient</code>
                                        </td>
                                        <td class="py-2 pr-4">Gradient</td>
                                        <td class="py-2 text-muted-foreground">
                                            Indigo → fuchsia → sky wash.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">dark</code>
                                        </td>
                                        <td class="py-2 pr-4">Dark</td>
                                        <td class="py-2 text-muted-foreground">
                                            Near-black slate with light text.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">soft</code>
                                        </td>
                                        <td class="py-2 pr-4">Soft</td>
                                        <td class="py-2 text-muted-foreground">
                                            Warm amber paper tone.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">minimal</code>
                                        </td>
                                        <td class="py-2 pr-4">Minimal</td>
                                        <td class="py-2 text-muted-foreground">
                                            Plain white/zinc, flat buttons.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">aurora</code>
                                        </td>
                                        <td class="py-2 pr-4">Aurora</td>
                                        <td class="py-2 text-muted-foreground">
                                            Dark violet glow behind the profile.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">paper</code>
                                        </td>
                                        <td class="py-2 pr-4">Editorial</td>
                                        <td class="py-2 text-muted-foreground">
                                            Cream paper with serif headings.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <code class="text-xs">glass</code>
                                        </td>
                                        <td class="py-2 pr-4">Glass</td>
                                        <td class="py-2 text-muted-foreground">
                                            Vivid cyan → violet gradient with
                                            translucent cards.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section id="biolink-social" class="scroll-mt-24">
                        <h3 class="text-xl font-semibold tracking-tight">
                            Social icons &amp; vCard
                        </h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            Social icons render as a row above the links. Add a
                            platform and profile URL under
                            <strong>My page → Social icons</strong>; each can be
                            edited or removed. The
                            <code class="text-xs">email</code> platform uses a
                            <code class="text-xs">mailto:</code> link.
                        </p>
                        <p class="mt-3 text-xs text-muted-foreground">
                            Supported platforms:
                            <code class="text-xs"
                                >instagram · x · tiktok · youtube · facebook ·
                                linkedin · github · threads · snapchat ·
                                pinterest · twitch · spotify · soundcloud ·
                                discord · telegram · whatsapp · vimeo · reddit ·
                                medium · substack · behance · dribbble · email ·
                                website</code
                            >.
                        </p>
                        <p class="mt-4 text-sm text-muted-foreground">
                            When company, job title, email, phone, website or
                            address are filled in, the page offers a
                            <strong>Save contact</strong> button that downloads a
                            vCard from
                            <code class="text-xs">/{username}/vcard</code>
                            (<code class="text-xs">{username}.vcf</code>).
                            Password-protected pages redirect to the unlock screen
                            first.
                        </p>
                    </section>

                    <section id="biolink-contact" class="scroll-mt-24">
                        <h3 class="text-xl font-semibold tracking-tight">
                            Contact form
                        </h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            Enable <strong>Contact form</strong> to show a message
                            form under the links. Submissions are validated
                            (name 80, email 120, message 2,000 characters),
                            require the page to be unlocked, and are emailed to
                            the account address. The endpoint is throttled to 5
                            messages per minute, and a hidden honeypot field
                            silently discards bots. Turning the form off makes
                            the endpoint return 404.
                        </p>
                    </section>

                    <section id="biolink-privacy" class="scroll-mt-24">
                        <h3 class="text-xl font-semibold tracking-tight">
                            Password &amp; SEO
                        </h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            <strong>Password protection</strong> hides the page
                            behind an unlock screen. Passwords must be at least 6
                            characters and are stored hashed; entering the right
                            password unlocks the page for that session. Unlock
                            attempts are throttled to 6 per minute. While locked,
                            the page, its links, the contact form and the vCard
                            all stay inaccessible. Untick or use “Remove password
                            protection” to make it public again.
                        </p>
                        <p class="mt-3 text-sm text-muted-foreground">
                            <strong>SEO title</strong> (70) and
                            <strong>meta description</strong> (160) default to the
                            display name and bio. The avatar is used as the social
                            share image, and the share URL is the public page URL.
                        </p>
                    </section>

                    <section id="biolink-domain" class="scroll-mt-24">
                        <h3 class="text-xl font-semibold tracking-tight">
                            Custom domain
                        </h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            A custom domain can replace
                            <code class="text-xs">/{username}</code> with your own
                            hostname. It requires both the platform-wide custom
                            domains setting and the
                            <code class="text-xs">has_custom_domain</code> plan
                            feature (Plus and Pro).                             Point the domain's DNS at the server, enter it under
                            <strong>My page → Custom domain</strong>, and it is
                            normalised to lowercase. Publish the
                            <code class="text-xs">onenetly-verification=…</code>
                            TXT record shown on the page and press
                            <strong>Verify domain</strong>; unverified domains
                            are not served. When the feature is unavailable the
                            field is disabled and the site shows the reason;
                            leaving it blank always falls back to the username
                            URL.
                        </p>
                    </section>

                    <section id="biolink-analytics" class="scroll-mt-24">
                        <h3 class="text-xl font-semibold tracking-tight">
                            Analytics &amp; QR
                        </h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            <strong>Analytics</strong> shows page views and link
                            clicks for the biolink: all-time clicks, clicks in the
                            last 30 days and this week, views (30 days and
                            all-time), average clicks per day, click rate, a
                            30-day chart, the top five links and top referrers.
                            Views are recorded for real visitors only. Access
                            requires the analytics setting and the
                            <code class="text-xs">has_analytics</code> plan
                            feature.
                        </p>
                        <p class="mt-3 text-sm text-muted-foreground">
                            A QR code for the whole page is available at
                            <code class="text-xs">/bio/qr</code> as SVG; add
                            <code class="text-xs">?download=1</code> for a file.
                            Restaurant table QR codes are separate and live at
                            <code class="text-xs"
                                >/restaurant/{username}/qr</code
                            >.
                        </p>
                        <p class="mt-3 text-sm text-muted-foreground">
                            A biolink never shows a restaurant menu, and
                            restaurant menus live only on
                            <code class="text-xs"
                                >/restaurant/{username}</code
                            >.
                        </p>
                    </section>

                    <section id="faq" class="scroll-mt-24">
                        <h2 class="text-2xl font-semibold tracking-tight">FAQ</h2>
                        <div class="mt-4 space-y-4 text-sm">
                            <div>
                                <p class="font-semibold">
                                    Does this work with my POS?
                                </p>
                                <p class="mt-1 text-muted-foreground">
                                    If it can receive an HTTPS webhook or make
                                    authenticated HTTP calls, yes. There are no
                                    vendor-specific plugins and no extra
                                    credentials beyond the token or webhook
                                    secret.
                                </p>
                            </div>
                            <div>
                                <p class="font-semibold">
                                    Can I connect several restaurants?
                                </p>
                                <p class="mt-1 text-muted-foreground">
                                    Yes. Create one token and one webhook URL per
                                    restaurant. Each is isolated.
                                </p>
                            </div>
                            <div>
                                <p class="font-semibold">
                                    My webhook is not firing.
                                </p>
                                <p class="mt-1 text-muted-foreground">
                                    Check that the URL is saved, place a test
                                    order, and inspect
                                    <strong>Recent webhook deliveries</strong>.
                                    Use <strong>Send test webhook</strong> to
                                    isolate connectivity from order logic.
                                </p>
                            </div>
                            <div>
                                <p class="font-semibold">
                                    Can a POS take new orders?
                                </p>
                                <p class="mt-1 text-muted-foreground">
                                    The API reads orders and updates statuses and
                                    availability; guests place orders through the
                                    public menu. Point-of-sale entry can be added
                                    later without changing tokens.
                                </p>
                            </div>
                            <div>
                                <p class="font-semibold">
                                    What happens when ordering is paused?
                                </p>
                                <p class="mt-1 text-muted-foreground">
                                    The menu stays online, Add buttons disappear,
                                    a paused notice appears, and the order
                                    endpoint returns 404. Existing orders keep
                                    working.
                                </p>
                            </div>
                            <div>
                                <p class="font-semibold">
                                    What if I lose a token?
                                </p>
                                <p class="mt-1 text-muted-foreground">
                                    Tokens cannot be recovered. Revoke the old one
                                    and create a new token; update the POS with
                                    the new value.
                                </p>
                            </div>
                        </div>
                    </section>

                    <footer
                        class="flex flex-wrap items-center justify-between gap-3 border-t pt-6 text-xs text-muted-foreground"
                    >
                        <p>
                            These docs describe the current implementation of
                            {{ appName }}. Last updated 25 November 2026.
                        </p>
                        <div class="flex items-center gap-4">
                            <Link
                                :href="props.termsUrl"
                                class="hover:text-foreground"
                            >
                                Terms
                            </Link>
                            <Link
                                :href="props.privacyUrl"
                                class="hover:text-foreground"
                            >
                                Privacy
                            </Link>
                            <Link
                                :href="props.homeUrl"
                                class="inline-flex items-center gap-1 hover:text-foreground"
                            >
                                Home
                                <ExternalLink class="size-3.5" />
                            </Link>
                        </div>
                    </footer>
                </main>
            </div>
        </div>
    </div>
</template>
