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
import { ArrowLeft, Copy, Printer, ShoppingCart, Trash2 } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

interface Vendor {
    id: number;
    name: string;
    slug: string;
    location_name: string | null;
}

interface ShoppingListSummary {
    id: number;
    name: string;
    items_count: number;
    open_items_count: number;
}

interface ShoppingListItem {
    id: number;
    name: string;
    notes: string | null;
    priority: string | null;
    shopping_list_item_type: string | null;
    is_completed: boolean;
    vendor_id: number | null;
    vendor: Vendor | null;
}

const props = defineProps<{
    lists: ShoppingListSummary[];
    list: {
        id: number;
        name: string;
        items: ShoppingListItem[];
    };
    vendors: Vendor[];
    priorities: string[];
    itemTypes: string[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Shopping Lists', href: '/shopping-list' },
    { title: props.list.name, href: `/shopping-list/lists/${props.list.id}` },
];

const form = useForm({
    name: '',
    priority: '',
    shopping_list_item_type: '',
    vendor_id: '',
    notes: '',
});

const cloneForm = useForm({
    name: '',
});

const renameForm = useForm({
    name: props.list.name,
});

const transferTargets = ref<Record<number, string>>({});
const filterStatus = ref('open');
const filterVendor = ref('all');
const filterType = ref('all');
const sortMode = ref('default');
const isRenamingList = ref(false);

watch(
    () => props.list.id,
    () => {
        transferTargets.value = {};
        filterStatus.value = 'open';
        filterVendor.value = 'all';
        filterType.value = 'all';
        sortMode.value = 'default';
        renameForm.name = props.list.name;
        isRenamingList.value = false;
    },
);

const openItems = computed(() => props.list.items.filter((item) => !item.is_completed));
const urgentCount = computed(() => openItems.value.filter((item) => ['urgent', 'high'].includes(item.priority ?? '')).length);
const otherLists = computed(() => props.lists.filter((list) => list.id !== props.list.id));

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

const typeCounts = computed(() => {
    const counts = new Map<string, number>();

    props.itemTypes.forEach((type) => counts.set(type, 0));
    counts.set('Unassigned', 0);

    openItems.value.forEach((item) => {
        counts.set(item.shopping_list_item_type ?? 'Unassigned', (counts.get(item.shopping_list_item_type ?? 'Unassigned') ?? 0) + 1);
    });

    return [...counts.entries()].map(([label, count]) => ({ label, count }));
});

const priorityClasses = (priority: string | null): string => {
    const classes: Record<string, string> = {
        urgent: 'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-200',
        high: 'border-orange-200 bg-orange-50 text-orange-700 dark:border-orange-900 dark:bg-orange-950 dark:text-orange-200',
        medium: 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-200',
        low: 'border-zinc-200 bg-zinc-50 text-zinc-700 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200',
    };

    return priority ? classes[priority] : 'border-zinc-200 bg-zinc-50 text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300';
};

const priorityLabel = (priority: string | null): string => priority ?? 'Unassigned';

const priorityRank = (priority: string | null): number => {
    const rank = props.priorities.indexOf(priority ?? '');
    return rank === -1 ? props.priorities.length : rank;
};

const displayedItems = computed(() => {
    const items = props.list.items.filter((item) => {
        if (filterStatus.value === 'open' && item.is_completed) return false;
        if (filterStatus.value === 'completed' && !item.is_completed) return false;
        if (filterVendor.value === 'unassigned' && item.vendor_id !== null) return false;
        if (filterVendor.value !== 'all' && filterVendor.value !== 'unassigned' && item.vendor_id !== Number(filterVendor.value)) return false;
        if (filterType.value === 'unassigned' && item.shopping_list_item_type !== null) return false;
        if (filterType.value !== 'all' && filterType.value !== 'unassigned' && item.shopping_list_item_type !== filterType.value) return false;

        return true;
    });

    return [...items].sort((first, second) => {
        if (sortMode.value === 'name') return first.name.localeCompare(second.name);
        if (sortMode.value === 'priority') return priorityRank(first.priority) - priorityRank(second.priority) || first.name.localeCompare(second.name);
        if (sortMode.value === 'vendor') return vendorLabel(first.vendor).localeCompare(vendorLabel(second.vendor)) || first.name.localeCompare(second.name);
        if (sortMode.value === 'type') {
            return (first.shopping_list_item_type ?? 'Unassigned').localeCompare(second.shopping_list_item_type ?? 'Unassigned') || first.name.localeCompare(second.name);
        }

        return 0;
    });
});

const defaultTransferTarget = (): string => String(otherLists.value[0]?.id ?? '');

const transferTargetFor = (item: ShoppingListItem): string => transferTargets.value[item.id] ?? defaultTransferTarget();

const setTransferTarget = (item: ShoppingListItem, value: string) => {
    transferTargets.value = {
        ...transferTargets.value,
        [item.id]: value,
    };
};

const submit = () => {
    form.post(route('shopping-list.items.store', props.list.id), {
        preserveScroll: true,
        onSuccess: () => form.reset('name', 'priority', 'shopping_list_item_type', 'notes', 'vendor_id'),
    });
};

const cloneList = () => {
    cloneForm.post(route('shopping-list.lists.clone', props.list.id), {
        preserveScroll: true,
        onSuccess: () => cloneForm.reset('name'),
    });
};

const focusRenameInput = () => {
    nextTick(() => document.getElementById('list-name-input')?.focus());
};

const beginRenameList = () => {
    renameForm.name = props.list.name;
    isRenamingList.value = true;
    focusRenameInput();
};

const cancelRenameList = () => {
    renameForm.name = props.list.name;
    renameForm.clearErrors();
    isRenamingList.value = false;
};

const renameList = () => {
    if (renameForm.processing) return;

    const nextName = renameForm.name.trim();

    if (!nextName || nextName === props.list.name) {
        cancelRenameList();
        return;
    }

    renameForm.name = nextName;
    renameForm.patch(route('shopping-list.lists.update', props.list.id), {
        preserveScroll: true,
        onSuccess: () => {
            isRenamingList.value = false;
        },
        onError: focusRenameInput,
    });
};

const switchList = (listId: string) => {
    if (!listId || Number(listId) === props.list.id) return;

    router.visit(route('shopping-list.show', Number(listId)));
};

const updateItem = (item: ShoppingListItem, updates: Partial<ShoppingListItem>) => {
    router.patch(route('shopping-list.items.update', item.id), updates, {
        preserveScroll: true,
    });
};

const transferItem = (item: ShoppingListItem, mode: 'move' | 'clone') => {
    const targetListId = transferTargetFor(item);

    if (!targetListId) return;

    router.post(
        route('shopping-list.items.transfer', item.id),
        {
            target_list_id: Number(targetListId),
            mode,
        },
        {
            preserveScroll: true,
        },
    );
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
            <div class="min-w-0 space-y-6">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0">
                        <Button as-child size="sm" variant="ghost" class="-ml-3 mb-2">
                            <Link :href="route('shopping-list.index')">
                                <ArrowLeft class="mr-2 size-4" />
                                All lists
                            </Link>
                        </Button>
                        <div class="max-w-2xl">
                            <Input
                                v-if="isRenamingList"
                                id="list-name-input"
                                v-model="renameForm.name"
                                class="h-auto border-transparent px-0 py-0 text-2xl font-semibold tracking-tight shadow-none focus-visible:border-input focus-visible:px-2 focus-visible:py-1"
                                aria-label="List name"
                                @blur="renameList"
                                @keydown.enter.prevent="renameList"
                                @keydown.escape.prevent="cancelRenameList"
                            />
                            <button
                                v-else
                                type="button"
                                class="-ml-1 max-w-full rounded-md px-1 text-left text-2xl font-semibold tracking-tight hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                @click="beginRenameList"
                            >
                                <span class="block truncate">{{ list.name }}</span>
                            </button>
                            <InputError :message="renameForm.errors.name" />
                        </div>
                        <p class="text-sm text-muted-foreground">{{ openItems.length }} open items, {{ urgentCount }} urgent or high priority</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <span
                                v-for="vendor in vendorCounts"
                                :key="vendor.key"
                                class="rounded-md border bg-background px-2 py-1 text-xs font-medium text-muted-foreground"
                            >
                                {{ vendor.label }}: {{ vendor.count }}
                            </span>
                            <span
                                v-for="type in typeCounts"
                                :key="type.label"
                                class="rounded-md border bg-background px-2 py-1 text-xs font-medium text-muted-foreground"
                            >
                                {{ type.label }}: {{ type.count }}
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2 sm:min-w-[320px]">
                        <Label for="list-switcher" class="sr-only">Switch list</Label>
                        <select
                            id="list-switcher"
                            :value="String(list.id)"
                            class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                            @change="(event) => switchList((event.target as HTMLSelectElement).value)"
                        >
                            <option v-for="shoppingList in lists" :key="shoppingList.id" :value="String(shoppingList.id)">
                                {{ shoppingList.name }} ({{ shoppingList.open_items_count }} open)
                            </option>
                        </select>

                        <div class="flex flex-col gap-2 sm:flex-row">
                            <form class="flex flex-1 gap-2" @submit.prevent="cloneList">
                                <Input v-model="cloneForm.name" :placeholder="`${list.name} copy`" />
                                <Button type="submit" variant="outline" :disabled="cloneForm.processing">
                                    <Copy class="mr-2 size-4" />
                                    Clone
                                </Button>
                            </form>
                            <Button as-child variant="outline">
                                <Link :href="route('shopping-list.lists.print', list.id)">
                                    <Printer class="mr-2 size-4" />
                                    Print
                                </Link>
                            </Button>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Button as-child size="sm" variant="outline">
                        <Link :href="route('shopping-list.lists.print', list.id)">
                            <Printer class="mr-2 size-4" />
                            All
                        </Link>
                    </Button>
                    <Button as-child size="sm" variant="outline">
                        <Link :href="route('shopping-list.lists.print', { list: list.id, vendor: 'unassigned' })">
                            <Printer class="mr-2 size-4" />
                            Unassigned
                        </Link>
                    </Button>
                    <Button v-for="vendor in vendors" :key="vendor.id" as-child size="sm" variant="outline">
                        <Link :href="route('shopping-list.lists.print', { list: list.id, vendor: vendor.slug })">
                            <Printer class="mr-2 size-4" />
                            {{ vendorLabel(vendor) }}
                        </Link>
                    </Button>
                </div>

                    <Card>
                        <CardHeader>
                            <CardTitle>Add item</CardTitle>
                            <CardDescription>Assign type, priority, and optional store.</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form class="grid gap-4 xl:grid-cols-[minmax(0,1.4fr)_150px_150px_220px_minmax(0,1fr)_auto]" @submit.prevent="submit">
                                <div class="space-y-2">
                                    <Label for="item-name">Item</Label>
                                    <Input id="item-name" v-model="form.name" />
                                    <InputError :message="form.errors.name" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="item-type">Type</Label>
                                    <select
                                        id="item-type"
                                        v-model="form.shopping_list_item_type"
                                        class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                    >
                                        <option value="">Unassigned</option>
                                        <option v-for="type in itemTypes" :key="type" :value="type">{{ type }}</option>
                                    </select>
                                    <InputError :message="form.errors.shopping_list_item_type" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="item-priority">Priority</Label>
                                    <select
                                        id="item-priority"
                                        v-model="form.priority"
                                        class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                    >
                                        <option value="">Unassigned</option>
                                        <option v-for="priority in priorities" :key="priority" :value="priority">{{ priority }}</option>
                                    </select>
                                    <InputError :message="form.errors.priority" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="item-vendor">Store</Label>
                                    <select
                                        id="item-vendor"
                                        v-model="form.vendor_id"
                                        class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                    >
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
                            <div class="flex flex-col gap-4 2xl:flex-row 2xl:items-start 2xl:justify-between">
                                <div>
                                    <CardTitle>Manage items</CardTitle>
                                    <CardDescription>Filter this view, edit fields, or move and copy items between lists.</CardDescription>
                                </div>
                                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                                    <select v-model="filterStatus" class="h-9 rounded-md border border-input bg-background px-3 text-sm">
                                        <option value="open">Open</option>
                                        <option value="completed">Completed</option>
                                        <option value="all">All</option>
                                    </select>
                                    <select v-model="filterVendor" class="h-9 rounded-md border border-input bg-background px-3 text-sm">
                                        <option value="all">All stores</option>
                                        <option value="unassigned">Unassigned store</option>
                                        <option v-for="vendor in vendors" :key="vendor.id" :value="String(vendor.id)">{{ vendorLabel(vendor) }}</option>
                                    </select>
                                    <select v-model="filterType" class="h-9 rounded-md border border-input bg-background px-3 text-sm">
                                        <option value="all">All types</option>
                                        <option value="unassigned">Unassigned type</option>
                                        <option v-for="type in itemTypes" :key="type" :value="type">{{ type }}</option>
                                    </select>
                                    <select v-model="sortMode" class="h-9 rounded-md border border-input bg-background px-3 text-sm">
                                        <option value="default">List order</option>
                                        <option value="name">Name</option>
                                        <option value="priority">Priority</option>
                                        <option value="vendor">Store</option>
                                        <option value="type">Type</option>
                                    </select>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div class="divide-y rounded-md border">
                                <div
                                    v-for="item in displayedItems"
                                    :key="item.id"
                                    class="grid gap-3 p-4 2xl:grid-cols-[auto_minmax(150px,1fr)_minmax(150px,0.9fr)_130px_130px_180px_260px_56px] 2xl:items-center"
                                    :class="{ 'bg-muted/40 text-muted-foreground': item.is_completed }"
                                >
                                    <Checkbox
                                        :model-value="item.is_completed"
                                        @update:model-value="(value) => updateItem(item, { is_completed: Boolean(value) })"
                                    />
                                    <div class="min-w-0">
                                        <div class="font-medium" :class="{ 'line-through': item.is_completed }">{{ item.name }}</div>
                                        <div class="mt-1 flex flex-wrap gap-2 2xl:hidden">
                                            <span class="rounded-md border px-2 py-1 text-xs">{{ item.shopping_list_item_type ?? 'Unassigned type' }}</span>
                                            <span class="rounded-md border px-2 py-1 text-xs" :class="priorityClasses(item.priority)">
                                                {{ priorityLabel(item.priority) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="min-w-0">
                                        <Label :for="`item-notes-${item.id}`" class="sr-only">Notes for {{ item.name }}</Label>
                                        <Input
                                            :id="`item-notes-${item.id}`"
                                            :value="item.notes ?? ''"
                                            placeholder="Notes"
                                            @change="(event) => updateItem(item, { notes: (event.target as HTMLInputElement).value })"
                                        />
                                    </div>
                                    <select
                                        :value="item.shopping_list_item_type ?? ''"
                                        class="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                        @change="
                                            (event) =>
                                                updateItem(item, {
                                                    shopping_list_item_type: (event.target as HTMLSelectElement).value || null,
                                                })
                                        "
                                    >
                                        <option value="">Type</option>
                                        <option v-for="type in itemTypes" :key="type" :value="type">{{ type }}</option>
                                    </select>
                                    <select
                                        :value="item.priority ?? ''"
                                        class="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                        @change="
                                            (event) =>
                                                updateItem(item, {
                                                    priority: (event.target as HTMLSelectElement).value || null,
                                                })
                                        "
                                    >
                                        <option value="">Priority</option>
                                        <option v-for="priority in priorities" :key="priority" :value="priority">{{ priority }}</option>
                                    </select>
                                    <select
                                        :value="item.vendor_id ?? ''"
                                        class="h-9 w-full min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                                        @change="
                                            (event) =>
                                                updateItem(item, {
                                                    vendor_id: (event.target as HTMLSelectElement).value ? Number((event.target as HTMLSelectElement).value) : null,
                                                })
                                        "
                                    >
                                        <option value="">Unassigned store</option>
                                        <option v-for="vendor in vendors" :key="vendor.id" :value="vendor.id">{{ vendorLabel(vendor) }}</option>
                                    </select>
                                    <div class="flex min-w-0 gap-2">
                                        <select
                                            :value="transferTargetFor(item)"
                                            class="h-9 min-w-0 flex-1 rounded-md border border-input bg-background px-3 text-sm"
                                            :disabled="otherLists.length === 0"
                                            @change="(event) => setTransferTarget(item, (event.target as HTMLSelectElement).value)"
                                        >
                                            <option value="">No other lists</option>
                                            <option v-for="shoppingList in otherLists" :key="shoppingList.id" :value="String(shoppingList.id)">
                                                {{ shoppingList.name }}
                                            </option>
                                        </select>
                                        <Button size="sm" variant="outline" :disabled="otherLists.length === 0" @click="transferItem(item, 'move')">Move</Button>
                                        <Button size="sm" variant="outline" :disabled="otherLists.length === 0" @click="transferItem(item, 'clone')">Copy</Button>
                                    </div>
                                    <div class="flex min-w-0 justify-end">
                                        <Button size="icon" variant="ghost" @click="deleteItem(item)">
                                            <Trash2 class="size-4" />
                                            <span class="sr-only">Delete {{ item.name }}</span>
                                        </Button>
                                    </div>
                                </div>
                                <div v-if="displayedItems.length === 0" class="p-6 text-sm text-muted-foreground">No items match this view.</div>
                            </div>
                        </CardContent>
                    </Card>
                </div>
        </div>
    </AppLayout>
</template>
