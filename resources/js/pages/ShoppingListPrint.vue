<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from 'lucide-vue-next';

interface PrintItem {
    id: number;
    name: string;
    notes: string | null;
    priority: string | null;
    food_group: string | null;
    storage_type: string | null;
    diet_macros: string[];
}

interface PrintGroup {
    title: string;
    slug: string | null;
    items: PrintItem[];
}

defineProps<{
    title: string;
    list: {
        id: number;
        name: string;
    };
    groups: PrintGroup[];
}>();

const formatLabel = (value: string | null): string => {
    if (!value) return '';

    return value
        .split('_')
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ');
};

const printPage = () => window.print();
</script>

<template>
    <Head :title="title" />

    <main class="min-h-screen bg-white p-6 text-zinc-950 print:p-0">
        <div class="mx-auto max-w-3xl space-y-6">
            <div class="flex items-center justify-between gap-4 print:hidden">
                <Button as-child variant="outline">
                    <Link :href="route('shopping-list.show', list.id)">
                        <ArrowLeft class="mr-2 size-4" />
                        Back
                    </Link>
                </Button>
                <Button @click="printPage">
                    <Printer class="mr-2 size-4" />
                    Print
                </Button>
            </div>

            <header class="border-b pb-4">
                <h1 class="text-3xl font-semibold tracking-tight">{{ title }}</h1>
                <p class="mt-1 text-sm text-zinc-600">{{ list.name }}</p>
            </header>

            <section v-for="group in groups" :key="group.slug ?? 'unassigned'" class="break-inside-avoid space-y-3">
                <h2 class="text-xl font-semibold">{{ group.title }}</h2>
                <ul v-if="group.items.length" class="space-y-2">
                    <li v-for="item in group.items" :key="item.id" class="flex gap-3 border-b pb-2">
                        <span class="mt-1 size-4 rounded-sm border border-zinc-500"></span>
                        <div>
                            <div class="font-medium">
                                {{ item.name }}
                                <span v-if="item.food_group" class="text-xs text-zinc-500 uppercase">{{ formatLabel(item.food_group) }}</span>
                                <span v-if="item.storage_type" class="text-xs text-zinc-500 uppercase">{{ formatLabel(item.storage_type) }}</span>
                                <span v-for="macro in item.diet_macros" :key="macro" class="text-xs text-zinc-500 uppercase">{{ formatLabel(macro) }}</span>
                                <span v-if="item.priority" class="text-xs text-zinc-500 uppercase">{{ item.priority }}</span>
                            </div>
                            <div v-if="item.notes" class="text-sm text-zinc-600">{{ item.notes }}</div>
                        </div>
                    </li>
                </ul>
                <p v-else class="text-sm text-zinc-500">No open items for this run.</p>
            </section>
        </div>
    </main>
</template>
