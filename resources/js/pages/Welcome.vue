<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import repository from '@/routes/repository';
import { Head, useForm } from '@inertiajs/vue3';

defineProps<{
    canRegister: boolean;
}>();

const form = useForm({
    url: '',
});

const exampleRepositories = [
    { name: 'Laravel Framework', url: 'https://github.com/laravel/framework' },
    { name: 'React', url: 'https://github.com/facebook/react' },
    { name: 'Vue.js', url: 'https://github.com/vuejs/core' },
    { name: 'Symfony', url: 'https://github.com/symfony/symfony' },
];

const fillExample = (url: string) => {
    form.url = url;
};

const submit = () => {
    form.post(repository.submit().url, {
        preserveScroll: true,
    });
};
</script>

<template>
    <AppLayout>
        <Head title="GitParade Shields - Generate Badges for Your Repository" />

        <div class="container mx-auto px-4 py-16">
            <div class="mx-auto mb-12 max-w-2xl text-center">
                <h1 class="mb-4 text-4xl font-bold">
                    Generate Beautiful Badges for Your Repository
                </h1>
                <p class="text-xl text-muted-foreground">
                    Enter your GitHub repository URL and get customized
                    shields.io badge suggestions
                </p>
            </div>

            <Card class="mx-auto max-w-xl">
                <CardHeader>
                    <CardTitle>Enter Repository URL</CardTitle>
                    <CardDescription>
                        Paste a GitHub repository URL (e.g.,
                        https://github.com/laravel/framework)
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-4">
                        <div>
                            <Input
                                v-model="form.url"
                                type="url"
                                placeholder="https://github.com/username/repository"
                                :disabled="form.processing"
                                class="w-full"
                            />
                            <p
                                v-if="form.errors.url"
                                class="mt-2 text-sm text-destructive"
                            >
                                {{ form.errors.url }}
                            </p>
                        </div>

                        <Button
                            type="submit"
                            :disabled="form.processing || !form.url"
                            class="w-full"
                        >
                            <template v-if="form.processing">
                                Analyzing repository...
                            </template>
                            <template v-else> Generate Badges </template>
                        </Button>
                    </form>

                    <div class="mt-6">
                        <p
                            class="mb-3 text-center text-sm text-muted-foreground"
                        >
                            Try these examples:
                        </p>
                        <div class="flex flex-wrap justify-center gap-2">
                            <Button
                                v-for="repo in exampleRepositories"
                                :key="repo.url"
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="fillExample(repo.url)"
                                class="text-xs"
                            >
                                {{ repo.name }}
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
