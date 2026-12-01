<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Play, Plus, RotateCcw, Save, Trash2, Zap } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type FlowOption = {
    label: string;
    next: number;
};

type FlowStep = {
    message: string;
    options: FlowOption[];
};

type Flow = {
    id: number;
    name: string;
    trigger: string;
    keywords: string | null;
    is_active: boolean;
    steps: FlowStep[];
};

type FlowStat = {
    starts: number;
    completed: number;
    failed: number;
    completion_rate: number;
};

type SimulationTurn = {
    step: number | null;
    message: string | null;
    answer: string | null;
    options: { label: string; next: number }[];
    matched: boolean;
};

type Simulation = {
    trigger_matches: boolean;
    transcript: SimulationTurn[];
    warnings: string[];
};

const props = defineProps<{
    platform: 'facebook' | 'instagram' | 'twitter';
    triggers: Record<string, string>;
    flows: Flow[];
    stats?: Record<number, FlowStat>;
}>();

const MAX_STEPS = 10;
const MAX_OPTIONS = 6;

const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    trigger: Object.keys(props.triggers)[0] ?? 'keyword',
    keywords: '',
    is_active: true,
    steps: [{ message: '', options: [] }] as FlowStep[],
});

function path(suffix: string): string {
    return `/${props.platform}${suffix}`;
}

function blankStep(): FlowStep {
    return { message: '', options: [] };
}

function resetForm(): void {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    form.name = '';
    form.trigger = Object.keys(props.triggers)[0] ?? 'keyword';
    form.keywords = '';
    form.is_active = true;
    form.steps = [blankStep()];
}

function edit(flow: Flow): void {
    editingId.value = flow.id;
    form.clearErrors();
    form.name = flow.name;
    form.trigger = flow.trigger;
    form.keywords = flow.keywords ?? '';
    form.is_active = flow.is_active;
    form.steps = flow.steps.map((step) => ({
        message: step.message,
        options: (step.options ?? []).map((option) => ({ ...option })),
    }));
}

function addStep(): void {
    if (form.steps.length >= MAX_STEPS) {
        return;
    }

    form.steps.push(blankStep());
}

function removeStep(index: number): void {
    if (form.steps.length === 1) {
        return;
    }

    form.steps.splice(index, 1);

    form.steps.forEach((step, stepIndex) => {
        step.options = step.options
            .filter((option) => option.next !== index)
            .map((option) => ({
                ...option,
                next: option.next > index ? option.next - 1 : option.next,
            }))
            .filter((option) => option.next > stepIndex && option.next < form.steps.length);
    });
}

function addOption(index: number): void {
    const step = form.steps[index];

    if (!step || step.options.length >= MAX_OPTIONS) {
        return;
    }

    step.options.push({ label: '', next: index + 1 });
}

function removeOption(index: number, optionIndex: number): void {
    form.steps[index]?.options.splice(optionIndex, 1);
}

function laterSteps(index: number): number[] {
    return form.steps.map((_, stepIndex) => stepIndex).filter((stepIndex) => stepIndex > index);
}

function save(): void {
    const options = { preserveScroll: true, onSuccess: () => resetForm() };

    if (editingId.value === null) {
        form.post(path('/automations/flows'), options);

        return;
    }

    form.patch(path(`/automations/flows/${editingId.value}`), options);
}

function toggle(flow: Flow): void {
    router.patch(
        path(`/automations/flows/${flow.id}`),
        {
            name: flow.name,
            trigger: flow.trigger,
            keywords: flow.keywords ?? '',
            is_active: !flow.is_active,
            steps: flow.steps,
        },
        { preserveScroll: true },
    );
}

function destroy(flow: Flow): void {
    if (!confirm(`Delete the flow "${flow.name}"?`)) {
        return;
    }

    router.delete(path(`/automations/flows/${flow.id}`), {
        preserveScroll: true,
        onSuccess: () => {
            if (editingId.value === flow.id) {
                resetForm();
            }
        },
    });
}

function triggerLabel(value: string): string {
    return props.triggers[value] ?? value;
}

const simulated = ref<Simulation | null>(null);
const simMessage = ref('');
const simAnswers = ref<string[]>([]);
const simLoading = ref(false);

const lastOptions = computed(() => {
    const turns = simulated.value?.transcript ?? [];
    const last = turns[turns.length - 1];

    return last?.matched ? last.options : [];
});

function runSimulation(): void {
    void simulate();
}

function answer(label: string): void {
    simAnswers.value = [...simAnswers.value, label];
    void simulate();
}

function resetSimulation(): void {
    simulated.value = null;
    simAnswers.value = [];
    simMessage.value = '';
}

async function simulate(): Promise<void> {
    if (editingId.value === null) {
        return;
    }

    simLoading.value = true;

    try {
        const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
        const response = await fetch(
            path(`/automations/flows/${editingId.value}/simulate`),
            {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': match
                        ? decodeURIComponent(match[1])
                        : '',
                },
                body: JSON.stringify({
                    message: simMessage.value,
                    answers: simAnswers.value,
                }),
            },
        );

        if (response.ok) {
            simulated.value = (await response.json()) as Simulation;
        }
    } finally {
        simLoading.value = false;
    }
}

