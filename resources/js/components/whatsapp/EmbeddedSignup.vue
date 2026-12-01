<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Loader2, Plug } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

const props = defineProps<{
    appId: string | null;
    configId: string | null;
    version: string;
    connected: boolean;
    number: string | null;
}>();

type FacebookLoginResponse = {
    authResponse?: { code?: string } | null;
    status?: string;
};

type FacebookSdk = {
    init: (options: Record<string, unknown>) => void;
    login: (
        callback: (response: FacebookLoginResponse) => void,
        options: Record<string, unknown>,
    ) => void;
};

declare global {
    interface Window {
        FB?: FacebookSdk;
        fbAsyncInit?: () => void;
    }
}

const loading = ref(false);
const error = ref<string | null>(null);

let pendingCode: string | null = null;

function loadSdk(): Promise<void> {
    if (window.FB) {
        return Promise.resolve();
    }

    return new Promise((resolve, reject) => {
        window.fbAsyncInit = () => {
            window.FB?.init({
                appId: props.appId,
                version: props.version,
                cookie: false,
                xfbml: false,
            });
            resolve();
        };

        const script = document.createElement('script');
        script.src = 'https://connect.facebook.net/en_US/sdk.js';
        script.async = true;
        script.defer = true;
        script.onerror = () => reject(new Error('The Meta SDK could not be loaded.'));
        document.head.appendChild(script);
    });
}

function submit(code: string, info: { phone_number_id?: string; waba_id?: string }): void {
    if (!info.phone_number_id || !info.waba_id) {
        return;
    }

    router.post(
        '/whatsapp/embedded-signup',
        {
            code,
            phone_number_id: info.phone_number_id,
            waba_id: info.waba_id,
        },
        {
            preserveScroll: true,
            onFinish: () => {
                loading.value = false;
                pendingCode = null;
            },
        },
    );
}

function onMessage(event: MessageEvent): void {
    if (!event.origin.endsWith('facebook.com')) {
        return;
    }

    let payload: any = event.data;

    if (typeof payload === 'string') {
        try {
            payload = JSON.parse(payload);
        } catch {
            return;
        }
    }

    if (payload?.type !== 'WA_EMBEDDED_SIGNUP') {
        return;
    }

    const info = payload.data ?? {};

    if (payload.event === 'CANCEL' || payload.event === 'ERROR') {
        error.value =
            payload.event === 'ERROR'
                ? 'Meta reported an error while connecting the number.'
                : 'The Meta signup was cancelled.';
        loading.value = false;
        pendingCode = null;
        return;
    }

    if (payload.event === 'FINISH' && pendingCode) {
        submit(pendingCode, info);
    }
}

function connect(): void {
    error.value = null;
    loading.value = true;

    loadSdk()
        .then(() => {
            window.FB?.login(
                (response) => {
                    const code = response?.authResponse?.code;

                    if (!code) {
                        loading.value = false;
                        error.value = 'The Meta sign-in was cancelled.';
                        return;
                    }

                    pendingCode = code;

                    window.setTimeout(() => {
                        if (pendingCode === code) {
                            loading.value = false;
                            pendingCode = null;
                            error.value =
                                'Meta did not return a WhatsApp number. Please try again.';
                        }
                    }, 20000);
                },
                {
                    config_id: props.configId,
                    response_type: 'code',
                    override_default_response_type: true,
                    extras: { setup: {} },
                },
            );
        })
        .catch((exception: Error) => {
            loading.value = false;
            error.value = exception.message;
        });
}

onMounted(() => window.addEventListener('message', onMessage));
onBeforeUnmount(() => window.removeEventListener('message', onMessage));
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle class="text-base">Connect with Meta</CardTitle>
            <p class="text-sm text-muted-foreground">
                Sign in with Meta and pick the WhatsApp number to use. OneNetly saves the
                number ID and token for you — no credentials to copy.
            </p>
        </CardHeader>
        <CardContent class="space-y-3">
            <div class="flex flex-wrap items-center gap-3">
                <Button :disabled="loading || !props.configId" @click="connect">
                    <Loader2 v-if="loading" class="size-4 animate-spin" />
                    <Plug v-else class="size-4" />
                    {{ loading ? 'Connecting…' : 'Connect WhatsApp' }}
                </Button>
                <span class="text-xs text-muted-foreground">
                    <template v-if="props.connected">
                        Connected{{ props.number ? ` to ${props.number}` : '' }}. Run the
                        connection test after switching numbers.
                    </template>
                    <template v-else>
                        Approval is handled inside the Meta window.
                    </template>
                </span>
            </div>

            <p v-if="error" class="text-sm text-destructive">{{ error }}</p>
        </CardContent>
    </Card>
</template>
