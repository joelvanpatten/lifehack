<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useFlashMessages } from '@/composables/useFlashMessages';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Copy, Eye, ShoppingCart, Trash2 } from 'lucide-vue-next';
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

const { error } = useFlashMessages();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Shopping Lists', href: '/shopping-list' },
    { title: props.list.name, href: `/shopping-list/lists/${props.list.id}` },
    { title: 'Edit', href: `/shopping-list/lists/${props.list.id}/edit` },
];

const form = useForm({
    name: '',
    priority: '',
    food_group: '',
    storage_type: '',
    diet_macros: [] as string[],
    vendor_id: '',
    notes: '',
});

const bulkForm = useForm({
    item_ids: [] as number[],
    action: '',
    target_list_id: '',
});

const renameForm = useForm({
    name: props.list.name,
});

const selectedIds = ref<number[]>([]);
const bulkTargetListId = ref('');
const filterVendor = ref('all');
const filterFoodGroup = ref('all');
const filterStorageType = ref('all');
const filterDietMacro = ref('all');
const sortMode = ref('default');
const isBulkDeleteDialogOpen = ref(false);
const isRenamingList = ref(false);

watch(
    () => props.list.id,
    () => {
        selectedIds.value = [];
        bulkTargetListId.value = '';
        filterVendor.value = 'all';
        filterFoodGroup.value = 'all';
        filterStorageType.value = 'all';
        filterDietMacro.value = 'all';
        sortMode.value = 'default';
        renameForm.name = props.list.name;
        isRenamingList.value = false;
    },
);

const otherLists = computed(() => props.lists.filter((list) => list.id !== props.list.id));
const selectedCount = computed(() => selectedIds.value.length);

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

const toggleFormDietMacro = (macro: string) => {
    form.diet_macros = form.diet_macros.includes(macro)
        ? form.diet_macros.filter((value) => value !== macro)
        : [...form.diet_macros, macro];
};

const toggleItemDietMacro = (item: ShoppingListItem, macro: string) => {
    const next = item.diet_macros.includes(macro)
        ? item.diet_macros.filter((value) => value !== macro)
        : [...item.diet_macros, macro];

    updateItem(item, { diet_macros: next });
};

const itemAccentClass = (foodGroup: string | null): string => {
    const classes: Record<string, string> = {
        protein: 'border-l-amber-400/70',
        veggie: 'border-l-emerald-400/70',
        grain: 'border-l-yellow-400/70',
        dairy: 'border-l-sky-400/70',
        condiment: 'border-l-orange-400/70',
        spices: 'border-l-rose-400/70',
        other: 'border-l-zinc-400/70',
    };

    return foodGroup ? classes[foodGroup] ?? 'border-l-zinc-600' : 'border-l-zinc-600';
};

const priorityRank = (priority: string | null): number => {
    const rank = props.priorities.indexOf(priority ?? '');
    return rank === -1 ? props.priorities.length : rank;
};