function statFor(id: number): FlowStat | null {
    return props.stats?.[id] ?? null;
}
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle class="flex items-center gap-2 text-base">
                <Zap class="size-4" />
                Flow builder
            </CardTitle>
            <p class="text-sm text-muted-foreground">
                Chain messages into a conversation. Each step can offer options
                that move the customer to a later step.
                {{
                    props.platform === 'twitter'
                        ? 'Mention flows send their first step as a reply, in 280 characters.'
                        : 'Comment flows send their first step as a reply; message flows continue in the DM.'
                }}
            </p>
        </CardHeader>
        <CardContent class="grid items-start gap-4 lg:grid-cols-2">
            <div class="space-y-3">
                <p
                    v-if="props.flows.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    No flows yet. Build one on the right.
                </p>

                <div
                    v-for="flow in props.flows"
                    :key="flow.id"
                    class="space-y-2 rounded-lg border p-4"
                >
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-medium">{{ flow.name }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ triggerLabel(flow.trigger) }}
                                <template v-if="flow.keywords">
                                    · {{ flow.keywords }}
                                </template>
                            </p>
                            <p class="text-xs text-muted-foreground">
                                <template v-if="statFor(flow.id)">
                                    {{ statFor(flow.id)?.starts }} starts ·
                                    {{ statFor(flow.id)?.completion_rate }}%
                                    completed
                                    <template v-if="statFor(flow.id)?.failed">
                                        · {{ statFor(flow.id)?.failed }} failed
                                    </template>
                                </template>
                                <template v-else>
                                    No runs in the last 30 days
                                </template>
                            </p>
                        </div>
                        <button
                            type="button"
                            class="rounded-full px-2 py-0.5 text-xs font-medium"
                            :class="
                                flow.is_active
                                    ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                                    : 'bg-muted text-muted-foreground'
                            "
                            @click="toggle(flow)"
                        >
                            {{ flow.is_active ? 'On' : 'Off' }}
                        </button>
                    </div>

                    <ol class="space-y-1 text-sm text-muted-foreground">
                        <li
                            v-for="(step, index) in flow.steps"
                            :key="index"
                            class="truncate"
                        >
                            <span class="text-xs font-medium text-foreground"
                                >{{ index + 1 }}.</span
                            >
                            {{ step.message }}
                            <span
                                v-if="step.options?.length"
                                class="text-xs text-muted-foreground"
                            >
                                ({{ step.options?.length }} option{{
                                    (step.options?.length ?? 0) > 1 ? 's' : ''
                                }})
                            </span>
                        </li>
                    </ol>

                    <div class="flex flex-wrap gap-2">
                        <Button size="sm" variant="outline" @click="edit(flow)">
                            Edit
                        </Button>
                        <Button
                            size="sm"
                            variant="outline"
                            @click="destroy(flow)"
                        >
                            <Trash2 class="size-4" />
                            Delete
                        </Button>
                    </div>
                </div>
            </div>

            <form class="space-y-4" @submit.prevent="save">
                <p class="text-sm font-medium">
                    {{ editingId === null ? 'New flow' : 'Editing flow' }}
                </p>

                <div class="grid gap-2">
                    <Label :for="`${props.platform}-flow-name`">Flow name</Label>
                    <Input
                        :id="`${props.platform}-flow-name`"
                        v-model="form.name"
                        maxlength="80"
                        placeholder="Booking questions"
                        required
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label :for="`${props.platform}-flow-trigger`">
                        Starts when
                    </Label>
                    <select
                        :id="`${props.platform}-flow-trigger`"
                        v-model="form.trigger"
                        class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option
                            v-for="(label, value) in props.triggers"
                            :key="value"
                            :value="value"
                        >
                            {{ label }}
                        </option>
                    </select>
                    <InputError :message="form.errors.trigger" />
                </div>

                <div v-if="form.trigger === 'keyword'" class="grid gap-2">
                    <Label :for="`${props.platform}-flow-keywords`">
                        Keywords
                    </Label>
                    <Input
                        :id="`${props.platform}-flow-keywords`"
                        v-model="form.keywords"
                        maxlength="500"
                        placeholder="book, table, reserve"
                        required
                    />
                    <InputError :message="form.errors.keywords" />
                </div>

                <div class="space-y-3">
                    <div
                        v-for="(step, index) in form.steps"
                        :key="index"
                        class="space-y-3 rounded-lg border p-4"
                    >
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium">Step {{ index + 1 }}</p>
                            <Button
                                v-if="form.steps.length > 1"
                                type="button"
                                size="sm"
                                variant="ghost"
                                @click="removeStep(index)"
                            >
                                <Trash2 class="size-4" />
                                Remove
                            </Button>
                        </div>

                        <div class="grid gap-2">
                            <Label :for="`${props.platform}-step-${index}`">
                                Message
                            </Label>
                            <textarea
                                :id="`${props.platform}-step-${index}`"
                                v-model="step.message"
                                rows="3"
                                maxlength="1000"
                                class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                placeholder="Hi {customer}, how can we help?"
                                required
                            />
                        </div>

                        <div
                            v-if="index < form.steps.length - 1"
                            class="space-y-2"
                        >
                            <p class="text-xs font-medium text-muted-foreground">
                                Options the customer can reply with
                            </p>

                            <div
                                v-for="(option, optionIndex) in step.options"
                                :key="optionIndex"
                                class="flex flex-wrap items-end gap-2"
                            >
                                <div class="grid flex-1 gap-1">
                                    <Input
                                        v-model="option.label"
                                        maxlength="60"
                                        placeholder="See the menu"
                                    />
                                </div>
                                <select
                                    v-model.number="option.next"
                                    class="h-9 rounded-md border border-input bg-transparent px-2 text-sm"
                                >
                                    <option
                                        v-for="target in laterSteps(index)"
                                        :key="target"
                                        :value="target"
                                    >
                                        Go to step {{ target + 1 }}
                                    </option>
                                </select>
                                <Button
                                    type="button"
                                    size="icon"
                                    variant="ghost"
                                    @click="removeOption(index, optionIndex)"
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>

                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                :disabled="step.options.length >= 6"
                                @click="addOption(index)"
                            >
                                <Plus class="size-4" />
                                Add option
                            </Button>
                        </div>
                        <p v-else class="text-xs text-muted-foreground">
                            Last step: the flow ends after this message.
                        </p>
                    </div>

                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        :disabled="form.steps.length >= 10"
                        @click="addStep"
                    >
                        <Plus class="size-4" />
                        Add step
                    </Button>
                </div>

                <div
                    v-if="editingId !== null"
                    class="space-y-3 rounded-lg border border-dashed p-4"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-sm font-medium">Test this flow</p>
                            <p class="text-xs text-muted-foreground">
                                Runs the saved version. Nothing is sent to a
                                customer.
                            </p>
                        </div>
                        <Button
                            v-if="simulated"
                            type="button"
                            size="sm"
                            variant="ghost"
                            @click="resetSimulation"
                        >
                            <RotateCcw class="size-4" />
                            Reset
                        </Button>
                    </div>

                    <div class="flex flex-wrap items-end gap-2">
                        <div class="grid flex-1 gap-1">
                            <Label :for="`${props.platform}-sim-message`">
                                First message
                            </Label>
                            <Input
                                :id="`${props.platform}-sim-message`"
                                v-model="simMessage"
                                maxlength="500"
                                placeholder="menu"
                            />
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="simLoading"
                            @click="runSimulation"
                        >
                            <Play class="size-4" />
                            Run
                        </Button>
                    </div>

                    <p
                        v-if="simulated && !simulated.trigger_matches"
                        class="rounded-md bg-amber-500/10 px-3 py-2 text-xs text-amber-700 dark:text-amber-300"
                    >
                        That message does not match this flow's trigger, so
                        nothing would be sent.
                    </p>

                    <ul v-if="simulated" class="space-y-2">
                        <li
                            v-for="(turn, index) in simulated.transcript"
                            :key="index"
                            class="space-y-1 text-sm"
                        >
                            <p
                                v-if="turn.answer"
                                class="text-xs text-muted-foreground"
                            >
                                Customer: {{ turn.answer }}
                            </p>
                            <p
                                v-if="turn.message"
                                class="rounded-md bg-muted px-3 py-2"
                            >
                                {{ turn.message }}
                            </p>
                            <p
                                v-else
                                class="rounded-md bg-amber-500/10 px-3 py-2 text-xs text-amber-700 dark:text-amber-300"
                            >
                                No option matches "{{ turn.answer }}", so the
                                flow hands over to the keyword rules.
                            </p>
                        </li>
                    </ul>

                    <div v-if="lastOptions.length" class="flex flex-wrap gap-2">
                        <Button
                            v-for="option in lastOptions"
                            :key="`${option.label}-${option.next}`"
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="answer(option.label)"
                        >
                            {{ option.label }}
                        </Button>
                    </div>

                    <ul
                        v-if="simulated?.warnings.length"
                        class="space-y-1 text-xs text-amber-700 dark:text-amber-300"
                    >
                        <li
                            v-for="warning in simulated.warnings"
                            :key="warning"
                        >
                            • {{ warning }}
                        </li>
                    </ul>
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="size-4 rounded border-input"
                    />
                    Flow is on
                </label>

                <div class="flex flex-wrap gap-2">
                    <Button type="submit" :disabled="form.processing">
                        <Save class="size-4" />
                        {{ editingId === null ? 'Save flow' : 'Update flow' }}
                    </Button>
                    <Button
                        v-if="editingId !== null"
                        type="button"
                        variant="outline"
                        @click="resetForm"
                    >
                        Cancel
                    </Button>
                </div>
            </form>
        </CardContent>
    </Card>
</template>
