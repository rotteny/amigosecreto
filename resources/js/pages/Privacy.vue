<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PrivacySection from '@/components/privacy/PrivacySection.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { PrivacyPageProps } from '@/types';

defineProps<PrivacyPageProps>();

const collected = [
    ['Nome ou apelido', 'Para identificar você no grupo.', 'Todo o grupo.'],
    [
        'Lista de desejos',
        'Para ajudar a escolher o presente.',
        'Você e quem tirou você.',
    ],
    [
        'Endereço e detalhes da entrega (opcionais)',
        'Para enviar o presente pelos Correios.',
        'Você e quem tirou você.',
    ],
    [
        'Mensagens e código de rastreio',
        'Para combinar a entrega.',
        'Você e a outra ponta da conversa.',
    ],
    [
        'Endereço de IP',
        'Para barrar abuso. Fica só como um código que não volta ao IP: por cerca de 1 minuto no uso normal e por até 1 hora depois de errar a senha de um grupo.',
        'Ninguém.',
    ],
];
</script>

<template>
    <Head title="Privacidade" />

    <AppLayout>
        <article
            class="mx-auto flex w-full max-w-3xl flex-col gap-10 px-5 py-[clamp(32px,6vw,72px)] sm:px-10"
        >
            <header class="flex flex-col gap-3">
                <h1
                    class="font-display text-[clamp(32px,5vw,44px)] leading-[1.1] font-medium tracking-[-0.02em]"
                >
                    Privacidade, em português claro
                </h1>
                <p class="text-base leading-relaxed text-ink-muted">
                    Pedimos o mínimo, mostramos só a quem precisa, guardamos por
                    pouco tempo e deixamos você apagar tudo sozinho.
                </p>
            </header>

            <PrivacySection title="O que guardamos">
                <ul class="m-0 flex list-none flex-col gap-3 p-0">
                    <li
                        v-for="[what, why, who] in collected"
                        :key="what"
                        class="rounded-tile border border-line-soft p-4"
                    >
                        <p class="font-semibold">{{ what }}</p>
                        <p class="text-sm leading-relaxed text-ink-muted">
                            {{ why }}
                        </p>
                        <p class="text-sm text-ink-subtle">
                            Quem vê: {{ who }}
                        </p>
                    </li>
                </ul>
                <p>
                    Nome, desejos, endereço e mensagens ficam protegidos no
                    banco de dados.
                </p>
            </PrivacySection>

            <PrivacySection title="O que não guardamos">
                <p>
                    Não pedimos e-mail, telefone, CPF nem data de nascimento.
                    Não usamos análise de acesso nem serviços de terceiros, e só
                    há cookies necessários para o site funcionar. Por isso, não
                    há aviso de cookies.
                </p>
            </PrivacySection>

            <PrivacySection title="Quem organiza não vê tudo">
                <p>
                    Quem organiza vê os nomes, quantos desejos cada pessoa tem e
                    se ela cadastrou endereço. Não vê os desejos, o endereço, as
                    mensagens nem quem tirou quem.
                </p>
            </PrivacySection>

            <PrivacySection title="Por quanto tempo">
                <p>
                    O endereço, os detalhes da entrega e o código de rastreio
                    são apagados 10 dias depois da troca. O resto (nome,
                    desejos, mensagens e o grupo) é apagado 30 dias depois. Os
                    backups seguem esses prazos.
                </p>
            </PrivacySection>

            <PrivacySection title="Como baixar, corrigir ou apagar">
                <ul class="m-0 flex list-disc flex-col gap-2 pl-5">
                    <li>
                        Na sua página, em “Meus dados”, você baixa uma cópia dos
                        seus dados.
                    </li>
                    <li>
                        Você corrige o nome antes do sorteio, e os desejos e a
                        entrega a qualquer momento.
                    </li>
                    <li>
                        Você apaga seus dados e sai do grupo. Depois do sorteio,
                        o nome fica até o fim do grupo, porque quem tirou você
                        depende dele.
                    </li>
                    <li>Quem organiza pode apagar o grupo inteiro na hora.</li>
                </ul>
            </PrivacySection>

            <PrivacySection title="Quem guarda os dados">
                <p>
                    A hospedagem guarda os dados em nome de quem publica este
                    site, que é o responsável por eles.
                </p>
            </PrivacySection>

            <PrivacySection title="Menores de idade">
                <p>
                    Quem tem menos de 18 anos deve participar junto com um
                    responsável.
                </p>
            </PrivacySection>

            <PrivacySection v-if="contact" title="Contato">
                <p>
                    Dúvidas ou pedidos sobre os seus dados:
                    <strong class="font-semibold text-ink select-all">{{
                        contact
                    }}</strong>
                </p>
            </PrivacySection>
        </article>
    </AppLayout>
</template>
