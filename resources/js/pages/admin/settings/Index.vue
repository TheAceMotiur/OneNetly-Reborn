<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Check, Copy, Plus, Save, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import GatewayTestButton from '@/components/admin/GatewayTestButton.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type SettingsValues = {
    site_name: string;
    support_email: string | null;
    footer_text: string | null;
    meta_description: string | null;
    announcement_enabled: boolean;
    announcement_message: string | null;
    announcement_tone: string;
    ai_enabled: boolean;
    ai_daily_limit: number | null;
    ai_limit_free: number | null;
    ai_limit_pro: number | null;
    ai_limit_premium: number | null;
    ai_budget_usd: string | null;
    ai_input_price: string | null;
    ai_output_price: string | null;
    ai_brand_voice: string | null;
    ai_banned_claims: string | null;
    legal_name: string | null;
    legal_address: string | null;
    legal_phone: string | null;
    commercial_registration: string | null;
    ecommerce_license: string | null;
    default_locale: string;
    language_arabic_enabled: boolean;
    language_bengali_enabled: boolean;
    language_spanish_enabled: boolean;
    payments_enabled: boolean;
    paypal_client_id: string | null;
    paypal_client_secret: string | null;
    paypal_webhook_id: string | null;
    paypal_environment: string;
    payment_note: string | null;
    stripe_enabled: boolean;
    stripe_secret_key: string | null;
    stripe_webhook_secret: string | null;
    square_enabled: boolean;
    square_access_token: string | null;
    square_location_id: string | null;
    square_environment: string;
    square_webhook_signature_key: string | null;
    paddle_enabled: boolean;
    paddle_api_key: string | null;
    paddle_webhook_secret: string | null;
    paddle_environment: string;
    paddle_client_token: string | null;
    custom_domains_enabled: boolean;
    analytics_enabled: boolean;
    adsense_enabled: boolean;
    adsense_client: string | null;
    mail_host: string | null;
    mail_port: number | null;
    mail_encryption: string;
    mail_username: string | null;
    mail_password: string | null;
    mail_from_name: string;
    mail_from_address: string;
    sms_enabled: boolean;
    sms_provider: string;
    sms_from: string | null;
    twilio_account_sid: string | null;
    twilio_auth_token: string | null;
    vonage_api_key: string | null;
    vonage_api_secret: string | null;
    textbee_api_key: string | null;
    textbee_device_id: string | null;
    textbee_webhook_secret: string | null;
    whatsapp_enabled: boolean;
    whatsapp_api_version: string;
    whatsapp_config_id: string | null;
    whatsapp_verify_token: string | null;
    whatsapp_app_secret: string | null;
    facebook_enabled: boolean;
    facebook_graph_version: string;
    facebook_app_id: string | null;
    facebook_verify_token: string | null;
    facebook_app_secret: string | null;
    instagram_enabled: boolean;
    instagram_graph_version: string;
    instagram_verify_token: string | null;
    instagram_app_secret: string | null;
    twitter_enabled: boolean;
    twitter_client_id: string | null;
    twitter_client_secret: string | null;
};

type AiCredentialRow = {
    id: number;
    label: string | null;
    models: string[];
    masked_key: string;
    is_frozen: boolean;
    frozen_until: string | null;
    frozen_reason: string | null;
    last_error: string | null;
    last_used_at: string | null;
    position: number;
};

type AiModelOption = {
    id: string;
    label: string;
    description: string | null;
};

const props = defineProps<{
    groups: Record<string, { label: string; description: string }>;
    activeGroup: string;
    settings: SettingsValues;
    aiCredentials: AiCredentialRow[];
    mailPasswordSet: boolean;
    textbeeKeySet: boolean;
    textbeeWebhookSet: boolean;
    twilioTokenSet: boolean;
    vonageSecretSet: boolean;
    whatsappVerifyTokenSet: boolean;
    whatsappVerifyToken: string | null;
    whatsappAppSecretSet: boolean;
    facebookVerifyTokenSet: boolean;
    facebookVerifyToken: string | null;
    facebookAppSecretSet: boolean;
    instagramVerifyTokenSet: boolean;
    instagramVerifyToken: string | null;
    instagramAppSecretSet: boolean;
    twitterClientSecretSet: boolean;
    stripeSecretSet: boolean;
    stripeWebhookSet: boolean;
    squareTokenSet: boolean;
    squareSignatureKeySet: boolean;
    paddleApiKeySet: boolean;
    paddleWebhookSet: boolean;
    paypalClientSecretSet: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin', href: '/admin' },
            { title: 'Settings', href: '/admin/settings' },
        ],
    },
});

const form = useForm({
    site_name: props.settings.site_name,
    support_email: props.settings.support_email ?? '',
    footer_text: props.settings.footer_text ?? '',
    meta_description: props.settings.meta_description ?? '',
    announcement_enabled: Boolean(props.settings.announcement_enabled),
    announcement_message: props.settings.announcement_message ?? '',
    announcement_tone: props.settings.announcement_tone ?? 'info',
    ai_enabled: Boolean(props.settings.ai_enabled),
    ai_daily_limit: props.settings.ai_daily_limit ?? 40,
    ai_limit_free: props.settings.ai_limit_free ?? '',
    ai_limit_pro: props.settings.ai_limit_pro ?? 120,
    ai_limit_premium: props.settings.ai_limit_premium ?? 400,
    ai_budget_usd: props.settings.ai_budget_usd ?? '0',
    ai_input_price: props.settings.ai_input_price ?? '0.30',
    ai_output_price: props.settings.ai_output_price ?? '2.50',
    ai_brand_voice: props.settings.ai_brand_voice ?? '',
    ai_banned_claims: props.settings.ai_banned_claims ?? '',
    legal_name: props.settings.legal_name ?? '',
    legal_address: props.settings.legal_address ?? '',
    legal_phone: props.settings.legal_phone ?? '',
    commercial_registration: props.settings.commercial_registration ?? '',
    ecommerce_license: props.settings.ecommerce_license ?? '',
    default_locale: props.settings.default_locale ?? 'en',
    language_arabic_enabled: Boolean(props.settings.language_arabic_enabled),
    language_bengali_enabled: Boolean(props.settings.language_bengali_enabled),
    language_spanish_enabled: Boolean(props.settings.language_spanish_enabled),
    payments_enabled: Boolean(props.settings.payments_enabled),
    paypal_client_id: props.settings.paypal_client_id ?? '',
    paypal_client_secret: '',
    paypal_webhook_id: props.settings.paypal_webhook_id ?? '',
    paypal_environment: props.settings.paypal_environment ?? 'sandbox',
    payment_note: props.settings.payment_note ?? '',
    stripe_enabled: Boolean(props.settings.stripe_enabled),
    stripe_secret_key: '',
    stripe_webhook_secret: '',
    square_enabled: Boolean(props.settings.square_enabled),
    square_access_token: '',
    square_location_id: props.settings.square_location_id ?? '',
    square_environment: props.settings.square_environment ?? 'sandbox',
    square_webhook_signature_key: '',
    paddle_enabled: Boolean(props.settings.paddle_enabled),
    paddle_api_key: '',
    paddle_webhook_secret: '',
    paddle_environment: props.settings.paddle_environment ?? 'sandbox',
    paddle_client_token: props.settings.paddle_client_token ?? '',
    custom_domains_enabled: Boolean(props.settings.custom_domains_enabled),
    analytics_enabled: Boolean(props.settings.analytics_enabled),
    adsense_enabled: Boolean(props.settings.adsense_enabled),
    adsense_client: props.settings.adsense_client ?? '',
    mail_host: props.settings.mail_host ?? '',
    mail_port: props.settings.mail_port ?? 587,
    mail_encryption: props.settings.mail_encryption,
    mail_username: props.settings.mail_username ?? '',
    mail_password: '',
    mail_from_name: props.settings.mail_from_name,
    mail_from_address: props.settings.mail_from_address,
    sms_enabled: Boolean(props.settings.sms_enabled),
    sms_provider: props.settings.sms_provider ?? 'textbee',
    sms_from: props.settings.sms_from ?? '',
    twilio_account_sid: props.settings.twilio_account_sid ?? '',
    twilio_auth_token: '',
    vonage_api_key: props.settings.vonage_api_key ?? '',
    vonage_api_secret: '',
    textbee_api_key: '',
    textbee_device_id: props.settings.textbee_device_id ?? '',
    textbee_webhook_secret: '',
    whatsapp_enabled: Boolean(props.settings.whatsapp_enabled),
    whatsapp_api_version: props.settings.whatsapp_api_version ?? 'v21.0',
    whatsapp_config_id: props.settings.whatsapp_config_id ?? '',
    whatsapp_verify_token: '',
    whatsapp_app_secret: '',
    facebook_enabled: Boolean(props.settings.facebook_enabled),
    facebook_graph_version: props.settings.facebook_graph_version ?? 'v21.0',
    facebook_app_id: props.settings.facebook_app_id ?? '',
    facebook_verify_token: '',
    facebook_app_secret: '',
    instagram_enabled: Boolean(props.settings.instagram_enabled),
    instagram_graph_version: props.settings.instagram_graph_version ?? 'v21.0',
    instagram_verify_token: '',
    instagram_app_secret: '',
    twitter_enabled: Boolean(props.settings.twitter_enabled),
    twitter_client_id: props.settings.twitter_client_id ?? '',
    twitter_client_secret: '',
});

