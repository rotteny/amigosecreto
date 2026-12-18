<script setup lang="ts">
import { KeyRound, Lock, LockOpen, Pencil, Trash2 } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { GroupSummary } from '@/types';

defineProps<{ group: GroupSummary; editable: boolean }>();
defineEmits<{ edit: []; password: []; toggleLock: []; deleteGroup: [] }>();
</script>

<template>
    <section
        aria-labelledby="config"
        class="flex flex-col gap-3 border-t border-line-faint pt-6"
    >
        <h2 id="config" class="font-display text-[22px] font-medium">
            Configurações
        </h2>
        <p class="text-sm text-ink-muted">
            {{
                group.has_password
                    ? 'O grupo tem senha.'
                    : 'O grupo não tem senha.'
            }}
            {{
                group.locked
                    ? 'As entradas estão trancadas.'
                    : 'As entradas estão abertas.'
            }}
        </p>
        <div class="flex flex-wrap gap-2">
            <Button
                type="button"
                variant="outline"
                :disabled="!editable"
                @click="$emit('edit')"
            >
                <Pencil />
                Editar dados
            </Button>
            <Button
                type="button"
                variant="outline"
                :disabled="!editable"
                @click="$emit('password')"
            >
                <KeyRound />
                {{ group.has_password ? 'Senha do grupo' : 'Definir senha' }}
            </Button>
            <Button
                type="button"
                variant="outline"
                :disabled="!editable"
                @click="$emit('toggleLock')"
            >
                <LockOpen v-if="group.locked" />
                <Lock v-else />
                {{ group.locked ? 'Destrancar entradas' : 'Trancar entradas' }}
            </Button>
        </div>
        <Button
            type="button"
            variant="destructive"
            class="self-start"
            @click="$emit('deleteGroup')"
        >
            <Trash2 />
            Apagar grupo
        </Button>
        <p v-if="!editable" class="text-[13px] text-ink-subtle">
            Depois do sorteio nada muda aqui. Desfaça o sorteio para editar.
        </p>
    </section>
</template>
