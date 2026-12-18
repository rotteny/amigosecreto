<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import CreateGroupForm from '@/components/home/CreateGroupForm.vue';
import FeatureColumns from '@/components/home/FeatureColumns.vue';
import HeroIntro from '@/components/home/HeroIntro.vue';
import JoinByCodeCard from '@/components/home/JoinByCodeCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
</script>

<template>
    <Head title="Amigo Secreto" />

    <AppLayout>
        <div
            class="mx-auto flex w-full max-w-[1200px] flex-wrap items-start gap-[clamp(40px,6vw,96px)] px-5 py-[clamp(32px,7vw,88px)] sm:px-10"
        >
            <div class="flex min-w-0 flex-[1_1_420px] flex-col gap-8">
                <HeroIntro />
                <JoinByCodeCard />
            </div>
            <div class="min-w-0 flex-[1_1_440px]">
                <CreateGroupForm />
            </div>
        </div>
        <FeatureColumns />
    </AppLayout>
</template>
