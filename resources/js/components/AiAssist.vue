<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Sparkles, Square, Wand2, X } from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import { Button } from '@/components/ui/button';

type AiLint = { level: string; message: string };

type AiResult = {
    text: string;
    subject: string | null;
    subjects: string[];
    cta: string | null;
    lint: AiLint[];
    usage_id: number | null;
};

type AiUsage = {
    used: number;
    limit: number;
    remaining: number | null;
};

type AiFeature =
    | 'bio'
    | 'whatsapp_reply'
    | 'inbox_reply'
    | 'email_campaign'
    | 'automation_reply'
    | 'automation_suggestions'
    | 'translation'
    | 'resume_summary'
    | 'resume_bullets';

const props = withDefaults(
    defineProps<{
        feature: AiFeature;
        label?: string;
        placeholder?: string;
        context?: Record<string, string | number | null | undefined>;
        languages?: Record<string, string> | boolean;
        compare?: string;
    }>(),
    {
        label: 'Write with AI',
        placeholder: 'Describe the tone, audience or what to mention',
        context: () => ({}),
        languages: undefined,
        compare: '',
    },
);

const emit = defineEmits<{
    generated: [result: AiResult];
}>();

const page = usePage();
const enabled = computed(() => Boolean(page.props.ai));
const languageOptions = computed<Record<string, string> | null>(() => {
    const value = props.languages;

    if (value === true) {
        return (
            (page.props.locales as Record<string, string> | undefined) ?? null
        );
    }

    return value ? value : null;
});

const open = ref(false);
const loading = ref(false);
const error = ref<string | null>(null);
const instruction = ref('');
const language = ref('');
const streaming = ref('');
const result = ref<AiResult | null>(null);
const chosenSubject = ref('');
const usage = ref<AiUsage | null>(
    (page.props.aiUsage as AiUsage | null) ?? null,
);
const controller = ref<AbortController | null>(null);

/**
 * Laravel accepts the XSRF-TOKEN cookie through the X-XSRF-TOKEN header.
 */
function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

function requestBody(): string {
    const context: Record<string, string> = {};

    for (const [key, value] of Object.entries(props.context)) {
        if (
            value !== null &&
            value !== undefined &&
            String(value).trim() !== ''
        ) {
            context[key] = String(value);
        }
    }

    if (language.value !== '') {
        context.target_language = language.value;
    }

    return JSON.stringify({
        feature: props.feature,
        instruction: instruction.value,
        context,
    });
}

function applyPayload(payload: Record<string, unknown>): void {
    const subjects = Array.isArray(payload.subjects)
        ? (payload.subjects as unknown[]).filter(
              (value): value is string => typeof value === 'string',
          )
        : [];

    result.value = {
        text: String(payload.text ?? ''),
        subject: typeof payload.subject === 'string' ? payload.subject : null,
        subjects,
        cta: typeof payload.cta === 'string' ? payload.cta : null,
        lint: Array.isArray(payload.lint)
            ? (payload.lint as AiLint[]).filter((entry) => entry?.message)
            : [],
        usage_id:
            typeof payload.usage_id === 'number' ? payload.usage_id : null,
    };

    chosenSubject.value = result.value.subject ?? '';
    streaming.value = '';

    if (payload.usage && typeof payload.usage === 'object') {
        usage.value = payload.usage as AiUsage;
    }
}

function handleEvent(raw: string): void {
    const lines = raw.split('\n');
    let event = 'message';
    let data = '';

    for (const line of lines) {
        if (line.startsWith('event:')) {
            event = line.slice(6).trim();
        } else if (line.startsWith('data:')) {
            data += line.slice(5).trim();
        }
    }

    if (data === '') {
        return;
    }

    let payload: Record<string, unknown>;

    try {
        payload = JSON.parse(data) as Record<string, unknown>;
    } catch {
        return;
    }

    if (event === 'delta') {
        if (typeof payload.text === 'string') {
            streaming.value += payload.text;
        }

        return;
    }

    if (event === 'done') {
        applyPayload(payload);

        return;
    }

    if (event === 'error') {
        error.value = String(
            payload.message ?? 'The assistant is unavailable right now.',
        );
    }
}

