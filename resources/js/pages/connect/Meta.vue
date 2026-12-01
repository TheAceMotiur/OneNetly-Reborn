<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Camera, Loader2 } from '@lucide/vue';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Page = {
    id: string;
    name: string;
    instagram_username: string | null;
};

const props = defineProps<{
    pages: Page[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Connect Meta', href: '/connect/meta/pages' }],
    },
});

const connecting = ref<string | null>(null);

function connect(page: Page): void {
    connecting.value = page.id;

    router.post(
        '/connect/meta/pages',
        { page_id: page.id },
        {
            onFinish: () => {
                connecting.value = null;
            },
        },
    );
}
</script>

<template>
    <Head title="Choose a Page" />

    <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
        <Heading
            title="Choose a Facebook Page"
            description="Pick the Page this workspace should answer messages for."
        />

        <div class="grid items-start gap-4 sm:grid-cols-2">
            <Card v-for="page in props.pages" :key="page.id">
                <CardHeader class="space-y-1">
                    <CardTitle class="text-base">{{ page.name }}</CardTitle>
                    <p class="text-sm text-muted-foreground">Page ID {{ page.id }}</p>
                </CardHeader>
                <CardContent class="space-y-4">
                    <p
                        v-if="page.instagram_username"
                        class="flex items-center gap-2 text-sm text-muted-foreground"
                    >
                        <Camera class="size-4" />
                        Connects @{{ page.instagram_username }} too
                    </p>
                    <p v-else class="text-sm text-muted-foreground">
                        No Instagram business account is linked to this Page.
                    </p>

                    <Button :disabled="connecting !== null" @click="connect(page)">
                        <Loader2
                            v-if="connecting === page.id"
                            class="size-4 animate-spin"
                        />
                        {{ connecting === page.id ? 'Connecting…' : 'Connect this Page' }}
                    </Button>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
