<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Webhook, Zap } from '@lucide/vue';
import { reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    settings: {
        lead_capture: boolean;
        notify_email: boolean;
        webhook_url: string | null;
        workspace: string;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Automation settings',
                href: '/settings/automations',
            },
        ],
    },
});

const settingsForm = reactive({
    lead_capture: props.settings.lead_capture,
    notify_email: props.settings.notify_email,
    webhook_url: props.settings.webhook_url ?? '',
});

const errors = ref<Record<string, string>>({});
const processing = ref(false);

function save(): void {
    processing.value = true;

    router.put(
        '/settings/automations',
        { ...settingsForm },
        {
            preserveScroll: true,
            onFinish: () => {
                processing.value = false;
            },
            onError: (value) => {
                errors.value = value;
            },
            onSuccess: () => {
                errors.value = {};
            },
        },
    );
}
</script>

<template>
    <Head title="Automation settings" />

    <h1 class="sr-only">Automation settings</h1>

    <form class="space-y-6" @submit.prevent="save">
        <Heading
            variant="small"
            title="Automations"
            description="What happens after any Facebook, Instagram, Twitter, WhatsApp or email automation sends"
        />

        <Card>
            <CardHeader>
                <CardTitle class="flex items-center gap-2 text-base">
                    <Zap class="size-4" />
                    Actions for {{ props.settings.workspace }}
                </CardTitle>
                <p class="text-sm text-muted-foreground">
                    These run once for every automated reply, on every channel.
                    They never delay the reply itself.
                </p>
            </CardHeader>
            <CardContent class="space-y-5">
                <label class="flex items-start gap-3 rounded-lg border p-4">
                    <input
                        v-model="settingsForm.lead_capture"
                        type="checkbox"
                        class="mt-0.5 size-4 rounded border-input"
                    />
                    <span class="space-y-1">
                        <span class="block text-sm font-medium">
                            Capture every automation lead in the CRM
                        </span>
                        <span class="block text-sm text-muted-foreground">
                            Adds the contact and a new deal to the WhatsApp CRM
                            pipeline, tagged with the channel that started it.
                        </span>
                    </span>
                </label>
                <InputError :message="errors.lead_capture" />

                <label class="flex items-start gap-3 rounded-lg border p-4">
                    <input
                        v-model="settingsForm.notify_email"
                        type="checkbox"
                        class="mt-0.5 size-4 rounded border-input"
                    />
                    <span class="space-y-1">
                        <span class="block text-sm font-medium">
                            Email me when an automation replies
                        </span>
                        <span class="block text-sm text-muted-foreground">
                            A short summary lands in your account email with a
                            link to the dashboard.
                        </span>
                    </span>
                </label>
                <InputError :message="errors.notify_email" />

                <div class="grid gap-2">
                    <Label for="automation-webhook" class="flex items-center gap-2">
                        <Webhook class="size-4" />
                        Webhook URL
                    </Label>
                    <input
                        id="automation-webhook"
                        v-model="settingsForm.webhook_url"
                        type="url"
                        maxlength="500"
                        placeholder="https://your-tool.com/hooks/onenetly"
                        class="flex h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
                    />
                    <p class="text-sm text-muted-foreground">
                        Optional. We POST a JSON payload with the channel,
                        automation, contact and trigger, signed with
                        <code class="text-xs">X-Automation-Signature</code>.
                    </p>
                    <InputError :message="errors.webhook_url" />
                </div>

                <Button type="submit" :disabled="processing">
                    {{ processing ? 'Saving…' : 'Save actions' }}
                </Button>
            </CardContent>
        </Card>
    </form>
</template>
