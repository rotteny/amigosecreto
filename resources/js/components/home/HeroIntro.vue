<script setup lang="ts">
import { Check, KeyRound } from '@lucide/vue';
import StarMark from '@/components/brand/StarMark.vue';

const points = [
    'Ninguém tira a si mesmo',
    'Restrições como “casais não se tiram”',
    'Lista de desejos de cada pessoa',
    'Conversa anônima com quem tirou e com quem foi tirado',
];
</script>

<template>
    <section class="flex min-w-0 flex-col gap-7">
        <span
            class="inline-flex items-center gap-2 self-start rounded-full bg-rose px-3.5 py-2 text-[13px] font-semibold tracking-[0.04em] text-brand-dark uppercase"
        >
            <StarMark :size="12" />
            Natal 2026
        </span>
        <h1
            class="font-display text-[clamp(40px,5vw,64px)] leading-[1.05] font-medium tracking-[-0.02em]"
        >
            O amigo secreto da turma,
            <span class="text-brand">sorteado em segundos.</span>
        </h1>
        <p class="max-w-[480px] text-lg leading-relaxed text-ink-muted">
            Crie o grupo e compartilhe o código. Cada pessoa entra com o código,
            escolhe um PIN e guarda o próprio link. Sem conta e sem cadastro.
        </p>

        <div
            class="flex max-w-[480px] gap-4 rounded-tile border border-line-soft bg-cream p-5"
        >
            <span
                class="grid size-11 shrink-0 place-items-center rounded-full bg-rose text-brand-dark"
            >
                <KeyRound class="size-5" aria-hidden="true" />
            </span>
            <div class="flex flex-col gap-1">
                <h2 class="font-display text-lg font-medium">
                    O segredo é seu: link e PIN
                </h2>
                <p class="text-[15px] leading-relaxed text-ink-muted">
                    Só o seu link junto com o seu PIN mostram quem você tirou.
                    Nem o organizador consegue ver. Por isso, guarde os dois.
                </p>
            </div>
        </div>

        <ul
            class="m-0 flex list-none flex-col gap-3 p-0 text-[15px] text-ink-soft"
        >
            <li
                v-for="point in points"
                :key="point"
                class="flex items-center gap-3"
            >
                <Check
                    class="size-5 shrink-0 text-brand"
                    :stroke-width="2"
                    aria-hidden="true"
                />
                {{ point }}
            </li>
        </ul>
    </section>
</template>
