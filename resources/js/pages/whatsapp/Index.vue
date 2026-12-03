<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CheckCircle2,
    Clock,
    Inbox,
    Megaphone,
    MessageCircle,
    Play,
    Plus,
    RefreshCw,
    Save,
    Send,
    Settings,
    Sparkles,
    Trash2,
    Users,
    Zap,
} from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import AiAssist from '@/components/AiAssist.vue';
import CampaignVariants from '@/components/whatsapp/CampaignVariants.vue';
import EmbeddedSignup from '@/components/whatsapp/EmbeddedSignup.vue';
import FlowBuilder from '@/components/whatsapp/FlowBuilder.vue';
import SendingBudget from '@/components/whatsapp/SendingBudget.vue';
import AutomationActivityPanel from '@/components/AutomationActivityPanel.vue';
import AutomationPauseCard from '@/components/AutomationPauseCard.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Connection = {
    platform_enabled: boolean;
    enabled: boolean;
    display_number: string | null;
    phone_number_id: string | null;
    business_account_id: string | null;
    has_token: boolean;
    order_updates: boolean;
    reservation_updates: boolean;
    webhook_url: string;
    verify_token: string | null;
    api_version: string;
    embedded_signup: {
        available: boolean;
        app_id: string | null;
        config_id: string | null;
        version: string;
    };
};

type Automation = {
    key: string;
    label: string;
    description: string;
    is_enabled: boolean;
    message: string | null;
    template_name: string | null;
    language: string;
};

type Campaign = {
    id: number;
    name: string;
    message: string | null;
    template_name: string | null;
    status: string;
    sent_count: number;
    failed_count: number;
    sent_at: string | null;
    scheduled_at: string | null;
    created_at: string | null;
    variants: { id: number; label: string; body: string; weight: number }[];
};

type Tag = {
    id: number;
    name: string;
    color: string | null;
};

type ConversationNote = {
    id: number;
    body: string;
    author: string | null;
    created_human: string | null;
};

type Conversation = {
    id: number;
    channel: string;
    handle: string;
    phone: string;
    name: string | null;
    status: string;
    priority: string;
    assigned_to: number | null;
    assignee_name: string | null;
    is_archived: boolean;
    is_pinned: boolean;
    unread_count: number;
    snoozed_until: string | null;
    is_snoozed: boolean;
    last_message_at: string | null;
    last_inbound_human: string | null;
    window_open: boolean;
    window_expires_at: string | null;
    tag_ids: number[];
    tags: Tag[];
    notes: ConversationNote[];
};

type SavedReply = {
    id: number;
    title: string;
    body: string;
};

type InboxChannelOption = {
    value: string;
    label: string;
    handle_label: string;
    available: boolean;
    conversations: number;
    unread: number;
};

type MessageTemplate = {
    id: number;
    name: string;
    category: string;
    language: string;
    header: string | null;
    body: string;
    footer: string | null;
    buttons: string[];
    status: string;
};

type FlowStep = {
    id: string;
    type:
        | 'message'
        | 'delay'
        | 'tag'
        | 'condition'
        | 'assign'
        | 'webhook'
        | 'subflow'
        | 'form'
        | 'appointment';
    body?: string;
    minutes?: number;
    name?: string;
    field?: 'message' | 'tag';
    value?: string;
    when_matched?: string;
    when_not?: string;
    variable?: string;
    url?: string;
    payload?: string;
    flow_id?: number;
};

type Flow = {
    id: number;
    name: string;
    trigger_type: string;
    trigger_keyword: string;
    description: string | null;
    steps: FlowStep[];
    is_active: boolean;
    sessions: Record<string, number>;
};

type FlowRunEvent = {
    id: number;
    node_id: string | null;
    node_type: string;
    status: string;
    detail: string | null;
    duration_ms: number;
    created_human: string | null;
};

type FlowRun = {
    id: number;
    flow: string;
    contact: string;
    name: string | null;
    status: string;
    current_node: string | null;
    current_step: number;
    last_error: string | null;
    updated_human: string | null;
    events: FlowRunEvent[];
};

type DealTask = {
    id: number;
    title: string;
    due_at: string | null;
    completed_at: string | null;
};

type Deal = {
    id: number;
    title: string;
    contact_name: string | null;
    contact_phone: string | null;
    value: number;
    currency: string;
    stage: string;
    owner_id: number | null;
    owner_name: string | null;
    notes: string | null;
    created_at: string | null;
    closed_at: string | null;
    tasks: DealTask[];
};

type Contact = {
    id: number;
    phone: string;
    name: string | null;
    email: string | null;
    source: string;
    opted_in: boolean;
    last_messaged_at: string | null;
    created_at: string | null;
};

type Message = {
    id: number;
    channel: string;
    handle: string;
    phone: string;
    name: string | null;
    direction: string;
    type: string;
    body: string | null;
    template_name: string | null;
    status: string;
    is_starred: boolean;
    error: string | null;
    media_kind: string | null;
    media_url: string | null;
    delivery: {
        accepted: string | null;
        code: string | null;
        hint: string | null;
        waiting: boolean;
        statuses: { status: string; at: string | null }[];
    };
    ai: boolean;
    created_at: string | null;
    created_human: string | null;
};

type AutomationRun = {
    id: number;
    label: string;
    status: string;
    trigger: string;
    contact: string | null;
    rule: string | null;
    detail: string | null;
    created_human: string | null;
};

type KeywordRule = {
    id: number;
    name: string | null;
    keywords: string | null;
    match_mode: string;
    priority: number;
    cooldown_minutes: number;
    replies_30d: number;
    message: string | null;
    is_enabled: boolean;
};

const props = defineProps<{
    profile: { username: string; name: string };
    accountUserId: number;
    connection: Connection;
    automations: Automation[];
    campaigns: Campaign[];
    contacts: Contact[];
    messages: Message[];
    conversations: Conversation[];
    channels: InboxChannelOption[];
    team: { id: number; name: string }[];
    tags: Tag[];
    savedReplies: SavedReply[];
    templates: MessageTemplate[];
    flows: Flow[];
    flowRuns: FlowRun[];
    staleSessions: number;
    deals: Deal[];
    apiKeys: {
        id: number;
        name: string;
        scopes: string[];
        last_used_at: string | null;
        created_at: string | null;
    }[];
    apiEndpoint: string;
    dealStages: string[];
    budget: { limit: number; remaining: number };
    keywordRules: KeywordRule[];
    aiFallback: {
        enabled: boolean;
        daily_cap: number;
        available: boolean;
    };
    aiAgent: {
        name: string;
        tone: string;
        persona: string | null;
        instructions: string | null;
        knowledge_enabled: boolean;
        auto_reply: boolean;
        handoff_keywords: string | null;
        max_replies_per_conversation: number;
        tones: string[];
    };
    quietHours: {
        enabled: boolean;
        start: string;
        end: string;
        timezone: string;
    };
    paused: boolean;
    pauses: {
        contact: string;
        paused_until: string | null;
        reason: string | null;
    }[];
    automationActivity: AutomationRun[];
    stats: {
        contacts: number;
        opted_in: number;
        sent: number;
        received: number;
        campaigns: number;
        conversations: number;
        keyword_rules: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'WhatsApp', href: '/whatsapp' }],
    },
});

const tabs = [
    { key: 'overview', label: 'Overview', icon: Sparkles },
    { key: 'campaigns', label: 'Campaigns', icon: Megaphone },
    { key: 'automations', label: 'Automations', icon: Zap },
    { key: 'flows', label: 'Flows', icon: Zap },
    { key: 'inbox', label: 'Inbox', icon: Inbox },
    { key: 'contacts', label: 'Contacts', icon: Users },
    { key: 'templates', label: 'Templates', icon: MessageCircle },
    { key: 'deals', label: 'Deals', icon: Clock },
    { key: 'developers', label: 'Developers', icon: Play },
    { key: 'settings', label: 'Settings', icon: Settings },
];

const activeTab = ref('overview');
const copied = ref(false);
const copiedVerifyToken = ref(false);

function path(suffix: string): string {
    return `/whatsapp${suffix}`;
}

const templateForm = useForm({
    name: '',
    category: 'marketing',
    language: 'en_US',
    header: '',
    body: '',
    footer: '',
    buttons: [] as string[],
    status: 'approved',
});

function createTemplate(): void {
    templateForm.post(path('/templates'), {
        preserveScroll: true,
        onSuccess: () => templateForm.reset(),
    });
}

function syncTemplates(): void {
    router.post(path('/templates/sync'), {}, { preserveScroll: true });
}

function deleteTemplate(template: MessageTemplate): void {
    if (!confirm(`Delete template "${template.name}"?`)) {
        return;
    }

    router.delete(path(`/templates/${template.id}`), { preserveScroll: true });
}

function newFlowStep(): FlowStep {
    return {
        id: `n${Math.random().toString(36).slice(2, 8)}`,
        type: 'message',
        body: '',
    };
}

const flowForm = useForm({
    name: '',
    trigger_type: 'keyword' as 'keyword' | 'new_contact',
    trigger_keyword: '',
    description: '',
    steps: [newFlowStep()] as FlowStep[],
});

const editingFlowId = ref<number | null>(null);

function editFlow(flow: Flow): void {
    editingFlowId.value = flow.id;
    flowForm.name = flow.name;
    flowForm.trigger_type =
        flow.trigger_type === 'new_contact' ? 'new_contact' : 'keyword';
    flowForm.trigger_keyword = flow.trigger_keyword;
    flowForm.description = flow.description ?? '';
    flowForm.steps = flow.steps.map((step, index) => ({
        ...step,
        id: step.id ?? `n${index}${Math.random().toString(36).slice(2, 6)}`,
    }));
}

function cancelFlowEdit(): void {
    editingFlowId.value = null;
    flowForm.reset();
    flowForm.steps = [newFlowStep()];
}

function saveFlow(): void {
    flowForm.clearErrors();

    if (editingFlowId.value !== null) {
        flowForm.patch(path(`/flows/${editingFlowId.value}`), {
            preserveScroll: true,
            onSuccess: () => cancelFlowEdit(),
        });

        return;
    }

    flowForm.post(path('/flows'), {
        preserveScroll: true,
        onSuccess: () => cancelFlowEdit(),
    });
}

function flowName(id: number | undefined): string {
    return props.flows.find((flow) => flow.id === id)?.name ?? 'a deleted flow';
}

function flowTargetLabel(flow: Flow, target: string | undefined): string {
    if (!target) {
        return 'the next step';
    }

    if (target === 'end') {
        return 'the end';
    }

    const index = flow.steps.findIndex((step) => step.id === target);

    return index === -1 ? 'a removed step' : `step ${index + 1}`;
}

function toggleFlow(flow: Flow): void {
    router.patch(
        path(`/flows/${flow.id}`),
        { is_active: !flow.is_active },
        { preserveScroll: true },
    );
}

function deleteFlow(flow: Flow): void {
    if (!confirm(`Delete flow "${flow.name}"?`)) {
        return;
    }

    router.delete(path(`/flows/${flow.id}`), { preserveScroll: true });
}

const dealForm = useForm({
    title: '',
    contact_name: '',
    contact_phone: '',
    amount: 0,
    currency: 'USD',
    stage: 'new',
    owner_id: '',
    notes: '',
});

function createDeal(): void {
    router.post(
        path('/deals'),
        { ...dealForm.data(), value: dealForm.amount },
        {
            preserveScroll: true,
            onSuccess: () => dealForm.reset(),
        },
    );
}

function moveDeal(deal: Deal, stage: string): void {
    if (deal.stage === stage) {
        return;
    }

    router.patch(path(`/deals/${deal.id}`), { stage }, { preserveScroll: true });
}

function deleteDeal(deal: Deal): void {
    if (!confirm(`Delete deal "${deal.title}"?`)) {
        return;
    }

    router.delete(path(`/deals/${deal.id}`), { preserveScroll: true });
}

const taskInputs = reactive<Record<number, string>>({});

function addDealTask(deal: Deal): void {
    const title = taskInputs[deal.id];

    if (!title) {
        return;
    }

    router.post(
        path(`/deals/${deal.id}/tasks`),
        { title },
        {
            preserveScroll: true,
            onSuccess: () => (taskInputs[deal.id] = ''),
        },
    );
}

function toggleDealTask(deal: Deal, task: DealTask): void {
    router.patch(
        path(`/deals/${deal.id}/tasks/${task.id}`),
        {},
        { preserveScroll: true },
    );
}

const apiScopes = [
    { value: 'contacts.read', label: 'Read contacts' },
    { value: 'messages.send', label: 'Send messages' },
    { value: 'campaigns.read', label: 'List campaigns' },
    { value: 'campaigns.write', label: 'Create campaigns' },
    { value: 'deals.read', label: 'Read deals' },
];

const apiKeyForm = useForm({
    name: '',
    scopes: apiScopes.map((scope) => scope.value) as string[],
});

function createApiKey(): void {
    apiKeyForm.post(path('/api-keys'), {
        preserveScroll: true,
        onSuccess: () => apiKeyForm.reset(),
    });
}

function revokeApiKey(id: number): void {
    if (!confirm('Revoke this API key? Existing integrations will stop working.')) {
        return;
    }

    router.delete(path(`/api-keys/${id}`), { preserveScroll: true });
}

function copyWebhook(): void {
    navigator.clipboard?.writeText(props.connection.webhook_url);
    copied.value = true;
    window.setTimeout(() => (copied.value = false), 2000);
}

function copyVerifyToken(): void {
    if (!props.connection.verify_token) {
        return;
    }

    navigator.clipboard?.writeText(props.connection.verify_token);
    copiedVerifyToken.value = true;
    window.setTimeout(() => (copiedVerifyToken.value = false), 2000);
}

const connected = computed(
    () =>
        props.connection.platform_enabled &&
        props.connection.enabled &&
        props.connection.has_token &&
        Boolean(props.connection.phone_number_id),
);

const settingsForm = useForm({
    enabled: Boolean(props.connection.enabled),
    display_number: props.connection.display_number ?? '',
    phone_number_id: props.connection.phone_number_id ?? '',
    business_account_id: props.connection.business_account_id ?? '',
    access_token: '',
    remove_token: false,
    order_updates: Boolean(props.connection.order_updates),
    reservation_updates: Boolean(props.connection.reservation_updates),
});

