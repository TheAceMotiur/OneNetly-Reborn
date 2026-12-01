<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Variant = {
    id: number;
    label: string;
    body: string;
    weight: number;
};

const props = defineProps<{
    campaign: {
        id: number;
        name: string;
        variants: Variant[];
    };
}>();

const open = ref(false);

const form = useForm({
    label: '',
    body: '',
    weight: 50,
});

function base(): string {
    return `/whatsapp/campaigns/${props.campaign.id}/variants`;
}

function addVariant(): void {
    form.post(base(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function removeVariant(variant: Variant): void {
    if (!confirm(`Delete variant "${variant.label}"?`)) {
        return;
    }

    router.delete(`${base()}/${variant.id}`, { preserveScroll: true });
}
</script>

<template>
    <div class="space-y-2 rounded-lg border border-dashed p-3">
        <div class="flex items-center justify-between gap-2">
            <div>
                <p class="text-sm font-medium">A/B variants</p>
                <p class="text-xs text-muted-foreground">
                    When variants exist, each contact gets one chosen at random
                    by weight.
                </p>
            </div>
            <Button size="sm" variant="outline" @click="open = !open">
                <Plus class="size-4" />
                {{ open ? 'Close' : 'Add' }}
            </Button>
        </div>

        <div
            v-for="variant in props.campaign.variants"
            :key="variant.id"
            class="flex items-start justify-between gap-2 rounded-md border p-2 text-xs"
        >
            <div class="min-w-0">
                <p class="font-medium">
                    {{ variant.label }}
                    <span class="font-normal text-muted-foreground"
                        >· weight {{ variant.weight }}</span
                    >
                </p>
                <p class="line-clamp-2 text-muted-foreground">
                    {{ variant.body }}
                </p>
            </div>
            <Button
                size="sm"
                variant="ghost"
                @click="removeVariant(variant)"
            >
                <Trash2 class="size-3" />
            </Button>
        </div>

        <form
            v-if="open"
            class="space-y-2 rounded-md border bg-muted/20 p-3"
            @submit.prevent="addVariant"
        >
            <div class="grid gap-2 sm:grid-cols-[1fr_90px]">
                <div class="grid gap-1">
                    <Label :for="`variant-label-${campaign.id}`">Label</Label>
                    <Input
                        :id="`variant-label-${campaign.id}`"
                        v-model="form.label"
                        maxlength="40"
                        placeholder="A"
                        required
                    />
                </div>
                <div class="grid gap-1">
                    <Label :for="`variant-weight-${campaign.id}`">Weight</Label>
                    <Input
                        :id="`variant-weight-${campaign.id}`"
                        v-model.number="form.weight"
                        type="number"
                        min="1"
                        max="100"
                    />
                </div>
            </div>
            <textarea
                v-model="form.body"
                rows="2"
                maxlength="2000"
                class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                placeholder="Hi {name}, variant message…"
                required
            />
            <InputError
                :message="
                    form.errors.label ?? form.errors.body ?? form.errors.weight
                "
            />
            <Button type="submit" size="sm" :disabled="form.processing">
                <Plus class="size-4" />
                Save variant
            </Button>
        </form>
    </div>
</template>