async function readStream(response: Response): Promise<boolean> {
    if (!response.body) {
        return false;
    }

    const reader = response.body.getReader();
    const decoder = new TextDecoder();
    let buffer = '';

    while (true) {
        const { done, value } = await reader.read();

        if (done) {
            break;
        }

        buffer += decoder.decode(value, { stream: true });

        const parts = buffer.split('\n\n');
        buffer = parts.pop() ?? '';

        for (const part of parts) {
            handleEvent(part);
        }
    }

    if (buffer.trim() !== '') {
        handleEvent(buffer);
    }

    return result.value !== null;
}

async function generateOnce(): Promise<void> {
    const response = await fetch('/ai/assist', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
            'Idempotency-Key': crypto.randomUUID
                ? crypto.randomUUID()
                : String(Date.now()),
        },
        body: requestBody(),
    });

    const payload = (await response.json().catch(() => ({}))) as Record<
        string,
        unknown
    >;

    if (!response.ok) {
        error.value = String(
            payload.message ?? 'The assistant is unavailable right now.',
        );

        return;
    }

    applyPayload(payload);
}

async function generate(): Promise<void> {
    if (result.value && result.value.usage_id !== null) {
        void sendFeedback(result.value.usage_id, false);
    }

    loading.value = true;
    error.value = null;
    result.value = null;
    streaming.value = '';
    const active = new AbortController();
    controller.value = active;

    try {
        const response = await fetch('/ai/assist/stream', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'text/event-stream',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrfToken(),
            },
            body: requestBody(),
            signal: active.signal,
        });

        if (!response.ok) {
            const payload = (await response.json().catch(() => ({}))) as {
                message?: string;
            };

            error.value =
                payload.message ?? 'The assistant is unavailable right now.';

            return;
        }

        const streamed = (await readStream(response)) || result.value !== null;

        if (!streamed && error.value === null) {
            await generateOnce();
        }
    } catch {
        if (active.signal.aborted) {
            if (streaming.value.trim() !== '') {
                result.value = {
                    text: streaming.value,
                    subject: null,
                    subjects: [],
                    cta: null,
                    lint: [],
                    usage_id: null,
                };
            }

            return;
        }

        try {
            await generateOnce();
        } catch {
            error.value =
                'Could not reach the assistant. Check your connection.';
        }
    } finally {
        loading.value = false;
        controller.value = null;
    }
}

function stop(): void {
    controller.value?.abort();
    loading.value = false;
}

async function sendFeedback(id: number, accepted: boolean): Promise<void> {
    try {
        await fetch('/ai/feedback', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrfToken(),
            },
            body: JSON.stringify({ usage_id: id, accepted }),
        });
    } catch {
        // Tone examples are an optimisation; losing one is harmless.
    }
}

function useResult(): void {
    if (!result.value) {
        return;
    }

    const seen = result.value;

    emit('generated', {
        ...seen,
        subject:
            chosenSubject.value !== '' ? chosenSubject.value : seen.subject,
    });

    if (seen.usage_id !== null) {
        void sendFeedback(seen.usage_id, true);
    }

    result.value = null;
    streaming.value = '';
    instruction.value = '';
    open.value = false;
}

function close(): void {
    controller.value?.abort();
    open.value = false;
    result.value = null;
    streaming.value = '';
    error.value = null;
}

const usageLabel = computed(() => {
    const current = usage.value;

    if (current === null) {
        return null;
    }

    if (current.limit === 0) {
        return 'Unlimited requests on your plan.';
    }

    return `${current.used} of ${current.limit} requests used today.`;
});

onBeforeUnmount(() => controller.value?.abort());
</script>

