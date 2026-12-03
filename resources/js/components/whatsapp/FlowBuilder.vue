<script setup lang="ts">
import { ArrowDown, ArrowUp, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type StepType =
    | 'message'
    | 'delay'
    | 'tag'
    | 'condition'
    | 'assign'
    | 'webhook'
    | 'subflow'
    | 'form'
    | 'appointment';

type FlowStep = {
    id: string;
    type: StepType;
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

const props = withDefaults(
    defineProps<{
        steps: FlowStep[];
        flows?: Array<{ id: number; name: string }>;
    }>(),
    { flows: () => [] },
);

const emit = defineEmits<{
    (event: 'update:steps', steps: FlowStep[]): void;
}>();

function stepId(): string {
    return `n${Math.random().toString(36).slice(2, 8)}`;
}

function blankStep(type: StepType): FlowStep {
    switch (type) {
        case 'delay':
            return { id: stepId(), type, minutes: 60 };
        case 'tag':
            return { id: stepId(), type, name: '' };
        case 'condition':
            return {
                id: stepId(),
                type,
                field: 'message',
                value: '',
                when_matched: 'end',
                when_not: '',
            };
        case 'assign':
            return { id: stepId(), type, variable: '', value: '' };
        case 'webhook':
            return { id: stepId(), type, url: '', payload: '' };
        case 'subflow':
            return { id: stepId(), type, flow_id: 0 };
        case 'form':
            return { id: stepId(), type, body: '', variable: '' };
        case 'appointment':
            return { id: stepId(), type, body: '', name: 'appointment' };
        default:
            return { id: stepId(), type: 'message', body: '' };
    }
}

function commit(steps: FlowStep[]): void {
    emit('update:steps', steps);
}

function addStep(type: StepType): void {
    commit([...props.steps, blankStep(type)]);
}

function removeStep(index: number): void {
    commit(props.steps.filter((_, position) => position !== index));
}

function moveStep(index: number, direction: -1 | 1): void {
    const target = index + direction;

    if (target < 0 || target >= props.steps.length) {
        return;
    }

    const next = [...props.steps];
    [next[index], next[target]] = [next[target], next[index]];
    commit(next);
}

function updateStep(index: number, patch: Partial<FlowStep>): void {
    commit(
        props.steps.map((step, position) =>
            position === index ? { ...step, ...patch } : step,
        ),
    );
}

function changeType(index: number, type: StepType): void {
    const current = props.steps[index];

    commit(
        props.steps.map((step, position) =>
            position === index
                ? { ...blankStep(type), id: current?.id ?? stepId() }
                : step,
        ),
    );
}

function summary(step: FlowStep): string {
    switch (step.type) {
        case 'delay':
            return `Wait ${step.minutes ?? 0} min`;
        case 'tag':
            return `Tag \"${step.name || 'contact'}\"`;
        case 'condition':
            return `If ${step.field === 'tag' ? 'tag is' : 'message contains'} \"${step.value || '…'}\"`;
        case 'assign':
            return `Set ${step.variable || 'variable'} to \"${step.value || '…'}\"`;
        case 'webhook':
            return `Call ${step.url ? step.url.replace(/^https?:\/\//, '') : 'a webhook'}`;
        case 'subflow':
            return `Start another flow`;
        case 'form':
            return `Ask and save \"${step.variable || 'the answer'}\"`;
        case 'appointment':
            return `Booking request (tag \"${step.name || 'appointment'}\")`;
        default:
            return `Message: ${(step.body ?? '').slice(0, 48) || 'empty'}`;
    }
}

const targets = computed(() =>
    props.steps.map((step, index) => ({
        id: step.id,
        label: `${index + 1}. ${summary(step)}`,
    })),
);

const typeLabels: Record<StepType, string> = {
    message: 'Send message',
    delay: 'Wait',
    tag: 'Tag contact',
    condition: 'Condition',
    assign: 'Set variable',
    webhook: 'Webhook call',
    subflow: 'Start another flow',
    form: 'Ask and save answer',
    appointment: 'Booking request',
};
</script>

<template>
    <div class="space-y-3">
        <p
            v-if="props.steps.length === 0"
            class="rounded-lg border border-dashed p-3 text-sm text-muted-foreground"
        >
            Add a step to start the flow.
        </p>

        <div
            v-for="(step, index) in props.steps"
            :key="step.id"
            class="space-y-2 rounded-lg border p-3"
        >
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span
                        class="inline-flex size-6 items-center justify-center rounded-full bg-muted text-xs font-medium"
                    >
                        {{ index + 1 }}
                    </span>
                    <select
                        :value="step.type"
                        class="h-8 rounded-md border border-input bg-transparent px-2 text-xs"
                        @change="
                            changeType(
                                index,
                                ($event.target as HTMLSelectElement)
                                    .value as StepType,
                            )
                        "
                    >
                        <option
                            v-for="(label, value) in typeLabels"
                            :key="value"
                            :value="value"
                        >
                            {{ label }}
                        </option>
                    </select>
                </div>
                <div class="flex items-center gap-1">
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        :disabled="index === 0"
                        @click="moveStep(index, -1)"
                    >
                        <ArrowUp class="size-4" />
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        :disabled="index === props.steps.length - 1"
                        @click="moveStep(index, 1)"
                    >
                        <ArrowDown class="size-4" />
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        :disabled="props.steps.length === 1"
                        @click="removeStep(index)"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </div>
            </div>

            <textarea
                v-if="step.type === 'message' || step.type === 'form' || step.type === 'appointment'"
                :value="step.body ?? ''"
                rows="2"
                maxlength="1000"
                class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                placeholder="Hi {name}, thanks for reaching out."
                @input="
                    updateStep(index, {
                        body: ($event.target as HTMLTextAreaElement).value,
                    })
                "
            />

            <Input
                v-if="step.type === 'delay'"
                :model-value="step.minutes ?? 60"
                type="number"
                min="1"
                max="10080"
                placeholder="Minutes to wait"
                @update:model-value="
                    (value: string | number) =>
                        updateStep(index, { minutes: Number(value) })
                "
            />

            <Input
                v-if="step.type === 'tag' || step.type === 'appointment'"
                :model-value="step.name ?? ''"
                maxlength="40"
                :placeholder="
                    step.type === 'appointment' ? 'appointment' : 'Tag name'
                "
                @update:model-value="
                    (value: string | number) =>
                        updateStep(index, { name: String(value) })
                "
            />

            <div
                v-if="step.type === 'condition'"
                class="space-y-3"
            >
                <div class="grid gap-2 sm:grid-cols-[8rem_1fr]">
                    <select
                        :value="step.field ?? 'message'"
                        class="h-9 rounded-md border border-input bg-transparent px-2 text-sm"
                        @change="
                            updateStep(index, {
                                field: ($event.target as HTMLSelectElement)
                                    .value as 'message' | 'tag',
                            })
                        "
                    >
                        <option value="message">Message contains</option>
                        <option value="tag">Contact has tag</option>
                    </select>
                    <Input
                        :model-value="step.value ?? ''"
                        maxlength="80"
                        :placeholder="
                            step.field === 'tag' ? 'vip' : 'pricing'
                        "
                        @update:model-value="
                            (value: string | number) =>
                                updateStep(index, { value: String(value) })
                        "
                    />
                </div>
                <p class="text-xs text-muted-foreground">
                    The message is the one that started the flow. A tag is
                    checked on the contact's conversation.
                </p>
                <div class="grid gap-2 sm:grid-cols-2">
                    <label class="grid gap-1 text-xs font-medium">
                        If it matches, go to
                        <select
                            :value="step.when_matched ?? 'end'"
                            class="h-8 rounded-md border border-input bg-transparent px-2 text-xs"
                            @change="
                                updateStep(index, {
                                    when_matched: (
                                        $event.target as HTMLSelectElement
                                    ).value,
                                })
                            "
                        >
                            <option value="end">End the flow</option>
                            <option
                                v-for="target in targets"
                                :key="target.id"
                                :value="target.id"
                            >
                                {{ target.label }}
                            </option>
                        </select>
                    </label>
                    <label class="grid gap-1 text-xs font-medium">
                        Otherwise, go to
                        <select
                            :value="step.when_not ?? ''"
                            class="h-8 rounded-md border border-input bg-transparent px-2 text-xs"
                            @change="
                                updateStep(index, {
                                    when_not: (
                                        $event.target as HTMLSelectElement
                                    ).value,
                                })
                            "
                        >
                            <option value="">Continue to the next step</option>
                            <option value="end">End the flow</option>
                            <option
                                v-for="target in targets"
                                :key="target.id"
                                :value="target.id"
                            >
                                {{ target.label }}
                            </option>
                        </select>
                    </label>
                </div>
            </div>

            <div v-if="step.type === 'assign'" class="grid gap-2 sm:grid-cols-2">
                <Input
                    :model-value="step.variable ?? ''"
                    maxlength="40"
                    placeholder="variable_name"
                    @update:model-value="
                        (value: string | number) =>
                            updateStep(index, { variable: String(value) })
                    "
                />
                <Input
                    :model-value="step.value ?? ''"
                    maxlength="500"
                    placeholder="Value, or {name}"
                    @update:model-value="
                        (value: string | number) =>
                            updateStep(index, { value: String(value) })
                    "
                />
            </div>

            <div v-if="step.type === 'webhook'" class="space-y-2">
                <Input
                    :model-value="step.url ?? ''"
                    maxlength="500"
                    placeholder="api.your-site.com/hooks/lead"
                    @update:model-value="
                        (value: string | number) =>
                            updateStep(index, { url: String(value) })
                    "
                />
                <textarea
                    :value="step.payload ?? ''"
                    rows="2"
                    maxlength="2000"
                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                    placeholder="Optional message sent as {message}"
                    @input="
                        updateStep(index, {
                            payload: ($event.target as HTMLTextAreaElement)
                                .value,
                        })
                    "
                />
            </div>

            <div v-if="step.type === 'subflow'" class="grid gap-2">
                <select
                    :value="step.flow_id ?? 0"
                    class="h-9 rounded-md border border-input bg-transparent px-2 text-sm"
                    @change="
                        updateStep(index, {
                            flow_id: Number(
                                ($event.target as HTMLSelectElement).value,
                            ),
                        })
                    "
                >
                    <option :value="0" disabled>Pick a flow</option>
                    <option
                        v-for="flow in props.flows"
                        :key="flow.id"
                        :value="flow.id"
                    >
                        {{ flow.name }}
                    </option>
                </select>
            </div>

            <Input
                v-if="step.type === 'form'"
                :model-value="step.variable ?? ''"
                maxlength="40"
                placeholder="Save the answer in"
                @update:model-value="
                    (value: string | number) =>
                        updateStep(index, { variable: String(value) })
                "
            />

            <p
                v-if="step.type === 'form'"
                class="text-xs text-muted-foreground"
            >
                The flow pauses after this message. The reply is saved in the
                variable and the next step can use it as
                <span class="font-mono">{name}</span>.
            </p>
            <p
                v-if="step.type === 'appointment'"
                class="text-xs text-muted-foreground"
            >
                Sends the booking message, tags the contact and leaves a note
                on the conversation for your team to confirm.
            </p>
            <p
                v-if="step.type === 'webhook'"
                class="text-xs text-muted-foreground"
            >
                Posts the contact, flow and your message as JSON. A failed call
                is logged and the flow continues.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <Button
                type="button"
                size="sm"
                variant="outline"
                @click="addStep('message')"
            >
                Message
            </Button>
            <Button
                type="button"
                size="sm"
                variant="outline"
                @click="addStep('delay')"
            >
                Wait
            </Button>
            <Button
                type="button"
                size="sm"
                variant="outline"
                @click="addStep('tag')"
            >
                Tag
            </Button>
            <Button
                type="button"
                size="sm"
                variant="outline"
                @click="addStep('condition')"
            >
                Condition
            </Button>
            <Button
                type="button"
                size="sm"
                variant="outline"
                @click="addStep('assign')"
            >
                Set variable
            </Button>
            <Button
                type="button"
                size="sm"
                variant="outline"
                @click="addStep('form')"
            >
                Ask a question
            </Button>
            <Button
                type="button"
                size="sm"
                variant="outline"
                @click="addStep('webhook')"
            >
                Webhook
            </Button>
            <Button
                type="button"
                size="sm"
                variant="outline"
                @click="addStep('subflow')"
            >
                Subflow
            </Button>
            <Button
                type="button"
                size="sm"
                variant="outline"
                @click="addStep('appointment')"
            >
                Booking request
            </Button>
        </div>
    </div>
</template>
