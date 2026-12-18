<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Edit3, Printer } from 'lucide-vue-next';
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
    food_group: string | null;
    storage_type: string | null;
    diet_macros: string[];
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
    foodGroups: string[];
    storageTypes: string[];
    dietMacros: string[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Shopping Lists', href: '/shopping-list' },
    { title: props.list.name, href: `/shopping-list/lists/${props.list.id}` },
];

const renameForm = useForm({
    name: props.list.name,
});

const filterStatus = ref('open');
const filterVendor = ref('all');
const filterFoodGroup = ref('all');
const filterStorageType = ref('all');
const filterDietMacro = ref('all');
const sortMode = ref('default');
const isRenamingList = ref(false);

watch(
    () => props.list.id,
    () => {
        filterStatus.value = 'open';
        filterVendor.value = 'all';
        filterFoodGroup.value = 'all';
        filterStorageType.value = 'all';
        filterDietMacro.value = 'all';
        sortMode.value = 'default';
        renameForm.name = props.list.name;
        isRenamingList.value = false;
    },
);

const openItems = computed(() => props.list.items.filter((item) => !item.is_completed));
const urgentCount = computed(() => openItems.value.filter((item) => ['urgent', 'high'].includes(item.priority ?? '')).length);

const vendorLabel = (vendor: Vendor | null): string => {
    if (!vendor) return 'Unassigned';
    return vendor.location_name ? `${vendor.name} - ${vendor.location_name}` : vendor.name;
};

const vendorCounts = computed(() => {
    const counts = new Map<number | 'unassigned', number>();

    props.vendors.forEach((vendor) => counts.set(vendor.id, 0));
    counts.set('unassigned', 0);

    props.list.items.forEach((item) => {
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

const foodGroupCount = (group: string): number => props.list.items.filter((item) => item.food_group === group).length;
const proteinCount = computed(() => foodGroupCount('protein'));
const veggieCount = computed(() => foodGroupCount('veggie'));

const formatLabel = (value: string | null): string => {
    if (!value) return 'Unassigned';

    return value
        .split('_')
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ');
};

const foodGroupBadgeClass = (foodGroup: string | null): string => {
    const classes: Record<string, string> = {
        protein: 'border-amber-400/40 bg-amber-400/10 text-amber-200',
        veggie: 'border-emerald-400/40 bg-emerald-400/10 text-emerald-200',
        grain: 'border-yellow-400/40 bg-yellow-400/10 text-yellow-200',
        dairy: 'border-sky-400/40 bg-sky-400/10 text-sky-200',
        condiment: 'border-orange-400/40 bg-orange-400/10 text-orange-200',
        spices: 'border-rose-400/40 bg-rose-400/10 text-rose-200',
        other: 'border-zinc-400/40 bg-zinc-400/10 text-zinc-200',
    };

    return foodGroup ? classes[foodGroup] ?? 'border-zinc-600 bg-zinc-900/60 text-zinc-300' : 'border-zinc-600 bg-zinc-900/60 text-zinc-300';
};

const storageBadgeClass = (storageType: string | null): string => {
    const classes: Record<string, string> = {
        perishable: 'border-lime-400/40 bg-lime-400/10 text-lime-200',
        frozen: 'border-cyan-400/40 bg-cyan-400/10 text-cyan-200',
        shelf_stable: 'border-violet-400/40 bg-violet-400/10 text-violet-200',
    };

    return storageType ? classes[storageType] ?? 'border-zinc-600 bg-zinc-900/60 text-zinc-300' : 'border-zinc-600 bg-zinc-900/60 text-zinc-300';
};

const priorityBadgeClass = (priority: string | null): string => {
    const classes: Record<string, string> = {
        urgent: 'border-red-400/50 bg-red-500/10 text-red-200',
        high: 'border-orange-400/50 bg-orange-500/10 text-orange-200',
        medium: 'border-cyan-400/40 bg-cyan-500/10 text-cyan-200',
        low: 'border-zinc-500/50 bg-zinc-900/60 text-zinc-300',
    };

    return priority ? classes[priority] : 'border-zinc-600 bg-zinc-900/60 text-zinc-300';
};

const statusBadgeClass = (isCompleted: boolean): string =>
    isCompleted ? 'border-zinc-600 bg-zinc-900/60 text-zinc-300' : 'border-emerald-400/40 bg-emerald-500/10 text-emerald-200';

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
        if (filterFoodGroup.value === 'unassigned' && item.food_group !== null) return false;
        if (filterFoodGroup.value !== 'all' && filterFoodGroup.value !== 'unassigned' && item.food_group !== filterFoodGroup.value) return false;
        if (filterStorageType.value === 'unassigned' && item.storage_type !== null) return false;
        if (filterStorageType.value !== 'all' && filterStorageType.value !== 'unassigned' && item.storage_type !== filterStorageType.value) return false;
        if (filterDietMacro.value === 'unassigned' && item.diet_macros.length > 0) return false;
        if (filterDietMacro.value !== 'all' && filterDietMacro.value !== 'unassigned' && !item.diet_macros.includes(filterDietMacro.value)) return false;

        return true;
    });

    return [...items].sort((first, second) => {
        if (sortMode.value === 'name') return first.name.localeCompare(second.name);
        if (sortMode.value === 'priority') return priorityRank(first.priority) - priorityRank(second.priority) || first.name.localeCompare(second.name);
        if (sortMode.value === 'vendor') return vendorLabel(first.vendor).localeCompare(vendorLabel(second.vendor)) || first.name.localeCompare(second.name);
        if (sortMode.value === 'food_group') {
            return formatLabel(first.food_group).localeCompare(formatLabel(second.food_group)) || first.name.localeCompare(second.name);
        }
        if (sortMode.value === 'storage_type') {
            return formatLabel(first.storage_type).localeCompare(formatLabel(second.storage_type)) || first.name.localeCompare(second.name);
        }

        return 0;
    });
});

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
</script>

