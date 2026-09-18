<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowRight, Copy, ListPlus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface ShoppingListSummary {
    id: number;
    name: string;
    items_count: number;
    open_items_count: number;
}

defineProps<{
    lists: ShoppingListSummary[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Shopping Lists', href: '/shopping-list' }];

const listForm = useForm({
    name: '',
});
const listPendingDelete = ref<ShoppingListSummary | null>(null);
const isDeleteDialogOpen = ref(false);

const createList = () => {
    listForm.post(route('shopping-list.lists.store'), {
        preserveScroll: true,
        onSuccess: () => listForm.reset('name'),
    });
};

const cloneList = (list: ShoppingListSummary) => {
    router.post(
        route('shopping-list.lists.clone', list.id),
        {},
        {
            preserveScroll: true,
        },
    );
};

const deleteList = (list: ShoppingListSummary) => {
    listPendingDelete.value = list;
    isDeleteDialogOpen.value = true;
};

const confirmDeleteList = () => {
    if (!listPendingDelete.value) return;

    router.delete(route('shopping-list.lists.destroy', listPendingDelete.value.id), {
        preserveScroll: true,
        onFinish: () => {
            isDeleteDialogOpen.value = false;
            listPendingDelete.value = null;
        },
    });
};
</script>

<template>
    <Head title="Shopping Lists" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <div class="flex flex-col gap-4 rounded-md border border-sky-400/20 bg-sky-950/20 p-4 shadow-sm lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Shopping Lists</h1>
                    <p class="text-sm text-muted-foreground">{{ lists.length }} saved grocery lists</p>
                </div>

                <form class="grid gap-2 rounded-md border border-teal-400/20 bg-teal-950/20 p-3 sm:grid-cols-[260px_auto]" @submit.prevent="createList">
                    <div class="space-y-2">
                        <Label for="new-list-name">New list</Label>
                        <Input id="new-list-name" v-model="listForm.name" placeholder="Weekend prep" />
                        <InputError :message="listForm.errors.name" />
                    </div>
                    <div class="flex items-end">
                        <Button type="submit" :disabled="listForm.processing" class="bg-teal-500 text-white hover:bg-teal-400">
                            <ListPlus class="mr-2 size-4" />
                            Create
                        </Button>
                    </div>
                </form>
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <Card v-for="shoppingList in lists" :key="shoppingList.id" class="border-sky-400/20 bg-sky-950/10">
                    <CardHeader>
                        <CardTitle>{{ shoppingList.name }}</CardTitle>
                        <CardDescription>
                            <span class="mr-2 inline-flex rounded-md border border-emerald-400/30 bg-emerald-500/10 px-2 py-1 text-xs text-emerald-100">
                                {{ shoppingList.open_items_count }} open
                            </span>
                            <span class="inline-flex rounded-md border border-sky-400/30 bg-sky-500/10 px-2 py-1 text-xs text-sky-100">
                                {{ shoppingList.items_count }} total
                            </span>
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="flex gap-2">
                            <Button as-child class="flex-1 bg-sky-500 text-white hover:bg-sky-400">
                                <Link :href="route('shopping-list.show', shoppingList.id)">
                                    Open
                                    <ArrowRight class="ml-2 size-4" />
                                </Link>
                            </Button>
                        </div>

                        <div class="flex gap-2">
                            <Button class="flex-1 cursor-pointer border-amber-400/30 bg-amber-500/10 text-amber-100 hover:bg-amber-500/20" variant="outline" @click="cloneList(shoppingList)">
                                <Copy class="mr-2 size-4" />
                                Clone list
                            </Button>
                            <Button size="icon" variant="outline" class="cursor-pointer border-red-400/30 bg-red-500/10 text-red-100 hover:bg-red-500/20" @click="deleteList(shoppingList)">
                                <Trash2 class="size-4" />
                                <span class="sr-only">Delete {{ shoppingList.name }}</span>
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <Dialog v-model:open="isDeleteDialogOpen">
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Delete shopping list?</DialogTitle>
                        <DialogDescription>
                            This will permanently delete
                            <span class="font-medium text-foreground">{{ listPendingDelete?.name }}</span>
                            and all of its items.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button variant="outline" @click="isDeleteDialogOpen = false">Cancel</Button>
                        <Button variant="destructive" @click="confirmDeleteList">
                            <Trash2 class="mr-2 size-4" />
                            Delete list
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    </AppLayout>
</template>
