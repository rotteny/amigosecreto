<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { LockKeyhole } from '@lucide/vue';
import { buttonVariants } from '@/components/ui/button';
import { urls } from '@/lib/urls';

defineProps<{ groupName: string; reason: string | null }>();
</script>

<template>
    <div class="flex flex-col items-start gap-4">
        <span
            class="grid size-12 place-items-center rounded-full bg-rose text-brand-dark"
        >
            <LockKeyhole class="size-6" aria-hidden="true" />
        </span>
        <p class="text-[15px] leading-relaxed text-ink-muted">
            {{
                reason ??
                `O grupo ${groupName} não está aceitando novas pessoas.`
            }}
            Se precisar, fale com quem organiza o grupo.
        </p>
        <Link
            :href="urls.home()"
            :class="buttonVariants({ variant: 'outline' })"
        >
            Voltar ao início
        </Link>
    </div>
</template>
