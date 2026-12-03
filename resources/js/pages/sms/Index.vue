<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Audience = {
    total: number;
    opted_in: number;
    reachable: number;
    blocked: number;
    sample: { name: string | null; phone: string }[];
    tags: string[];
    sources: string[];
};

type Campaign = {
    id: number;
    name: string;
    message: string;
    audience: string;
    segment: string | null;
    status: string;
    sent_count: number;
    failed_count: number;
    skipped_count: number;
    scheduled_at: string | null;
    sent_at: string | null;
    created_at: string | null;
    can_send: boolean;
};

type Contact = {
    id: number;
    phone: string;
    name: string | null;
    tags: string[];
    source: string;
    opted_in: boolean;
    last_messaged_at: string | null;
};

type Message = {
    id: number;
    recipient: string;
    body: string;
    provider: string;
    status: string;
    error: string | null;
    created_at: string | null;
};

const props = defineProps<{
    gateway: {
        provider: string;
        label: string;
        configured: boolean;
        enabled: boolean;
    };
    stats: {
        contacts: number;
        opted_in: number;
        campaigns: number;
        delivered: number;
    };
    audience: Audience;
    segments: { tags: string[]; sources: string[] };
    audiences: { value: string; label: string }[];
    campaigns: Campaign[];
    contacts: Contact[];
    messages: Message[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Workspace', href: '/dashboard' },
            { title: 'SMS campaigns', href: '/sms' },
        ],
    },
});

const campaignForm = useForm({
    name: '',
    message: '',
    audience: 'all',
    segment: '',
    scheduled_at: '',
});

const importForm = useForm<{ file: File | null }>({ file: null });
const editingContact = ref<number | null>(null);
const tagDraft = ref('');

const preview = computed(() => props.audience);
const segmentOptions = computed(() =>
    campaignForm.audience === 'tag' ? props.segments.tags : props.segments.sources,
);
const characters = computed(() => campaignForm.message.length);
const segmentsUsed = computed(() => Math.max(1, Math.ceil(characters.value / 160)));

const stats = computed(() => [
    { label: 'Contacts', value: props.stats.contacts, hint: `${props.stats.opted_in} opted in` },
    { label: 'Reachable now', value: preview.value.reachable, hint: `${preview.value.blocked} blocked` },
    { label: 'Campaigns', value: props.stats.campaigns, hint: 'drafts and sends' },
    { label: 'Delivered', value: props.stats.delivered, hint: 'provider confirmations' },
]);

function submitCampaign(): void {
    campaignForm.transform((data) => ({
        ...data,
        segment: data.audience === 'all' ? null : data.segment,
        scheduled_at: data.scheduled_at || null,
    })).post('/sms/campaigns', {
        preserveScroll: true,
        onSuccess: () => campaignForm.reset(),
    });
}

function sendCampaign(campaign: Campaign): void {
    router.post(`/sms/campaigns/${campaign.id}/send`, {}, { preserveScroll: true });
}

function cancelCampaign(campaign: Campaign): void {
    router.post(`/sms/campaigns/${campaign.id}/cancel`, {}, { preserveScroll: true });
}

function deleteCampaign(campaign: Campaign): void {
    if (!confirm(`Delete “${campaign.name}”?`)) {
        return;
    }

    router.delete(`/sms/campaigns/${campaign.id}`, { preserveScroll: true });
}

function pickFile(event: Event): void {
    const input = event.target as HTMLInputElement;
    importForm.file = input.files?.[0] ?? null;
}

function uploadCsv(): void {
    if (!importForm.file) {
        return;
    }

    importForm.post('/sms/contacts/import', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            importForm.reset();
            const input = document.getElementById('sms-csv') as HTMLInputElement | null;

            if (input) {
                input.value = '';
            }
        },
    });
}

function syncContacts(): void {
    router.post('/sms/contacts/sync', {}, { preserveScroll: true });
}

function toggleConsent(contact: Contact): void {
    router.patch(
        `/sms/contacts/${contact.id}`,
        { opted_in: !contact.opted_in, tags: contact.tags.join(', ') },
        { preserveScroll: true },
    );
}