function saveSettings(): void {
    settingsForm.put(path('/settings'), { preserveScroll: true });
}

function testConnection(): void {
    router.post(path('/settings/test'), {}, { preserveScroll: true });
}

const campaignForm = useForm({
    name: '',
    message: '',
    template_name: '',
    language: 'en_US',
});

function createCampaign(): void {
    campaignForm.post(path('/campaigns'), {
        preserveScroll: true,
        onSuccess: () => campaignForm.reset(),
    });
}

function sendCampaign(campaign: Campaign): void {
    if (
        !confirm(
            `Send "${campaign.name}" to ${props.stats.opted_in} opted-in contact(s)? This cannot be undone.`,
        )
    ) {
        return;
    }

    router.post(
        path(`/campaigns/${campaign.id}/send`),
        {},
        { preserveScroll: true },
    );
}

const scheduleInputs = reactive<Record<number, string>>({});

function scheduleCampaign(campaign: Campaign): void {
    const scheduledAt = scheduleInputs[campaign.id];

    if (!scheduledAt) {
        return;
    }

    router.post(
        path(`/campaigns/${campaign.id}/schedule`),
        { scheduled_at: scheduledAt },
        { preserveScroll: true },
    );
}

function cancelSchedule(campaign: Campaign): void {
    router.post(path(`/campaigns/${campaign.id}/cancel`), {}, {
        preserveScroll: true,
    });
}

function deleteCampaign(campaign: Campaign): void {
    if (!confirm(`Delete "${campaign.name}"?`)) {
        return;
    }

    router.delete(path(`/campaigns/${campaign.id}`), { preserveScroll: true });
}

const automationsForm = useForm({
    automations: props.automations.map((automation) => ({
        key: automation.key,
        is_enabled: automation.is_enabled,
        message: automation.message ?? '',
        template_name: automation.template_name ?? '',
        language: automation.language ?? 'en_US',
    })),
});

function saveAutomations(): void {
    automationsForm.put(path('/automations'), { preserveScroll: true });
}

const keywordForm = useForm({
    name: '',
    keywords: '',
    message: '',
    match_mode: 'contains',
    priority: 0,
    cooldown_minutes: 0,
});

const quietHoursForm = useForm({
    enabled: Boolean(props.quietHours.enabled),
    start: props.quietHours.start,
    end: props.quietHours.end,
});

const testForm = useForm({ message: '' });

const aiFallbackForm = useForm({
    enabled: Boolean(props.aiFallback.enabled),
    daily_cap: props.aiFallback.daily_cap,
});

type Suggestion = {
    name: string;
    keywords: string;
    message: string;
    match_mode: string;
    priority: number;
};

const suggestions = ref<Suggestion[]>([]);
const suggesting = ref(false);
const suggestionError = ref<string | null>(null);

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

async function suggestRules(): Promise<void> {
    suggesting.value = true;
    suggestionError.value = null;

    try {
        const response = await fetch(path('/automations/suggest'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrfToken(),
            },
        });

        const payload = (await response.json().catch(() => ({}))) as {
            message?: string;
            suggestions?: Suggestion[];
        };

        if (!response.ok) {
            suggestionError.value =
                payload.message ?? 'Could not suggest rules right now.';

            return;
        }

        suggestions.value = payload.suggestions ?? [];

        if (suggestions.value.length === 0) {
            suggestionError.value =
                payload.message ??
                'No clear questions found yet. Try again after more messages arrive.';
        }
    } catch {
        suggestionError.value = 'Could not reach the assistant.';
    } finally {
        suggesting.value = false;
    }
}

function addSuggestion(suggestion: Suggestion): void {
    router.post(
        path('/automations/keywords'),
        { ...suggestion, is_enabled: true },
        {
            preserveScroll: true,
            onSuccess: () => {
                suggestions.value = suggestions.value.filter(
                    (entry) => entry !== suggestion,
                );
            },
        },
    );
}

const aiAgentForm = useForm({
    name: props.aiAgent.name,
    tone: props.aiAgent.tone,
    persona: props.aiAgent.persona ?? '',
    instructions: props.aiAgent.instructions ?? '',
    knowledge_enabled: Boolean(props.aiAgent.knowledge_enabled),
    auto_reply: Boolean(props.aiAgent.auto_reply),
    handoff_keywords: props.aiAgent.handoff_keywords ?? '',
    max_replies_per_conversation: props.aiAgent.max_replies_per_conversation,
});

function saveAiAgent(): void {
    aiAgentForm.put(path('/ai-agent'), { preserveScroll: true });
}

function saveAiFallback(): void {
    aiFallbackForm.put(path('/automations/ai-fallback'), {
        preserveScroll: true,
    });
}

const matchModeLabels: Record<string, string> = {
    contains: 'Contains',
    starts_with: 'Starts with',
    exact: 'Exact match',
};

function saveQuietHours(): void {
    quietHoursForm.put(path('/automations/quiet-hours'), {
        preserveScroll: true,
    });
}

function runTest(): void {
    testForm.post(path('/automations/test'), {
        preserveScroll: true,
        onSuccess: () => testForm.reset(),
    });
}

function applyKeywordDraft(result: { text: string }): void {
    keywordForm.message = result.text.slice(0, 1000);
}

function addKeyword(): void {
    keywordForm.post(path('/automations/keywords'), {
        preserveScroll: true,
        onSuccess: () => keywordForm.reset(),
    });
}

function toggleKeyword(rule: KeywordRule): void {
    router.patch(
        path(`/automations/keywords/${rule.id}`),
        { is_enabled: !rule.is_enabled },
        { preserveScroll: true },
    );
}

function deleteKeyword(rule: KeywordRule): void {
    if (!confirm(`Delete "${rule.name ?? 'this keyword reply'}"?`)) {
        return;
    }

    router.delete(path(`/automations/keywords/${rule.id}`), {
        preserveScroll: true,
    });
}

const contactForm = useForm({
    name: '',
    phone: '',
    email: '',
});

function addContact(): void {
    contactForm.post(path('/contacts'), {
        preserveScroll: true,
        onSuccess: () => contactForm.reset(),
    });
}

function syncContacts(): void {
    router.post(path('/contacts/sync'), {}, { preserveScroll: true });
}

function toggleOptIn(contact: Contact): void {
    router.patch(
        path(`/contacts/${contact.id}`),
        { opted_in: !contact.opted_in },
        { preserveScroll: true },
    );
}

function deleteContact(contact: Contact): void {
    if (
        !confirm(`Remove ${contact.name || contact.phone} from your contacts?`)
    ) {
        return;
    }

    router.delete(path(`/contacts/${contact.id}`), { preserveScroll: true });
}

function threadKey(channel: string, handle: string): string {
    return `${channel}:${handle}`;
}

const conversationsByKey = computed(() => {
    const map = new Map<string, Conversation>();

    props.conversations.forEach((conversation) =>
        map.set(threadKey(conversation.channel, conversation.handle), conversation),
    );

    return map;
});

type Thread = {
    key: string;
    channel: string;
    handle: string;
    phone: string;
    name: string | null;
    messages: Message[];
    conversation: Conversation | null;
};

const threads = computed(() => {
    const grouped = new Map<string, Thread>();

    [...props.messages].reverse().forEach((message) => {
        const key = threadKey(message.channel, message.handle);
        const thread = grouped.get(key) ?? {
            key,
            channel: message.channel,
            handle: message.handle,
            phone: message.phone,
            name: message.name,
            messages: [],
            conversation: conversationsByKey.value.get(key) ?? null,
        };

        thread.messages.push(message);
        thread.name = thread.name ?? message.name;
        grouped.set(key, thread);
    });

    props.conversations.forEach((conversation) => {
        const key = threadKey(conversation.channel, conversation.handle);

        if (grouped.has(key)) {
            return;
        }

        grouped.set(key, {
            key,
            channel: conversation.channel,
            handle: conversation.handle,
            phone: conversation.phone,
            name: conversation.name,
            messages: [],
            conversation,
        });
    });

    return [...grouped.values()].sort((left, right) => {
        if (left.conversation?.is_pinned !== right.conversation?.is_pinned) {
            return left.conversation?.is_pinned ? -1 : 1;
        }

        const leftAt =
            left.conversation?.last_message_at ??
            left.messages[left.messages.length - 1]?.created_at ??
            '';
        const rightAt =
            right.conversation?.last_message_at ??
            right.messages[right.messages.length - 1]?.created_at ??
            '';

        return rightAt.localeCompare(leftAt);
    });
});

const inboxSearch = ref('');
const channelFilter = ref('all');
type Folder =
    | 'open'
    | 'mine'
    | 'unassigned'
    | 'resolved'
    | 'snoozed'
    | 'archived';

const folderFilter = ref<Folder>('open');

function setFolder(folder: Folder): void {
    folderFilter.value = folder;
}

function matchesFolder(thread: Thread, folder: string): boolean {
    const conversation = thread.conversation;

    if (folder === 'archived') {
        return Boolean(conversation?.is_archived);
    }

    if (!conversation || conversation.is_archived) {
        return false;
    }

    return (
        (folder === 'open' && conversation.status === 'open') ||
        (folder === 'mine' && conversation.assigned_to === props.accountUserId) ||
        (folder === 'unassigned' && conversation.assigned_to === null) ||
        (folder === 'resolved' && conversation.status === 'resolved') ||
        (folder === 'snoozed' && conversation.is_snoozed)
    );
}

const folders = computed<{ value: Folder; label: string; count: number }[]>(() => {
    const entries: { value: Folder; label: string }[] = [
        { value: 'open', label: 'Open' },
        { value: 'mine', label: 'Mine' },
        { value: 'unassigned', label: 'Unassigned' },
        { value: 'resolved', label: 'Resolved' },
        { value: 'snoozed', label: 'Snoozed' },
        { value: 'archived', label: 'Archived' },
    ];

    return entries.map((folder) => ({
        ...folder,
        count: threads.value.filter((thread) =>
            matchesFolder(thread, folder.value),
        ).length,
    }));
});

const visibleThreads = computed(() =>
    threads.value.filter((thread) => {
        if (!matchesFolder(thread, folderFilter.value)) {
            return false;
        }

        if (
            channelFilter.value !== 'all' &&
            thread.channel !== channelFilter.value
        ) {
            return false;
        }

        const query = inboxSearch.value.trim().toLowerCase();

        if (query === '') {
            return true;
        }

        return `${thread.name ?? ''} ${thread.phone}`
            .toLowerCase()
            .includes(query);
    }),
);

const activeKey = ref<string | null>(threads.value[0]?.key ?? null);

const activeThread = computed(
    () =>
        threads.value.find((thread) => thread.key === activeKey.value) ?? null,
);

const activeConversation = computed(() => activeThread.value?.conversation ?? null);

const statusLabels: Record<string, string> = {
    open: 'Open',
    pending: 'Pending',
    resolved: 'Resolved',
};

function updateConversation(
    patch: Record<string, string | number | boolean | number[] | null>,
): void {
    const conversation = activeConversation.value;

    if (!conversation) {
        return;
    }

    router.patch(path(`/conversations/${conversation.id}`), patch, {
        preserveScroll: true,
    });
}

function setConversationStatus(status: string): void {
    updateConversation({ status, is_archived: false });
}

function toggleTag(tag: Tag): void {
    const conversation = activeConversation.value;

    if (!conversation) {
        return;
    }

    const tagIds = conversation.tag_ids.includes(tag.id)
        ? conversation.tag_ids.filter((id) => id !== tag.id)
        : [...conversation.tag_ids, tag.id];

    updateConversation({ tag_ids: tagIds });
}

const noteForm = useForm({ body: '' });

function addNote(): void {
    const conversation = activeConversation.value;

    if (!conversation) {
        return;
    }

    noteForm.post(path(`/conversations/${conversation.id}/notes`), {
        preserveScroll: true,
        onSuccess: () => noteForm.reset(),
    });
}

const tagForm = useForm({ name: '', color: '#2563eb' });

function createTag(): void {
    tagForm.post(path('/tags'), {
        preserveScroll: true,
        onSuccess: () => tagForm.reset(),
    });
}

const savedReplyForm = useForm({ title: '', body: '' });

function createSavedReply(): void {
    savedReplyForm.post(path('/saved-replies'), {
        preserveScroll: true,
        onSuccess: () => savedReplyForm.reset(),
    });
}

function applySavedReply(reply: SavedReply): void {
    inboxForm.body = reply.body.slice(0, 4000);
}

function toggleStar(message: Message): void {
    router.patch(
        path(`/messages/${message.id}`),
        { is_starred: !message.is_starred },
        { preserveScroll: true },
    );
}

function deleteMessage(message: Message): void {
    if (!confirm('Delete this message from the conversation history?')) {
        return;
    }

    router.delete(path(`/messages/${message.id}`), { preserveScroll: true });
}

function retryMessage(message: Message): void {
    router.post(path(`/messages/${message.id}/retry`), {}, { preserveScroll: true });
}

const inboxForm = useForm({
    channel: threads.value[0]?.channel ?? 'whatsapp',
    phone: threads.value[0]?.handle ?? '',
    name: threads.value[0]?.name ?? '',
    body: '',
    media_url: '',
    media_type: 'image',
    template_name: '',
    language: 'en_US',
    template_params: [] as string[],
});

const composerMode = ref<'message' | 'template'>('message');

const approvedTemplates = computed(() =>
    props.templates.filter(
        (template) => template.status.toLowerCase() === 'approved',
    ),
);

const selectedTemplate = computed(
    () =>
        approvedTemplates.value.find(
            (template) =>
                template.name === inboxForm.template_name &&
                template.language === inboxForm.language,
        ) ??
        approvedTemplates.value.find(
            (template) => template.name === inboxForm.template_name,
        ) ??
        null,
);

const windowOpen = computed(
    () =>
        inboxForm.channel !== 'whatsapp' ||
        activeConversation.value?.window_open !== false,
);

const effectiveComposerMode = computed(() =>
    inboxForm.channel === 'whatsapp' && !windowOpen.value
        ? 'template'
        : composerMode.value,
);

function selectTemplate(): void {
    const template = approvedTemplates.value.find(
        (row) => row.name === inboxForm.template_name,
    );

    if (template) {
        inboxForm.language = template.language;
    }

    const placeholders = template
        ? (template.body.match(/\{\{\s*\d+\s*\}\}/g)?.length ?? 0)
        : 0;

    inboxForm.template_params = Array.from(
        { length: placeholders },
        (_, index) => inboxForm.template_params[index] ?? '',
    );
}

