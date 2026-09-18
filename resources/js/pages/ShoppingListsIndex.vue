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
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Shopping Lists</h1>
                    <p class="text-sm text-muted-foreground">{{ lists.length }} saved grocery lists</p>
                </div>

                <form class="grid gap-2 sm:grid-cols-[260px_auto]" @submit.prevent="createList">
                    <div class="space-y-2">
                        <Label for="new-list-name">New list</Label>
                        <Input id="new-list-name" v-model="listForm.name" placeholder="Weekend prep" />
                        <InputError :message="listForm.errors.name" />
                    </div>
                    <div class="flex items-end">
                        <Button type="submit" :disabled="listForm.processing">
                            <ListPlus class="mr-2 size-4" />
                            Create
                        </Button>
                    </div>
                </form>
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <Card v-for="shoppingList in lists" :key="shoppingList.id">
                    <CardHeader>
                        <CardTitle>{{ shoppingList.name }}</CardTitle>
                        <CardDescription>{{ shoppingList.open_items_count }} open, {{ shoppingList.items_count }} total</CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="flex gap-2">
                            <Button as-child class="flex-1">
                                <Link :href="route('shopping-list.show', shoppingList.id)">
                                    Open
                                    <ArrowRight class="ml-2 size-4" />
                                </Link>
                            </Button>
                        </div>

                        <div class="flex gap-2">
                            <Button class="flex-1 cursor-pointer" variant="outline" @click="cloneList(shoppingList)">
                                <Copy class="mr-2 size-4" />
                                Clone list
                            </Button>
                            <Button size="icon" variant="outline" class="cursor-pointer" @click="deleteList(shoppingList)">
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
