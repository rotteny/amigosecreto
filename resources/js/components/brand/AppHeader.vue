<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Menu, X } from '@lucide/vue';
import { ref } from 'vue';
import BrandLogo from '@/components/brand/BrandLogo.vue';
import UserBadge from '@/components/brand/UserBadge.vue';
import { urls } from '@/lib/urls';

defineProps<{ userName?: string }>();

const menuOpen = ref(false);

const linkClass =
    'flex min-h-11 items-center px-4 text-sm font-medium text-ink-muted no-underline hover:text-brand-dark';
</script>

<template>
    <header class="border-b border-line-faint bg-white">
        <div
            class="flex items-center justify-between gap-4 px-5 py-2 sm:px-[clamp(20px,5vw,80px)] sm:py-4"
        >
            <BrandLogo />

            <div class="flex items-center gap-3">
                <UserBadge v-if="userName" :name="userName" />

                <nav
                    aria-label="Principal"
                    class="hidden items-center gap-2 sm:flex"
                >
                    <Link :href="urls.myGroups()" :class="linkClass">
                        Meus grupos
                    </Link>
                    <Link
                        :href="urls.join()"
                        class="flex min-h-11 items-center rounded-full border border-rose-line px-[18px] text-sm font-semibold text-brand-dark no-underline hover:bg-rose"
                    >
                        Entrar com código
                    </Link>
                </nav>

                <button
                    type="button"
                    class="grid size-11 place-items-center rounded-lg text-ink hover:bg-cream sm:hidden"
                    :aria-expanded="menuOpen"
                    aria-controls="menu-mobile"
                    :aria-label="menuOpen ? 'Fechar menu' : 'Abrir menu'"
                    @click="menuOpen = !menuOpen"
                >
                    <X v-if="menuOpen" class="size-[22px]" />
                    <Menu v-else class="size-[22px]" />
                </button>
            </div>
        </div>

        <nav
            v-if="menuOpen"
            id="menu-mobile"
            aria-label="Principal"
            class="flex flex-col border-t border-line-faint px-3 py-2 sm:hidden"
        >
            <Link :href="urls.myGroups()" :class="linkClass">Meus grupos</Link>
            <Link :href="urls.join()" :class="linkClass"
                >Entrar com código</Link
            >
            <Link :href="urls.home()" :class="linkClass">Criar um grupo</Link>
        </nav>
    </header>
</template>
