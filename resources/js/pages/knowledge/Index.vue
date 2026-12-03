<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { BookOpen, FileText, Plus, Trash2, Upload } from '@lucide/vue';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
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

type SourceType = 'url' | 'sitemap' | 'pdf' | 'text';

type SourceEntry = {
    id: number;
    title: string;
    source_type: SourceType;
    source_label: string;
    source_ref: string | null;
    status: string;
    error: string | null;
    chunk_count: number;
    embedded_count: number;
    indexed_at: string | null;
};

const props = defineProps<{
    entries: Entry[];
    documents: SourceEntry[];
    aiEnabled: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Workspace', href: '/dashboard' },
            { title: 'Business knowledge', href: '/knowledge' },
        ],
    },
});

const sourceTypes: Array<{ value: SourceType; label: string }> = [
    { value: 'url', label: 'Web page' },
    { value: 'sitemap', label: 'Sitemap' },
    { value: 'pdf', label: 'PDF' },
    { value: 'text', label: 'Pasted text' },
];

const editing = ref<Entry | null>(null);

const form = useForm({
    title: '',
    content: '',
    is_active: true,
});

const sourceForm = useForm({
    source_type: 'url' as SourceType,
    title: '',
    source_url: '',
    content: '',
    file: null as File | null,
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

function onFile(event: Event): void {
    const input = event.target as HTMLInputElement;
    sourceForm.file = input.files?.[0] ?? null;
}

function addSource(): void {
    sourceForm.post('/knowledge/documents', {
        preserveScroll: true,
        forceFormData: sourceForm.source_type === 'pdf',
        onSuccess: () => sourceForm.reset(),
    });
}

function removeSource(entry: SourceEntry): void {
    if (
        !confirm(
            `Remove “${entry.title}”? Its indexed passages are deleted too.`,
        )
    ) {
        return;
    }

    router.delete(`/knowledge/documents/${entry.id}`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Business knowledge" />

    <div class="space-y-6 p-4 md:p-6">
        <Heading
            title="Business knowledge"
            description="Prices, hours, policies and whole documents the AI assistant may quote. Entries and indexed sources are matched to each question automatically."
        />

        <div class="grid items-start gap-4 lg:grid-cols-[380px_1fr]">
            <div class="space-y-4">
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
                                <label
                                    for="fact-title"
                                    class="text-sm font-medium"
                                >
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
                            <Upload class="size-4" />
                            Add a source
                        </CardTitle>
                        <p class="text-sm text-muted-foreground">
                            Index a page, a sitemap, a PDF or pasted text. Long
                            sources are split into passages and searched by
                            meaning.
                        </p>
                    </CardHeader>
                    <CardContent>
                        <form class="space-y-4" @submit.prevent="addSource">
                            <div class="flex flex-wrap gap-2">
                                <Button
                                    v-for="option in sourceTypes"
                                    :key="option.value"
                                    type="button"
                                    size="sm"
                                    :variant="
                                        sourceForm.source_type === option.value
                                            ? 'default'
                                            : 'outline'
                                    "
                                    @click="sourceForm.source_type = option.value"
                                >
                                    {{ option.label }}
                                </Button>
                            </div>

                            <div class="grid gap-2">
                                <label
                                    for="source-title"
                                    class="text-sm font-medium"
                                >
                                    Title (optional)
                                </label>
                                <Input
                                    id="source-title"
                                    v-model="sourceForm.title"
                                    maxlength="200"
                                    placeholder="Menu and prices"
                                />
                                <InputError :message="sourceForm.errors.title" />
                            </div>

                            <div
                                v-if="sourceForm.source_type === 'text'"
                                class="grid gap-2"
                            >
                                <label
                                    for="source-content"
                                    class="text-sm font-medium"
                                >
                                    Text
                                </label>
                                <textarea
                                    id="source-content"
                                    v-model="sourceForm.content"
                                    rows="6"
                                    maxlength="50000"
                                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                    placeholder="Paste your menu, policies or FAQ."
                                />
                                <InputError :message="sourceForm.errors.content" />
                            </div>

                            <div
                                v-else-if="sourceForm.source_type === 'pdf'"
                                class="grid gap-2"
                            >
                                <label
                                    for="source-file"
                                    class="text-sm font-medium"
                                >
                                    PDF file
                                </label>
                                <input
                                    id="source-file"
                                    type="file"
                                    accept="application/pdf"
                                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-2 file:py-1 file:text-sm"
                                    @change="onFile"
                                />
                                <p class="text-xs text-muted-foreground">
                                    Up to 10 MB. Reading a PDF uses Google AI,
                                    so a key must be saved first.
                                </p>
                                <InputError :message="sourceForm.errors.file" />
                            </div>

                            <div v-else class="grid gap-2">
                                <label
                                    for="source-url"
                                    class="text-sm font-medium"
                                >
                                    {{
                                        sourceForm.source_type === 'sitemap'
                                            ? 'Sitemap address'
                                            : 'Page address'
                                    }}
                                </label>
                                <Input
                                    id="source-url"
                                    v-model="sourceForm.source_url"
                                    maxlength="500"
                                    placeholder="your-site.com/menu"
                                />
                                <p
                                    v-if="sourceForm.source_type === 'sitemap'"
                                    class="text-xs text-muted-foreground"
                                >
                                    Up to 8 pages are read from the sitemap.
                                </p>
                                <InputError
                                    :message="sourceForm.errors.source_url"
                                />
                            </div>

                            <InputError :message="sourceForm.errors.source_type" />

                            <Button
                                type="submit"
                                :disabled="sourceForm.processing"
                            >
                                <Upload class="size-4" />
                                {{
                                    sourceForm.processing
                                        ? 'Indexing…'
                                        : 'Index source'
                                }}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>

            <div class="space-y-4">
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <BookOpen class="size-4" />
                            Indexed sources
                        </CardTitle>
                        <p class="text-sm text-muted-foreground">
                            Passages from these sources are searched for every
                            question, alongside your facts.
                        </p>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <p
                            v-if="props.documents.length === 0"
                            class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
                        >
                            No sources yet. Index your website, a price list PDF
                            or a policy page so long answers stop guessing.
                        </p>

                        <div
                            v-for="entry in props.documents"
                            :key="entry.id"
                            class="space-y-2 rounded-lg border p-3"
                        >
                            <div
                                class="flex items-start justify-between gap-3"
                            >
                                <div>
                                    <p class="flex items-center gap-2 text-sm font-medium">
                                        <FileText class="size-4 shrink-0" />
                                        {{ entry.title }}
                                    </p>
                                    <p
                                        class="mt-1 text-xs text-muted-foreground"
                                    >
                                        {{ entry.source_label }}
                                        <span v-if="entry.source_ref">
                                            · {{ entry.source_ref }}
                                        </span>
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <Badge
                                        :variant="
                                            entry.status === 'ready'
                                                ? 'secondary'
                                                : 'destructive'
                                        "
                                    >
                                        {{
                                            entry.status === 'ready'
                                                ? 'Ready'
                                                : 'Failed'
                                        }}
                                    </Badge>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        @click="removeSource(entry)"
                                    >
                                        <Trash2 class="size-4" />
                                    </Button>
                                </div>
                            </div>

                            <p
                                v-if="entry.status === 'ready'"
                                class="text-xs text-muted-foreground"
                            >
                                {{ entry.chunk_count }} passages,
                                {{ entry.embedded_count }} with semantic search
                            </p>

                            <p v-else class="text-sm text-destructive">
                                {{ entry.error }}
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Saved facts</CardTitle>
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
                            <div
                                class="flex items-start justify-between gap-3"
                            >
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
    </div>
</template>
