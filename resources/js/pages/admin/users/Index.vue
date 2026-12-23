<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ChangeUserRole from '@/components/ChangeUserRole.vue';
import Heading from '@/components/Heading.vue';
import PageLinks from '@/components/PageLinks.vue';
import { Badge } from '@/components/ui/badge';
import { index } from '@/routes/admin/users';
import type { Paginated, UserRole } from '@/types';

type ListedUser = {
    id: number;
    name: string;
    email: string;
    role: UserRole | null;
    verified: boolean;
    joined: string | null;
};

defineProps<{
    users: Paginated<ListedUser>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Users',
                href: index(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Users" />

    <div class="flex flex-col gap-4 p-4">
        <Heading
            title="Users"
            :description="`Registered accounts: ${users.total}`"
        />

        <div
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <table class="w-full text-left text-sm">
                <thead class="border-b text-muted-foreground">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Name</th>
                        <th scope="col" class="px-4 py-3 font-medium">Email</th>
                        <th scope="col" class="px-4 py-3 font-medium">Role</th>
                        <th scope="col" class="px-4 py-3 font-medium">
                            Email verified
                        </th>
                        <th scope="col" class="px-4 py-3 font-medium">
                            Joined
                        </th>
                        <th scope="col" class="px-4 py-3 font-medium">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="user in users.data"
                        :key="user.id"
                        class="border-b last:border-0"
                    >
                        <td class="px-4 py-3 font-medium">{{ user.name }}</td>
                        <td class="px-4 py-3">{{ user.email }}</td>
                        <td class="px-4 py-3">
                            <Badge
                                :variant="
                                    user.role === 'admin'
                                        ? 'default'
                                        : 'secondary'
                                "
                            >
                                {{ user.role ?? 'none' }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">
                            {{ user.verified ? 'Yes' : 'No' }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            {{ user.joined ?? '-' }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span
                                v-if="user.id === $page.props.auth.user.id"
                                class="text-muted-foreground"
                            >
                                You
                            </span>
                            <ChangeUserRole v-else :user="user" />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <PageLinks :page="users" />
    </div>
</template>
