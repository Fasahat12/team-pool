<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    contributions: {
        type: Array,
        required: true,
    },
});
</script>

<template>
    <Head title="My Contributions" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">
                My Contributions
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white p-6 shadow rounded-lg overflow-x-auto">

                    <p v-if="contributions.length === 0">
                        No contributions found.
                    </p>

                    <table v-else class="w-full text-left">
                        <thead>
                            <tr class="border-b">
                                <th class="p-3">Pool</th>
                                <th class="p-3">Amount</th>
                                <th class="p-3">Date</th>
                                <th class="p-3">Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="(contribution, index) in contributions"
                                :key="index"
                                class="border-b"
                            >
                                <td class="p-3">
                                    {{ contribution.pool_name }}
                                </td>
                                <td class="p-3">
                                    {{ (contribution.amount_cents / 100).toFixed(2) }}
                                </td>
                                <td class="p-3">
                                    {{ contribution.date }}
                                </td>
                                <td class="p-3 capitalize">
                                    {{ contribution.status }}
                                </td>
                            </tr>
                        </tbody>
                    </table>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>