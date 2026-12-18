<script setup lang="ts">
const features = [
    {
        number: '01',
        title: 'Sorteio justo',
        text: 'Ninguém tira a si mesmo, e as restrições do grupo são sempre respeitadas.',
    },
    {
        number: '02',
        title: 'Revelação com suspense',
        text: 'Na primeira vez, uma contagem curta antes de mostrar o nome. Depois, é só conferir.',
    },
    {
        number: '03',
        title: 'Segredo de verdade',
        text: 'Nem o organizador, nem quem copiar o banco de dados descobre quem tirou quem.',
    },
];
</script>

<template>
    <section class="border-t border-line-faint bg-cream">
        <div
            class="mx-auto grid max-w-[1200px] grid-cols-[repeat(auto-fit,minmax(240px,1fr))] gap-10 px-5 py-16 sm:px-10"
        >
            <div
                v-for="feature in features"
                :key="feature.number"
                class="flex flex-col gap-2.5"
            >
                <span class="font-display text-[15px] text-brand">
                    {{ feature.number }}
                </span>
                <h3 class="font-display text-[22px] font-medium">
                    {{ feature.title }}
                </h3>
                <p class="text-[15px] leading-relaxed text-ink-muted">
                    {{ feature.text }}
                </p>
            </div>
        </div>
    </section>
</template>
