<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import PageLinks from '@/components/PageLinks.vue';
import { index } from '@/routes/admin/role-changes';
import type { Paginated, UserRole } from '@/types';

type RoleChange = {
    id: number;
    actor: string;
    user: string;
    from: UserRole | null;
    to: UserRole;
    changed_at: string | null;
};

defineProps<{
    changes: Paginated<RoleChange>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Role history',
                href: index(),
            },
        ],
    },
});

const formatDate = (value: string | null): string =>
    value ? new Date(value).toLocaleString() : '-';
</script>

<template>
    <Head title="Role history" />

    <div class="flex flex-col gap-4 p-4">
        <Heading
            title="Role history"
            description="Who changed a role, and when"
        />

        <p v-if="changes.total === 0" class="text-sm text-muted-foreground">
            No role changes yet.
        </p>

        <div
            v-else
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <table class="w-full text-left text-sm">
                <thead class="border-b text-muted-foreground">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">When</th>
                        <th scope="col" class="px-4 py-3 font-medium">
                            Changed by
                        </th>
                        <th scope="col" class="px-4 py-3 font-medium">User</th>
                        <th scope="col" class="px-4 py-3 font-medium">From</th>
                        <th scope="col" class="px-4 py-3 font-medium">To</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="change in changes.data"
                        :key="change.id"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-3 whitespace-nowrap">
                            {{ formatDate(change.changed_at) }}
                        </td>
                        <td class="px-4 py-3">{{ change.actor }}</td>
                        <td class="px-4 py-3">{{ change.user }}</td>
                        <td class="px-4 py-3">{{ change.from ?? 'none' }}</td>
                        <td class="px-4 py-3 font-medium">{{ change.to }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <PageLinks :page="changes" />
    </div>
</template>