const displayedItems = computed(() => {
    const items = props.list.items.filter((item) => {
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

const allDisplayedSelected = computed(
    () => displayedItems.value.length > 0 && displayedItems.value.every((item) => selectedIds.value.includes(item.id)),
);

const submit = () => {
    form.post(route('shopping-list.items.store', props.list.id), {
        preserveScroll: true,
        onSuccess: () => form.reset('name', 'priority', 'food_group', 'storage_type', 'diet_macros', 'notes', 'vendor_id'),
    });
};

const focusRenameInput = () => {
    nextTick(() => document.getElementById('edit-list-name-input')?.focus());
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

    router.visit(route('shopping-list.edit', Number(listId)));
};

const updateItem = (item: ShoppingListItem, updates: Record<string, any>) => {
    router.patch(route('shopping-list.items.update', item.id), updates, {
        preserveScroll: true,
    });
};

const toggleItemSelection = (item: ShoppingListItem, value: boolean) => {
    selectedIds.value = value ? [...new Set([...selectedIds.value, item.id])] : selectedIds.value.filter((id) => id !== item.id);
};

const toggleDisplayedSelection = (value: boolean) => {
    const visibleIds = displayedItems.value.map((item) => item.id);
    selectedIds.value = value
        ? [...new Set([...selectedIds.value, ...visibleIds])]
        : selectedIds.value.filter((id) => !visibleIds.includes(id));
};

const runBulkAction = (action: 'move' | 'clone' | 'delete') => {
    if (selectedIds.value.length === 0) return;

    if (['move', 'clone'].includes(action) && !bulkTargetListId.value) {
        return;
    }

    bulkForm.item_ids = selectedIds.value;
    bulkForm.action = action;
    bulkForm.target_list_id = action === 'delete' ? '' : bulkTargetListId.value;

    bulkForm.post(route('shopping-list.items.bulk', props.list.id), {
        preserveScroll: true,
        onSuccess: () => {
            selectedIds.value = [];
        },
        onError: (errors) => {
            const firstError = Object.values(errors)[0];
            error(firstError || 'The selected items could not be updated. Please check the selection and try again.', 'Bulk action failed');
        },
    });
};

const requestBulkDelete = () => {
    if (selectedIds.value.length === 0) return;

    isBulkDeleteDialogOpen.value = true;
};

const confirmBulkDelete = () => {
    isBulkDeleteDialogOpen.value = false;
    runBulkAction('delete');
};

const deleteItem = (item: ShoppingListItem) => {
    router.delete(route('shopping-list.items.destroy', item.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="`Edit ${list.name}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <div class="flex flex-col gap-4 rounded-md border border-sky-400/20 bg-sky-950/20 p-4 shadow-sm lg:flex-row lg:items-start lg:justify-between">
                <div class="min-w-0">
                    <Button as-child size="sm" variant="ghost" class="-ml-3 mb-2">
                        <Link :href="route('shopping-list.show', list.id)">
                            <ArrowLeft class="mr-2 size-4" />
                            View list
                        </Link>
                    </Button>
                    <div class="max-w-2xl">
                        <Input
                            v-if="isRenamingList"
                            id="edit-list-name-input"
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
                    <p class="text-sm text-muted-foreground">{{ selectedCount }} selected, {{ list.items.length }} total items</p>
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
                    <Button as-child variant="outline" class="border-sky-400/30 bg-sky-500/10 text-sky-100 hover:bg-sky-500/20">
                        <Link :href="route('shopping-list.show', list.id)">
                            <Eye class="mr-2 size-4" />
                            View mode
                        </Link>
                    </Button>
                </div>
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

            <Card class="border-teal-400/20 bg-teal-950/10">
                <CardHeader>
                    <CardTitle class="text-teal-100">Add item</CardTitle>
                    <CardDescription>Assign food group, storage type, priority, and optional store.</CardDescription>
                </CardHeader>
                <CardContent>
                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="grid gap-4 xl:grid-cols-[minmax(0,1.4fr)_150px_150px_150px_220px_minmax(0,1fr)_auto]">
                            <div class="space-y-2">
                                <Label for="item-name">Item</Label>
                                <Input id="item-name" v-model="form.name" />
                                <InputError :message="form.errors.name" />
                            </div>
                            <div class="space-y-2">
                                <Label for="item-food-group">Food group</Label>
                                <select id="item-food-group" v-model="form.food_group" class="h-9 w-full rounded-md border border-amber-400/20 bg-amber-950/20 px-3 text-sm">
                                    <option value="">Unassigned</option>
                                    <option v-for="group in foodGroups" :key="group" :value="group">{{ formatLabel(group) }}</option>
                                </select>
                                <InputError :message="form.errors.food_group" />
                            </div>
                            <div class="space-y-2">
                                <Label for="item-storage-type">Storage</Label>
                                <select id="item-storage-type" v-model="form.storage_type" class="h-9 w-full rounded-md border border-violet-400/20 bg-violet-950/20 px-3 text-sm">
                                    <option value="">Unassigned</option>
                                    <option v-for="storageType in storageTypes" :key="storageType" :value="storageType">{{ formatLabel(storageType) }}</option>
                                </select>
                                <InputError :message="form.errors.storage_type" />
                            </div>
                            <div class="space-y-2">
                                <Label for="item-priority">Priority</Label>
                                <select id="item-priority" v-model="form.priority" class="h-9 w-full rounded-md border border-orange-400/20 bg-orange-950/20 px-3 text-sm">
                                    <option value="">Unassigned</option>
                                    <option v-for="priority in priorities" :key="priority" :value="priority">{{ priority }}</option>
                                </select>
                                <InputError :message="form.errors.priority" />
                            </div>
                            <div class="space-y-2">
                                <Label for="item-vendor">Store</Label>
                                <select id="item-vendor" v-model="form.vendor_id" class="h-9 w-full rounded-md border border-emerald-400/20 bg-emerald-950/20 px-3 text-sm">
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
                                <Button type="submit" :disabled="form.processing" class="bg-teal-500 text-white hover:bg-teal-400">
                                    <ShoppingCart class="mr-2 size-4" />
                                    Add
                                </Button>
                            </div>
                        </div>
                        <div class="space-y-2">
                            <Label>Diet macros</Label>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="macro in dietMacros"
                                    :key="macro"
                                    type="button"
                                    class="rounded-md border px-2 py-1 text-xs font-medium transition-colors"
                                    :class="form.diet_macros.includes(macro) ? 'border-lime-400/50 bg-lime-500/20 text-lime-100' : 'border-zinc-600 bg-zinc-900/40 text-zinc-300 hover:bg-zinc-800'"
                                    :aria-pressed="form.diet_macros.includes(macro)"
                                    @click="toggleFormDietMacro(macro)"
                                >
                                    {{ formatLabel(macro) }}
                                </button>
                            </div>
                            <InputError :message="form.errors.diet_macros" />
                        </div>
                    </form>
                </CardContent>
            </Card>

            <Card class="border-sky-400/20 bg-gray-800">
                <CardHeader>
                    <div class="flex flex-col gap-4 2xl:flex-row 2xl:items-start 2xl:justify-between">
                        <div>
                            <CardTitle class="text-sky-100">Manage items</CardTitle>
                            <CardDescription>Select rows for bulk move, clone, or delete.</CardDescription>
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-5">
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
                <CardContent class="space-y-4">
                    <div class="flex flex-col gap-2 rounded-md border border-cyan-300/20 bg-cyan-950/20 p-3 lg:flex-row lg:items-center  bg-zinc-800">
                        <div class="rounded-md border border-cyan-400/30 bg-cyan-500/10 px-2 py-1 text-sm font-medium text-cyan-100">{{ selectedCount }} selected</div>
                        <select
                            v-model="bulkTargetListId"
                            class="h-9 rounded-md border border-cyan-400/20 bg-background px-3 text-sm lg:ml-auto lg:w-72"
                            :disabled="otherLists.length === 0"
                        >
                            <option value="">Choose target list</option>
                            <option v-for="shoppingList in otherLists" :key="shoppingList.id" :value="String(shoppingList.id)">
                                {{ shoppingList.name }}
                            </option>
                        </select>
                        <Button variant="outline" class="border-sky-400/30 bg-sky-500/10 text-sky-100 hover:bg-sky-500/20" :disabled="selectedCount === 0 || !bulkTargetListId" @click="runBulkAction('move')">Move selected</Button>
                        <Button variant="outline" class="border-amber-400/30 bg-amber-500/10 text-amber-100 hover:bg-amber-500/20" :disabled="selectedCount === 0 || !bulkTargetListId" @click="runBulkAction('clone')">
                            <Copy class="mr-2 size-4" />
                            Clone selected
                        </Button>
                        <Button variant="outline" class="border-red-400/30 bg-red-500/10 text-red-100 hover:bg-red-500/20" :disabled="selectedCount === 0" @click="requestBulkDelete">
                            <Trash2 class="mr-2 size-4" />
                            Delete selected
                        </Button>
                    </div>

                    <div class="divide-y divide-sky-400/10 rounded-md border border-cyan-300/20">
                        <div class="grid gap-3 p-4 text-sm font-medium text-sky-100 2xl:grid-cols-[auto_minmax(140px,1fr)_minmax(120px,0.8fr)_130px_130px_minmax(180px,1fr)_120px_170px_56px] 2xl:items-center bg-zinc-800">
                            <Checkbox
                                :model-value="allDisplayedSelected"
                                aria-label="Select all visible items"
                                @update:model-value="(value) => toggleDisplayedSelection(Boolean(value))"
                                class="border-white/50"
                            />
                            <span class="font-bold underline">Item</span>
                            <span class="font-bold underline">Notes</span>
                            <span class="font-bold underline">Food group</span>
                            <span class="font-bold underline">Storage</span>
                            <span class="font-bold underline">Diet macros</span>
                            <span class="font-bold underline">Priority</span>
                            <span class="font-bold underline">Store</span>
                            <span class="sr-only">Delete</span>
                        </div>
                        <div
                            v-for="item in displayedItems"
                            :key="item.id"
                            class="grid gap-3 border-l-2 p-4 transition-colors hover:bg-sky-500/5 2xl:grid-cols-[auto_minmax(140px,1fr)_minmax(120px,0.8fr)_130px_130px_minmax(180px,1fr)_120px_170px_56px] 2xl:items-center bg-zinc-700"
                            :class="itemAccentClass(item.food_group)"
                        >
                            <Checkbox
                                :model-value="selectedIds.includes(item.id)"
                                :aria-label="`Select ${item.name}`"
                                @update:model-value="(value) => toggleItemSelection(item, Boolean(value))"
                                class="border-white/50"
                            />
                            <div class="min-w-0">
                                <div class="font-medium">{{ item.name }}</div>
                                <div v-if="item.is_completed" class="text-xs text-muted-foreground">Completed</div>
                            </div>
                            <div class="min-w-0">
                                <Label :for="`item-notes-${item.id}`" class="sr-only">Notes for {{ item.name }}</Label>
                                <Input
                                    :id="`item-notes-${item.id}`"
                                    :value="item.notes ?? ''"
                                    placeholder="Notes"
                                    @change="(event: Event) => updateItem(item, { notes: (event.target as HTMLInputElement).value })"
                                />
                            </div>
                            <select
                                :value="item.food_group ?? ''"
                                class="h-9 w-full min-w-0 rounded-md border border-zinc-300/30 bg-zinc-950/20 px-3 text-sm"
                                @change="(event: Event) => updateItem(item, { food_group: (event.target as HTMLSelectElement).value || null })"
                            >
                                <option value="">Food group</option>
                                <option v-for="group in foodGroups" :key="group" :value="group">{{ formatLabel(group) }}</option>
                            </select>
                            <select
                                :value="item.storage_type ?? ''"
                                class="h-9 w-full min-w-0 rounded-md border border-zinc-300/30 bg-zinc-950/20 px-3 text-sm"
                                @change="(event: Event) => updateItem(item, { storage_type: (event.target as HTMLSelectElement).value || null })"
                            >
                                <option value="">Storage</option>
                                <option v-for="storageType in storageTypes" :key="storageType" :value="storageType">{{ formatLabel(storageType) }}</option>
                            </select>
                            <div class="flex flex-wrap gap-1">
                                <button
                                    v-for="macro in dietMacros"
                                    :key="macro"
                                    type="button"
                                    class="rounded border px-1.5 py-0.5 text-[11px] font-medium leading-4 transition-colors"
                                    :class="item.diet_macros.includes(macro) ? 'border-lime-400/50 bg-lime-500/20 text-lime-100' : 'border-zinc-600 bg-zinc-900/40 text-zinc-400 hover:bg-zinc-800'"
                                    :aria-pressed="item.diet_macros.includes(macro)"
                                    :aria-label="`${formatLabel(macro)} for ${item.name}`"
                                    @click="toggleItemDietMacro(item, macro)"
                                >
                                    {{ formatLabel(macro) }}
                                </button>
                            </div>
                            <select
                                :value="item.priority ?? ''"
                                class="h-9 w-full min-w-0 rounded-md border  border-zinc-300/30 bg-zinc-950/20 px-3 text-sm"
                                @change="(event: Event) => updateItem(item, { priority: (event.target as HTMLSelectElement).value || null })"
                            >
                                <option value="">Priority</option>
                                <option v-for="priority in priorities" :key="priority" :value="priority">{{ priority }}</option>
                            </select>
                            <select
                                :value="item.vendor_id ?? ''"
                                class="h-9 w-full min-w-0 rounded-md border border-emerald-400/20 bg-emerald-950/20 px-3 text-sm"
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
                            <div class="flex justify-end">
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

            <Dialog v-model:open="isBulkDeleteDialogOpen">
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Delete selected items?</DialogTitle>
                        <DialogDescription>
                            This will permanently delete {{ selectedCount }} selected item(s) from {{ list.name }}.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button variant="outline" @click="isBulkDeleteDialogOpen = false">Cancel</Button>
                        <Button variant="destructive" @click="confirmBulkDelete">
                            <Trash2 class="mr-2 size-4" />
                            Delete items
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    </AppLayout>
</template>
