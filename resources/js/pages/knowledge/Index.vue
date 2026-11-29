<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { BookOpen, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';

type Entry = {
    id: number;
    title: string;
    content: string;
    is_active: boolean;
    updated_at: string | null;
};

const props = defineProps<{
    entries: Entry[];
    aiEnabled: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Workspace', href: '/dashboard' },
            { title: 'Business facts', href: '/knowledge' },
        ],
    },
});

const editing = ref<Entry | null>(null);

const form = useForm({
    title: '',
    content: '',
    is_active: true,
});

function startEditing(entry: Entry): void {
    editing.value = entry;
    form.title = entry.title;
    form.content = entry.content;
    form.is_active = entry.is_active;
    form.clearErrors();
}

function resetForm(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
}

function save(): void {
    if (editing.value) {
        form.patch(`/knowledge/${editing.value.id}`, {
            preserveScroll: true,
            onSuccess: () => resetForm(),
        });

        return;
    }

    form.post('/knowledge', {
        preserveScroll: true,
        onSuccess: () => resetForm(),
    });
}

function destroy(entry: Entry): void {
    if (!confirm(`Delete “${entry.title}”?`)) {
        return;
    }

    router.delete(`/knowledge/${entry.id}`, { preserveScroll: true });
}

function toggle(entry: Entry): void {
    router.patch(
        `/knowledge/${entry.id}`,
        {
            title: entry.title,
            content: entry.content,
            is_active: !entry.is_active,
        },
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Business facts" />

    <div class="space-y-6 p-4 md:p-6">
        <Heading
            title="Business facts"
            description="Prices, hours, delivery areas and policies the AI assistant may quote. Facts are matched to each question automatically."
        />

        <div class="grid items-start gap-4 lg:grid-cols-[380px_1fr]">
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">
                        {{ editing ? 'Edit a fact' : 'Add a fact' }}
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        Keep each fact short. One topic per entry works best.
                    </p>
                </CardHeader>
                <CardContent>
                    <form class="space-y-4" @submit.prevent="save">
                        <div class="grid gap-2">
                            <label for="fact-title" class="text-sm font-medium">
                                Title
                            </label>
                            <Input
                                id="fact-title"
                                v-model="form.title"
                                maxlength="120"
                                placeholder="Delivery"
                                required
                            />
                            <InputError :message="form.errors.title" />
                        </div>

                        <div class="grid gap-2">
                            <label
                                for="fact-content"
                                class="text-sm font-medium"
                            >
                                Details
                            </label>
                            <textarea
                                id="fact-content"
                                v-model="form.content"
                                rows="5"
                                maxlength="4000"
                                class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                placeholder="We deliver across Doha until 11pm. Minimum order 40 QAR."
                                required
                            />
                            <InputError :message="form.errors.content" />
                        </div>

                        <label class="flex items-center gap-2 text-sm">
                            <input
                                v-model="form.is_active"
                                type="checkbox"
                                class="size-4 rounded border-input"
                            />
                            Use this fact in replies
                        </label>

                        <div class="flex items-center gap-2">
                            <Button type="submit" :disabled="form.processing">
                                <Plus class="size-4" />
                                {{ editing ? 'Save changes' : 'Add fact' }}
                            </Button>
                            <Button
                                v-if="editing"
                                type="button"
                                variant="ghost"
                                @click="resetForm"
                            >
                                Cancel
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <BookOpen class="size-4" />
                        Saved facts
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{
                            aiEnabled
                                ? 'These facts are used by the inbox, keyword reply and automation assistants.'
                                : 'The AI assistant is off, so facts are stored but not used yet.'
                        }}
                    </p>
                </CardHeader>
                <CardContent class="space-y-3">
                    <p
                        v-if="props.entries.length === 0"
                        class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
                    >
                        No facts yet. Add your hours, delivery area or
                        best-selling items so replies stop guessing.
                    </p>

                    <div
                        v-for="entry in props.entries"
                        :key="entry.id"
                        class="space-y-2 rounded-lg border p-3"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium">
                                    {{ entry.title }}
                                    <span
                                        v-if="!entry.is_active"
                                        class="ml-2 rounded-full bg-muted px-2 py-0.5 text-xs text-muted-foreground"
                                    >
                                        paused
                                    </span>
                                </p>
                                <p
                                    class="mt-1 text-sm whitespace-pre-line text-muted-foreground"
                                >
                                    {{ entry.content }}
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="toggle(entry)"
                                >
                                    {{ entry.is_active ? 'Pause' : 'Resume' }}
                                </Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="startEditing(entry)"
                                >
                                    Edit
                                </Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="destroy(entry)"
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
