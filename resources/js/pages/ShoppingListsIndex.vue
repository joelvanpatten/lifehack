<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowRight, Copy, ListPlus } from 'lucide-vue-next';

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
                            <Button class="flex-1" variant="outline" @click="cloneList(shoppingList)">
                                <Copy class="mr-2 size-4" />
                                Clone list
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
