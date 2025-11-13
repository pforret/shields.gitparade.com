<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { home } from '@/routes';
import { Head } from '@inertiajs/vue3';
import { AlertCircle } from 'lucide-vue-next';

defineProps<{
    error: string;
    repository: {
        host: string;
        owner: string;
        name: string;
    };
}>();
</script>

<template>
    <AppLayout>
        <Head title="Repository Error" />

        <div class="container mx-auto px-4 py-16">
            <Card class="mx-auto max-w-lg">
                <CardHeader>
                    <div class="flex items-center gap-2 text-destructive">
                        <AlertCircle class="h-5 w-5" />
                        <CardTitle>Repository Not Found</CardTitle>
                    </div>
                </CardHeader>
                <CardContent>
                    <p class="mb-4">
                        We couldn't fetch information for
                        <strong
                            >{{ repository.owner }}/{{
                                repository.name
                            }}</strong
                        >
                    </p>
                    <p class="mb-4 text-sm text-muted-foreground">
                        {{ error }}
                    </p>
                    <Button as="a" :href="home().url" class="w-full">
                        Try Another Repository
                    </Button>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