const mediaPanelOpen = ref(false);
const mediaForm = reactive({ url: '', type: 'image' });

function channelName(value: string): string {
    return (
        props.channels.find((channel) => channel.value === value)?.label ??
        'WhatsApp'
    );
}

const channelLabel = computed(
    () =>
        props.channels.find((channel) => channel.value === inboxForm.channel)
            ?.label ?? 'WhatsApp',
);

const handleLabel = computed(
    () =>
        props.channels.find((channel) => channel.value === inboxForm.channel)
            ?.handle_label ?? 'Phone number',
);

function switchComposerChannel(): void {
    inboxForm.phone = '';
    inboxForm.name = '';
    inboxForm.media_url = '';
    inboxForm.template_name = '';
    inboxForm.template_params = [];
    composerMode.value = 'message';
    mediaPanelOpen.value = false;
}

function openThread(
    channel: string,
    handle: string,
    name: string | null,
): void {
    activeKey.value = threadKey(channel, handle);
    inboxForm.channel = channel;
    inboxForm.phone = handle;
    inboxForm.name = name ?? '';
    inboxForm.body = '';
    inboxForm.template_name = '';
    inboxForm.template_params = [];
    composerMode.value = 'message';
    mediaPanelOpen.value = false;

    const conversation = conversationsByKey.value.get(
        threadKey(channel, handle),
    );

    if (conversation && conversation.unread_count > 0) {
        router.post(
            path(`/conversations/${conversation.id}/read`),
            {},
            { preserveScroll: true, preserveState: true },
        );
    }
}

function sendMedia(): void {
    if (!mediaForm.url) {
        return;
    }

    router.post(
        path('/inbox'),
        {
            channel: inboxForm.channel,
            phone: inboxForm.phone,
            name: inboxForm.name,
            body: inboxForm.body,
            media_url: mediaForm.url,
            media_type: mediaForm.type,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                inboxForm.body = '';
                mediaForm.url = '';
                mediaPanelOpen.value = false;
            },
        },
    );
}

function sendReply(): void {
    if (
        effectiveComposerMode.value === 'template' &&
        !inboxForm.template_name
    ) {
        return;
    }

    if (effectiveComposerMode.value === 'template') {
        inboxForm.body = '';
    }

    inboxForm.post(path('/inbox'), {
        preserveScroll: true,
        onSuccess: () => {
            inboxForm.body = '';
            inboxForm.media_url = '';
            inboxForm.template_name = '';
            inboxForm.template_params = [];
            composerMode.value = 'message';
        },
    });
}

const inboxAiContext = computed(() => {
    const thread = activeThread.value;
    const lastInbound = [...(thread?.messages ?? [])]
        .reverse()
        .find((message) => message.direction === 'inbound');

    return {
        business: props.profile.name,
        customer: thread?.name ?? '',
        message: lastInbound?.body ?? '',
    };
});

function applyInboxDraft(result: { text: string }): void {
    inboxForm.body = result.text.slice(0, 4000);
}

const recentMessages = computed(() => props.messages.slice(0, 8));

function statusClass(status: string): string {
    if (['sent', 'delivered', 'read', 'received'].includes(status)) {
        return 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400';
    }

    if (status === 'failed') {
        return 'bg-destructive/10 text-destructive';
    }

    return 'bg-amber-500/10 text-amber-600 dark:text-amber-400';
}

const setupChecks = computed(() => [
    { label: 'Connect your WhatsApp number', done: connected.value },
    {
        label: 'Enable at least one automation',
        done: props.automations.some((automation) => automation.is_enabled),
    },
    { label: 'Add or import contacts', done: props.stats.contacts > 0 },
    { label: 'Send your first campaign', done: props.stats.campaigns > 0 },
]);

const contactImport = reactive({ busy: false });
</script>

