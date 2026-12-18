<script setup lang="ts">
import { Check } from '@lucide/vue';

const props = defineProps<{ current: 1 | 2 | 3 }>();

const steps = ['Grupo', 'Convites', 'Sorteio'];

function stateOf(index: number): 'done' | 'current' | 'todo' {
    const step = index + 1;

    if (step < props.current) {
        return 'done';
    }

    return step === props.current ? 'current' : 'todo';
}
</script>

<template>
    <div>
        <div class="flex flex-col gap-2.5 sm:hidden">
            <div
                class="flex justify-between text-xs font-semibold tracking-[0.04em] uppercase"
            >
                <span class="text-brand-dark">Etapa {{ current }} de 3</span>
                <span class="text-ink-subtle">{{ steps[current - 1] }}</span>
            </div>
            <div
                aria-hidden="true"
                class="h-1 overflow-hidden rounded-full bg-[#F5ECEC]"
            >
                <div
                    class="h-full rounded-full bg-brand"
                    :style="{ width: `${(current / 3) * 100}%` }"
                />
            </div>
        </div>

        <ol
            aria-label="Etapas"
            class="m-0 hidden list-none flex-wrap items-center gap-2.5 p-0 text-[13px] font-medium text-ink-subtle sm:flex"
        >
            <template v-for="(label, index) in steps" :key="label">
                <li
                    v-if="index > 0"
                    aria-hidden="true"
                    class="h-px w-6 bg-line"
                />
                <li
                    class="flex items-center gap-2"
                    :class="{
                        'text-brand-dark': stateOf(index) === 'current',
                        'text-ink-muted': stateOf(index) === 'done',
                    }"
                    :aria-current="
                        stateOf(index) === 'current' ? 'step' : undefined
                    "
                >
                    <span
                        class="grid size-6 place-items-center rounded-full text-xs"
                        :class="{
                            'bg-brand font-semibold text-white':
                                stateOf(index) === 'current',
                            'bg-rose text-brand-dark':
                                stateOf(index) === 'done',
                            'border border-[#E0D4D4]':
                                stateOf(index) === 'todo',
                        }"
                    >
                        <Check
                            v-if="stateOf(index) === 'done'"
                            class="size-3"
                            :stroke-width="3"
                        />
                        <template v-else>{{ index + 1 }}</template>
                    </span>
                    {{ label }}
                </li>
            </template>
        </ol>
    </div>
</template>