<template>
    <div class="space-y-3">
        <Button
            v-if="enabled && !open"
            type="button"
            variant="outline"
            size="sm"
            @click="open = true"
        >
            <Sparkles class="size-4" />
            {{ label }}
        </Button>

        <div
            v-else-if="enabled"
            class="space-y-3 rounded-lg border bg-muted/30 p-3"
        >
            <div class="flex items-center justify-between gap-2">
                <p class="flex items-center gap-1.5 text-xs font-medium">
                    <Wand2 class="size-3.5" />
                    {{ label }}
                </p>
                <button
                    type="button"
                    class="rounded p-0.5 text-muted-foreground hover:text-foreground"
                    aria-label="Close assistant"
                    @click="close"
                >
                    <X class="size-4" />
                </button>
            </div>

            <div v-if="languageOptions" class="grid gap-2">
                <label class="text-xs font-medium" for="ai-language">
                    Write in
                </label>
                <select
                    id="ai-language"
                    v-model="language"
                    class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                >
                    <option value="">Same as the page</option>
                    <option
                        v-for="(name, code) in languageOptions"
                        :key="code"
                        :value="code"
                    >
                        {{ name }}
                    </option>
                </select>
            </div>

            <textarea
                v-model="instruction"
                rows="2"
                maxlength="1000"
                :placeholder="placeholder"
                class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
            />

            <div class="flex flex-wrap items-center gap-2">
                <Button
                    v-if="!loading"
                    type="button"
                    size="sm"
                    :disabled="instruction.trim() === ''"
                    @click="generate"
                >
                    <Sparkles class="size-4" />
                    Generate
                </Button>
                <Button
                    v-else
                    type="button"
                    size="sm"
                    variant="outline"
                    @click="stop"
                >
                    <Square class="size-3.5" />
                    Stop
                </Button>
                <span v-if="usageLabel" class="text-xs text-muted-foreground">
                    {{ usageLabel }}
                </span>
                <span v-else class="text-xs text-muted-foreground">
                    Uses your workspace's AI key.
                </span>
            </div>

            <p v-if="error" class="text-xs text-destructive">{{ error }}</p>

            <div
                v-if="loading && streaming"
                class="max-h-40 overflow-y-auto rounded-md border bg-background p-3 text-sm whitespace-pre-line"
            >
                {{ streaming }}
            </div>

            <div
                v-if="result"
                class="space-y-3 rounded-md border bg-background p-3"
            >
                <div v-if="props.compare && props.compare.trim() !== ''">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <p
                                class="mb-1 text-xs font-semibold text-muted-foreground"
                            >
                                Original
                            </p>
                            <p
                                class="max-h-40 overflow-y-auto text-sm whitespace-pre-line"
                            >
                                {{ props.compare }}
                            </p>
                        </div>
                        <div>
                            <p
                                class="mb-1 text-xs font-semibold text-muted-foreground"
                            >
                                {{
                                    props.feature === 'translation'
                                        ? 'Translation'
                                        : 'Rewritten'
                                }}
                            </p>
                            <p
                                class="max-h-40 overflow-y-auto text-sm whitespace-pre-line"
                            >
                                {{ result.text }}
                            </p>
                        </div>
                    </div>
                </div>

                <div v-else class="space-y-2">
                    <div v-if="result.subjects.length > 1" class="space-y-1">
                        <p class="text-xs font-semibold text-muted-foreground">
                            Choose a subject line
                        </p>
                        <label
                            v-for="subject in result.subjects"
                            :key="subject"
                            class="flex items-start gap-2 text-sm"
                        >
                            <input
                                v-model="chosenSubject"
                                type="radio"
                                :value="subject"
                                class="mt-1"
                            />
                            <span>{{ subject }}</span>
                        </label>
                    </div>
                    <p
                        v-else-if="result.subject"
                        class="text-xs font-semibold text-muted-foreground"
                    >
                        Subject: {{ result.subject }}
                    </p>

                    <p
                        class="max-h-40 overflow-y-auto text-sm whitespace-pre-line"
                    >
                        {{ result.text }}
                    </p>

                    <p v-if="result.cta" class="text-xs text-muted-foreground">
                        Call to action: {{ result.cta }}
                    </p>
                </div>

                <ul v-if="result.lint.length" class="space-y-1">
                    <li
                        v-for="warning in result.lint"
                        :key="warning.message"
                        class="text-xs"
                        :class="
                            warning.level === 'warning'
                                ? 'text-amber-600'
                                : 'text-muted-foreground'
                        "
                    >
                        {{ warning.message }}
                    </li>
                </ul>

                <div class="flex items-center gap-2">
                    <Button type="button" size="sm" @click="useResult">
                        Use this text
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        @click="generate"
                    >
                        Try again
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>
