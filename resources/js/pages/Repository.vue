<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import { CheckIcon, CopyIcon } from 'lucide-vue-next';
import { ref } from 'vue';

interface Badge {
    id: number;
    type: string;
    label: string;
    shield_url: string;
    markdown: string;
    html: string;
    priority: number;
}

interface Repository {
    id: number;
    host: string;
    owner: string;
    name: string;
    full_name: string;
    primary_language: string | null;
    stars: number;
    forks: number;
    contributors_count: number;
    license: string | null;
    badges: Badge[];
}

defineProps<{
    repository: Repository;
}>();

const copiedBadge = ref<number | null>(null);

const copyToClipboard = async (text: string, badgeId: number) => {
    try {
        await navigator.clipboard.writeText(text);
        copiedBadge.value = badgeId;
        setTimeout(() => {
            copiedBadge.value = null;
        }, 2000);
    } catch (err) {
        console.error('Failed to copy:', err);
    }
};
</script>

<template>
    <AppLayout>
        <Head
            :title="`${repository.owner}/${repository.name} - Badge Suggestions`"
        />

        <div class="container mx-auto px-4 py-8">
            <div class="mb-8">
                <h1 class="mb-2 text-3xl font-bold">
                    {{ repository.owner }} / {{ repository.name }}
                </h1>
                <div class="flex items-center gap-4 text-muted-foreground">
                    <span v-if="repository.primary_language">
                        {{ repository.primary_language }}
                    </span>
                    <span>⭐ {{ repository.stars.toLocaleString() }}</span>
                    <span>🍴 {{ repository.forks.toLocaleString() }}</span>
                    <span v-if="repository.license"
                        >📄 {{ repository.license }}</span
                    >
                </div>
            </div>

            <Card class="mb-8">
                <CardHeader>
                    <CardTitle>Badge Preview</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="flex flex-wrap gap-2">
                        <img
                            v-for="badge in repository.badges"
                            :key="badge.id"
                            :src="badge.shield_url"
                            :alt="badge.label"
                            class="h-5"
                        />
                    </div>
                </CardContent>
            </Card>

            <div class="space-y-2">
                <h2 class="text-2xl font-semibold">Suggested Badges</h2>

                <div
                    v-for="badge in repository.badges"
                    :key="badge.id"
                    class="flex items-center gap-3 rounded-lg border bg-card p-3 text-card-foreground"
                >
                    <img
                        :src="badge.shield_url"
                        :alt="badge.label"
                        class="h-5 flex-shrink-0"
                    />
                    <code
                        class="flex-1 overflow-x-auto rounded bg-muted px-2 py-1 text-xs"
                    >
                        {{ badge.markdown }}
                    </code>
                    <Button
                        variant="outline"
                        size="sm"
                        class="flex-shrink-0"
                        @click="copyToClipboard(badge.markdown, badge.id)"
                    >
                        <CheckIcon
                            v-if="copiedBadge === badge.id"
                            class="h-4 w-4"
                        />
                        <CopyIcon v-else class="h-4 w-4" />
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