const copiedToken = ref<string | null>(null);

async function copyVerifyToken(
    key: string,
    value: string | null,
): Promise<void> {
    if (!value) {
        return;
    }

    try {
        await navigator.clipboard.writeText(value);
        copiedToken.value = key;
        window.setTimeout(() => {
            copiedToken.value = null;
        }, 2000);
    } catch {
        copiedToken.value = null;
    }
}

const credentialForm = useForm({
    label: '',
    api_key: '',
    models: [] as string[],
});

const availableModels = ref<AiModelOption[]>([]);
const modelsLoading = ref(false);
const modelsError = ref('');

function csrfToken(): string {
    return (
        document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
            ?.content ?? ''
    );
}

async function fetchModels(): Promise<void> {
    modelsError.value = '';
    modelsLoading.value = true;

    try {
        const response = await fetch('/admin/ai-credentials/models', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            body: JSON.stringify({ api_key: credentialForm.api_key }),
        });

        const data = (await response.json()) as {
            models?: AiModelOption[];
            message?: string;
        };

        if (!response.ok) {
            modelsError.value = data.message ?? 'Google rejected that key.';

            return;
        }

        availableModels.value = data.models ?? [];

        const known = availableModels.value.map((model) => model.id);
        credentialForm.models = credentialForm.models.filter((model) =>
            known.includes(model),
        );

        if (credentialForm.models.length === 0 && known.length === 1) {
            credentialForm.models = known;
        }
    } catch {
        modelsError.value = 'Google could not be reached. Try again.';
    } finally {
        modelsLoading.value = false;
    }
}

function toggleModel(id: string): void {
    credentialForm.models = credentialForm.models.includes(id)
        ? credentialForm.models.filter((model) => model !== id)
        : [...credentialForm.models, id];
}

function addCredential(): void {
    credentialForm.post('/admin/ai-credentials', {
        preserveScroll: true,
        onSuccess: () => {
            credentialForm.reset('label', 'api_key');
            credentialForm.models = [];
            availableModels.value = [];
            modelsError.value = '';
        },
    });
}

function moveCredential(
    credential: AiCredentialRow,
    direction: 'up' | 'down',
): void {
    router.post(
        `/admin/ai-credentials/${credential.id}/move`,
        { direction },
        { preserveScroll: true },
    );
}

function unfreezeCredential(credential: AiCredentialRow): void {
    router.post(
        `/admin/ai-credentials/${credential.id}/unfreeze`,
        {},
        { preserveScroll: true },
    );
}

function removeCredential(credential: AiCredentialRow): void {
    router.delete(`/admin/ai-credentials/${credential.id}`, {
        preserveScroll: true,
    });
}

function formatDate(value: string | null): string {
    return value ? new Date(value).toLocaleString() : '';
}

function save(): void {
    form.patch('/admin/settings', { preserveScroll: true });
}
</script>

