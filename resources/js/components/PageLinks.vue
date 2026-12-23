<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types';

defineProps<{
    page: Paginated<unknown>;
}>();
</script>

<template>
    <nav
        v-if="page.last_page > 1"
        aria-label="Pagination"
        class="flex items-center justify-between gap-4 text-sm"
    >
        <Button v-if="page.prev_page_url" variant="outline" as-child>
            <Link :href="page.prev_page_url">Previous</Link>
        </Button>
        <Button v-else variant="outline" disabled>Previous</Button>

        <span class="text-muted-foreground">
            Page {{ page.current_page }} of {{ page.last_page }}
        </span>

        <Button v-if="page.next_page_url" variant="outline" as-child>
            <Link :href="page.next_page_url">Next</Link>
        </Button>
        <Button v-else variant="outline" disabled>Next</Button>
    </nav>
</template>
