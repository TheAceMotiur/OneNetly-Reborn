<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Download, ShieldAlert } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    summary: {
        profiles: number;
        orders: number;
        subscribers: number;
    };
    export_url: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Data and privacy', href: '/settings/data' }],
    },
});

const deleteForm = useForm({
    password: '',
    confirm: '',
});

function deleteAccount(): void {
    deleteForm.delete('/settings/data', {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Data and privacy" />

    <Heading
        variant="small"
        title="Data and privacy"
        description="Take a copy of your data or close your account"
    />

    <div class="space-y-6">
        <Card>
            <CardHeader>
                <CardTitle class="flex items-center gap-2 text-base">
                    <Download class="size-4" />
                    Download your data
                </CardTitle>
                <p class="text-sm text-muted-foreground">
                    A JSON file with your account, pages, links, orders, bookings,
                    subscribers, customers, campaigns and purchases. Access tokens
                    and passwords are never included.
                </p>
            </CardHeader>
            <CardContent class="space-y-3">
                <p class="text-sm text-muted-foreground">
                    {{ props.summary.profiles }} page(s), {{ props.summary.orders }}
                    order(s) and {{ props.summary.subscribers }} subscriber(s).
                </p>
                <Button as-child>
                    <a :href="props.export_url">
                        <Download class="size-4" />
                        Download JSON
                    </a>
                </Button>
            </CardContent>
        </Card>

        <div class="space-y-4">
            <Heading
                variant="small"
                title="Delete account"
                description="Close your account and remove your personal data"
            />

            <div
                class="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10"
            >
                <div class="flex items-start gap-3 text-red-600 dark:text-red-100">
                    <ShieldAlert class="mt-0.5 size-5" />
                    <div class="space-y-1">
                        <p class="font-medium">This cannot be undone</p>
                        <p class="text-sm">
                            Your pages, links, subscribers and automations are deleted.
                            Past orders and bookings are kept for accounting with the
                            guest's name, phone, email and notes removed. Download your
                            data first if you need a copy.
                        </p>
                    </div>
                </div>

                <form class="space-y-4" @submit.prevent="deleteAccount">
                    <div class="grid gap-2">
                        <Label for="delete-password">Password</Label>
                        <PasswordInput
                            id="delete-password"
                            v-model="deleteForm.password"
                            placeholder="Your current password"
                            required
                        />
                        <InputError :message="deleteForm.errors.password" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="delete-confirm">Type DELETE to confirm</Label>
                        <Input
                            id="delete-confirm"
                            v-model="deleteForm.confirm"
                            placeholder="DELETE"
                            autocomplete="off"
                            required
                        />
                        <InputError :message="deleteForm.errors.confirm" />
                    </div>

                    <Button
                        type="submit"
                        variant="destructive"
                        :disabled="
                            deleteForm.processing ||
                            deleteForm.confirm !== 'DELETE' ||
                            deleteForm.password === ''
                        "
                    >
                        Delete my account
                    </Button>
                </form>
            </div>
        </div>
    </div>
</template>
