<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Pause, Play } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Pause = {
    contact: string;
    paused_until: string | null;
    reason: string | null;
};

const props = defineProps<{
    platform: 'facebook' | 'instagram' | 'twitter' | 'whatsapp';
    paused: boolean;
    pauses: Pause[];
}>();

function path(suffix: string): string {
    return `/${props.platform}${suffix}`;
}

function toggle(): void {
    router.put(
        path('/automations/pause'),
        { paused: !props.paused },
        { preserveScroll: true },
    );
}

function resume(contact: string): void {
    router.post(
        path('/automations/pause/resume'),
        { contact },
        { preserveScroll: true },
    );
}
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle class="flex items-center gap-2 text-base">
                <Pause class="size-4" />
                Human takeover
            </CardTitle>
            <p class="text-sm text-muted-foreground">
                Replying from the inbox pauses automations for that conversation
                for 24 hours, so a customer never gets a bot answer after talking
                to a person. Pause the whole channel here when needed.
            </p>
        </CardHeader>
        <CardContent class="space-y-4">
            <div
                class="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3"
            >
                <div>
                    <p class="text-sm font-medium">
                        {{
                            props.paused
                                ? 'Automations are paused'
                                : 'Automations are running'
                        }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{
                            props.paused
                                ? 'Nothing is sent on this channel until you resume.'
                                : 'Flows, keyword rules and auto-replies are active.'
                        }}
                    </p>
                </div>
                <Button
                    size="sm"
                    :variant="props.paused ? 'default' : 'outline'"
                    @click="toggle"
                >
                    <component
                        :is="props.paused ? Play : Pause"
                        class="size-4"
                    />
                    {{ props.paused ? 'Resume channel' : 'Pause channel' }}
                </Button>
            </div>

            <div v-if="props.pauses.length" class="space-y-2">
                <p class="text-xs font-medium text-muted-foreground">
                    Conversations handed to a person
                </p>

                <div
                    v-for="pause in props.pauses"
                    :key="pause.contact"
                    class="flex flex-wrap items-center justify-between gap-2 rounded-md border px-3 py-2 text-sm"
                >
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ pause.contact }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{
                                pause.paused_until
                                    ? `Resumes ${pause.paused_until}`
                                    : 'Paused until resumed'
                            }}
                        </p>
                    </div>
                    <Button
                        size="sm"
                        variant="outline"
                        @click="resume(pause.contact)"
                    >
                        Resume
                    </Button>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