<template>
    <Head :title="list.name" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <div class="flex flex-col gap-4 rounded-md border border-sky-400/20 bg-sky-950/20 p-4 shadow-sm lg:flex-row lg:items-start lg:justify-between">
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
                    <div class="flex gap-2">
                        <Button as-child variant="outline" class="flex-1">
                            <Link :href="route('shopping-list.edit', list.id)">
                                <Edit3 class="mr-2 size-4" />
                                Edit list
                            </Link>
                        </Button>
                        <Button as-child variant="outline" class="flex-1 border-emerald-400/30 bg-emerald-500/10 text-emerald-100 hover:bg-emerald-500/20">
                            <Link :href="route('shopping-list.lists.print', list.id)">
                                <Printer class="mr-2 size-4" />
                                Print
                            </Link>
                        </Button>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap gap-2 rounded-md border border-emerald-400/20 bg-emerald-950/10 p-3">
                <Button as-child size="sm" variant="outline" class="border-emerald-400/40 bg-emerald-500/10 text-emerald-100 hover:bg-emerald-500/20">
                    <Link :href="route('shopping-list.lists.print', list.id)">
                        <Printer class="mr-2 size-4" />
                        All
                    </Link>
                </Button>
                <Button as-child size="sm" variant="outline" class="border-zinc-500/50 bg-zinc-900/60 text-zinc-200 hover:bg-zinc-800">
                    <Link :href="route('shopping-list.lists.print', { list: list.id, vendor: 'unassigned' })">
                        <Printer class="mr-2 size-4" />
                        Unassigned
                    </Link>
                </Button>
                <Button
                    v-for="vendor in vendors"
                    :key="vendor.id"
                    as-child
                    size="sm"
                    variant="outline"
                    class="border-cyan-400/30 bg-cyan-500/10 text-cyan-100 hover:bg-cyan-500/20"
                >
                    <Link :href="route('shopping-list.lists.print', { list: list.id, vendor: vendor.slug })">
                        <Printer class="mr-2 size-4" />
                        {{ vendorLabel(vendor) }}
                    </Link>
                </Button>
            </div>

            <div class="grid gap-3 xl:grid-cols-[minmax(0,1fr)_auto]">
                <div class="rounded-md border border-emerald-400/20 bg-emerald-950/20 p-3">
                    <div class="mb-2 text-xs font-medium uppercase text-emerald-200">Store totals</div>
                    <div class="flex flex-wrap gap-2">
                        <span
                            v-for="vendor in vendorCounts"
                            :key="vendor.key"
                            class="rounded-md border border-emerald-400/20 bg-emerald-500/10 px-2 py-1 text-xs font-medium text-emerald-100"
                        >
                            {{ vendor.label }}: {{ vendor.count }}
                        </span>
                    </div>
                </div>
                <div class="rounded-md border border-amber-400/20 bg-amber-950/20 p-3">
                    <div class="mb-2 text-xs font-medium uppercase text-amber-200">Meal planning</div>
                    <div class="flex flex-wrap gap-2">
                        <span class="rounded-md border border-amber-400/30 bg-amber-400/10 px-2 py-1 text-xs font-medium text-amber-100">Protein: {{ proteinCount }}</span>
                        <span class="rounded-md border border-emerald-400/30 bg-emerald-400/10 px-2 py-1 text-xs font-medium text-emerald-100">Veggies: {{ veggieCount }}</span>
                    </div>
                </div>
            </div>

            <Card class="border-sky-400/20 bg-sky-950/10">
                <CardHeader>
                    <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                        <div>
                            <CardTitle>Items</CardTitle>
                            <CardDescription>Filter and sort this list without editing it.</CardDescription>
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
                            <select v-model="filterStatus" class="h-9 rounded-md border border-sky-400/20 bg-sky-950/20 px-3 text-sm">
                                <option value="open">Open</option>
                                <option value="completed">Completed</option>
                                <option value="all">All</option>
                            </select>
                            <select v-model="filterVendor" class="h-9 rounded-md border border-emerald-400/20 bg-emerald-950/20 px-3 text-sm">
                                <option value="all">All stores</option>
                                <option value="unassigned">Unassigned store</option>
                                <option v-for="vendor in vendors" :key="vendor.id" :value="String(vendor.id)">{{ vendorLabel(vendor) }}</option>
                            </select>
                            <select v-model="filterFoodGroup" class="h-9 rounded-md border border-amber-400/20 bg-amber-950/20 px-3 text-sm">
                                <option value="all">All food groups</option>
                                <option value="unassigned">Unassigned food group</option>
                                <option v-for="group in foodGroups" :key="group" :value="group">{{ formatLabel(group) }}</option>
                            </select>
                            <select v-model="filterStorageType" class="h-9 rounded-md border border-violet-400/20 bg-violet-950/20 px-3 text-sm">
                                <option value="all">All storage types</option>
                                <option value="unassigned">Unassigned storage</option>
                                <option v-for="storageType in storageTypes" :key="storageType" :value="storageType">{{ formatLabel(storageType) }}</option>
                            </select>
                            <select v-model="filterDietMacro" class="h-9 rounded-md border border-lime-400/20 bg-lime-950/20 px-3 text-sm">
                                <option value="all">All macros</option>
                                <option value="unassigned">No macro tags</option>
                                <option v-for="macro in dietMacros" :key="macro" :value="macro">{{ formatLabel(macro) }}</option>
                            </select>
                            <select v-model="sortMode" class="h-9 rounded-md border border-cyan-400/20 bg-cyan-950/20 px-3 text-sm">
                                <option value="default">List order</option>
                                <option value="name">Name</option>
                                <option value="priority">Priority</option>
                                <option value="vendor">Store</option>
                                <option value="food_group">Food group</option>
                                <option value="storage_type">Storage</option>
                            </select>
                        </div>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="divide-y divide-sky-400/10 rounded-md border border-sky-400/20">
                        <div
                            v-for="item in displayedItems"
                            :key="item.id"
                            class="grid gap-2 p-4 transition-colors hover:bg-sky-500/5 xl:grid-cols-[minmax(0,1fr)_120px_120px_minmax(180px,1fr)_120px_150px_100px] xl:items-center"
                            :class="{ 'bg-muted/40 text-muted-foreground': item.is_completed }"
                        >
                            <div class="min-w-0">
                                <div class="font-medium" :class="{ 'line-through': item.is_completed }">{{ item.name }}</div>
                                <div v-if="item.notes" class="text-sm text-muted-foreground">{{ item.notes }}</div>
                            </div>
                            <span class="w-fit rounded-md border px-2 py-1 text-xs font-medium" :class="foodGroupBadgeClass(item.food_group)">
                                {{ formatLabel(item.food_group) }}
                            </span>
                            <span class="w-fit rounded-md border px-2 py-1 text-xs font-medium" :class="storageBadgeClass(item.storage_type)">
                                {{ formatLabel(item.storage_type) }}
                            </span>
                            <div class="flex flex-wrap gap-1">
                                <span
                                    v-for="macro in item.diet_macros"
                                    :key="macro"
                                    class="w-fit rounded-md border border-lime-400/40 bg-lime-500/10 px-2 py-1 text-xs font-medium text-lime-200"
                                >
                                    {{ formatLabel(macro) }}
                                </span>
                                <span v-if="item.diet_macros.length === 0" class="text-xs text-muted-foreground">No macros</span>
                            </div>
                            <span class="w-fit rounded-md border px-2 py-1 text-xs font-medium" :class="priorityBadgeClass(item.priority)">
                                {{ item.priority ?? 'Unassigned priority' }}
                            </span>
                            <span class="text-sm">{{ vendorLabel(item.vendor) }}</span>
                            <span class="w-fit rounded-md border px-2 py-1 text-xs font-medium" :class="statusBadgeClass(item.is_completed)">
                                {{ item.is_completed ? 'Completed' : 'Open' }}
                            </span>
                        </div>
                        <div v-if="displayedItems.length === 0" class="p-6 text-sm text-muted-foreground">No items match this view.</div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
