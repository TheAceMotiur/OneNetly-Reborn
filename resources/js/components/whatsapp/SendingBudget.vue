<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Save } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    limit: number;
}>();

const form = useForm({
    whatsapp_daily_limit: props.limit,
});

function save(): void {
    form.put('/whatsapp/budget', { preserveScroll: true });
}
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle class="text-base">Daily sending limit</CardTitle>
            <p class="text-sm text-muted-foreground">
                Caps outbound messages per day across campaigns, flows and
                automations. Use 0 for no limit.
            </p>
        </CardHeader>
        <CardContent>
            <form class="flex flex-wrap items-end gap-3" @submit.prevent="save">
                <div class="grid gap-2">
                    <Label for="daily-limit">Messages per day</Label>
                    <Input
                        id="daily-limit"
                        v-model.number="form.whatsapp_daily_limit"
                        type="number"
                        min="0"
                        max="1000000"
                    />
                    <InputError
                        :message="form.errors.whatsapp_daily_limit"
                    />
                </div>
                <Button type="submit" :disabled="form.processing">
                    <Save class="size-4" />
                    {{ form.processing ? 'Saving…' : 'Save limit' }}
                </Button>
            </form>
        </CardContent>
    </Card>
</template>