function startTags(contact: Contact): void {
    editingContact.value = contact.id;
    tagDraft.value = contact.tags.join(', ');
}

function saveTags(contact: Contact): void {
    router.patch(
        `/sms/contacts/${contact.id}`,
        { opted_in: contact.opted_in, tags: tagDraft.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                editingContact.value = null;
            },
        },
    );
}

function removeContact(contact: Contact): void {
    if (!confirm(`Remove ${contact.phone} from this audience?`)) {
        return;
    }

    router.delete(`/sms/contacts/${contact.id}`, { preserveScroll: true });
}

function statusVariant(status: string): 'default' | 'secondary' | 'destructive' | 'outline' {
    if (status === 'failed') return 'destructive';
    if (status === 'sent' || status === 'delivered') return 'default';
    if (status === 'scheduled' || status === 'sending') return 'secondary';

    return 'outline';
}

function date(value: string | null): string {
    return value ? new Date(value).toLocaleString() : '—';
}
</script>

<template>
    <Head title="SMS campaigns" />

    <div class="space-y-6 p-4 md:p-6">
        <Heading
            title="SMS campaigns"
            description="Text opted-in customers with the provider saved in admin, import phone numbers and see every delivery."
        />

        <div
            v-if="!gateway.enabled || !gateway.configured"
            class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100"
        >
            <p v-if="!gateway.enabled" class="font-medium">
                SMS is switched off. Enable it in Admin → Settings → SMS.
            </p>
            <p v-else class="font-medium">
                {{ gateway.label }} is selected but not configured. Add its credentials in Admin → Settings → SMS.
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card v-for="card in stats" :key="card.label">
                <CardHeader>
                    <CardTitle class="text-sm font-medium">{{ card.label }}</CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ card.value }}</p>
                    <p class="text-xs text-muted-foreground">{{ card.hint }}</p>
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <Card class="lg:col-span-2">
                <CardHeader>
                    <CardTitle class="text-base">New campaign</CardTitle>
                </CardHeader>
                <CardContent>
                    <form class="space-y-4" @submit.prevent="submitCampaign">
                        <div class="space-y-1">
                            <Label for="sms-name">Campaign name</Label>
                            <Input id="sms-name" v-model="campaignForm.name" placeholder="Friday special" />
                            <p v-if="campaignForm.errors.name" class="text-xs text-destructive">
                                {{ campaignForm.errors.name }}
                            </p>
                        </div>

                        <div class="space-y-1">
                            <Label for="sms-message">Message</Label>
                            <textarea
                                id="sms-message"
                                v-model="campaignForm.message"
                                rows="5"
                                maxlength="1000"
                                class="w-full rounded-md border bg-background p-2 text-sm"
                                placeholder="Hi {name}, {restaurant} has a new offer for you this weekend."
                            />
                            <div class="flex justify-between text-xs text-muted-foreground">
                                <span>Merge tags: {name}, {first_name}, {restaurant}</span>
                                <span>{{ characters }} characters · {{ segmentsUsed }} segment(s)</span>
                            </div>
                            <p v-if="campaignForm.errors.message" class="text-xs text-destructive">
                                {{ campaignForm.errors.message }}
                            </p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-1">
                                <Label for="sms-audience">Audience</Label>
                                <select
                                    id="sms-audience"
                                    v-model="campaignForm.audience"
                                    class="w-full rounded-md border bg-background p-2 text-sm"
                                >
                                    <option v-for="option in audiences" :key="option.value" :value="option.value">
                                        {{ option.label }}
                                    </option>
                                </select>
                            </div>

                            <div v-if="campaignForm.audience !== 'all'" class="space-y-1">
                                <Label for="sms-segment">
                                    {{ campaignForm.audience === 'tag' ? 'Tag' : 'Source' }}
                                </Label>
                                <select
                                    v-if="segmentOptions.length"
                                    id="sms-segment"
                                    v-model="campaignForm.segment"
                                    class="w-full rounded-md border bg-background p-2 text-sm"
                                >
                                    <option value="">Choose…</option>
                                    <option v-for="option in segmentOptions" :key="option" :value="option">
                                        {{ option }}
                                    </option>
                                </select>
                                <Input v-else v-model="campaignForm.segment" placeholder="Type a value" />
                                <p v-if="campaignForm.errors.segment" class="text-xs text-destructive">
                                    {{ campaignForm.errors.segment }}
                                </p>
                            </div>
                        </div>

                        <div class="space-y-1">
                            <Label for="sms-schedule">Schedule (optional)</Label>
                            <Input id="sms-schedule" v-model="campaignForm.scheduled_at" type="datetime-local" />
                            <p class="text-xs text-muted-foreground">
                                Leave blank to save a draft and send it yourself.
                            </p>
                        </div>

                        <Button type="submit" :disabled="campaignForm.processing">Save campaign</Button>
                    </form>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Audience</CardTitle>
                </CardHeader>
                <CardContent class="space-y-3 text-sm">
                    <div class="grid grid-cols-2 gap-2">
                        <div class="rounded-md border p-3">
                            <p class="text-xs text-muted-foreground">Contacts</p>
                            <p class="text-xl font-semibold">{{ preview.total }}</p>
                        </div>
                        <div class="rounded-md border p-3">
                            <p class="text-xs text-muted-foreground">Opted in</p>
                            <p class="text-xl font-semibold">{{ preview.opted_in }}</p>
                        </div>
                        <div class="rounded-md border p-3">
                            <p class="text-xs text-muted-foreground">Will receive</p>
                            <p class="text-xl font-semibold">{{ preview.reachable }}</p>
                        </div>
                        <div class="rounded-md border p-3">
                            <p class="text-xs text-muted-foreground">Blocked</p>
                            <p class="text-xl font-semibold">{{ preview.blocked }}</p>
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-muted-foreground">Sample</p>
                        <ul class="mt-1 space-y-1">
                            <li v-for="person in preview.sample" :key="person.phone" class="truncate">
                                {{ person.name || 'Unnamed' }} · {{ person.phone }}
                            </li>
                            <li v-if="preview.sample.length === 0" class="text-muted-foreground">
                                No reachable contacts yet.
                            </li>
                        </ul>
                    </div>

                    <div v-if="preview.tags.length">
                        <p class="text-xs font-medium text-muted-foreground">Tags</p>
                        <div class="mt-1 flex flex-wrap gap-1">
                            <Badge v-for="tag in preview.tags" :key="tag" variant="outline">{{ tag }}</Badge>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader>
                <CardTitle class="text-base">Campaigns</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-muted-foreground">
                                <th class="pb-2 font-medium">Campaign</th>
                                <th class="pb-2 font-medium">Audience</th>
                                <th class="pb-2 font-medium">Status</th>
                                <th class="pb-2 text-right font-medium">Sent</th>
                                <th class="pb-2 text-right font-medium">Failed</th>
                                <th class="pb-2 text-right font-medium">Skipped</th>
                                <th class="pb-2 font-medium">When</th>
                                <th class="pb-2 text-right font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="campaign in campaigns" :key="campaign.id" class="border-t align-top">
                                <td class="py-2">
                                    <p class="font-medium">{{ campaign.name }}</p>
                                    <p class="max-w-xs truncate text-xs text-muted-foreground">
                                        {{ campaign.message }}
                                    </p>
                                </td>
                                <td class="py-2 text-xs">
                                    {{ campaign.audience }}
                                    <span v-if="campaign.segment">· {{ campaign.segment }}</span>
                                </td>
                                <td class="py-2">
                                    <Badge :variant="statusVariant(campaign.status)">{{ campaign.status }}</Badge>
                                </td>
                                <td class="py-2 text-right">{{ campaign.sent_count }}</td>
                                <td class="py-2 text-right">{{ campaign.failed_count }}</td>
                                <td class="py-2 text-right">{{ campaign.skipped_count }}</td>
                                <td class="py-2 text-xs text-muted-foreground">
                                    {{ campaign.sent_at ? date(campaign.sent_at) : date(campaign.scheduled_at || campaign.created_at) }}
                                </td>
                                <td class="py-2">
                                    <div class="flex justify-end gap-2">
                                        <Button
                                            v-if="campaign.can_send"
                                            size="sm"
                                            variant="outline"
                                            @click="sendCampaign(campaign)"
                                        >
                                            Send now
                                        </Button>
                                        <Button
                                            v-if="campaign.status === 'scheduled'"
                                            size="sm"
                                            variant="ghost"
                                            @click="cancelCampaign(campaign)"
                                        >
                                            Cancel
                                        </Button>
                                        <Button size="sm" variant="ghost" @click="deleteCampaign(campaign)">
                                            Delete
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="campaigns.length === 0">
                                <td colspan="8" class="py-6 text-center text-muted-foreground">
                                    No campaigns yet.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle class="text-base">Contacts</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="space-y-1">
                        <Label for="sms-csv">Import CSV</Label>
                        <input
                            id="sms-csv"
                            type="file"
                            accept=".csv,text/csv"
                            class="block text-sm"
                            @change="pickFile"
                        />
                        <p class="text-xs text-muted-foreground">
                            Columns: phone, name, tags, opt_in. Up to 5,000 rows.
                        </p>
                    </div>
                    <Button :disabled="!importForm.file || importForm.processing" @click="uploadCsv">
                        Import
                    </Button>
                    <Button variant="outline" @click="syncContacts">Import from orders &amp; bookings</Button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-muted-foreground">
                                <th class="pb-2 font-medium">Phone</th>
                                <th class="pb-2 font-medium">Name</th>
                                <th class="pb-2 font-medium">Tags</th>
                                <th class="pb-2 font-medium">Source</th>
                                <th class="pb-2 font-medium">Consent</th>
                                <th class="pb-2 text-right font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="contact in contacts" :key="contact.id" class="border-t">
                                <td class="py-2">{{ contact.phone }}</td>
                                <td class="py-2">{{ contact.name || '—' }}</td>
                                <td class="py-2">
                                    <input
                                        v-if="editingContact === contact.id"
                                        v-model="tagDraft"
                                        class="w-40 rounded border bg-background px-2 py-1 text-xs"
                                        placeholder="vip, lunch"
                                        @keyup.enter="saveTags(contact)"
                                    />
                                    <span v-else class="text-xs text-muted-foreground">
                                        {{ contact.tags.join(', ') || '—' }}
                                    </span>
                                </td>
                                <td class="py-2 text-xs">{{ contact.source }}</td>
                                <td class="py-2">
                                    <Badge :variant="contact.opted_in ? 'default' : 'outline'">
                                        {{ contact.opted_in ? 'opted in' : 'opted out' }}
                                    </Badge>
                                </td>
                                <td class="py-2">
                                    <div class="flex justify-end gap-2">
                                        <Button size="sm" variant="outline" @click="toggleConsent(contact)">
                                            {{ contact.opted_in ? 'Opt out' : 'Opt in' }}
                                        </Button>
                                        <Button
                                            v-if="editingContact === contact.id"
                                            size="sm"
                                            @click="saveTags(contact)"
                                        >
                                            Save
                                        </Button>
                                        <Button v-else size="sm" variant="ghost" @click="startTags(contact)">
                                            Tags
                                        </Button>
                                        <Button size="sm" variant="ghost" @click="removeContact(contact)">
                                            Remove
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="contacts.length === 0">
                                <td colspan="6" class="py-6 text-center text-muted-foreground">
                                    No contacts yet. Import a CSV or pull past orders and bookings.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle class="text-base">Recent texts</CardTitle>
            </CardHeader>
            <CardContent>
                <ul class="space-y-2 text-sm">
                    <li
                        v-for="message in messages"
                        :key="message.id"
                        class="flex flex-wrap items-start justify-between gap-2 border-b pb-2 last:border-0"
                    >
                        <div class="min-w-0">
                            <p class="truncate">{{ message.body }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ message.recipient }} · {{ message.provider }} · {{ date(message.created_at) }}
                            </p>
                            <p v-if="message.error" class="text-xs text-destructive">{{ message.error }}</p>
                        </div>
                        <Badge :variant="statusVariant(message.status)">{{ message.status }}</Badge>
                    </li>
                    <li v-if="messages.length === 0" class="text-muted-foreground">
                        No texts sent for this page yet.
                    </li>
                </ul>
            </CardContent>
        </Card>
    </div>
</template>
