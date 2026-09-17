<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from 'lucide-vue-next';

interface PrintItem {
    id: number;
    name: string;
    notes: string | null;
    priority: string;
}

interface PrintGroup {
    title: string;
    slug: string | null;
    items: PrintItem[];
}

defineProps<{
    title: string;
    groups: PrintGroup[];
}>();

const printPage = () => window.print();
</script>

<template>
    <Head :title="title" />

    <main class="min-h-screen bg-white p-6 text-zinc-950 print:p-0">
        <div class="mx-auto max-w-3xl space-y-6">
            <div class="flex items-center justify-between gap-4 print:hidden">
                <Button as-child variant="outline">
                    <Link :href="route('shopping-list.index')">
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
            </header>

            <section v-for="group in groups" :key="group.slug ?? 'unassigned'" class="break-inside-avoid space-y-3">
                <h2 class="text-xl font-semibold">{{ group.title }}</h2>
                <ul v-if="group.items.length" class="space-y-2">
                    <li v-for="item in group.items" :key="item.id" class="flex gap-3 border-b pb-2">
                        <span class="mt-1 size-4 rounded-sm border border-zinc-500"></span>
                        <div>
                            <div class="font-medium">{{ item.name }} <span class="text-xs uppercase text-zinc-500">{{ item.priority }}</span></div>
                            <div v-if="item.notes" class="text-sm text-zinc-600">{{ item.notes }}</div>
                        </div>
                    </li>
                </ul>
                <p v-else class="text-sm text-zinc-500">No open items for this run.</p>
            </section>
        </div>
    </main>
</template>
