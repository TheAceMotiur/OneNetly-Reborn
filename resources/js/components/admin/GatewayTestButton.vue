<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Loader2, PlugZap } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    provider: 'paypal' | 'stripe' | 'paddle' | 'square';
}>();

const testing = ref(false);

function run(): void {
    testing.value = true;

    router.post(
        '/admin/settings/test-payment',
        { provider: props.provider },
        {
            preserveScroll: true,
            onFinish: () => {
                testing.value = false;
            },
        },
    );
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-3 border-t pt-4">
        <Button
            type="button"
            variant="outline"
            size="sm"
            :disabled="testing"
            @click="run"
        >
            <Loader2 v-if="testing" class="size-4 animate-spin" />
            <PlugZap v-else class="size-4" />
            {{ testing ? 'Testing…' : 'Test connection' }}
        </Button>
        <span class="text-sm text-muted-foreground">
            Sends a read-only request using the saved credentials.
        </span>
    </div>
</template>
