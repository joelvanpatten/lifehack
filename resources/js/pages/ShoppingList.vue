<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Printer, ShoppingCart, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface Vendor {
    id: number;
    name: string;
    slug: string;
    location_name: string | null;
}

interface ShoppingListItem {
    id: number;
    name: string;
    notes: string | null;
    priority: string;
    is_completed: boolean;
    vendor_id: number | null;
    vendor: Vendor | null;
}

const props = defineProps<{
    list: {
        id: number;
        name: string;
        items: ShoppingListItem[];
    };
    vendors: Vendor[];
    priorities: string[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Shopping List', href: '/shopping-list' }];

const form = useForm({
    name: '',
    priority: 'medium',
    vendor_id: '',
    notes: '',
});

const openItems = computed(() => props.list.items.filter((item) => !item.is_completed));
const urgentCount = computed(() => openItems.value.filter((item) => ['urgent', 'high'].includes(item.priority)).length);

const vendorLabel = (vendor: Vendor | null): string => {
    if (!vendor) return 'Unassigned';
    return vendor.location_name ? `${vendor.name} - ${vendor.location_name}` : vendor.name;
};

const vendorCounts = computed(() => {
    const counts = new Map<number | 'unassigned', number>();

    props.vendors.forEach((vendor) => counts.set(vendor.id, 0));
    counts.set('unassigned', 0);

    openItems.value.forEach((item) => {
        const key = item.vendor_id && counts.has(item.vendor_id) ? item.vendor_id : 'unassigned';
        counts.set(key, (counts.get(key) ?? 0) + 1);
    });

    return [
        ...props.vendors.map((vendor) => ({
            key: vendor.id,
            label: vendorLabel(vendor),
            count: counts.get(vendor.id) ?? 0,
        })),
        {
            key: 'unassigned',
            label: 'Unassigned',
            count: counts.get('unassigned') ?? 0,
        },
    ];
});

const priorityClasses = (priority: string): string => {
    const classes: Record<string, string> = {
        urgent: 'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-200',
        high: 'border-orange-200 bg-orange-50 text-orange-700 dark:border-orange-900 dark:bg-orange-950 dark:text-orange-200',
        medium: 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-200',
        low: 'border-zinc-200 bg-zinc-50 text-zinc-700 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200',
    };

    return classes[priority] ?? 'border-zinc-200 bg-zinc-50 text-zinc-700';
};

const submit = () => {
    form.post(route('shopping-list.items.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset('name', 'notes', 'vendor_id'),
    });
};

const updateItem = (item: ShoppingListItem, updates: Partial<ShoppingListItem>) => {
    router.patch(route('shopping-list.items.update', item.id), updates, {
        preserveScroll: true,
    });
};

const deleteItem = (item: ShoppingListItem) => {
    router.delete(route('shopping-list.items.destroy', item.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Shopping List" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Shopping List</h1>
                    <p class="text-sm text-muted-foreground">{{ openItems.length }} open items, {{ urgentCount }} urgent or high priority</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <span
                            v-for="vendor in vendorCounts"
                            :key="vendor.key"
                            class="rounded-md border bg-background px-2 py-1 text-xs font-medium text-muted-foreground"
                        >
                            {{ vendor.label }}: {{ vendor.count }}
                        </span>
                    </div>
                </div>
                <Button as-child variant="outline">
                    <Link :href="route('shopping-list.print')">
                        <Printer class="mr-2 size-4" />
                        Print runs
                    </Link>
                </Button>
            </div>

            <div class="flex flex-wrap gap-2">
                <Button as-child size="sm" variant="outline">
                    <Link :href="route('shopping-list.print')">
                        <Printer class="mr-2 size-4" />
                        All
                    </Link>
                </Button>
                <Button as-child size="sm" variant="outline">
                    <Link :href="route('shopping-list.print', { vendor: 'unassigned' })">
                        <Printer class="mr-2 size-4" />
                        Unassigned
                    </Link>
                </Button>
                <Button v-for="vendor in vendors" :key="vendor.id" as-child size="sm" variant="outline">
                    <Link :href="route('shopping-list.print', { vendor: vendor.slug })">
                        <Printer class="mr-2 size-4" />
                        {{ vendorLabel(vendor) }}
                    </Link>
                </Button>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Add item</CardTitle>
                    <CardDescription>Assign a priority and optional store.</CardDescription>
                </CardHeader>
                <CardContent>
                    <form class="grid gap-4 md:grid-cols-[minmax(0,1.5fr)_160px_220px_minmax(0,1fr)_auto]" @submit.prevent="submit">
                        <div class="space-y-2">
                            <Label for="item-name">Item</Label>
                            <Input id="item-name" v-model="form.name" />
                            <InputError :message="form.errors.name" />
                        </div>
                        <div class="space-y-2">
                            <Label for="item-priority">Priority</Label>
                            <select id="item-priority" v-model="form.priority" class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm">
                                <option v-for="priority in priorities" :key="priority" :value="priority">{{ priority }}</option>
                            </select>
                            <InputError :message="form.errors.priority" />
                        </div>
                        <div class="space-y-2">
                            <Label for="item-vendor">Store</Label>
                            <select id="item-vendor" v-model="form.vendor_id" class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm">
                                <option value="">Unassigned</option>
                                <option v-for="vendor in vendors" :key="vendor.id" :value="vendor.id">{{ vendorLabel(vendor) }}</option>
                            </select>
                            <InputError :message="form.errors.vendor_id" />
                        </div>
                        <div class="space-y-2">
                            <Label for="item-notes">Notes</Label>
                            <Input id="item-notes" v-model="form.notes" />
                            <InputError :message="form.errors.notes" />
                        </div>
                        <div class="flex items-end">
                            <Button type="submit" :disabled="form.processing">
                                <ShoppingCart class="mr-2 size-4" />
                                Add
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{{ list.name }}</CardTitle>
                    <CardDescription>Update priorities, stores, notes, and completion state.</CardDescription>
                </CardHeader>
                <CardContent>
                    <div class="divide-y rounded-md border">
                        <div
                            v-for="item in list.items"
                            :key="item.id"
                            class="grid gap-3 p-4 md:grid-cols-[auto_minmax(0,1fr)_minmax(160px,0.8fr)_140px_200px_auto] md:items-center"
                            :class="{ 'bg-muted/40 text-muted-foreground': item.is_completed }"
                        >
                            <Checkbox :model-value="item.is_completed" @update:model-value="(value) => updateItem(item, { is_completed: Boolean(value) })" />
                            <div class="min-w-0">
                                <div class="font-medium" :class="{ 'line-through': item.is_completed }">{{ item.name }}</div>
                            </div>
                            <div>
                                <Label :for="`item-notes-${item.id}`" class="sr-only">Notes for {{ item.name }}</Label>
                                <Input
                                    :id="`item-notes-${item.id}`"
                                    :value="item.notes ?? ''"
                                    placeholder="Notes"
                                    @change="(event) => updateItem(item, { notes: (event.target as HTMLInputElement).value })"
                                />
                            </div>
                            <select
                                :value="item.priority"
                                class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                @change="(event) => updateItem(item, { priority: (event.target as HTMLSelectElement).value })"
                            >
                                <option v-for="priority in priorities" :key="priority" :value="priority">{{ priority }}</option>
                            </select>
                            <select
                                :value="item.vendor_id ?? ''"
                                class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                @change="(event) => updateItem(item, { vendor_id: (event.target as HTMLSelectElement).value ? Number((event.target as HTMLSelectElement).value) : null })"
                            >
                                <option value="">Unassigned</option>
                                <option v-for="vendor in vendors" :key="vendor.id" :value="vendor.id">{{ vendorLabel(vendor) }}</option>
                            </select>
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-md border px-2 py-1 text-xs font-medium" :class="priorityClasses(item.priority)">{{ item.priority }}</span>
                                <Button size="icon" variant="ghost" @click="deleteItem(item)">
                                    <Trash2 class="size-4" />
                                    <span class="sr-only">Delete {{ item.name }}</span>
                                </Button>
                            </div>
                        </div>
                        <div v-if="list.items.length === 0" class="p-6 text-sm text-muted-foreground">No shopping items yet.</div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
