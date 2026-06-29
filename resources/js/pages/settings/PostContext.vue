<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

type ContextData = {
    brand_name: string | null;
    category: string | null;
    audience: string | null;
    description: string | null;
    bullet_points: string[];
    keywords: string[];
    cta_label: string | null;
    cta_url: string | null;
    extra_context: string | null;
};

const props = defineProps<{
    context: ContextData;
    categories: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Post context', href: '/settings/post-context' },
        ],
    },
});

const form = useForm({
    brand_name: props.context.brand_name ?? '',
    category: props.context.category ?? '',
    audience: props.context.audience ?? '',
    description: props.context.description ?? '',
    bullet_points: [...(props.context.bullet_points ?? [])],
    keywords: [...(props.context.keywords ?? [])],
    cta_label: props.context.cta_label ?? '',
    cta_url: props.context.cta_url ?? '',
    extra_context: props.context.extra_context ?? '',
});

const bulletInput = ref('');
const keywordInput = ref('');

function addBullet(): void {
    const value = bulletInput.value.trim();
    if (!value) return;
    form.bullet_points.push(value);
    bulletInput.value = '';
}

function removeBullet(index: number): void {
    form.bullet_points.splice(index, 1);
}

function addKeyword(): void {
    const value = keywordInput.value.trim();
    if (!value) return;
    form.keywords.push(value);
    keywordInput.value = '';
}

function removeKeyword(index: number): void {
    form.keywords.splice(index, 1);
}

function submit(): void {
    form.patch('/settings/post-context', { preserveScroll: true });
}
</script>

<template>
    <Head title="Post context" />

    <div class="mx-auto max-w-3xl space-y-6 p-4 md:p-6">
        <Heading
            title="Post context"
            description="Tell the AI about your brand, audience, and offer. This powers topic suggestions and generated posts."
        />

        <form @submit.prevent="submit" class="space-y-6">
            <Card>
                <CardHeader>
                    <CardTitle>Brand & audience</CardTitle>
                    <CardDescription>Core context used for every generation run.</CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="space-y-2">
                        <Label for="brand_name">Brand / product name</Label>
                        <Input id="brand_name" v-model="form.brand_name" placeholder="Your brand or product" />
                        <InputError :message="form.errors.brand_name" />
                    </div>

                    <div class="space-y-2">
                        <Label for="category">Category</Label>
                        <select
                            id="category"
                            v-model="form.category"
                            class="border-input bg-background ring-offset-background focus-visible:ring-ring flex h-9 w-full rounded-md border px-3 py-1 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-hidden"
                        >
                            <option value="">Select a category</option>
                            <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
                        </select>
                        <InputError :message="form.errors.category" />
                    </div>

                    <div class="space-y-2">
                        <Label for="audience">Target audience</Label>
                        <Textarea id="audience" v-model="form.audience" rows="2" placeholder="Who are you trying to reach?" />
                        <InputError :message="form.errors.audience" />
                    </div>

                    <div class="space-y-2">
                        <Label for="description">Offer / business description</Label>
                        <Textarea
                            id="description"
                            v-model="form.description"
                            rows="5"
                            placeholder="What you sell, key benefits, transformation you deliver..."
                        />
                        <InputError :message="form.errors.description" />
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Key points & keywords</CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="space-y-2">
                        <Label>Bullet points</Label>
                        <div class="flex gap-2">
                            <Input v-model="bulletInput" placeholder="Add a benefit or hook" @keydown.enter.prevent="addBullet" />
                            <Button type="button" variant="secondary" @click="addBullet">Add</Button>
                        </div>
                        <ul v-if="form.bullet_points.length" class="space-y-1 text-sm">
                            <li v-for="(bullet, i) in form.bullet_points" :key="i" class="flex items-center justify-between rounded-md border px-3 py-2">
                                <span>{{ bullet }}</span>
                                <Button type="button" variant="ghost" size="sm" @click="removeBullet(i)">Remove</Button>
                            </li>
                        </ul>
                    </div>

                    <div class="space-y-2">
                        <Label>Keywords</Label>
                        <div class="flex gap-2">
                            <Input v-model="keywordInput" placeholder="Add a keyword" @keydown.enter.prevent="addKeyword" />
                            <Button type="button" variant="secondary" @click="addKeyword">Add</Button>
                        </div>
                        <div v-if="form.keywords.length" class="flex flex-wrap gap-2">
                            <span
                                v-for="(kw, i) in form.keywords"
                                :key="i"
                                class="inline-flex items-center gap-1 rounded-full border px-3 py-1 text-xs"
                            >
                                {{ kw }}
                                <button type="button" class="text-muted-foreground hover:text-foreground" @click="removeKeyword(i)">×</button>
                            </span>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Default CTA</CardTitle>
                    <CardDescription>Used when creating new posts unless you override per post.</CardDescription>
                </CardHeader>
                <CardContent class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-2">
                        <Label for="cta_label">CTA label</Label>
                        <Input id="cta_label" v-model="form.cta_label" placeholder="Learn more" />
                    </div>
                    <div class="space-y-2">
                        <Label for="cta_url">CTA URL</Label>
                        <Input id="cta_url" v-model="form.cta_url" type="url" placeholder="https://..." />
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Extra AI context</CardTitle>
                    <CardDescription>Optional notes the AI should always consider.</CardDescription>
                </CardHeader>
                <CardContent>
                    <Textarea v-model="form.extra_context" rows="4" placeholder="Tone, angles to avoid, compliance notes..." />
                </CardContent>
            </Card>

            <div class="flex justify-end">
                <Button type="submit" :disabled="form.processing">Save context</Button>
            </div>
        </form>
    </div>
</template>
