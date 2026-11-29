<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type AdminCoupon = {
    id: number;
    code: string;
    type: string;
    value: number;
    label: string;
    max_uses: number | null;
    used_count: number;
    expires_at: string | null;
    is_active: boolean;
    reason: string | null;
};

const props = defineProps<{
    coupons: AdminCoupon[];
    types: Record<string, string>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin', href: '/admin' },
            { title: 'Coupons', href: '/admin/coupons' },
        ],
    },
});

const editingId = ref<number | null>(null);
const processing = ref(false);

const form = reactive({
    code: '',
    type: 'percent',
    value: '20',
    max_uses: '' as string | number,
    expires_at: '',
    is_active: true,
});

function reset(): void {
    editingId.value = null;
    form.code = '';
    form.type = 'percent';
    form.value = '20';
    form.max_uses = '';
    form.expires_at = '';
    form.is_active = true;
}

function edit(coupon: AdminCoupon): void {
    editingId.value = coupon.id;
    form.code = coupon.code;
    form.type = coupon.type;
    form.value = String(coupon.value);
    form.max_uses = coupon.max_uses ?? '';
    form.expires_at = coupon.expires_at ?? '';
    form.is_active = coupon.is_active;
}

function payload() {
    return {
        code: form.code,
        type: form.type,
        value: form.value,
        max_uses:
            form.max_uses === '' || form.max_uses === null
                ? null
                : Number(form.max_uses),
        expires_at: form.expires_at || null,
        is_active: form.is_active,
    };
}

function save(): void {
    processing.value = true;

    const options = {
        preserveScroll: true,
        onFinish: () => (processing.value = false),
        onSuccess: () => reset(),
    };

    if (editingId.value) {
        router.patch(`/admin/coupons/${editingId.value}`, payload(), options);
    } else {
        router.post('/admin/coupons', payload(), options);
    }
}

function remove(coupon: AdminCoupon): void {
    if (!confirm(`Delete the ${coupon.code} coupon?`)) {
        return;
    }

    router.delete(`/admin/coupons/${coupon.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Coupons" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4">
        <Heading
            title="Coupons"
            description="Discount codes customers can apply on the pricing page before checkout"
        />

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
            <div class="rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead class="text-left text-xs text-muted-foreground uppercase">
                        <tr>
                            <th class="px-4 py-3 font-medium">Code</th>
                            <th class="px-4 py-3 font-medium">Discount</th>
                            <th class="px-4 py-3 font-medium">Uses</th>
                            <th class="px-4 py-3 font-medium">Expires</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="coupon in props.coupons"
                            :key="coupon.id"
                            class="border-t border-sidebar-border/70 dark:border-sidebar-border"
                        >
                            <td class="px-4 py-3 font-mono font-medium">
                                {{ coupon.code }}
                            </td>
                            <td class="px-4 py-3">{{ coupon.label }}</td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ coupon.used_count }}
                                {{ coupon.max_uses === null ? 'used' : `/ ${coupon.max_uses}` }}
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ coupon.expires_at ?? 'No expiry' }}
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    :variant="
                                        coupon.is_active && !coupon.reason
                                            ? 'default'
                                            : 'secondary'
                                    "
                                >
                                    {{
                                        !coupon.is_active
                                            ? 'Paused'
                                            : (coupon.reason ?? 'Active')
                                    }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <Button variant="outline" size="sm" @click="edit(coupon)">
                                        <Pencil class="size-4" />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        class="text-destructive"
                                        @click="remove(coupon)"
                                    >
                                        <Trash2 class="size-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="props.coupons.length === 0">
                            <td colspan="6" class="px-4 py-6 text-center text-muted-foreground">
                                No coupons yet. Create the first one on the right.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Card class="h-fit">
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-base">
                        {{ editingId ? 'Edit coupon' : 'New coupon' }}
                    </CardTitle>
                    <Button v-if="editingId" variant="ghost" size="sm" @click="reset">
                        Cancel
                    </Button>
                </CardHeader>
                <CardContent>
                    <form class="space-y-4" @submit.prevent="save">
                        <div class="grid gap-2">
                            <Label for="coupon-code">Code</Label>
                            <Input
                                id="coupon-code"
                                v-model="form.code"
                                class="font-mono uppercase"
                                placeholder="LAUNCH20"
                                required
                            />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="grid gap-2">
                                <Label for="coupon-type">Type</Label>
                                <select
                                    id="coupon-type"
                                    v-model="form.type"
                                    class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                >
                                    <option
                                        v-for="(label, key) in props.types"
                                        :key="key"
                                        :value="key"
                                    >
                                        {{ label }}
                                    </option>
                                </select>
                            </div>
                            <div class="grid gap-2">
                                <Label for="coupon-value">
                                    {{ form.type === 'percent' ? 'Percent off' : 'Amount off' }}
                                </Label>
                                <Input
                                    id="coupon-value"
                                    v-model="form.value"
                                    type="number"
                                    min="0.01"
                                    step="0.01"
                                    required
                                />
                            </div>
                        </div>
                        <div class="grid gap-2">
                            <Label for="coupon-uses">Maximum uses (blank = unlimited)</Label>
                            <Input
                                id="coupon-uses"
                                v-model="form.max_uses"
                                type="number"
                                min="1"
                                placeholder="Unlimited"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="coupon-expires">Expires on (blank = never)</Label>
                            <Input id="coupon-expires" v-model="form.expires_at" type="date" />
                        </div>
                        <label class="flex items-center gap-2 text-sm">
                            <input
                                v-model="form.is_active"
                                type="checkbox"
                                class="size-4 rounded border-input"
                            />
                            Accept this code at checkout
                        </label>

                        <Button type="submit" class="w-full" :disabled="processing">
                            <Plus class="size-4" />
                            {{ editingId ? 'Save changes' : 'Create coupon' }}
                        </Button>
                    </form>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