<template>
    <Head title="WhatsApp Automation" />

    <div
        class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="space-y-1">
                <Heading
                    title="WhatsApp Automation"
                    description="Marketing, automations, broadcasts and conversations for your account"
                />
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span
                    class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-medium"
                    :class="
                        connected
                            ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                            : 'border-amber-500/30 bg-amber-500/10 text-amber-600 dark:text-amber-400'
                    "
                >
                    <span
                        class="size-2 rounded-full"
                        :class="connected ? 'bg-emerald-500' : 'bg-amber-500'"
                    />
                    {{ connected ? 'Connected' : 'Setup required' }}
                </span>
            </div>
        </div>

        <div
            v-if="!connected"
            class="flex flex-wrap items-start gap-3 rounded-lg border border-amber-500/30 bg-amber-500/10 p-4"
        >
            <AlertTriangle class="mt-0.5 size-5 text-amber-600" />
            <div class="flex-1 space-y-1">
                <p class="text-sm font-medium">
                    {{
                        props.connection.platform_enabled
                            ? 'Connect WhatsApp to start sending'
                            : 'WhatsApp is disabled platform-wide'
                    }}
                </p>
                <p class="text-sm text-muted-foreground">
                    {{
                        props.connection.platform_enabled
                            ? 'Add your Meta WhatsApp Cloud API phone number ID and access token in Settings, then test the connection.'
                            : 'An administrator needs to enable WhatsApp in the platform settings before pages can send messages.'
                    }}
                </p>
            </div>
            <Button size="sm" variant="outline" @click="activeTab = 'settings'">
                <Settings class="size-4" />
                Open settings
            </Button>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <Card>
                <CardContent class="space-y-1 p-4">
                    <p
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Contacts
                    </p>
                    <p class="text-2xl font-semibold">
                        {{ props.stats.contacts }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ props.stats.opted_in }} opted in
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="space-y-1 p-4">
                    <p
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Sent (30 days)
                    </p>
                    <p class="text-2xl font-semibold">{{ props.stats.sent }}</p>
                    <p class="text-xs text-muted-foreground">
                        Outbound messages
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="space-y-1 p-4">
                    <p
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Received (30 days)
                    </p>
                    <p class="text-2xl font-semibold">
                        {{ props.stats.received }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ props.stats.conversations }} conversation(s)
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="space-y-1 p-4">
                    <p
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Campaigns
                    </p>
                    <p class="text-2xl font-semibold">
                        {{ props.stats.campaigns }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Broadcasts created
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="space-y-1 p-4">
                    <p
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Automations
                    </p>
                    <p class="text-2xl font-semibold">
                        {{
                            props.automations.filter(
                                (automation) => automation.is_enabled,
                            ).length
                        }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        of {{ props.automations.length }} enabled
                    </p>
                </CardContent>
            </Card>
        </div>

        <nav
            class="flex gap-1 overflow-x-auto rounded-lg border bg-muted/30 p-1"
        >
            <button
                v-for="tab in tabs"
                :key="tab.key"
                type="button"
                class="inline-flex shrink-0 items-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium transition"
                :class="
                    activeTab === tab.key
                        ? 'bg-background text-foreground shadow-sm'
                        : 'text-muted-foreground hover:text-foreground'
                "
                @click="activeTab = tab.key"
            >
                <component :is="tab.icon" class="size-4" />
                {{ tab.label }}
            </button>
        </nav>

        <div
            v-if="activeTab === 'overview'"
            class="grid items-start gap-6 lg:grid-cols-2"
        >
            <AutomationActivityPanel
                class="lg:col-span-2"
                :items="props.automationActivity"
            />
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Go live checklist</CardTitle>
                    <p class="text-sm text-muted-foreground">
                        Everything you need to run WhatsApp from your account.
                    </p>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div
                        v-for="check in setupChecks"
                        :key="check.label"
                        class="flex items-center gap-3 rounded-lg border p-3"
                    >
                        <CheckCircle2
                            class="size-5"
                            :class="
                                check.done
                                    ? 'text-emerald-500'
                                    : 'text-muted-foreground/40'
                            "
                        />
                        <span class="text-sm">{{ check.label }}</span>
                        <span
                            class="ml-auto text-xs font-medium"
                            :class="
                                check.done
                                    ? 'text-emerald-600'
                                    : 'text-muted-foreground'
                            "
                        >
                            {{ check.done ? 'Done' : 'Pending' }}
                        </span>
                    </div>

                    <div
                        class="rounded-lg border bg-muted/30 p-3 text-sm text-muted-foreground"
                    >
                        <p class="font-medium text-foreground">
                            How replies work
                        </p>
                        <p class="mt-1">
                            Meta allows free-form replies for 24 hours after a
                            customer messages you. Outside that window, use an
                            approved template in Campaigns or Automations.
                        </p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-base">Recent activity</CardTitle>
                    <Button
                        size="sm"
                        variant="ghost"
                        @click="activeTab = 'inbox'"
                    >
                        Open inbox
                    </Button>
                </CardHeader>
                <CardContent class="space-y-3">
                    <p
                        v-if="recentMessages.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        No WhatsApp messages yet. Messages you send and receive
                        will appear here.
                    </p>
                    <div
                        v-for="message in recentMessages"
                        :key="message.id"
                        class="flex items-start gap-3 rounded-lg border p-3"
                    >
                        <MessageCircle
                            class="mt-0.5 size-4 text-muted-foreground"
                        />
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-medium">
                                    {{ message.name || message.phone }}
                                </p>
                                <span
                                    class="rounded-full px-2 py-0.5 text-[11px] font-medium capitalize"
                                    :class="statusClass(message.status)"
                                >
                                    {{ message.status }}
                                </span>
                                <span class="text-xs text-muted-foreground">
                                    {{
                                        message.direction === 'inbound'
                                            ? 'in'
                                            : 'out'
                                    }}
                                </span>
                            </div>
                            <p
                                class="mt-1 truncate text-sm text-muted-foreground"
                            >
                                {{ message.body || `[${message.type}]` }}
                            </p>
                        </div>
                        <span class="shrink-0 text-xs text-muted-foreground">
                            {{ message.created_human }}
                        </span>
                    </div>
                </CardContent>
            </Card>

            <Card class="lg:col-span-2">
                <CardHeader>
                    <CardTitle class="text-base"
                        >What you can automate</CardTitle
                    >
                    <p class="text-sm text-muted-foreground">
                        Rules, flows, quiet hours and the AI fallback run on
                        every channel. Read the
                        <a
                            href="/docs#automations"
                            class="font-medium underline underline-offset-4"
                        >
                            automations guide
                        </a>
                        for the order replies follow and the placeholders each
                        message supports.
                    </p>
                </CardHeader>
                <CardContent class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <div class="rounded-lg border p-4">
                        <p class="text-sm font-medium">Order updates</p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Confirm new orders and tell guests when the status
                            changes.
                        </p>
                    </div>
                    <div class="rounded-lg border p-4">
                        <p class="text-sm font-medium">Booking updates</p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Acknowledge table requests, confirmations and
                            reminders.
                        </p>
                    </div>
                    <div class="rounded-lg border p-4">
                        <p class="text-sm font-medium">Bulk campaigns</p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Send offers or news to opted-in contacts in one
                            click.
                        </p>
                    </div>
                    <div class="rounded-lg border p-4">
                        <p class="text-sm font-medium">Shared inbox</p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Read incoming messages and reply without leaving
                            OneNetly.
                        </p>
                    </div>
                    <div class="rounded-lg border p-4">
                        <p class="text-sm font-medium">Contact directory</p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Collect numbers from orders and bookings, or add
                            them manually.
                        </p>
                    </div>
                    <div class="rounded-lg border p-4">
                        <p class="text-sm font-medium">Welcome message</p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Greet first-time contacts automatically and keep
                            them opted in.
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <div
            v-else-if="activeTab === 'campaigns'"
            class="grid items-start gap-6 lg:grid-cols-[1fr_1.4fr]"
        >
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">New campaign</CardTitle>
                    <p class="text-sm text-muted-foreground">
                        Use a template if your contacts have not messaged you in
                        the last 24 hours.
                    </p>
                </CardHeader>
                <CardContent>
                    <form class="space-y-4" @submit.prevent="createCampaign">
                        <div class="grid gap-2">
                            <Label for="campaign-name">Campaign name</Label>
                            <Input
                                id="campaign-name"
                                v-model="campaignForm.name"
                                maxlength="80"
                                placeholder="Weekend special"
                                required
                            />
                            <InputError :message="campaignForm.errors.name" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="campaign-message">Message</Label>
                            <textarea
                                id="campaign-message"
                                v-model="campaignForm.message"
                                rows="5"
                                maxlength="2000"
                                class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                placeholder="Hi {name}, enjoy 20% off this weekend at {restaurant}."
                            />
                            <p class="text-sm text-muted-foreground">
                                Use <code class="text-xs">{name}</code> and
                                <code class="text-xs">{restaurant}</code> as
                                placeholders.
                            </p>
                            <InputError
                                :message="campaignForm.errors.message"
                            />
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="campaign-template"
                                    >Or template name</Label
                                >
                                <Input
                                    id="campaign-template"
                                    v-model="campaignForm.template_name"
                                    maxlength="80"
                                    placeholder="weekend_offer"
                                />
                                <InputError
                                    :message="campaignForm.errors.template_name"
                                />
                            </div>
                            <div class="grid gap-2">
                                <Label for="campaign-language">Language</Label>
                                <Input
                                    id="campaign-language"
                                    v-model="campaignForm.language"
                                    maxlength="10"
                                    placeholder="en_US"
                                />
                                <InputError
                                    :message="campaignForm.errors.language"
                                />
                            </div>
                        </div>

                        <Button
                            type="submit"
                            :disabled="campaignForm.processing"
                        >
                            <Plus class="size-4" />
                            {{
                                campaignForm.processing
                                    ? 'Saving…'
                                    : 'Save campaign'
                            }}
                        </Button>
                    </form>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Campaigns</CardTitle>
                    <p class="text-sm text-muted-foreground">
                        Broadcasts send to every opted-in contact on your
                        account.
                    </p>
                </CardHeader>
                <CardContent class="space-y-3">
                    <p
                        v-if="props.campaigns.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        No campaigns yet. Create one on the left.
                    </p>

                    <div
                        v-for="campaign in props.campaigns"
                        :key="campaign.id"
                        class="space-y-3 rounded-lg border p-4"
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-2"
                        >
                            <div class="space-y-1">
                                <p class="text-sm font-medium">
                                    {{ campaign.name }}
                                </p>
                                <p
                                    class="line-clamp-2 text-sm text-muted-foreground"
                                >
                                    {{
                                        campaign.template_name
                                            ? `Template: ${campaign.template_name}`
                                            : campaign.message
                                    }}
                                </p>
                            </div>
                            <span
                                class="rounded-full px-2 py-0.5 text-xs font-medium capitalize"
                                :class="statusClass(campaign.status)"
                            >
                                {{ campaign.status }}
                            </span>
                        </div>

                        <div
                            class="flex flex-wrap items-center gap-3 text-xs text-muted-foreground"
                        >
                            <span>{{ campaign.sent_count }} sent</span>
                            <span>{{ campaign.failed_count }} failed</span>
                            <span v-if="campaign.sent_at">{{
                                campaign.sent_at
                            }}</span>
                            <span v-else-if="campaign.scheduled_at"
                                >Scheduled for {{ campaign.scheduled_at }}</span
                            >
                            <span v-else
                                >Created {{ campaign.created_at }}</span
                            >
                        </div>

                        <form
                            v-if="
                                campaign.status === 'draft' ||
                                campaign.status === 'scheduled'
                            "
                            class="flex flex-wrap items-end gap-2"
                            @submit.prevent="scheduleCampaign(campaign)"
                        >
                            <div class="grid flex-1 gap-1">
                                <Label :for="`campaign-schedule-${campaign.id}`"
                                    >Schedule</Label
                                >
                                <Input
                                    :id="`campaign-schedule-${campaign.id}`"
                                    v-model="scheduleInputs[campaign.id]"
                                    type="datetime-local"
                                />
                            </div>
                            <Button type="submit" size="sm" variant="outline">
                                <Clock class="size-4" />
                                {{
                                    campaign.status === 'scheduled'
                                        ? 'Reschedule'
                                        : 'Schedule'
                                }}
                            </Button>
                            <Button
                                v-if="campaign.status === 'scheduled'"
                                type="button"
                                size="sm"
                                variant="ghost"
                                @click="cancelSchedule(campaign)"
                            >
                                Cancel
                            </Button>
                        </form>

                        <div class="flex flex-wrap gap-2">
                            <Button
                                size="sm"
                                :disabled="props.stats.opted_in === 0"
                                @click="sendCampaign(campaign)"
                            >
                                <Send class="size-4" />
                                Send
                            </Button>
                            <Button
                                size="sm"
                                variant="outline"
                                @click="deleteCampaign(campaign)"
                            >
                                <Trash2 class="size-4" />
                                Delete
                            </Button>
                        </div>

                        <CampaignVariants :campaign="campaign" />
                    </div>
                </CardContent>
            </Card>
        </div>

        <div v-else-if="activeTab === 'automations'" class="space-y-6">
            <div
                class="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-muted/30 p-3"
            >
                <p class="text-sm text-muted-foreground">
                    <span class="font-medium text-foreground"
                        >How replies are chosen:</span
                    >
                    opt-outs first, then the pause switch, then flows, then the
                    highest-priority keyword rule, then AI fallback. Quiet hours
                    hold conversational replies back until the window ends.
                </p>
                <a
                    href="/docs#automations"
                    class="shrink-0 text-sm font-medium underline underline-offset-4"
                >
                    Automations guide →
                </a>
            </div>

            <AutomationPauseCard
                platform="whatsapp"
                :paused="props.paused"
                :pauses="props.pauses"
            />

            <form class="space-y-4" @submit.prevent="saveAutomations">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm text-muted-foreground">
                        Placeholders: <code class="text-xs">{customer}</code>,
                        <code class="text-xs">{restaurant}</code>,
                        <code class="text-xs">{reference}</code>,
                        <code class="text-xs">{status}</code>,
                        <code class="text-xs">{total}</code>,
                        <code class="text-xs">{track_url}</code>,
                        <code class="text-xs">{party}</code>,
                        <code class="text-xs">{date}</code>,
                        <code class="text-xs">{time}</code>
                    </p>
                    <Button
                        type="submit"
                        :disabled="automationsForm.processing"
                    >
                        <Save class="size-4" />
                        {{
                            automationsForm.processing
                                ? 'Saving…'
                                : 'Save automations'
                        }}
                    </Button>
                </div>

                <div class="grid items-start gap-4 lg:grid-cols-2">
                    <Card
                        v-for="(
                            automation, index
                        ) in automationsForm.automations"
                        :key="automation.key"
                    >
                        <CardHeader class="space-y-1">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <CardTitle class="text-base">
                                        {{ props.automations[index]?.label }}
                                    </CardTitle>
                                    <p class="text-sm text-muted-foreground">
                                        {{
                                            props.automations[index]
                                                ?.description
                                        }}
                                    </p>
                                </div>
                                <label class="flex items-center gap-2 text-sm">
                                    <input
                                        v-model="automation.is_enabled"
                                        type="checkbox"
                                        class="size-4 rounded border-input"
                                    />
                                    On
                                </label>
                            </div>
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <div class="grid gap-2">
                                <Label :for="`automation-${automation.key}`"
                                    >Message</Label
                                >
                                <textarea
                                    :id="`automation-${automation.key}`"
                                    v-model="automation.message"
                                    rows="3"
                                    maxlength="1000"
                                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                />
                                <InputError
                                    :message="
                                        automationsForm.errors[
                                            `automations.${index}.message`
                                        ]
                                    "
                                />
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label
                                        :for="`automation-template-${automation.key}`"
                                    >
                                        Template name (optional)
                                    </Label>
                                    <Input
                                        :id="`automation-template-${automation.key}`"
                                        v-model="automation.template_name"
                                        maxlength="80"
                                        placeholder="Uses the message above when blank"
                                    />
                                </div>
                                <div class="grid gap-2">
                                    <Label
                                        :for="`automation-language-${automation.key}`"
                                    >
                                        Template language
                                    </Label>
                                    <Input
                                        :id="`automation-language-${automation.key}`"
                                        v-model="automation.language"
                                        maxlength="10"
                                        placeholder="en_US"
                                    />
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div class="flex justify-end">
                    <Button
                        type="submit"
                        :disabled="automationsForm.processing"
                    >
                        <Save class="size-4" />
                        {{
                            automationsForm.processing
                                ? 'Saving…'
                                : 'Save automations'
                        }}
                    </Button>
                </div>
            </form>

            <div class="mt-6 grid items-start gap-4 lg:grid-cols-[340px_1fr]">
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base"
                            >Add a keyword reply</CardTitle
                        >
                        <p class="text-sm text-muted-foreground">
                            Answers inbound messages before the welcome
                            automation. The first matching rule wins.
                        </p>
                    </CardHeader>
                    <CardContent>
                        <form class="space-y-4" @submit.prevent="addKeyword">
                            <div class="grid gap-2">
                                <Label for="whatsapp-keyword-name"
                                    >Rule name</Label
                                >
                                <Input
                                    id="whatsapp-keyword-name"
                                    v-model="keywordForm.name"
                                    maxlength="80"
                                    placeholder="Menu questions"
                                    required
                                />
                                <InputError
                                    :message="keywordForm.errors.name"
                                />
                            </div>
                            <div class="grid gap-2">
                                <Label for="whatsapp-keyword-words"
                                    >Keywords</Label
                                >
                                <Input
                                    id="whatsapp-keyword-words"
                                    v-model="keywordForm.keywords"
                                    maxlength="500"
                                    placeholder="menu, food, eat"
                                    required
                                />
                                <InputError
                                    :message="keywordForm.errors.keywords"
                                />
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label for="whatsapp-keyword-mode"
                                        >Match</Label
                                    >
                                    <select
                                        id="whatsapp-keyword-mode"
                                        v-model="keywordForm.match_mode"
                                        class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm"
                                    >
                                        <option value="contains">
                                            Contains the keyword
                                        </option>
                                        <option value="starts_with">
                                            Starts with the keyword
                                        </option>
                                        <option value="exact">
                                            Matches exactly
                                        </option>
                                    </select>
                                    <InputError
                                        :message="keywordForm.errors.match_mode"
                                    />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="whatsapp-keyword-priority"
                                        >Priority</Label
                                    >
                                    <Input
                                        id="whatsapp-keyword-priority"
                                        v-model.number="keywordForm.priority"
                                        type="number"
                                        min="0"
                                        max="100"
                                    />
                                    <p class="text-xs text-muted-foreground">
                                        The highest priority match wins.
                                    </p>
                                    <InputError
                                        :message="keywordForm.errors.priority"
                                    />
                                </div>
                            </div>
                            <div class="grid gap-2">
                                <Label for="whatsapp-keyword-cooldown">
                                    Cooldown (minutes)
                                </Label>
                                <Input
                                    id="whatsapp-keyword-cooldown"
                                    v-model.number="
                                        keywordForm.cooldown_minutes
                                    "
                                    type="number"
                                    min="0"
                                    max="1440"
                                />
                                <p class="text-xs text-muted-foreground">
                                    Stops repeating the same reply to one
                                    contact for this long. Use 0 to always
                                    reply.
                                </p>
                                <InputError
                                    :message="
                                        keywordForm.errors.cooldown_minutes
                                    "
                                />
                            </div>
                            <div class="grid gap-2">
                                <Label for="whatsapp-keyword-message"
                                    >Reply</Label
                                >
                                <textarea
                                    id="whatsapp-keyword-message"
                                    v-model="keywordForm.message"
                                    rows="4"
                                    maxlength="1000"
                                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                    placeholder="Hi {customer}, here is our menu: {restaurant}"
                                    required
                                />
                                <InputError
                                    :message="keywordForm.errors.message"
                                />
                                <AiAssist
                                    feature="whatsapp_reply"
                                    label="Draft this reply with AI"
                                    placeholder="A warm reply for guests asking about the menu"
                                    :context="{
                                        business: props.profile.name,
                                        rule: keywordForm.name,
                                        keywords: keywordForm.keywords,
                                    }"
                                    @generated="applyKeywordDraft"
                                />
                            </div>
                            <Button
                                type="submit"
                                :disabled="keywordForm.processing"
                            >
                                <Plus class="size-4" />
                                Add keyword reply
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Keyword replies</CardTitle>
                        <p class="text-sm text-muted-foreground">
                            {{ props.keywordRules.length }} rule(s) configured
                        </p>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <p
                            v-if="props.keywordRules.length === 0"
                            class="text-sm text-muted-foreground"
                        >
                            No keyword replies yet. Add one on the left.
                        </p>

                        <div
                            v-for="rule in props.keywordRules"
                            :key="rule.id"
                            class="space-y-2 rounded-lg border p-4"
                        >
                            <div
                                class="flex flex-wrap items-start justify-between gap-2"
                            >
                                <div>
                                    <p class="text-sm font-medium">
                                        {{ rule.name }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ rule.keywords }}
                                    </p>
                                    <div class="flex flex-wrap gap-1.5 pt-1">
                                        <span
                                            class="rounded-full bg-muted px-2 py-0.5 text-[11px] text-muted-foreground"
                                        >
                                            {{
                                                matchModeLabels[
                                                    rule.match_mode
                                                ] ?? 'Contains'
                                            }}
                                        </span>
                                        <span
                                            class="rounded-full bg-muted px-2 py-0.5 text-[11px] text-muted-foreground"
                                        >
                                            Priority {{ rule.priority }}
                                        </span>
                                        <span
                                            v-if="rule.cooldown_minutes"
                                            class="rounded-full bg-muted px-2 py-0.5 text-[11px] text-muted-foreground"
                                        >
                                            Cooldown
                                            {{ rule.cooldown_minutes }}m
                                        </span>
                                        <span
                                            v-if="rule.replies_30d"
                                            class="rounded-full bg-emerald-500/10 px-2 py-0.5 text-[11px] text-emerald-600 dark:text-emerald-400"
                                        >
                                            {{ rule.replies_30d }} replies · 30d
                                        </span>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="
                                        rule.is_enabled
                                            ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                                            : 'bg-muted text-muted-foreground'
                                    "
                                    @click="toggleKeyword(rule)"
                                >
                                    {{ rule.is_enabled ? 'On' : 'Off' }}
                                </button>
                            </div>
                            <p class="text-sm text-muted-foreground">
                                {{ rule.message }}
                            </p>
                            <Button
                                size="sm"
                                variant="outline"
                                @click="deleteKeyword(rule)"
                            >
                                <Trash2 class="size-4" />
                                Delete
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <div class="mt-6 grid items-start gap-4 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <Clock class="size-4" />
                            Quiet hours
                        </CardTitle>
                        <p class="text-sm text-muted-foreground">
                            Pause welcome messages and keyword replies outside
                            business hours. Order and booking updates still
                            send. Times use {{ props.quietHours.timezone }}.
                        </p>
                    </CardHeader>
                    <CardContent>
                        <form
                            class="space-y-4"
                            @submit.prevent="saveQuietHours"
                        >
                            <label class="flex items-center gap-2 text-sm">
                                <input
                                    v-model="quietHoursForm.enabled"
                                    type="checkbox"
                                    class="size-4 rounded border-input"
                                />
                                Pause auto-replies during quiet hours
                            </label>
                            <InputError
                                :message="quietHoursForm.errors.enabled"
                            />

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label for="whatsapp-quiet-start"
                                        >From</Label
                                    >
                                    <Input
                                        id="whatsapp-quiet-start"
                                        v-model="quietHoursForm.start"
                                        type="time"
                                        required
                                    />
                                    <InputError
                                        :message="quietHoursForm.errors.start"
                                    />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="whatsapp-quiet-end"
                                        >Until</Label
                                    >
                                    <Input
                                        id="whatsapp-quiet-end"
                                        v-model="quietHoursForm.end"
                                        type="time"
                                        required
                                    />
                                    <InputError
                                        :message="quietHoursForm.errors.end"
                                    />
                                </div>
                            </div>

                            <p class="text-xs text-muted-foreground">
                                Windows over midnight work, for example 22:00
                                until 08:00. Skipped replies appear in the
                                activity panel.
                            </p>

                            <Button
                                type="submit"
                                :disabled="quietHoursForm.processing"
                            >
                                <Save class="size-4" />
                                Save quiet hours
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <Play class="size-4" />
                            Test a message
                        </CardTitle>
                        <p class="text-sm text-muted-foreground">
                            Check which rule wins and whether it would reply
                            now. Nothing is sent to WhatsApp.
                        </p>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <form class="space-y-3" @submit.prevent="runTest">
                            <textarea
                                v-model="testForm.message"
                                rows="3"
                                maxlength="1000"
                                class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                placeholder="Can I see the menu?"
                                required
                            />
                            <InputError :message="testForm.errors.message" />
                            <Button
                                type="submit"
                                variant="outline"
                                :disabled="testForm.processing"
                            >
                                <Play class="size-4" />
                                Run test
                            </Button>
                        </form>
                        <p class="text-xs text-muted-foreground">
                            Rules are tried by priority, then by creation order.
                            The result appears as a toast so you can see the
                            decision before a customer does.
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <Sparkles class="size-4" />
                            AI fallback
                        </CardTitle>
                        <p class="text-sm text-muted-foreground">
                            When no keyword rule matches, let the assistant
                            answer from your business facts. These replies are
                            tagged AI in the inbox.
                        </p>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <p
                            v-if="!props.aiFallback.available"
                            class="rounded-md border border-dashed p-3 text-xs text-muted-foreground"
                        >
                            Enable the writing assistant in Admin → Settings →
                            AI assistant first.
                        </p>
                        <form
                            class="space-y-3"
                            @submit.prevent="saveAiFallback"
                        >
                            <label class="flex items-center gap-2 text-sm">
                                <input
                                    v-model="aiFallbackForm.enabled"
                                    type="checkbox"
                                    class="size-4 rounded border-input"
                                    :disabled="!props.aiFallback.available"
                                />
                                Answer unmatched messages with AI
                            </label>
                            <div class="grid gap-2">
                                <Label for="ai-fallback-cap">
                                    Replies per day
                                </Label>
                                <Input
                                    id="ai-fallback-cap"
                                    v-model.number="aiFallbackForm.daily_cap"
                                    type="number"
                                    min="0"
                                    max="200"
                                    :disabled="!props.aiFallback.available"
                                />
                                <p class="text-xs text-muted-foreground">
                                    0 turns the fallback off. Quiet hours and
                                    your plan's AI limit still apply.
                                </p>
                                <InputError
                                    :message="aiFallbackForm.errors.daily_cap"
                                />
                            </div>
                            <Button
                                type="submit"
                                variant="outline"
                                :disabled="
                                    aiFallbackForm.processing ||
                                    !props.aiFallback.available
                                "
                            >
                                <Save class="size-4" />
                                Save fallback
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <Sparkles class="size-4" />
                            AI agent
                        </CardTitle>
                        <p class="text-sm text-muted-foreground">
                            Give the assistant a name, tone and rules, and choose
                            which questions should go to a person instead.
                        </p>
                    </CardHeader>
                    <CardContent>
                        <form class="space-y-3" @submit.prevent="saveAiAgent">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label for="ai-agent-name">Agent name</Label>
                                    <Input
                                        id="ai-agent-name"
                                        v-model="aiAgentForm.name"
                                        maxlength="60"
                                        required
                                    />
                                    <InputError
                                        :message="aiAgentForm.errors.name"
                                    />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="ai-agent-tone">Tone</Label>
                                    <select
                                        id="ai-agent-tone"
                                        v-model="aiAgentForm.tone"
                                        class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm"
                                    >
                                        <option
                                            v-for="tone in props.aiAgent.tones"
                                            :key="tone"
                                            :value="tone"
                                        >
                                            {{ tone }}
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid gap-2">
                                <Label for="ai-agent-persona">Persona</Label>
                                <textarea
                                    id="ai-agent-persona"
                                    v-model="aiAgentForm.persona"
                                    rows="2"
                                    maxlength="2000"
                                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                    placeholder="A warm front-of-house host who knows the menu well."
                                />
                            </div>

                            <div class="grid gap-2">
                                <Label for="ai-agent-instructions">
                                    Instructions
                                </Label>
                                <textarea
                                    id="ai-agent-instructions"
                                    v-model="aiAgentForm.instructions"
                                    rows="3"
                                    maxlength="4000"
                                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                    placeholder="Never quote prices that are not on the menu. Ask for the party size before offering a table."
                                />
                            </div>

                            <div class="grid gap-2">
                                <Label for="ai-agent-handoff">
                                    Hand off to a human on these words
                                </Label>
                                <Input
                                    id="ai-agent-handoff"
                                    v-model="aiAgentForm.handoff_keywords"
                                    maxlength="200"
                                    placeholder="manager, complaint, refund"
                                />
                                <p class="text-xs text-muted-foreground">
                                    Comma-separated. The assistant stays silent and
                                    the conversation is left for your team.
                                </p>
                            </div>

                            <div class="grid gap-2">
                                <Label for="ai-agent-conversation-cap">
                                    AI replies per conversation
                                </Label>
                                <Input
                                    id="ai-agent-conversation-cap"
                                    v-model.number="aiAgentForm.max_replies_per_conversation"
                                    type="number"
                                    min="0"
                                    max="100"
                                />
                                <p class="text-xs text-muted-foreground">
                                    Per day, per contact. After this many replies
                                    the agent stays silent so a teammate can take
                                    over. Use 0 for no limit.
                                </p>
                                <InputError
                                    :message="
                                        aiAgentForm.errors
                                            .max_replies_per_conversation
                                    "
                                />
                            </div>

                            <div class="grid gap-2">
                                <label class="flex items-center gap-2 text-sm">
                                    <input
                                        v-model="aiAgentForm.auto_reply"
                                        type="checkbox"
                                        class="size-4 rounded border-input"
                                    />
                                    Let this agent answer automatically
                                </label>
                                <label class="flex items-center gap-2 text-sm">
                                    <input
                                        v-model="aiAgentForm.knowledge_enabled"
                                        type="checkbox"
                                        class="size-4 rounded border-input"
                                    />
                                    Use my knowledge base, menu and business facts
                                </label>
                            </div>

                            <Button type="submit" variant="outline" :disabled="aiAgentForm.processing">
                                <Save class="size-4" />
                                Save agent
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <Sparkles class="size-4" />
                            Suggested rules
                        </CardTitle>
                        <p class="text-sm text-muted-foreground">
                            Read the questions customers actually send and turn
                            the common ones into keyword replies.
                        </p>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="
                                suggesting || !props.aiFallback.available
                            "
                            @click="suggestRules"
                        >
                            <Sparkles class="size-4" />
                            {{
                                suggesting
                                    ? 'Reading recent messages…'
                                    : 'Suggest rules from recent messages'
                            }}
                        </Button>
                        <p
                            v-if="suggestionError"
                            class="text-xs text-muted-foreground"
                        >
                            {{ suggestionError }}
                        </p>
                        <div
                            v-for="(suggestion, index) in suggestions"
                            :key="`${suggestion.name}-${index}`"
                            class="space-y-2 rounded-lg border p-3"
                        >
                            <div>
                                <p class="text-sm font-medium">
                                    {{ suggestion.name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Keywords: {{ suggestion.keywords }} ·
                                    {{
                                        matchModeLabels[
                                            suggestion.match_mode
                                        ] ?? suggestion.match_mode
                                    }}
                                </p>
                            </div>
                            <p class="text-sm whitespace-pre-line">
                                {{ suggestion.message }}
                            </p>
                            <Button
                                type="button"
                                size="sm"
                                @click="addSuggestion(suggestion)"
                            >
                                <Plus class="size-4" />
                                Add rule
                            </Button>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Suggestions use recent inbound messages and your
                            business facts. Nothing is saved until you add a
                            rule.
                        </p>
                    </CardContent>
                </Card>
            </div>
        </div>

        <div
            v-else-if="activeTab === 'inbox'"
            class="grid items-start gap-4 lg:grid-cols-[280px_1fr]"
        >
            <Card>
                <CardHeader class="space-y-2">
                    <CardTitle class="text-base">Conversations</CardTitle>
                    <div class="flex flex-wrap gap-1">
                        <button
                            type="button"
                            class="rounded-full border px-2 py-0.5 text-[11px] transition"
                            :class="
                                channelFilter === 'all'
                                    ? 'border-primary/50 bg-primary/10 text-primary'
                                    : 'text-muted-foreground hover:bg-muted'
                            "
                            @click="channelFilter = 'all'"
                        >
                            All channels
                        </button>
                        <button
                            v-for="channel in props.channels"
                            :key="channel.value"
                            type="button"
                            class="rounded-full border px-2 py-0.5 text-[11px] transition"
                            :class="
                                channelFilter === channel.value
                                    ? 'border-primary/50 bg-primary/10 text-primary'
                                    : 'text-muted-foreground hover:bg-muted'
                            "
                            @click="channelFilter = channel.value"
                        >
                            {{ channel.label }}
                            <span v-if="channel.unread > 0">
                                · {{ channel.unread }}
                            </span>
                        </button>
                    </div>
                    <div class="grid gap-2">
                        <Input
                            v-model="inboxSearch"
                            placeholder="Search name or number"
                        />
                        <div class="flex flex-wrap gap-1">
                            <button
                                v-for="folder in folders"
                                :key="folder.value"
                                type="button"
                                class="rounded-full border px-2 py-0.5 text-[11px] transition"
                                :class="
                                    folderFilter === folder.value
                                        ? 'border-primary/50 bg-primary/10 text-primary'
                                        : 'text-muted-foreground hover:bg-muted'
                                "
                                @click="setFolder(folder.value)"
                            >
                                {{ folder.label }}
                                <span v-if="folder.count > 0"
                                    >· {{ folder.count }}</span
                                >
                            </button>
                        </div>
                    </div>
                </CardHeader>
                <CardContent class="max-h-[560px] space-y-2 overflow-y-auto">
                    <p
                        v-if="visibleThreads.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        No conversations match this view.
                    </p>
                    <button
                        v-for="thread in visibleThreads"
                        :key="thread.key"
                        type="button"
                        class="w-full rounded-lg border p-3 text-left transition hover:bg-muted/50"
                        :class="
                            activeKey === thread.key
                                ? 'border-primary/50 bg-muted/50'
                                : ''
                        "
                        @click="
                            openThread(thread.channel, thread.handle, thread.name)
                        "
                    >
                        <div class="flex items-start justify-between gap-2">
                            <p class="truncate text-sm font-medium">
                                {{ thread.name || thread.phone }}
                            </p>
                            <span
                                v-if="thread.conversation?.unread_count"
                                class="rounded-full bg-primary px-1.5 py-0.5 text-[10px] font-semibold text-primary-foreground"
                            >
                                {{ thread.conversation.unread_count }}
                            </span>
                        </div>
                        <p class="truncate text-xs text-muted-foreground">
                            {{
                                thread.messages[thread.messages.length - 1]
                                    ?.body || 'Media message'
                            }}
                        </p>
                        <div class="mt-1 flex flex-wrap items-center gap-1">
                            <span
                                class="rounded-full border border-border bg-muted/50 px-1.5 py-0.5 text-[10px] font-medium"
                            >
                                {{ channelName(thread.channel) }}
                            </span>
                            <span
                                v-if="thread.conversation"
                                class="rounded-full border px-1.5 py-0.5 text-[10px] font-medium"
                                :class="
                                    thread.conversation.status === 'resolved'
                                        ? 'border-emerald-500/30 text-emerald-600'
                                        : thread.conversation.status === 'pending'
                                          ? 'border-amber-500/30 text-amber-600'
                                          : 'border-sky-500/30 text-sky-600'
                                "
                            >
                                {{
                                    statusLabels[
                                        thread.conversation.status
                                    ] ?? thread.conversation.status
                                }}
                            </span>
                            <span
                                v-if="thread.conversation?.priority === 'high'"
                                class="rounded-full border border-destructive/30 px-1.5 py-0.5 text-[10px] font-medium text-destructive"
                            >
                                Urgent
                            </span>
                            <span
                                v-for="tag in thread.conversation?.tags ?? []"
                                :key="tag.id"
                                class="inline-flex items-center gap-1 rounded-full bg-muted px-1.5 py-0.5 text-[10px]"
                            >
                                <span
                                    class="size-1.5 rounded-full"
                                    :style="{
                                        backgroundColor: tag.color || '#94a3b8',
                                    }"
                                />
                                {{ tag.name }}
                            </span>
                            <span
                                v-if="thread.conversation?.assignee_name"
                                class="ml-auto truncate text-[10px] text-muted-foreground"
                            >
                                {{ thread.conversation.assignee_name }}
                            </span>
                        </div>
                    </button>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <CardTitle class="text-base">
                                {{
                                    activeThread
                                        ? activeThread.name || activeThread.phone
                                        : 'New message'
                                }}
                            </CardTitle>
                            <p class="text-sm text-muted-foreground">
                                {{ channelLabel }} ·
                                <template v-if="inboxForm.channel !== 'whatsapp'">
                                    replies are sent immediately.
                                </template>
                                <template v-else-if="windowOpen">
                                    24-hour window open{{
                                        activeConversation?.window_expires_at
                                            ? `, closes ${activeConversation.window_expires_at}`
                                            : ''
                                    }}.
                                </template>
                                <template v-else>
                                    the 24-hour window is closed — send an
                                    approved template.
                                </template>
                            </p>
                        </div>
                        <div
                            v-if="activeConversation"
                            class="flex flex-wrap items-center gap-2"
                        >
                            <select
                                :value="activeConversation.status"
                                class="h-8 rounded-md border border-input bg-transparent px-2 text-xs"
                                @change="
                                    setConversationStatus(
                                        ($event.target as HTMLSelectElement)
                                            .value,
                                    )
                                "
                            >
                                <option value="open">Open</option>
                                <option value="pending">Pending</option>
                                <option value="resolved">Resolved</option>
                            </select>
                            <select
                                :value="activeConversation.priority"
                                class="h-8 rounded-md border border-input bg-transparent px-2 text-xs"
                                @change="
                                    updateConversation({
                                        priority: (
                                            $event.target as HTMLSelectElement
                                        ).value,
                                    })
                                "
                            >
                                <option value="low">Low</option>
                                <option value="normal">Normal</option>
                                <option value="high">Urgent</option>
                            </select>
                            <select
                                :value="activeConversation.assigned_to ?? ''"
                                class="h-8 rounded-md border border-input bg-transparent px-2 text-xs"
                                @change="
                                    updateConversation({
                                        assigned_to:
                                            (
                                                $event.target as HTMLSelectElement
                                            ).value || null,
                                    })
                                "
                            >
                                <option value="">Unassigned</option>
                                <option
                                    v-for="member in props.team"
                                    :key="member.id"
                                    :value="member.id"
                                >
                                    {{ member.name }}
                                </option>
                            </select>
                            <Button
                                size="sm"
                                variant="outline"
                                @click="
                                    updateConversation({
                                        is_pinned:
                                            !activeConversation.is_pinned,
                                    })
                                "
                            >
                                {{ activeConversation.is_pinned ? 'Unpin' : 'Pin' }}
                            </Button>
                            <Button
                                size="sm"
                                variant="outline"
                                @click="
                                    updateConversation({
                                        is_archived:
                                            !activeConversation.is_archived,
                                    })
                                "
                            >
                                {{
                                    activeConversation.is_archived
                                        ? 'Restore'
                                        : 'Archive'
                                }}
                            </Button>
                        </div>
                    </div>

                    <div
                        v-if="activeConversation"
                        class="flex flex-wrap items-center gap-1"
                    >
                        <button
                            v-for="tag in props.tags"
                            :key="tag.id"
                            type="button"
                            class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] transition"
                            :class="
                                activeConversation.tag_ids.includes(tag.id)
                                    ? 'border-primary/50 bg-primary/10 text-primary'
                                    : 'text-muted-foreground hover:bg-muted'
                            "
                            @click="toggleTag(tag)"
                        >
                            <span
                                class="size-2 rounded-full"
                                :style="{
                                    backgroundColor: tag.color || '#94a3b8',
                                }"
                            />
                            {{ tag.name }}
                        </button>
                        <div class="flex items-center gap-1">
                            <Input
                                v-model="tagForm.name"
                                class="h-7 w-28 text-xs"
                                maxlength="40"
                                placeholder="New tag"
                            />
                            <select
                                v-model="tagForm.color"
                                class="h-7 rounded-md border border-input bg-transparent px-1 text-xs"
                                aria-label="Label colour"
                            >
                                <option value="#2563eb">Blue</option>
                                <option value="#059669">Green</option>
                                <option value="#d97706">Amber</option>
                                <option value="#dc2626">Red</option>
                                <option value="#7c3aed">Purple</option>
                                <option value="#0891b2">Teal</option>
                            </select>
                            <Button
                                size="sm"
                                variant="ghost"
                                :disabled="tagForm.processing"
                                @click="createTag"
                            >
                                <Plus class="size-3" />
                            </Button>
                        </div>
                    </div>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div
                        class="max-h-[420px] space-y-3 overflow-y-auto rounded-lg border bg-muted/20 p-3"
                    >
                        <p
                            v-if="
                                !activeThread ||
                                activeThread.messages.length === 0
                            "
                            class="py-8 text-center text-sm text-muted-foreground"
                        >
                            Select a conversation or start a new message below.
                        </p>
                        <div
                            v-for="message in activeThread?.messages ?? []"
                            :key="message.id"
                            class="flex"
                            :class="
                                message.direction === 'outbound'
                                    ? 'justify-end'
                                    : 'justify-start'
                            "
                        >
                            <div
                                class="max-w-[80%] space-y-1 rounded-lg px-3 py-2 text-sm"
                                :class="
                                    message.direction === 'outbound'
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-background'
                                "
                            >
                                <img
                                    v-if="
                                        message.media_url &&
                                        (message.media_kind === 'image' ||
                                            message.media_kind === 'sticker')
                                    "
                                    :src="message.media_url"
                                    :alt="message.media_kind"
                                    class="max-h-64 rounded-md"
                                />
                                <audio
                                    v-else-if="
                                        message.media_url &&
                                        message.media_kind === 'audio'
                                    "
                                    :src="message.media_url"
                                    controls
                                    class="w-56"
                                />
                                <a
                                    v-else-if="message.media_url"
                                    :href="message.media_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="text-xs underline"
                                >
                                    Open {{ message.media_kind }}
                                </a>
                                <p
                                    v-if="message.body"
                                    class="whitespace-pre-line"
                                >
                                    {{ message.body }}
                                </p>
                                <p
                                    v-else-if="!message.media_url"
                                    class="whitespace-pre-line"
                                >
                                    {{ `[${message.type}]` }}
                                </p>
                                <p
                                    class="text-[11px] opacity-70"
                                    :class="
                                        message.direction === 'outbound'
                                            ? 'text-right'
                                            : ''
                                    "
                                >
                                    {{ message.created_human }}
                                    <span
                                        v-if="message.direction === 'outbound'"
                                    >
                                        · {{ message.status }}
                                    </span>
                                    <span v-if="message.ai"> · AI</span>
                                    <span v-if="message.is_starred"> · ★</span>
                                </p>
                                <p
                                    v-if="
                                        message.direction === 'outbound' &&
                                        (message.delivery?.hint ||
                                            message.delivery?.waiting)
                                    "
                                    class="max-w-xs text-[10px] leading-snug text-amber-600 dark:text-amber-400"
                                >
                                    {{
                                        message.delivery?.hint ??
                                        'Sent to Meta — no delivery receipt yet. If it stays like this, check the webhook and app secret in Meta.'
                                    }}
                                </p>
                                <div
                                    class="flex justify-end gap-2 text-[11px] opacity-70"
                                >
                                    <button
                                        type="button"
                                        class="hover:underline"
                                        @click="toggleStar(message)"
                                    >
                                        {{
                                            message.is_starred
                                                ? 'Unstar'
                                                : 'Star'
                                        }}
                                    </button>
                                    <button
                                        v-if="
                                            message.channel === 'whatsapp' &&
                                            message.direction === 'outbound' &&
                                            message.status === 'failed'
                                        "
                                        type="button"
                                        class="hover:underline"
                                        @click="retryMessage(message)"
                                    >
                                        Retry
                                    </button>
                                    <button
                                        type="button"
                                        class="hover:underline"
                                        @click="deleteMessage(message)"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        v-if="props.savedReplies.length > 0"
                        class="flex flex-wrap items-center gap-2"
                    >
                        <span class="text-xs text-muted-foreground">
                            Saved replies:
                        </span>
                        <button
                            v-for="reply in props.savedReplies"
                            :key="reply.id"
                            type="button"
                            class="rounded-full border px-2 py-0.5 text-xs transition hover:bg-muted"
                            @click="applySavedReply(reply)"
                        >
                            {{ reply.title }}
                        </button>
                    </div>

                    <form class="space-y-3" @submit.prevent="sendReply">
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div class="grid gap-2">
                                <Label for="inbox-channel">Channel</Label>
                                <select
                                    id="inbox-channel"
                                    v-model="inboxForm.channel"
                                    class="h-9 w-full rounded-md border border-input bg-transparent px-2 text-sm"
                                    @change="switchComposerChannel"
                                >
                                    <option
                                        v-for="channel in props.channels"
                                        :key="channel.value"
                                        :value="channel.value"
                                        :disabled="!channel.available"
                                    >
                                        {{ channel.label }}
                                        {{ channel.available ? '' : '(not connected)' }}
                                    </option>
                                </select>
                                <InputError
                                    :message="inboxForm.errors.channel"
                                />
                            </div>
                            <div class="grid gap-2">
                                <Label for="inbox-phone">
                                    {{ handleLabel }}
                                </Label>
                                <Input
                                    id="inbox-phone"
                                    v-model="inboxForm.phone"
                                    :placeholder="
                                        inboxForm.channel === 'whatsapp'
                                            ? '15551234567'
                                            : 'Customer ID'
                                    "
                                    required
                                />
                                <InputError :message="inboxForm.errors.phone" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="inbox-name">
                                    Contact name (optional)
                                </Label>
                                <Input
                                    id="inbox-name"
                                    v-model="inboxForm.name"
                                    maxlength="80"
                                />
                            </div>
                        </div>

                        <div
                            v-if="inboxForm.channel === 'whatsapp'"
                            class="flex flex-wrap items-center gap-1"
                        >
                            <button
                                type="button"
                                class="rounded-full border px-3 py-1 text-xs transition"
                                :class="
                                    effectiveComposerMode === 'message'
                                        ? 'border-primary/50 bg-primary/10 text-primary'
                                        : 'text-muted-foreground hover:bg-muted'
                                "
                                @click="composerMode = 'message'"
                            >
                                Message
                            </button>
                            <button
                                type="button"
                                class="rounded-full border px-3 py-1 text-xs transition"
                                :class="
                                    effectiveComposerMode === 'template'
                                        ? 'border-primary/50 bg-primary/10 text-primary'
                                        : 'text-muted-foreground hover:bg-muted'
                                "
                                @click="composerMode = 'template'"
                            >
                                Template
                            </button>
                            <span
                                class="ml-auto text-[11px]"
                                :class="
                                    windowOpen
                                        ? 'text-emerald-600 dark:text-emerald-400'
                                        : 'text-amber-600 dark:text-amber-400'
                                "
                            >
                                {{
                                    windowOpen
                                        ? '24-hour window open'
                                        : '24-hour window closed'
                                }}
                            </span>
                        </div>

                        <div
                            v-if="
                                inboxForm.channel === 'whatsapp' && !windowOpen
                            "
                            class="rounded-md border border-amber-500/30 bg-amber-500/10 p-2 text-xs text-amber-700 dark:text-amber-300"
                        >
                            The customer's last message was
                            {{ activeConversation?.last_inbound_human || 'too long ago' }}.
                            WhatsApp only delivers an approved template until
                            they write to you again.
                        </div>

                        <div
                            v-if="
                                inboxForm.channel === 'whatsapp' &&
                                effectiveComposerMode === 'template'
                            "
                            class="grid gap-2 rounded-md border p-3"
                        >
                            <Label for="inbox-template">
                                Approved template
                            </Label>
                            <select
                                id="inbox-template"
                                v-model="inboxForm.template_name"
                                class="h-9 w-full rounded-md border border-input bg-transparent px-2 text-sm"
                                @change="selectTemplate"
                            >
                                <option value="">Choose a template</option>
                                <option
                                    v-for="template in approvedTemplates"
                                    :key="template.id"
                                    :value="template.name"
                                >
                                    {{ template.name }} ·
                                    {{ template.language }}
                                </option>
                            </select>
                            <InputError
                                :message="inboxForm.errors.template_name"
                            />
                            <p
                                v-if="approvedTemplates.length === 0"
                                class="text-xs text-muted-foreground"
                            >
                                No approved templates yet. Sync them from the
                                Templates tab first.
                            </p>
                            <div class="grid gap-2 sm:grid-cols-2">
                                <Input
                                    v-model="inboxForm.language"
                                    maxlength="10"
                                    placeholder="Language code"
                                />
                                <input
                                    v-for="(param, index) in inboxForm
                                        .template_params"
                                    :key="index"
                                    v-model="inboxForm.template_params[index]"
                                    type="text"
                                    maxlength="1024"
                                    class="h-9 w-full rounded-md border border-input bg-transparent px-2 text-sm"
                                    :placeholder="'Variable ' + (index + 1)"
                                />
                            </div>
                            <p
                                v-if="selectedTemplate"
                                class="whitespace-pre-line rounded bg-muted/40 p-2 text-xs"
                            >
                                {{ selectedTemplate.body }}
                            </p>
                        </div>

                        <div
                            v-if="effectiveComposerMode === 'message'"
                            class="grid gap-2"
                        >
                            <Label for="inbox-body">Message</Label>
                            <textarea
                                id="inbox-body"
                                v-model="inboxForm.body"
                                rows="3"
                                maxlength="4000"
                                class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                placeholder="Type your reply…"
                            />
                            <InputError :message="inboxForm.errors.body" />
                            <AiAssist
                                feature="inbox_reply"
                                label="Draft a reply with AI"
                                placeholder="Answer the customer's last message"
                                :context="inboxAiContext"
                                @generated="applyInboxDraft"
                            />
                        </div>

                        <div
                            v-if="mediaPanelOpen"
                            class="grid gap-2 rounded-md border p-3 sm:grid-cols-[1fr_140px_auto]"
                        >
                            <Input
                                v-model="mediaForm.url"
                                placeholder="Paste a public file link"
                            />
                            <select
                                v-model="mediaForm.type"
                                class="h-9 w-full rounded-md border border-input bg-transparent px-2 text-sm"
                                aria-label="Media type"
                            >
                                <option value="image">Image</option>
                                <option value="document">Document</option>
                                <option value="video">Video</option>
                                <option value="audio">Audio</option>
                            </select>
                            <Button
                                type="button"
                                size="sm"
                                :disabled="!mediaForm.url"
                                @click="sendMedia"
                            >
                                Send file
                            </Button>
                            <p
                                class="text-xs text-muted-foreground sm:col-span-3"
                            >
                                WhatsApp downloads the file from this public
                                link. Your message text becomes the caption.
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <Button
                                v-if="inboxForm.channel === 'whatsapp'"
                                type="button"
                                variant="outline"
                                @click="mediaPanelOpen = !mediaPanelOpen"
                            >
                                <Plus class="size-4" />
                                {{ mediaPanelOpen ? 'Hide media' : 'Attach media' }}
                            </Button>
                            <Button
                                type="submit"
                                :disabled="
                                    inboxForm.processing ||
                                    (effectiveComposerMode === 'template' &&
                                        !inboxForm.template_name)
                                "
                            >
                                <Send class="size-4" />
                                {{
                                    inboxForm.processing
                                        ? 'Sending…'
                                        : effectiveComposerMode === 'template'
                                          ? 'Send template'
                                          : 'Send message'
                                }}
                            </Button>
                        </div>
                    </form>

                    <div
                        v-if="activeConversation"
                        class="space-y-4 border-t pt-4"
                    >
                        <div class="space-y-2">
                            <p class="text-sm font-medium">
                                Internal notes
                                <span class="text-xs font-normal text-muted-foreground">
                                    (never sent to the customer)
                                </span>
                            </p>
                            <div class="flex items-start gap-2">
                                <textarea
                                    id="note-body"
                                    v-model="noteForm.body"
                                    rows="2"
                                    maxlength="1000"
                                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                    placeholder="Note for your team"
                                />
                                <Button
                                    size="sm"
                                    :disabled="noteForm.processing"
                                    @click="addNote"
                                >
                                    <Plus class="size-4" />
                                </Button>
                            </div>
                            <InputError :message="noteForm.errors.body" />
                            <p
                                v-if="activeConversation.notes.length === 0"
                                class="text-xs text-muted-foreground"
                            >
                                No notes yet.
                            </p>
                            <div
                                v-for="note in activeConversation.notes"
                                :key="note.id"
                                class="rounded-lg border bg-muted/20 p-2 text-sm"
                            >
                                <p class="whitespace-pre-line">{{ note.body }}</p>
                                <p class="mt-1 text-[11px] text-muted-foreground">
                                    {{ note.author || 'Team' }} ·
                                    {{ note.created_human }}
                                </p>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <p class="text-sm font-medium">Saved replies</p>
                            <div class="grid gap-2 sm:grid-cols-2">
                                <Input
                                    v-model="savedReplyForm.title"
                                    maxlength="60"
                                    placeholder="Opening hours"
                                />
                                <Input
                                    v-model="savedReplyForm.body"
                                    maxlength="4000"
                                    placeholder="We are open every day from 11:00 to 23:00."
                                />
                            </div>
                            <InputError
                                :message="
                                    savedReplyForm.errors.title ??
                                    savedReplyForm.errors.body
                                "
                            />
                            <Button
                                size="sm"
                                variant="outline"
                                :disabled="savedReplyForm.processing"
                                @click="createSavedReply"
                            >
                                <Plus class="size-4" />
                                Save snippet
                            </Button>
                            <div class="space-y-1">
                                <div
                                    v-for="reply in props.savedReplies"
                                    :key="reply.id"
                                    class="flex items-start justify-between gap-2 rounded-lg border p-2 text-xs"
                                >
                                    <div class="min-w-0">
                                        <p class="truncate font-medium">
                                            {{ reply.title }}
                                        </p>
                                        <p class="line-clamp-2 text-muted-foreground">
                                            {{ reply.body }}
                                        </p>
                                    </div>
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        @click="applySavedReply(reply)"
                                    >
                                        Use
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <div
            v-else-if="activeTab === 'contacts'"
            class="grid items-start gap-4 lg:grid-cols-[340px_1fr]"
        >
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Add a contact</CardTitle>
                </CardHeader>
                <CardContent>
                    <form class="space-y-4" @submit.prevent="addContact">
                        <div class="grid gap-2">
                            <Label for="contact-name">Name</Label>
                            <Input
                                id="contact-name"
                                v-model="contactForm.name"
                                maxlength="80"
                            />
                            <InputError :message="contactForm.errors.name" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="contact-phone">WhatsApp number</Label>
                            <Input
                                id="contact-phone"
                                v-model="contactForm.phone"
                                placeholder="15551234567"
                                required
                            />
                            <p class="text-sm text-muted-foreground">
                                Include the country code.
                            </p>
                            <InputError :message="contactForm.errors.phone" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="contact-email">Email (optional)</Label>
                            <Input
                                id="contact-email"
                                v-model="contactForm.email"
                                type="email"
                            />
                            <InputError :message="contactForm.errors.email" />
                        </div>
                        <Button
                            type="submit"
                            :disabled="contactForm.processing"
                        >
                            <Plus class="size-4" />
                            Add contact
                        </Button>
                    </form>
                </CardContent>
            </Card>

            <Card>
                <CardHeader
                    class="flex flex-row flex-wrap items-center justify-between gap-2"
                >
                    <div>
                        <CardTitle class="text-base">Contacts</CardTitle>
                        <p class="text-sm text-muted-foreground">
                            {{ props.stats.opted_in }} of
                            {{ props.stats.contacts }} opted in
                        </p>
                    </div>
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="contactImport.busy"
                        @click="syncContacts"
                    >
                        <RefreshCw class="size-4" />
                        Import from orders & bookings
                    </Button>
                </CardHeader>
                <CardContent class="space-y-3">
                    <p
                        v-if="props.contacts.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        No contacts yet. Import the numbers already on your
                        orders and bookings.
                    </p>

                    <div
                        v-for="contact in props.contacts"
                        :key="contact.id"
                        class="flex flex-wrap items-center gap-3 rounded-lg border p-3"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">
                                {{ contact.name || 'Unnamed contact' }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ contact.phone }} · {{ contact.source }}
                                <span v-if="contact.last_messaged_at">
                                    · last messaged
                                    {{ contact.last_messaged_at }}
                                </span>
                            </p>
                        </div>
                        <button
                            type="button"
                            class="rounded-full px-2 py-0.5 text-xs font-medium"
                            :class="
                                contact.opted_in
                                    ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                                    : 'bg-muted text-muted-foreground'
                            "
                            @click="toggleOptIn(contact)"
                        >
                            {{ contact.opted_in ? 'Opted in' : 'Opted out' }}
                        </button>
                        <Button
                            size="icon"
                            variant="ghost"
                            @click="deleteContact(contact)"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>

        <div v-else-if="activeTab === 'flows'" class="grid items-start gap-4 lg:grid-cols-[380px_1fr]">
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">
                        {{ editingFlowId === null ? 'New flow' : 'Edit flow' }}
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        A flow starts on a keyword or on a contact's first
                        message, then runs its steps in order. A condition step
                        can send a contact down a different branch.
                    </p>
                </CardHeader>
                <CardContent>
                    <form class="space-y-4" @submit.prevent="saveFlow">
                        <div class="grid gap-2">
                            <Label for="flow-name">Flow name</Label>
                            <Input id="flow-name" v-model="flowForm.name" maxlength="80" required placeholder="Booking follow-up" />
                            <InputError :message="flowForm.errors.name" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="flow-trigger-type">Start this flow</Label>
                            <select
                                id="flow-trigger-type"
                                v-model="flowForm.trigger_type"
                                class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm"
                            >
                                <option value="keyword">When a message matches keywords</option>
                                <option value="new_contact">On a contact's first message</option>
                            </select>
                            <InputError :message="flowForm.errors.trigger_type" />
                        </div>
                        <div v-if="flowForm.trigger_type === 'keyword'" class="grid gap-2">
                            <Label for="flow-trigger">Trigger keywords</Label>
                            <Input id="flow-trigger" v-model="flowForm.trigger_keyword" maxlength="120" required placeholder="book, reserve, table" />
                            <InputError :message="flowForm.errors.trigger_keyword" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="flow-description">Note for your team (optional)</Label>
                            <Input id="flow-description" v-model="flowForm.description" maxlength="500" placeholder="What this flow is for" />
                            <InputError :message="flowForm.errors.description" />
                        </div>

                        <div class="space-y-3">
                            <Label>Steps</Label>
                            <FlowBuilder
                                v-model:steps="flowForm.steps"
                                :flows="props.flows"
                            />
                            <InputError :message="flowForm.errors.steps" />
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <Button type="submit" :disabled="flowForm.processing">
                                <Plus class="size-4" />
                                {{ flowForm.processing ? 'Saving…' : editingFlowId === null ? 'Create flow' : 'Save flow' }}
                            </Button>
                            <Button
                                v-if="editingFlowId !== null"
                                type="button"
                                variant="outline"
                                @click="cancelFlowEdit"
                            >
                                Cancel edit
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Flows</CardTitle>
                    <p class="text-sm text-muted-foreground">
                        Paused flows stop enrolling new contacts. Sessions already running finish their wait and stop.
                    </p>
                </CardHeader>
                <CardContent class="space-y-3">
                    <p v-if="props.flows.length === 0" class="text-sm text-muted-foreground">
                        No flows yet. Create one on the left.
                    </p>
                    <div v-for="flow in props.flows" :key="flow.id" class="space-y-3 rounded-lg border p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-medium">{{ flow.name }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{
                                        flow.trigger_type === 'new_contact'
                                            ? 'Starts on a contact\'s first message'
                                            : `Starts on: ${flow.trigger_keyword}`
                                    }}
                                </p>
                            </div>
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="flow.is_active ? 'bg-emerald-500/10 text-emerald-600' : 'bg-muted text-muted-foreground'">
                                {{ flow.is_active ? 'Active' : 'Paused' }}
                            </span>
                        </div>
                        <ol class="space-y-1 text-sm text-muted-foreground">
                            <li v-for="(step, index) in flow.steps" :key="step.id ?? index">
                                {{ index + 1 }}.
                                <template v-if="step.type === 'message'">{{ step.body }}</template>
                                <template v-else-if="step.type === 'delay'">Wait {{ step.minutes }} minute(s)</template>
                                <template v-else-if="step.type === 'condition'">
                                    If {{ step.field === 'tag' ? 'the contact has tag' : 'the message contains' }} "{{ step.value }}", go to {{ flowTargetLabel(flow, step.when_matched) }}; otherwise {{ flowTargetLabel(flow, step.when_not) }}
                                </template>
                                <template v-else-if="step.type === 'tag'">Tag contact "{{ step.name }}"</template>
                                <template v-else-if="step.type === 'assign'">Set {{ step.variable }} to "{{ step.value }}"</template>
                                <template v-else-if="step.type === 'webhook'">Post to {{ step.url }}</template>
                                <template v-else-if="step.type === 'subflow'">Start flow "{{ flowName(step.flow_id) }}"</template>
                                <template v-else-if="step.type === 'form'">Ask "{{ step.body }}" and save the answer in {{ step.variable }}</template>
                                <template v-else>Booking request (tag "{{ step.name || 'appointment' }}")</template>
                            </li>
                        </ol>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-muted-foreground">
                            <span>{{ flow.sessions.active ?? 0 }} active</span>
                            <span>{{ flow.sessions.completed ?? 0 }} completed</span>
                            <span>{{ flow.sessions.failed ?? 0 }} failed</span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <Button size="sm" variant="outline" @click="editFlow(flow)">
                                Edit
                            </Button>
                            <Button size="sm" variant="outline" @click="toggleFlow(flow)">
                                {{ flow.is_active ? 'Pause' : 'Activate' }}
                            </Button>
                            <Button size="sm" variant="outline" @click="deleteFlow(flow)">
                                <Trash2 class="size-4" />
                                Delete
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card class="lg:col-span-2">
                <CardHeader>
                    <CardTitle class="text-base">Recent runs</CardTitle>
                    <p class="text-sm text-muted-foreground">
                        Every node a conversation executed, newest first. Runs
                        left idle for a week are stopped automatically.
                    </p>
                    <p
                        v-if="props.staleSessions > 0"
                        class="text-sm text-amber-600"
                    >
                        {{ props.staleSessions }} run(s) have been idle for
                        over a week and will be cleaned up by the scheduler.
                    </p>
                </CardHeader>
                <CardContent class="space-y-3">
                    <p
                        v-if="props.flowRuns.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        No runs yet. A run appears here when a contact matches
                        a flow's trigger.
                    </p>

                    <details
                        v-for="run in props.flowRuns"
                        :key="run.id"
                        class="rounded-lg border p-3"
                    >
                        <summary class="cursor-pointer">
                            <span class="text-sm font-medium">
                                {{ run.flow }}
                            </span>
                            <span class="text-xs text-muted-foreground">
                                · {{ run.name || run.contact }} ·
                                {{ run.updated_human }} · {{ run.status }}
                            </span>
                        </summary>

                        <p
                            v-if="run.last_error"
                            class="mt-2 text-sm text-destructive"
                        >
                            {{ run.last_error }}
                        </p>

                        <ul class="mt-2 space-y-1 text-xs text-muted-foreground">
                            <li
                                v-for="event in run.events"
                                :key="event.id"
                                class="flex flex-wrap items-center gap-2"
                            >
                                <span class="rounded-full bg-muted px-2 py-0.5">
                                    {{ event.node_type }}
                                </span>
                                <span
                                    :class="
                                        event.status === 'failed'
                                            ? 'text-destructive'
                                            : ''
                                    "
                                >
                                    {{ event.status }}
                                </span>
                                <span v-if="event.detail">
                                    {{ event.detail }}
                                </span>
                                <span v-if="event.duration_ms">
                                    {{ event.duration_ms }} ms
                                </span>
                                <span>{{ event.created_human }}</span>
                            </li>
                            <li v-if="run.events.length === 0">
                                No node log for this run.
                            </li>
                        </ul>
                    </details>
                </CardContent>
            </Card>
        </div>

        <div v-else-if="activeTab === 'templates'" class="grid items-start gap-4 lg:grid-cols-[380px_1fr]">
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">New template</CardTitle>
                    <p class="text-sm text-muted-foreground">
                        Templates are used for messages outside the 24 hour window. Names must be lowercase with underscores.
                    </p>
                </CardHeader>
                <CardContent>
                    <form class="space-y-4" @submit.prevent="createTemplate">
                        <div class="grid gap-2">
                            <Label for="template-name">Name</Label>
                            <Input id="template-name" v-model="templateForm.name" maxlength="80" required placeholder="weekend_offer" />
                            <InputError :message="templateForm.errors.name" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="grid gap-2">
                                <Label for="template-category">Category</Label>
                                <select id="template-category" v-model="templateForm.category" class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm">
                                    <option value="marketing">Marketing</option>
                                    <option value="utility">Utility</option>
                                    <option value="authentication">Authentication</option>
                                </select>
                            </div>
                            <div class="grid gap-2">
                                <Label for="template-language">Language</Label>
                                <Input id="template-language" v-model="templateForm.language" maxlength="10" />
                            </div>
                        </div>
                        <div class="grid gap-2">
                            <Label for="template-header">Header (optional)</Label>
                            <Input id="template-header" v-model="templateForm.header" maxlength="120" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="template-body">Body</Label>
                            <textarea id="template-body" v-model="templateForm.body" rows="4" maxlength="1024" required class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm" placeholder="Hi {{1}}, our weekend offer is live." />
                            <InputError :message="templateForm.errors.body" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="template-footer">Footer (optional)</Label>
                            <Input id="template-footer" v-model="templateForm.footer" maxlength="120" />
                        </div>
                        <Button type="submit" :disabled="templateForm.processing">
                            <Plus class="size-4" />
                            {{ templateForm.processing ? 'Saving…' : 'Save template' }}
                        </Button>
                    </form>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex flex-row items-start justify-between gap-2">
                    <CardTitle class="text-base">Templates</CardTitle>
                    <Button
                        size="sm"
                        variant="outline"
                        @click="syncTemplates"
                    >
                        <RefreshCw class="size-4" />
                        Sync from Meta
                    </Button>
                </CardHeader>
                <CardContent class="space-y-3">
                    <p v-if="props.templates.length === 0" class="text-sm text-muted-foreground">
                        No templates saved yet.
                    </p>
                    <div v-for="template in props.templates" :key="template.id" class="space-y-2 rounded-lg border p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-medium">{{ template.name }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ template.category }} · {{ template.language }} · {{ template.status }}
                                </p>
                            </div>
                            <Button size="sm" variant="outline" @click="deleteTemplate(template)">
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                        <p v-if="template.header" class="text-sm font-medium">{{ template.header }}</p>
                        <p class="text-sm whitespace-pre-line">{{ template.body }}</p>
                        <p v-if="template.footer" class="text-xs text-muted-foreground">{{ template.footer }}</p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <div v-else-if="activeTab === 'deals'" class="space-y-4">
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">New deal</CardTitle>
                </CardHeader>
                <CardContent>
                    <form class="grid gap-3 sm:grid-cols-4" @submit.prevent="createDeal">
                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="deal-title">Deal</Label>
                            <Input id="deal-title" v-model="dealForm.title" maxlength="120" required placeholder="Table for 20 — company dinner" />
                            <InputError :message="dealForm.errors.title" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="deal-contact">Contact</Label>
                            <Input id="deal-contact" v-model="dealForm.contact_name" maxlength="80" placeholder="Ada" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="deal-phone">Phone</Label>
                            <Input id="deal-phone" v-model="dealForm.contact_phone" maxlength="40" placeholder="15551234567" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="deal-value">Value</Label>
                            <Input id="deal-value" v-model.number="dealForm.amount" type="number" min="0" step="0.01" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="deal-stage">Stage</Label>
                            <select id="deal-stage" v-model="dealForm.stage" class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm">
                                <option v-for="stage in props.dealStages" :key="stage" :value="stage">{{ stage }}</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2 flex items-end">
                            <Button type="submit" :disabled="dealForm.processing">
                                <Plus class="size-4" />
                                {{ dealForm.processing ? 'Saving…' : 'Add deal' }}
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>

            <div class="grid items-start gap-4 md:grid-cols-2 xl:grid-cols-5">
                <Card v-for="stage in props.dealStages" :key="stage">
                    <CardHeader class="space-y-1">
                        <CardTitle class="text-sm capitalize">{{ stage }}</CardTitle>
                        <p class="text-xs text-muted-foreground">
                            {{ props.deals.filter((deal) => deal.stage === stage).length }} deal(s)
                        </p>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div v-for="deal in props.deals.filter((entry) => entry.stage === stage)" :key="deal.id" class="space-y-2 rounded-lg border p-3">
                            <p class="text-sm font-medium">{{ deal.title }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ deal.contact_name || deal.contact_phone || 'No contact' }}
                            </p>
                            <p class="text-sm font-semibold">{{ deal.currency }} {{ deal.value }}</p>

                            <select :value="deal.stage" class="h-7 w-full rounded-md border border-input bg-transparent px-2 text-xs" @change="moveDeal(deal, ($event.target as HTMLSelectElement).value)">
                                <option v-for="entry in props.dealStages" :key="entry" :value="entry">{{ entry }}</option>
                            </select>

                            <div class="space-y-1">
                                <label v-for="task in deal.tasks" :key="task.id" class="flex items-start gap-2 text-xs">
                                    <input type="checkbox" class="mt-0.5 size-3" :checked="Boolean(task.completed_at)" @change="toggleDealTask(deal, task)" />
                                    <span :class="task.completed_at ? 'line-through text-muted-foreground' : ''">{{ task.title }}</span>
                                </label>
                                <form class="flex gap-1" @submit.prevent="addDealTask(deal)">
                                    <Input
                                        :model-value="taskInputs[deal.id] ?? ''"
                                        class="h-7 text-xs"
                                        maxlength="120"
                                        placeholder="Follow-up task"
                                        @update:model-value="
                                            (value: string | number) =>
                                                (taskInputs[deal.id] = String(value))
                                        "
                                    />
                                    <Button type="submit" size="sm" variant="ghost">
                                        <Plus class="size-3" />
                                    </Button>
                                </form>
                            </div>

                            <Button size="sm" variant="outline" class="w-full" @click="deleteDeal(deal)">
                                <Trash2 class="size-4" />
                                Delete
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

        <div v-else-if="activeTab === 'developers'">
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">API keys</CardTitle>
                    <p class="text-sm text-muted-foreground">
                        Use these keys with the public API at <code class="text-xs">{{ props.apiEndpoint }}</code>. Send them as a Bearer token.
                    </p>
                </CardHeader>
                <CardContent class="space-y-4">
                    <form class="flex flex-wrap items-end gap-2" @submit.prevent="createApiKey">
                        <div class="grid flex-1 gap-2">
                            <Label for="api-key-name">Key name</Label>
                            <Input id="api-key-name" v-model="apiKeyForm.name" maxlength="60" required placeholder="Website integration" />
                            <InputError :message="apiKeyForm.errors.name" />
                        </div>
                        <div class="grid w-full gap-2">
                            <Label>What this key may do</Label>
                            <div class="flex flex-wrap gap-3">
                                <label
                                    v-for="scope in apiScopes"
                                    :key="scope.value"
                                    class="flex items-center gap-2 text-sm"
                                >
                                    <input
                                        v-model="apiKeyForm.scopes"
                                        type="checkbox"
                                        class="size-4 rounded border-input"
                                        :value="scope.value"
                                    />
                                    {{ scope.label }}
                                </label>
                            </div>
                            <InputError :message="apiKeyForm.errors.scopes" />
                        </div>
                        <Button type="submit" :disabled="apiKeyForm.processing">
                            <Plus class="size-4" />
                            Create key
                        </Button>
                    </form>

                    <p v-if="props.apiKeys.length === 0" class="text-sm text-muted-foreground">
                        No API keys yet.
                    </p>
                    <div v-for="key in props.apiKeys" :key="key.id" class="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3">
                        <div>
                            <p class="text-sm font-medium">{{ key.name }}</p>
                            <p class="text-xs text-muted-foreground">
                                Created {{ key.created_at }}
                                <span v-if="key.last_used_at"> · last used {{ key.last_used_at }}</span>
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ key.scopes.join(', ') }}
                            </p>
                        </div>
                        <Button size="sm" variant="outline" @click="revokeApiKey(key.id)">
                            <Trash2 class="size-4" />
                            Revoke
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>

        <div
            v-else-if="activeTab === 'settings'"
            class="grid items-start gap-6 lg:grid-cols-[1.4fr_1fr]"
        >
            <EmbeddedSignup
                v-if="props.connection.embedded_signup.available"
                class="lg:col-span-2"
                :app-id="props.connection.embedded_signup.app_id"
                :config-id="props.connection.embedded_signup.config_id"
                :version="props.connection.embedded_signup.version"
                :connected="
                    props.connection.has_token &&
                    Boolean(props.connection.phone_number_id)
                "
                :number="props.connection.display_number"
            />

            <SendingBudget class="lg:col-span-2" :limit="props.budget.limit" />
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">WhatsApp Cloud API</CardTitle>
                    <p class="text-sm text-muted-foreground">
                        Credentials are stored encrypted on your account.
                        <a
                            href="/docs#whatsapp-setup"
                            class="font-medium text-foreground underline underline-offset-4"
                        >
                            How to get them from Meta →
                        </a>
                    </p>
                </CardHeader>
                <CardContent>
                    <form class="space-y-5" @submit.prevent="saveSettings">
                        <label
                            class="flex items-start gap-3 rounded-lg border p-4"
                        >
                            <input
                                v-model="settingsForm.enabled"
                                type="checkbox"
                                class="mt-0.5 size-4 rounded border-input"
                            />
                            <span class="space-y-1">
                                <span class="block text-sm font-medium"
                                    >Enable WhatsApp</span
                                >
                                <span
                                    class="block text-sm text-muted-foreground"
                                >
                                    Turn automations, campaigns and inbox
                                    sending on for your account.
                                </span>
                            </span>
                        </label>
                        <InputError :message="settingsForm.errors.enabled" />

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="display-number"
                                    >Display number</Label
                                >
                                <Input
                                    id="display-number"
                                    v-model="settingsForm.display_number"
                                    placeholder="+1 555 123 4567"
                                />
                                <InputError
                                    :message="
                                        settingsForm.errors.display_number
                                    "
                                />
                            </div>
                            <div class="grid gap-2">
                                <Label for="phone-number-id"
                                    >Phone number ID</Label
                                >
                                <Input
                                    id="phone-number-id"
                                    v-model="settingsForm.phone_number_id"
                                    placeholder="1234567890"
                                />
                                <InputError
                                    :message="
                                        settingsForm.errors.phone_number_id
                                    "
                                />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="business-account-id"
                                >WhatsApp Business Account ID</Label
                            >
                            <Input
                                id="business-account-id"
                                v-model="settingsForm.business_account_id"
                                placeholder="Optional"
                            />
                            <InputError
                                :message="
                                    settingsForm.errors.business_account_id
                                "
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label for="access-token">Access token</Label>
                            <Input
                                id="access-token"
                                v-model="settingsForm.access_token"
                                type="password"
                                autocomplete="new-password"
                                :placeholder="
                                    props.connection.has_token
                                        ? 'A token is saved — leave blank to keep it'
                                        : 'Paste your Meta access token'
                                "
                            />
                            <p class="text-sm text-muted-foreground">
                                Stored encrypted. Create a permanent token in
                                Meta Business Settings → WhatsApp → API setup,
                                following the
                                <a
                                    href="/docs#whatsapp-setup"
                                    class="font-medium text-foreground underline underline-offset-4"
                                >
                                    step-by-step setup guide
                                </a>
                                .
                            </p>
                            <InputError
                                :message="settingsForm.errors.access_token"
                            />
                        </div>

                        <label
                            v-if="props.connection.has_token"
                            class="flex items-center gap-2 text-sm"
                        >
                            <input
                                v-model="settingsForm.remove_token"
                                type="checkbox"
                                class="size-4 rounded border-input"
                            />
                            Remove the saved token
                        </label>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <label
                                class="flex items-start gap-3 rounded-lg border p-4"
                            >
                                <input
                                    v-model="settingsForm.order_updates"
                                    type="checkbox"
                                    class="mt-0.5 size-4 rounded border-input"
                                />
                                <span class="text-sm">
                                    Order updates
                                    <span class="block text-muted-foreground">
                                        Send order received and status messages.
                                    </span>
                                </span>
                            </label>
                            <label
                                class="flex items-start gap-3 rounded-lg border p-4"
                            >
                                <input
                                    v-model="settingsForm.reservation_updates"
                                    type="checkbox"
                                    class="mt-0.5 size-4 rounded border-input"
                                />
                                <span class="text-sm">
                                    Booking updates
                                    <span class="block text-muted-foreground">
                                        Send booking received, status and
                                        reminders.
                                    </span>
                                </span>
                            </label>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <Button
                                type="submit"
                                :disabled="settingsForm.processing"
                            >
                                <Save class="size-4" />
                                {{
                                    settingsForm.processing
                                        ? 'Saving…'
                                        : 'Save settings'
                                }}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                :disabled="!props.connection.has_token"
                                @click="testConnection"
                            >
                                <RefreshCw class="size-4" />
                                Test connection
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>

            <div class="space-y-4">
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Webhook</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <p class="text-sm text-muted-foreground">
                            Add this callback URL in Meta → WhatsApp →
                            Configuration, then subscribe to the
                            <code class="text-xs">messages</code> field.
                        </p>
                        <div class="flex items-center gap-2">
                            <code
                                class="min-w-0 flex-1 truncate rounded-md border bg-muted/40 px-3 py-2 text-xs"
                            >
                                {{ props.connection.webhook_url }}
                            </code>
                            <Button
                                size="sm"
                                variant="outline"
                                @click="copyWebhook"
                            >
                                {{ copied ? 'Copied' : 'Copy' }}
                            </Button>
                        </div>
                        <div class="space-y-2">
                            <p class="text-sm text-muted-foreground">
                                Verify token — paste this exact value into the
                                Meta Verify token field:
                            </p>
                            <div
                                v-if="props.connection.verify_token"
                                class="flex items-center gap-2"
                            >
                                <code
                                    class="min-w-0 flex-1 truncate rounded-md border bg-muted/40 px-3 py-2 text-xs"
                                >
                                    {{ props.connection.verify_token }}
                                </code>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    @click="copyVerifyToken"
                                >
                                    {{
                                        copiedVerifyToken ? 'Copied' : 'Copy'
                                    }}
                                </Button>
                            </div>
                            <code
                                v-else
                                class="block truncate rounded-md border border-dashed bg-muted/20 px-3 py-2 text-xs text-muted-foreground"
                            >
                                No verify token saved yet — add one in Admin
                                → Settings → WhatsApp.
                            </code>
                        </div>
                        <p class="text-sm text-muted-foreground">
                            The app secret is managed by an administrator in
                            Admin → Settings → WhatsApp.
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="text-base"
                            >Connection details</CardTitle
                        >
                    </CardHeader>
                    <CardContent class="space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <span class="text-muted-foreground">Platform</span>
                            <span>{{
                                props.connection.platform_enabled
                                    ? 'Enabled'
                                    : 'Disabled'
                            }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-muted-foreground">Page</span>
                            <span>{{
                                props.connection.enabled
                                    ? 'Enabled'
                                    : 'Disabled'
                            }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-muted-foreground">Token</span>
                            <span>{{
                                props.connection.has_token ? 'Saved' : 'Missing'
                            }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-muted-foreground"
                                >API version</span
                            >
                            <span>{{ props.connection.api_version }}</span>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Need a number?</CardTitle>
                    </CardHeader>
                    <CardContent
                        class="space-y-2 text-sm text-muted-foreground"
                    >
                        <p>
                            Use a phone number that is not already on the
                            WhatsApp app, or migrate it to the Cloud API in Meta
                            Business Settings.
                        </p>
                        <p>
                            Meta gives test numbers for development before you
                            connect a real business number.
                        </p>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