<template>
    <Head title="Settings" />

    <form
        class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4"
        @submit.prevent="save"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <Heading
                :title="`Settings · ${props.groups[props.activeGroup]?.label ?? 'General'}`"
                :description="props.groups[props.activeGroup]?.description ?? ''"
            />
            <Button type="submit" :disabled="form.processing">
                <Save class="size-4" />
                {{ form.processing ? 'Saving…' : 'Save changes' }}
            </Button>
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-2">
            <Card v-if="props.activeGroup === 'general'">
                <CardHeader>
                    <CardTitle class="text-base">
                        {{ props.groups.general.label }}
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ props.groups.general.description }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-5">
                    <div class="grid gap-2">
                        <Label for="site_name">Site name</Label>
                        <Input
                            id="site_name"
                            v-model="form.site_name"
                            required
                        />
                        <p class="text-sm text-muted-foreground">
                            Shown in the sidebar, page titles and marketing
                            pages.
                        </p>
                        <InputError :message="form.errors.site_name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="support_email">Support email</Label>
                        <Input
                            id="support_email"
                            v-model="form.support_email"
                            type="email"
                            placeholder="support@example.com"
                        />
                        <p class="text-sm text-muted-foreground">
                            Public contact address shown to customers.
                        </p>
                        <InputError :message="form.errors.support_email" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="footer_text">Footer tagline</Label>
                        <Input id="footer_text" v-model="form.footer_text" />
                        <p class="text-sm text-muted-foreground">
                            Short line displayed in marketing page footers.
                        </p>
                        <InputError :message="form.errors.footer_text" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="meta_description">Meta description</Label>
                        <textarea
                            id="meta_description"
                            v-model="form.meta_description"
                            rows="3"
                            class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                        />
                        <p class="text-sm text-muted-foreground">
                            Default description used by search engines.
                        </p>
                        <InputError :message="form.errors.meta_description" />
                    </div>
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'platform'">
                <CardHeader>
                    <CardTitle class="text-base">
                        {{ props.groups.platform.label }}
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ props.groups.platform.description }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-5">
                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.announcement_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="space-y-1">
                            <span class="block text-sm font-medium">
                                Show the notice
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                Appears at the top of every signed-in workspace.
                                Each customer can dismiss it.
                            </span>
                        </span>
                    </label>
                    <InputError :message="form.errors.announcement_enabled" />

                    <div class="grid gap-2">
                        <Label for="announcement_message">Notice text</Label>
                        <textarea
                            id="announcement_message"
                            v-model="form.announcement_message"
                            rows="3"
                            maxlength="300"
                            placeholder="Scheduled maintenance on Friday from 2 to 3 AM."
                            class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                        />
                        <p class="text-sm text-muted-foreground">
                            Keep it short and operational. Leave blank to hide
                            the notice without turning it off.
                        </p>
                        <InputError
                            :message="form.errors.announcement_message"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="announcement_tone">Tone</Label>
                        <select
                            id="announcement_tone"
                            v-model="form.announcement_tone"
                            class="h-9 w-full max-w-xs rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            <option value="info">Info (blue)</option>
                            <option value="success">Success (green)</option>
                            <option value="warning">Warning (amber)</option>
                        </select>
                        <InputError :message="form.errors.announcement_tone" />
                    </div>
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'ai'">
                <CardHeader>
                    <CardTitle class="text-base">
                        {{ props.groups.ai.label }}
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ props.groups.ai.description }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-5">
                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.ai_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="space-y-1">
                            <span class="block text-sm font-medium">
                                Enable writing assistants
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                Adds “Write with AI” to the bio editor, WhatsApp
                                replies and email campaigns. Requests use your
                                provider key and are capped per customer.
                            </span>
                        </span>
                    </label>
                    <InputError :message="form.errors.ai_enabled" />

                    <div class="space-y-3 rounded-lg border p-4">
                        <div class="space-y-1">
                            <p class="text-sm font-medium">
                                API keys and order
                            </p>
                            <p class="text-sm text-muted-foreground">
                                Keys are tried from top to bottom. Each key uses
                                its first selected model, falls back to its other
                                models, and sleeps for 24 hours once every model
                                on it reaches its quota. Then the next key
                                answers.
                            </p>
                        </div>

                        <details class="rounded-md border px-3 py-2">
                            <summary class="cursor-pointer text-sm font-medium">
                                How to get a Google AI Studio API key
                            </summary>
                            <ol
                                class="mt-3 list-decimal space-y-2 pl-5 text-sm text-muted-foreground"
                            >
                                <li>
                                    Sign in at
                                    <a
                                        href="https://aistudio.google.com/apikey"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="font-medium text-foreground underline underline-offset-4"
                                    >
                                        Google AI Studio → API keys
                                    </a>
                                    with the Google account that should own the
                                    usage.
                                </li>
                                <li>
                                    Accept the terms the first time you open
                                    that page.
                                </li>
                                <li>
                                    Click
                                    <span class="font-medium text-foreground">
                                        Create API key
                                    </span>
                                    and choose a Google Cloud project (create
                                    one if the list is empty).
                                </li>
                                <li>
                                    Copy the key that starts with
                                    <code class="font-mono text-xs">AIza…</code>
                                    — it is shown once, so store it somewhere
                                    safe.
                                </li>
                                <li>
                                    Paste it in the field below, click
                                    <span class="font-medium text-foreground">
                                        Fetch models
                                    </span>
                                    , tick the models the key may use (the first
                                    tick is preferred) and click
                                    <span class="font-medium text-foreground">
                                        Add key
                                    </span>
                                    .
                                </li>
                                <li>
                                    Repeat for each extra key, then use the
                                    arrows to set the order keys are tried in.
                                </li>
                            </ol>
                            <p class="mt-3 text-sm text-muted-foreground">
                                Free keys carry daily quotas, and a model that
                                runs out rests for 24 hours before it is used
                                again. Billing and higher quotas are managed in
                                the linked Google Cloud project. Full
                                walkthrough:
                                <a
                                    href="https://ai.google.dev/gemini-api/docs/api-key"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="font-medium text-foreground underline underline-offset-4"
                                >
                                    Get a Gemini API key
                                </a>
                                .
                            </p>
                        </details>

                        <ul
                            v-if="props.aiCredentials.length"
                            class="space-y-2"
                        >
                            <li
                                v-for="(credential, index) in props.aiCredentials"
                                :key="credential.id"
                                class="flex flex-wrap items-center gap-3 rounded-md border px-3 py-2 text-sm"
                            >
                                <span class="w-5 text-xs text-muted-foreground">
                                    {{ index + 1 }}
                                </span>
                                <span class="font-medium">
                                    Google AI Studio
                                </span>
                                <span
                                    v-if="credential.label"
                                    class="text-muted-foreground"
                                >
                                    {{ credential.label }}
                                </span>
                                <span
                                    class="font-mono text-xs text-muted-foreground"
                                >
                                    {{ credential.masked_key }}
                                </span>
                                <span
                                    v-if="credential.models.length"
                                    class="text-xs text-muted-foreground"
                                >
                                    {{ credential.models.join(' · ') }}
                                </span>
                                <span
                                    v-if="credential.is_frozen"
                                    class="rounded bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800"
                                >
                                    Cooling down until
                                    {{ formatDate(credential.frozen_until) }}
                                </span>

                                <div
                                    class="ml-auto flex items-center gap-1"
                                >
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        :disabled="index === 0"
                                        @click="moveCredential(credential, 'up')"
                                    >
                                        <ArrowUp class="size-4" />
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        :disabled="
                                            index ===
                                            props.aiCredentials.length - 1
                                        "
                                        @click="
                                            moveCredential(credential, 'down')
                                        "
                                    >
                                        <ArrowDown class="size-4" />
                                    </Button>
                                    <Button
                                        v-if="credential.is_frozen"
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="unfreezeCredential(credential)"
                                    >
                                        Unfreeze
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        @click="removeCredential(credential)"
                                    >
                                        <Trash2 class="size-4" />
                                    </Button>
                                </div>
                            </li>
                        </ul>

                        <p v-else class="text-sm text-muted-foreground">
                            No keys yet. Add a Google AI Studio key below to
                            turn the assistant on.
                        </p>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="credential_label">Label</Label>
                                <Input
                                    id="credential_label"
                                    v-model="credentialForm.label"
                                    placeholder="Work key"
                                />
                                <InputError
                                    :message="credentialForm.errors.label"
                                />
                            </div>
                            <div class="grid gap-2">
                                <Label for="credential_key">
                                    Google AI Studio API key
                                </Label>
                                <Input
                                    id="credential_key"
                                    v-model="credentialForm.api_key"
                                    type="password"
                                    autocomplete="new-password"
                                    placeholder="Paste the key"
                                />
                                <InputError
                                    :message="credentialForm.errors.api_key"
                                />
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                :disabled="
                                    modelsLoading ||
                                    credentialForm.api_key.trim() === ''
                                "
                                @click="fetchModels"
                            >
                                {{ modelsLoading ? 'Fetching…' : 'Fetch models' }}
                            </Button>
                            <span
                                class="text-xs text-muted-foreground sm:max-w-md"
                            >
                                Fetch the models this key offers, then tick the
                                ones it may use. The first ticked model is
                                preferred.
                            </span>
                        </div>

                        <p v-if="modelsError" class="text-sm text-destructive">
                            {{ modelsError }}
                        </p>

                        <div
                            v-if="availableModels.length"
                            class="grid gap-2 sm:grid-cols-2"
                        >
                            <label
                                v-for="model in availableModels"
                                :key="model.id"
                                class="flex cursor-pointer items-start gap-2 rounded-md border px-3 py-2 text-sm"
                            >
                                <input
                                    type="checkbox"
                                    class="mt-1"
                                    :checked="
                                        credentialForm.models.includes(model.id)
                                    "
                                    @change="toggleModel(model.id)"
                                />
                                <span class="space-y-0.5">
                                    <span class="block font-medium">
                                        {{ model.label }}
                                    </span>
                                    <span
                                        class="block font-mono text-xs text-muted-foreground"
                                    >
                                        {{ model.id }}
                                    </span>
                                </span>
                            </label>
                        </div>

                        <p v-else class="text-sm text-muted-foreground">
                            Paste a key and fetch its models to choose from.
                        </p>

                        <InputError :message="credentialForm.errors.models" />

                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="
                                credentialForm.processing ||
                                credentialForm.models.length === 0
                            "
                            @click="addCredential"
                        >
                            <Plus class="size-4" />
                            Add key
                        </Button>
                    </div>

                    <div class="grid gap-2">
                        <Label for="ai_daily_limit"
                            >Daily requests per customer</Label
                        >
                        <Input
                            id="ai_daily_limit"
                            v-model.number="form.ai_daily_limit"
                            type="number"
                            min="1"
                            max="500"
                        />
                        <p class="text-sm text-muted-foreground">
                            Administrators are not capped. The limit resets at
                            midnight.
                        </p>
                        <InputError :message="form.errors.ai_daily_limit" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="grid gap-2">
                            <Label for="ai_limit_free">Free plan / day</Label>
                            <Input
                                id="ai_limit_free"
                                v-model.number="form.ai_limit_free"
                                type="number"
                                min="0"
                                max="1000"
                                placeholder="Uses the fallback"
                            />
                            <InputError :message="form.errors.ai_limit_free" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="ai_limit_pro">Plus plan / day</Label>
                            <Input
                                id="ai_limit_pro"
                                v-model.number="form.ai_limit_pro"
                                type="number"
                                min="0"
                                max="1000"
                            />
                            <InputError :message="form.errors.ai_limit_pro" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="ai_limit_premium">Pro plan / day</Label>
                            <Input
                                id="ai_limit_premium"
                                v-model.number="form.ai_limit_premium"
                                type="number"
                                min="0"
                                max="5000"
                            />
                            <InputError
                                :message="form.errors.ai_limit_premium"
                            />
                        </div>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        Each plan gets its own daily allowance. 0 means
                        unlimited, and a blank free-plan value uses the fallback
                        above.
                    </p>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="grid gap-2">
                            <Label for="ai_budget_usd"
                                >Monthly budget (USD)</Label
                            >
                            <Input
                                id="ai_budget_usd"
                                v-model="form.ai_budget_usd"
                                inputmode="decimal"
                                placeholder="0"
                            />
                            <p class="text-xs text-muted-foreground">
                                0 disables the ceiling.
                            </p>
                            <InputError :message="form.errors.ai_budget_usd" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="ai_input_price"
                                >Input $/1M tokens</Label
                            >
                            <Input
                                id="ai_input_price"
                                v-model="form.ai_input_price"
                                inputmode="decimal"
                            />
                            <InputError :message="form.errors.ai_input_price" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="ai_output_price"
                                >Output $/1M tokens</Label
                            >
                            <Input
                                id="ai_output_price"
                                v-model="form.ai_output_price"
                                inputmode="decimal"
                            />
                            <InputError
                                :message="form.errors.ai_output_price"
                            />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="ai_brand_voice">Brand voice</Label>
                        <textarea
                            id="ai_brand_voice"
                            v-model="form.ai_brand_voice"
                            rows="3"
                            maxlength="1000"
                            class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                            placeholder="Warm, concise, no slang, mention the Doha branch."
                        />
                        <p class="text-sm text-muted-foreground">
                            Added to every draft, together with the tone of
                            drafts each workspace kept.
                        </p>
                        <InputError :message="form.errors.ai_brand_voice" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="ai_banned_claims">Claims to avoid</Label>
                        <Input
                            id="ai_banned_claims"
                            v-model="form.ai_banned_claims"
                            placeholder="cheapest, free delivery, guaranteed"
                        />
                        <p class="text-sm text-muted-foreground">
                            Comma-separated promises the assistant must never
                            make.
                        </p>
                        <InputError :message="form.errors.ai_banned_claims" />
                    </div>
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'legal'">
                <CardHeader>
                    <CardTitle class="text-base">
                        {{ props.groups.legal.label }}
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ props.groups.legal.description }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-5">
                    <div class="grid gap-2">
                        <Label for="legal_name">Registered business name</Label>
                        <Input
                            id="legal_name"
                            v-model="form.legal_name"
                            placeholder="OneNetly Trading LLC"
                        />
                        <p class="text-sm text-muted-foreground">
                            The seller named on the Terms, Privacy and Refund
                            pages. Leave blank to use the site name.
                        </p>
                        <InputError :message="form.errors.legal_name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="legal_address">Registered address</Label>
                        <textarea
                            id="legal_address"
                            v-model="form.legal_address"
                            rows="3"
                            placeholder="Street, building, city, country"
                            class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                        />
                        <p class="text-sm text-muted-foreground">
                            Full postal address of the seller. Qatar e-commerce
                            rules require it to be published.
                        </p>
                        <InputError :message="form.errors.legal_address" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="legal_phone">Customer service phone</Label>
                        <Input
                            id="legal_phone"
                            v-model="form.legal_phone"
                            placeholder="+974 4000 0000"
                        />
                        <p class="text-sm text-muted-foreground">
                            A number customers can call, including the country
                            code.
                        </p>
                        <InputError :message="form.errors.legal_phone" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="commercial_registration">
                            Commercial registration number
                        </Label>
                        <Input
                            id="commercial_registration"
                            v-model="form.commercial_registration"
                            placeholder="CR number"
                        />
                        <p class="text-sm text-muted-foreground">
                            Your Qatar commercial registration number, once
                            registered with MOCI.
                        </p>
                        <InputError
                            :message="form.errors.commercial_registration"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="ecommerce_license">
                            E-commerce licence number
                        </Label>
                        <Input
                            id="ecommerce_license"
                            v-model="form.ecommerce_license"
                            placeholder="E-commerce licence number"
                        />
                        <p class="text-sm text-muted-foreground">
                            Required on the website under Ministerial Decision
                            25 of 2026 once the licence is issued.
                        </p>
                        <InputError :message="form.errors.ecommerce_license" />
                    </div>
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'payments'">
                <CardHeader>
                    <CardTitle class="text-base">
                        {{ props.groups.payments.label }}
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ props.groups.payments.description }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-5">
                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.payments_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="space-y-1">
                            <span class="block text-sm font-medium">
                                Accept payments
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                When disabled, checkout is blocked but existing
                                plans stay active.
                            </span>
                        </span>
                    </label>
                    <InputError :message="form.errors.payments_enabled" />

                    <div class="grid gap-2">
                        <Label for="payment_note">Payment instructions</Label>
                        <textarea
                            id="payment_note"
                            v-model="form.payment_note"
                            rows="3"
                            class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                            placeholder="e.g. Include your account email in the PayPal note."
                        />
                        <p class="text-sm text-muted-foreground">
                            Shown on the payment return page after checkout.
                        </p>
                        <InputError :message="form.errors.payment_note" />
                    </div>

                    <p class="text-sm text-muted-foreground">
                        Prices and currencies are managed per plan on the
                        <a
                            href="/admin/plans"
                            class="font-medium text-foreground underline underline-offset-4"
                        >
                            Plans
                        </a>
                        page. Each gateway below has its own card, and “Test
                        connection” checks the saved credentials with a
                        read-only API call. Save your changes before testing.
                    </p>
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'payments'">
                <CardHeader>
                    <CardTitle class="text-base">PayPal</CardTitle>
                    <p class="text-sm text-muted-foreground">
                        PayPal Business checkout. Plans with a billing period
                        become auto-renewing PayPal subscriptions; lifetime
                        plans use one-off orders.
                    </p>
                </CardHeader>
                <CardContent class="space-y-5">
                    <div class="grid gap-2">
                        <Label for="paypal_client_id">Client ID</Label>
                        <Input
                            id="paypal_client_id"
                            v-model="form.paypal_client_id"
                            autocomplete="off"
                            placeholder="PayPal Business app client ID"
                        />
                        <p class="text-sm text-muted-foreground">
                            From developer.paypal.com → Apps &amp; Credentials.
                            Enables PayPal Orders v2 payments and Subscriptions
                            v1 renewals, both confirmed by signed webhooks.
                        </p>
                        <InputError :message="form.errors.paypal_client_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="paypal_client_secret">Client secret</Label>
                        <Input
                            id="paypal_client_secret"
                            v-model="form.paypal_client_secret"
                            type="password"
                            autocomplete="off"
                            :placeholder="
                                props.paypalClientSecretSet
                                    ? 'Saved — leave blank to keep'
                                    : 'Client secret'
                            "
                        />
                        <InputError
                            :message="form.errors.paypal_client_secret"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="paypal_webhook_id">Webhook ID</Label>
                        <Input
                            id="paypal_webhook_id"
                            v-model="form.paypal_webhook_id"
                            autocomplete="off"
                            placeholder="WH-…"
                        />
                        <p class="text-sm text-muted-foreground">
                            Add POST /webhooks/paypal in the app's webhooks for
                            PAYMENT.CAPTURE.COMPLETED,
                            BILLING.SUBSCRIPTION.ACTIVATED and
                            PAYMENT.SALE.COMPLETED, then paste its webhook ID.
                            Signatures are verified with PayPal before a plan is
                            activated or renewed.
                        </p>
                        <InputError :message="form.errors.paypal_webhook_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="paypal_environment">Environment</Label>
                        <select
                            id="paypal_environment"
                            v-model="form.paypal_environment"
                            class="h-9 w-full max-w-xs rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            <option value="sandbox">Sandbox</option>
                            <option value="production">Production</option>
                        </select>
                        <InputError :message="form.errors.paypal_environment" />
                    </div>

                    <GatewayTestButton provider="paypal" />
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'payments'">
                <CardHeader>
                    <CardTitle class="text-base">Stripe</CardTitle>
                    <p class="text-sm text-muted-foreground">
                        Card payments through Stripe Checkout. A plan with a
                        duration becomes a Stripe subscription, so renewals are
                        charged automatically.
                    </p>
                </CardHeader>
                <CardContent class="space-y-5">
                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.stripe_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="block text-sm font-medium">
                            Accept card payments with Stripe
                        </span>
                    </label>
                    <InputError :message="form.errors.stripe_enabled" />

                    <div class="grid gap-2">
                        <Label for="stripe_secret_key">Secret key</Label>
                        <Input
                            id="stripe_secret_key"
                            v-model="form.stripe_secret_key"
                            type="password"
                            autocomplete="off"
                            :placeholder="
                                props.stripeSecretSet
                                    ? 'Saved — leave blank to keep'
                                    : 'sk_live_…'
                            "
                        />
                        <p class="text-sm text-muted-foreground">
                            Stripe → Developers → API keys. Use sk_test_… while
                            testing.
                        </p>
                        <InputError :message="form.errors.stripe_secret_key" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="stripe_webhook_secret">
                            Webhook signing secret
                        </Label>
                        <Input
                            id="stripe_webhook_secret"
                            v-model="form.stripe_webhook_secret"
                            type="password"
                            autocomplete="off"
                            :placeholder="
                                props.stripeWebhookSet
                                    ? 'Saved — leave blank to keep'
                                    : 'whsec_…'
                            "
                        />
                        <p class="text-sm text-muted-foreground">
                            Add POST /webhooks/stripe in Stripe → Developers →
                            Webhooks for checkout.session.completed and
                            invoice.paid, then paste the signing secret.
                        </p>
                        <InputError
                            :message="form.errors.stripe_webhook_secret"
                        />
                    </div>

                    <GatewayTestButton provider="stripe" />
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'payments'">
                <CardHeader>
                    <CardTitle class="text-base">Paddle</CardTitle>
                    <p class="text-sm text-muted-foreground">
                        Merchant of record, so Paddle calculates and remits UK/EU
                        VAT for you. Checkout opens on our own /pay page.
                    </p>
                </CardHeader>
                <CardContent class="space-y-5">
                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.paddle_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="block text-sm font-medium">
                            Accept payments with Paddle
                        </span>
                    </label>
                    <InputError :message="form.errors.paddle_enabled" />

                    <div class="grid gap-2">
                        <Label for="paddle_api_key">API key</Label>
                        <Input
                            id="paddle_api_key"
                            v-model="form.paddle_api_key"
                            type="password"
                            autocomplete="off"
                            :placeholder="
                                props.paddleApiKeySet
                                    ? 'Saved — leave blank to keep'
                                    : 'pdl_…'
                            "
                        />
                        <p class="text-sm text-muted-foreground">
                            Paddle → Developer tools → Authentication. Sandbox
                            keys only work with the sandbox environment.
                        </p>
                        <InputError :message="form.errors.paddle_api_key" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="paddle_webhook_secret">
                            Webhook secret
                        </Label>
                        <Input
                            id="paddle_webhook_secret"
                            v-model="form.paddle_webhook_secret"
                            type="password"
                            autocomplete="off"
                            :placeholder="
                                props.paddleWebhookSet
                                    ? 'Saved — leave blank to keep'
                                    : 'pdl_ntfset_…'
                            "
                        />
                        <p class="text-sm text-muted-foreground">
                            Add POST /webhooks/paddle as a notification
                            destination for transaction.completed, then paste
                            its secret key.
                        </p>
                        <InputError
                            :message="form.errors.paddle_webhook_secret"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="paddle_client_token">
                            Client-side token
                        </Label>
                        <Input
                            id="paddle_client_token"
                            v-model="form.paddle_client_token"
                            autocomplete="off"
                            placeholder="live_… or test_…"
                        />
                        <p class="text-sm text-muted-foreground">
                            Paddle → Settings → Authentication → Client-side
                            tokens. Safe to expose; it powers the /pay checkout
                            page.
                        </p>
                        <InputError
                            :message="form.errors.paddle_client_token"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="paddle_environment">Environment</Label>
                        <select
                            id="paddle_environment"
                            v-model="form.paddle_environment"
                            class="h-9 w-full max-w-xs rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            <option value="sandbox">Sandbox</option>
                            <option value="production">Production</option>
                        </select>
                        <p class="text-sm text-muted-foreground">
                            Must match the token: test_ keys are sandbox, live_
                            keys are production.
                        </p>
                        <InputError
                            :message="form.errors.paddle_environment"
                        />
                    </div>

                    <GatewayTestButton provider="paddle" />
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'payments'">
                <CardHeader>
                    <CardTitle class="text-base">Square</CardTitle>
                    <p class="text-sm text-muted-foreground">
                        Card payments through Square payment links. One payment
                        per billing period.
                    </p>
                </CardHeader>
                <CardContent class="space-y-5">
                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.square_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="block text-sm font-medium">
                            Accept payments with Square
                        </span>
                    </label>
                    <InputError :message="form.errors.square_enabled" />

                    <div class="grid gap-2">
                        <Label for="square_access_token">Access token</Label>
                        <Input
                            id="square_access_token"
                            v-model="form.square_access_token"
                            type="password"
                            autocomplete="off"
                            :placeholder="
                                props.squareTokenSet
                                    ? 'Saved — leave blank to keep'
                                    : 'EAAA…'
                            "
                        />
                        <InputError
                            :message="form.errors.square_access_token"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="square_location_id">Location ID</Label>
                        <Input
                            id="square_location_id"
                            v-model="form.square_location_id"
                            autocomplete="off"
                            placeholder="L…"
                        />
                        <InputError
                            :message="form.errors.square_location_id"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="square_webhook_signature_key">
                            Webhook signature key
                        </Label>
                        <Input
                            id="square_webhook_signature_key"
                            v-model="form.square_webhook_signature_key"
                            type="password"
                            autocomplete="off"
                            :placeholder="
                                props.squareSignatureKeySet
                                    ? 'Saved — leave blank to keep'
                                    : 'Signature key'
                            "
                        />
                        <p class="text-sm text-muted-foreground">
                            Webhook endpoint: POST /webhooks/square for
                            payment.created and payment.updated.
                        </p>
                        <InputError
                            :message="form.errors.square_webhook_signature_key"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="square_environment">Environment</Label>
                        <select
                            id="square_environment"
                            v-model="form.square_environment"
                            class="h-9 w-full max-w-xs rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            <option value="sandbox">Sandbox</option>
                            <option value="production">Production</option>
                        </select>
                        <InputError
                            :message="form.errors.square_environment"
                        />
                    </div>

                    <GatewayTestButton provider="square" />
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'features'">
                <CardHeader>
                    <CardTitle class="text-base">
                        {{ props.groups.features.label }}
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ props.groups.features.description }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-4">
                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.custom_domains_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="space-y-1">
                            <span class="block text-sm font-medium">
                                Custom domains
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                When disabled, bio pages are not served on
                                custom domains.
                            </span>
                        </span>
                    </label>
                    <InputError :message="form.errors.custom_domains_enabled" />

                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.analytics_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="space-y-1">
                            <span class="block text-sm font-medium">
                                Click analytics
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                When disabled, users cannot view the analytics
                                dashboard.
                            </span>
                        </span>
                    </label>
                    <InputError :message="form.errors.analytics_enabled" />
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'ads'">
                <CardHeader>
                    <CardTitle class="text-base">
                        {{ props.groups.ads.label }}
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ props.groups.ads.description }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-5">
                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.adsense_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="space-y-1">
                            <span class="block text-sm font-medium">
                                Enable Auto ads
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                Adds Google AdSense Auto ads to the site.
                                Subscribers and their public pages never load
                                ads.
                            </span>
                        </span>
                    </label>
                    <InputError :message="form.errors.adsense_enabled" />

                    <div class="grid gap-2">
                        <Label for="adsense_client">Publisher ID</Label>
                        <Input
                            id="adsense_client"
                            v-model="form.adsense_client"
                            placeholder="ca-pub-1234567890123456"
                            autocomplete="off"
                        />
                        <p class="text-sm text-muted-foreground">
                            From AdSense → Account → Settings. You can paste the
                            whole script tag; only the ca-pub ID is used. Auto
                            ads need no ad units, and Google starts placing them
                            after it reviews the site.
                        </p>
                        <InputError :message="form.errors.adsense_client" />
                    </div>
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'languages'">
                <CardHeader>
                    <CardTitle class="text-base">
                        {{ props.groups.languages.label }}
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ props.groups.languages.description }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="grid gap-2">
                        <Label for="default_locale">Default language</Label>
                        <select
                            id="default_locale"
                            v-model="form.default_locale"
                            class="h-9 w-full max-w-xs rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            <option value="en">English</option>
                            <option value="ar">العربية</option>
                            <option value="bn">বাংলা</option>
                            <option value="es">Español</option>
                        </select>
                        <p class="text-sm text-muted-foreground">
                            Shows to visitors who have not picked a language. A
                            disabled language falls back to English.
                        </p>
                        <InputError :message="form.errors.default_locale" />
                    </div>

                    <p
                        class="rounded-lg bg-muted/40 px-4 py-3 text-sm text-muted-foreground"
                    >
                        English is always available because it is the fallback
                        for any missing translation, including the admin
                        screens.
                    </p>

                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.language_arabic_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="space-y-1">
                            <span class="block text-sm font-medium">
                                Offer Arabic (العربية)
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                Adds Arabic to the language switcher and renders
                                those pages right to left.
                            </span>
                        </span>
                    </label>
                    <InputError
                        :message="form.errors.language_arabic_enabled"
                    />

                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.language_bengali_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="space-y-1">
                            <span class="block text-sm font-medium">
                                Offer Bengali (বাংলা)
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                Adds Bengali to the language switcher.
                            </span>
                        </span>
                    </label>
                    <InputError
                        :message="form.errors.language_bengali_enabled"
                    />

                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.language_spanish_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="space-y-1">
                            <span class="block text-sm font-medium">
                                Offer Spanish (Español)
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                Adds Spanish to the language switcher.
                            </span>
                        </span>
                    </label>
                    <InputError
                        :message="form.errors.language_spanish_enabled"
                    />
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'sms'">
                <CardHeader>
                    <CardTitle class="text-base">
                        {{ props.groups.sms.label }}
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ props.groups.sms.description }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-5">
                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.sms_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="space-y-1">
                            <span class="block text-sm font-medium">
                                Send SMS
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                Allow pages to send order, reservation and
                                campaign texts through the selected provider.
                            </span>
                        </span>
                    </label>
                    <InputError :message="form.errors.sms_enabled" />

                    <div class="grid gap-2">
                        <Label for="sms_provider">Provider</Label>
                        <select
                            id="sms_provider"
                            v-model="form.sms_provider"
                            class="w-full rounded-md border bg-background p-2 text-sm"
                        >
                            <option value="textbee">TextBee</option>
                            <option value="twilio">Twilio</option>
                            <option value="vonage">Vonage</option>
                        </select>
                        <p class="text-sm text-muted-foreground">
                            Every text — notifications and campaigns — uses
                            this provider.
                        </p>
                        <InputError :message="form.errors.sms_provider" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="sms_from">Sender number or ID</Label>
                        <Input
                            id="sms_from"
                            v-model="form.sms_from"
                            placeholder="+15551234567"
                        />
                        <p class="text-sm text-muted-foreground">
                            Twilio phone number or the Vonage sender ID. TextBee
                            uses its own Android device.
                        </p>
                        <InputError :message="form.errors.sms_from" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="twilio_account_sid">Twilio account SID</Label>
                        <Input
                            id="twilio_account_sid"
                            v-model="form.twilio_account_sid"
                            placeholder="ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
                        />
                        <InputError :message="form.errors.twilio_account_sid" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="twilio_auth_token">Twilio auth token</Label>
                        <Input
                            id="twilio_auth_token"
                            v-model="form.twilio_auth_token"
                            type="password"
                            autocomplete="new-password"
                            :placeholder="
                                props.twilioTokenSet
                                    ? 'A token is saved — leave blank to keep it'
                                    : 'Twilio auth token'
                            "
                        />
                        <InputError :message="form.errors.twilio_auth_token" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="vonage_api_key">Vonage API key</Label>
                        <Input
                            id="vonage_api_key"
                            v-model="form.vonage_api_key"
                        />
                        <InputError :message="form.errors.vonage_api_key" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="vonage_api_secret">Vonage API secret</Label>
                        <Input
                            id="vonage_api_secret"
                            v-model="form.vonage_api_secret"
                            type="password"
                            autocomplete="new-password"
                            :placeholder="
                                props.vonageSecretSet
                                    ? 'A secret is saved — leave blank to keep it'
                                    : 'Vonage API secret'
                            "
                        />
                        <InputError :message="form.errors.vonage_api_secret" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="textbee_api_key">TextBee API key</Label>
                        <Input
                            id="textbee_api_key"
                            v-model="form.textbee_api_key"
                            type="password"
                            autocomplete="new-password"
                            :placeholder="
                                props.textbeeKeySet
                                    ? 'A key is saved — leave blank to keep it'
                                    : 'Paste your TextBee API key'
                            "
                        />
                        <p class="text-sm text-muted-foreground">
                            Stored encrypted. Create it in the TextBee dashboard
                            under API Keys.
                        </p>
                        <InputError :message="form.errors.textbee_api_key" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="textbee_webhook_secret">
                            Webhook signing secret
                        </Label>
                        <Input
                            id="textbee_webhook_secret"
                            v-model="form.textbee_webhook_secret"
                            type="password"
                            autocomplete="new-password"
                            :placeholder="
                                props.textbeeWebhookSet
                                    ? 'A secret is saved — leave blank to keep it'
                                    : 'TextBee webhook secret'
                            "
                        />
                        <p class="text-sm text-muted-foreground">
                            Used to verify delivery events at
                            <code class="text-xs">/webhooks/textbee</code>.
                        </p>
                        <InputError
                            :message="form.errors.textbee_webhook_secret"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="textbee_device_id">
                            Android device ID
                        </Label>
                        <Input
                            id="textbee_device_id"
                            v-model="form.textbee_device_id"
                            placeholder="Use the default TextBee device"
                        />
                        <p class="text-sm text-muted-foreground">
                            Optional. Leave blank to send from the default
                            online device.
                        </p>
                        <InputError :message="form.errors.textbee_device_id" />
                    </div>
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'whatsapp'">
                <CardHeader>
                    <CardTitle class="text-base">
                        {{ props.groups.whatsapp.label }}
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ props.groups.whatsapp.description }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-5">
                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.whatsapp_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="space-y-1">
                            <span class="block text-sm font-medium">
                                Enable WhatsApp
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                When disabled, no page can send WhatsApp
                                messages.
                            </span>
                        </span>
                    </label>
                    <InputError :message="form.errors.whatsapp_enabled" />

                    <div class="grid gap-2">
                        <Label for="whatsapp_api_version">
                            Graph API version
                        </Label>
                        <Input
                            id="whatsapp_api_version"
                            v-model="form.whatsapp_api_version"
                            placeholder="v21.0"
                            required
                        />
                        <p class="text-sm text-muted-foreground">
                            Used for every WhatsApp Cloud API request.
                        </p>
                        <InputError
                            :message="form.errors.whatsapp_api_version"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="whatsapp_config_id">
                            Embedded signup configuration ID
                        </Label>
                        <Input
                            id="whatsapp_config_id"
                            v-model="form.whatsapp_config_id"
                            autocomplete="off"
                            placeholder="Optional"
                        />
                        <p class="text-sm text-muted-foreground">
                            From Meta → WhatsApp → Embedded signup. Shows a
                            “Connect WhatsApp” button so customers sign in
                            instead of pasting a token. Uses the Meta app ID
                            from the Facebook settings.
                        </p>
                        <InputError :message="form.errors.whatsapp_config_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="whatsapp_verify_token">
                            Webhook verify token
                        </Label>
                        <Input
                            id="whatsapp_verify_token"
                            v-model="form.whatsapp_verify_token"
                            type="password"
                            autocomplete="new-password"
                            :placeholder="
                                props.whatsappVerifyTokenSet
                                    ? 'A token is saved — leave blank to keep it'
                                    : 'Choose a verify token'
                            "
                        />
                        <p class="text-sm text-muted-foreground">
                            Paste the same value in Meta when subscribing to
                            <code class="text-xs">/webhooks/whatsapp</code>.
                        </p>
                        <div
                            v-if="props.whatsappVerifyToken"
                            class="flex flex-wrap items-center gap-2 rounded-lg border bg-muted/40 p-2"
                        >
                            <span class="text-xs text-muted-foreground">
                                Saved token — paste this exact value into Meta:
                            </span>
                            <code class="text-xs break-all">{{
                                props.whatsappVerifyToken
                            }}</code>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="ms-auto"
                                @click="
                                    copyVerifyToken(
                                        'whatsapp',
                                        props.whatsappVerifyToken,
                                    )
                                "
                            >
                                <Check
                                    v-if="copiedToken === 'whatsapp'"
                                    class="size-3.5"
                                />
                                <Copy v-else class="size-3.5" />
                                {{
                                    copiedToken === 'whatsapp'
                                        ? 'Copied'
                                        : 'Copy'
                                }}
                            </Button>
                        </div>
                        <InputError
                            :message="form.errors.whatsapp_verify_token"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="whatsapp_app_secret">Meta app secret</Label>
                        <Input
                            id="whatsapp_app_secret"
                            v-model="form.whatsapp_app_secret"
                            type="password"
                            autocomplete="new-password"
                            :placeholder="
                                props.whatsappAppSecretSet
                                    ? 'A secret is saved — leave blank to keep it'
                                    : 'Meta app secret'
                            "
                        />
                        <p class="text-sm text-muted-foreground">
                            Verifies the X-Hub-Signature-256 header on inbound
                            webhooks.
                        </p>
                        <InputError
                            :message="form.errors.whatsapp_app_secret"
                        />
                    </div>
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'facebook'">
                <CardHeader>
                    <CardTitle class="text-base">
                        {{ props.groups.facebook.label }}
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ props.groups.facebook.description }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-5">
                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.facebook_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="space-y-1">
                            <span class="block text-sm font-medium">
                                Enable Facebook
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                When disabled, no page can send Facebook
                                automations or Messenger replies.
                            </span>
                        </span>
                    </label>
                    <InputError :message="form.errors.facebook_enabled" />

                    <div class="grid gap-2">
                        <Label for="facebook_graph_version">
                            Graph API version
                        </Label>
                        <Input
                            id="facebook_graph_version"
                            v-model="form.facebook_graph_version"
                            placeholder="v21.0"
                        />
                        <p class="text-sm text-muted-foreground">
                            Used for Messenger sends, comment replies and Page
                            checks.
                        </p>
                        <InputError
                            :message="form.errors.facebook_graph_version"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="facebook_app_id">Meta app ID</Label>
                        <Input
                            id="facebook_app_id"
                            v-model="form.facebook_app_id"
                            autocomplete="off"
                            placeholder="1234567890"
                        />
                        <p class="text-sm text-muted-foreground">
                            Used for one-click Facebook login and for the
                            WhatsApp embedded signup flow.
                        </p>
                        <InputError :message="form.errors.facebook_app_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="facebook_verify_token">
                            Webhook verify token
                        </Label>
                        <Input
                            id="facebook_verify_token"
                            v-model="form.facebook_verify_token"
                            type="password"
                            autocomplete="new-password"
                            :placeholder="
                                props.facebookVerifyTokenSet
                                    ? 'A token is saved — leave blank to keep it'
                                    : 'Choose a verify token'
                            "
                        />
                        <p class="text-sm text-muted-foreground">
                            Paste the same value in Meta when subscribing to
                            <code class="text-xs">/webhooks/facebook</code>.
                        </p>
                        <div
                            v-if="props.facebookVerifyToken"
                            class="flex flex-wrap items-center gap-2 rounded-lg border bg-muted/40 p-2"
                        >
                            <span class="text-xs text-muted-foreground">
                                Saved token — paste this exact value into Meta:
                            </span>
                            <code class="text-xs break-all">{{
                                props.facebookVerifyToken
                            }}</code>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="ms-auto"
                                @click="
                                    copyVerifyToken(
                                        'facebook',
                                        props.facebookVerifyToken,
                                    )
                                "
                            >
                                <Check
                                    v-if="copiedToken === 'facebook'"
                                    class="size-3.5"
                                />
                                <Copy v-else class="size-3.5" />
                                {{
                                    copiedToken === 'facebook'
                                        ? 'Copied'
                                        : 'Copy'
                                }}
                            </Button>
                        </div>
                        <InputError
                            :message="form.errors.facebook_verify_token"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="facebook_app_secret">Meta app secret</Label>
                        <Input
                            id="facebook_app_secret"
                            v-model="form.facebook_app_secret"
                            type="password"
                            autocomplete="new-password"
                            :placeholder="
                                props.facebookAppSecretSet
                                    ? 'A secret is saved — leave blank to keep it'
                                    : 'Meta app secret'
                            "
                        />
                        <p class="text-sm text-muted-foreground">
                            Verifies the X-Hub-Signature-256 header on Facebook
                            webhooks.
                        </p>
                        <InputError
                            :message="form.errors.facebook_app_secret"
                        />
                    </div>
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'instagram'">
                <CardHeader>
                    <CardTitle class="text-base">
                        {{ props.groups.instagram.label }}
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ props.groups.instagram.description }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-5">
                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.instagram_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="space-y-1">
                            <span class="block text-sm font-medium">
                                Enable Instagram
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                When disabled, no page can send Instagram
                                automations or direct message replies.
                            </span>
                        </span>
                    </label>
                    <InputError :message="form.errors.instagram_enabled" />

                    <div class="grid gap-2">
                        <Label for="instagram_graph_version">
                            Graph API version
                        </Label>
                        <Input
                            id="instagram_graph_version"
                            v-model="form.instagram_graph_version"
                            placeholder="v21.0"
                        />
                        <p class="text-sm text-muted-foreground">
                            Used for Instagram sends, comment replies and
                            account checks.
                        </p>
                        <InputError
                            :message="form.errors.instagram_graph_version"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="instagram_verify_token">
                            Webhook verify token
                        </Label>
                        <Input
                            id="instagram_verify_token"
                            v-model="form.instagram_verify_token"
                            type="password"
                            autocomplete="new-password"
                            :placeholder="
                                props.instagramVerifyTokenSet
                                    ? 'A token is saved — leave blank to keep it'
                                    : 'Choose a verify token'
                            "
                        />
                        <p class="text-sm text-muted-foreground">
                            Paste the same value in Meta when subscribing to
                            <code class="text-xs">/webhooks/instagram</code>.
                        </p>
                        <div
                            v-if="props.instagramVerifyToken"
                            class="flex flex-wrap items-center gap-2 rounded-lg border bg-muted/40 p-2"
                        >
                            <span class="text-xs text-muted-foreground">
                                Saved token — paste this exact value into Meta:
                            </span>
                            <code class="text-xs break-all">{{
                                props.instagramVerifyToken
                            }}</code>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="ms-auto"
                                @click="
                                    copyVerifyToken(
                                        'instagram',
                                        props.instagramVerifyToken,
                                    )
                                "
                            >
                                <Check
                                    v-if="copiedToken === 'instagram'"
                                    class="size-3.5"
                                />
                                <Copy v-else class="size-3.5" />
                                {{
                                    copiedToken === 'instagram'
                                        ? 'Copied'
                                        : 'Copy'
                                }}
                            </Button>
                        </div>
                        <InputError
                            :message="form.errors.instagram_verify_token"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="instagram_app_secret"
                            >Meta app secret</Label
                        >
                        <Input
                            id="instagram_app_secret"
                            v-model="form.instagram_app_secret"
                            type="password"
                            autocomplete="new-password"
                            :placeholder="
                                props.instagramAppSecretSet
                                    ? 'A secret is saved — leave blank to keep it'
                                    : 'Meta app secret'
                            "
                        />
                        <p class="text-sm text-muted-foreground">
                            Verifies the X-Hub-Signature-256 header on Instagram
                            webhooks.
                        </p>
                        <InputError
                            :message="form.errors.instagram_app_secret"
                        />
                    </div>
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'twitter'">
                <CardHeader>
                    <CardTitle class="text-base">
                        {{ props.groups.twitter.label }}
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ props.groups.twitter.description }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-5">
                    <label class="flex items-start gap-3 rounded-lg border p-4">
                        <input
                            v-model="form.twitter_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input"
                        />
                        <span class="space-y-1">
                            <span class="block text-sm font-medium">
                                Enable Twitter / X
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                When disabled, no page can publish tweets, poll
                                mentions or send replies.
                            </span>
                        </span>
                    </label>
                    <InputError :message="form.errors.twitter_enabled" />

                    <div class="grid gap-2">
                        <Label for="twitter_client_id">
                            OAuth 2.0 client ID
                        </Label>
                        <Input
                            id="twitter_client_id"
                            v-model="form.twitter_client_id"
                            placeholder="X app client ID"
                        />
                        <p class="text-sm text-muted-foreground">
                            Used to refresh expired page access tokens. Pages
                            connect their own tokens under Twitter → Settings.
                        </p>
                        <InputError :message="form.errors.twitter_client_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="twitter_client_secret">
                            OAuth 2.0 client secret
                        </Label>
                        <Input
                            id="twitter_client_secret"
                            v-model="form.twitter_client_secret"
                            type="password"
                            autocomplete="new-password"
                            :placeholder="
                                props.twitterClientSecretSet
                                    ? 'A secret is saved — leave blank to keep it'
                                    : 'Client secret for confidential clients'
                            "
                        />
                        <p class="text-sm text-muted-foreground">
                            Leave blank for public clients; the client ID is
                            sent with refresh requests instead.
                        </p>
                        <InputError
                            :message="form.errors.twitter_client_secret"
                        />
                    </div>
                </CardContent>
            </Card>

            <Card v-if="props.activeGroup === 'email'">
                <CardHeader>
                    <CardTitle class="text-base">
                        {{ props.groups.email.label }}
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{ props.groups.email.description }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-5">
                    <div class="space-y-4 rounded-lg border p-4">
                        <div class="space-y-1">
                            <p class="text-sm font-medium">PHPMailer SMTP</p>
                            <p class="text-sm text-muted-foreground">
                                When a host is set, every email (verification,
                                password reset and contact messages) is sent
                                through this SMTP server. Leave it blank to keep
                                using the environment mailer.
                            </p>
                        </div>

                        <div class="grid gap-2">
                            <Label for="mail_host">SMTP host</Label>
                            <Input
                                id="mail_host"
                                v-model="form.mail_host"
                                placeholder="smtp.example.com"
                                autocomplete="off"
                            />
                            <InputError :message="form.errors.mail_host" />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="grid gap-2">
                                <Label for="mail_port">Port</Label>
                                <Input
                                    id="mail_port"
                                    v-model.number="form.mail_port"
                                    type="number"
                                    min="1"
                                    max="65535"
                                />
                                <InputError :message="form.errors.mail_port" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="mail_encryption">Encryption</Label>
                                <select
                                    id="mail_encryption"
                                    v-model="form.mail_encryption"
                                    class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                >
                                    <option value="tls">TLS (STARTTLS)</option>
                                    <option value="ssl">SSL</option>
                                    <option value="none">None</option>
                                </select>
                                <InputError
                                    :message="form.errors.mail_encryption"
                                />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="mail_username">SMTP username</Label>
                            <Input
                                id="mail_username"
                                v-model="form.mail_username"
                                autocomplete="off"
                            />
                            <InputError :message="form.errors.mail_username" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="mail_password">SMTP password</Label>
                            <Input
                                id="mail_password"
                                v-model="form.mail_password"
                                type="password"
                                autocomplete="new-password"
                                :placeholder="
                                    props.mailPasswordSet
                                        ? 'A password is saved — leave blank to keep it'
                                        : 'SMTP password'
                                "
                            />
                            <p class="text-sm text-muted-foreground">
                                Stored encrypted. Leave blank to keep the
                                current password.
                            </p>
                            <InputError :message="form.errors.mail_password" />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="mail_from_name">Sender name</Label>
                        <Input
                            id="mail_from_name"
                            v-model="form.mail_from_name"
                            required
                        />
                        <InputError :message="form.errors.mail_from_name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="mail_from_address">Sender address</Label>
                        <Input
                            id="mail_from_address"
                            v-model="form.mail_from_address"
                            type="email"
                            required
                        />
                        <p class="text-sm text-muted-foreground">
                            Must be an address your mail provider allows you to
                            send from.
                        </p>
                        <InputError :message="form.errors.mail_from_address" />
                    </div>
                </CardContent>
            </Card>
        </div>

        <div class="flex justify-end">
            <Button type="submit" :disabled="form.processing">
                <Save class="size-4" />
                {{ form.processing ? 'Saving…' : 'Save changes' }}
            </Button>
        </div>
    </form>
</template>
