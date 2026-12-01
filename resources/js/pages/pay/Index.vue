<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { CheckCircle2, Loader2, ShieldCheck, XCircle } from '@lucide/vue';
import { onMounted, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

const props = defineProps<{
    transactionId: string;
    clientToken: string | null;
    environment: 'sandbox' | 'production';
    planName: string | null;
    amount: string | null;
    purchasesUrl: string;
    pricingUrl: string;
}>();

type PaddleEvent = { name: string };

type PaddleSdk = {
    Environment: { set: (environment: 'sandbox' | 'production') => void };
    Initialize: (options: {
        token: string;
        eventCallback?: (event: PaddleEvent) => void;
    }) => void;
    Checkout: { open: (options: { transactionId: string }) => void };
};

declare global {
    interface Window {
        Paddle?: PaddleSdk;
    }
}

type State = 'loading' | 'open' | 'completed' | 'closed' | 'unavailable' | 'error';

const state = ref<State>('loading');
const error = ref<string | null>(null);

let paddle: PaddleSdk | null = null;

function loadPaddle(): Promise<void> {
    if (window.Paddle) {
        return Promise.resolve();
    }

    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'https://cdn.paddle.com/paddle/v2/paddle.js';
        script.async = true;
        script.onload = () => resolve();
        script.onerror = () => reject(new Error('The payment library could not be loaded.'));
        document.head.appendChild(script);
    });
}

function onPaddleEvent(event: PaddleEvent): void {
    if (event.name === 'checkout.completed') {
        state.value = 'completed';

        return;
    }

    if (event.name === 'checkout.closed' && state.value !== 'completed') {
        state.value = 'closed';
    }
}

async function startCheckout(): Promise<void> {
    if (!props.clientToken || !props.transactionId) {
        state.value = 'unavailable';

        return;
    }

    state.value = 'loading';
    error.value = null;

    try {
        await loadPaddle();

        paddle = window.Paddle ?? null;

        if (!paddle) {
            throw new Error('The payment library could not be loaded.');
        }

        if (props.environment === 'sandbox') {
            paddle.Environment.set('sandbox');
        }

        paddle.Initialize({
            token: props.clientToken,
            eventCallback: onPaddleEvent,
        });

        paddle.Checkout.open({ transactionId: props.transactionId });
        state.value = 'open';
    } catch (exception) {
        state.value = 'error';
        error.value =
            exception instanceof Error
                ? exception.message
                : 'The checkout could not be opened.';
    }
}

function reopen(): void {
    if (!paddle) {
        void startCheckout();

        return;
    }

    state.value = 'open';
    paddle.Checkout.open({ transactionId: props.transactionId });
}

onMounted(() => {
    void startCheckout();
});
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-muted/30 px-4 py-12">
        <Head title="Checkout" />

        <Card class="w-full max-w-md">
            <CardHeader class="space-y-1">
                <CardTitle class="flex items-center gap-2 text-base">
                    <ShieldCheck class="size-4 text-emerald-600" />
                    Secure checkout
                </CardTitle>
                <p class="text-sm text-muted-foreground">
                    Payments are processed by Paddle, our merchant of record. Tax is
                    calculated automatically.
                </p>
            </CardHeader>

            <CardContent class="space-y-4">
                <div
                    v-if="props.planName || props.amount"
                    class="flex items-center justify-between rounded-lg border bg-background p-4"
                >
                    <span class="text-sm font-medium">{{ props.planName }}</span>
                    <span class="text-sm tabular-nums text-muted-foreground">
                        {{ props.amount }}
                    </span>
                </div>

                <div
                    v-if="state === 'loading'"
                    class="flex items-center gap-2 text-sm text-muted-foreground"
                >
                    <Loader2 class="size-4 animate-spin" />
                    Opening the secure checkout…
                </div>

                <div
                    v-else-if="state === 'open'"
                    class="flex flex-wrap items-center gap-3"
                >
                    <p class="text-sm text-muted-foreground">
                        The checkout is open in a secure window.
                    </p>
                    <Button size="sm" variant="outline" @click="reopen">
                        Reopen checkout
                    </Button>
                </div>

                <div
                    v-else-if="state === 'completed'"
                    class="space-y-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-100"
                >
                    <p class="flex items-center gap-2 font-medium">
                        <CheckCircle2 class="size-4" />
                        Payment received
                    </p>
                    <p>
                        Your access is activated as soon as Paddle confirms the payment,
                        usually within a few seconds.
                    </p>
                    <a :href="props.purchasesUrl" class="inline-block underline">
                        View your purchases
                    </a>
                </div>

                <div v-else-if="state === 'closed'" class="space-y-3">
                    <p class="flex items-center gap-2 text-sm text-muted-foreground">
                        <XCircle class="size-4" />
                        The checkout was closed before the payment finished.
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <Button size="sm" @click="reopen">Try again</Button>
                        <a
                            :href="props.pricingUrl"
                            class="self-center text-sm text-muted-foreground underline"
                        >
                            Back to plans
                        </a>
                    </div>
                </div>

                <div v-else-if="state === 'unavailable'" class="space-y-3">
                    <p class="text-sm text-muted-foreground">
                        This payment link is incomplete or Paddle is not configured yet.
                    </p>
                    <a :href="props.pricingUrl" class="text-sm underline">
                        Back to plans
                    </a>
                </div>

                <div v-else class="space-y-3">
                    <p class="flex items-center gap-2 text-sm text-destructive">
                        <XCircle class="size-4" />
                        {{ error }}
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <Button size="sm" @click="reopen">Try again</Button>
                        <a
                            :href="props.pricingUrl"
                            class="self-center text-sm text-muted-foreground underline"
                        >
                            Back to plans
                        </a>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
