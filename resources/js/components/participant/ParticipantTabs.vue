<script setup lang="ts">
import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';
import { ref } from 'vue';
import MyDataTab from '@/components/participant/MyDataTab.vue';
import GiverTab from '@/components/reveal/GiverTab.vue';
import ReceiverTab from '@/components/reveal/ReceiverTab.vue';
import type { ParticipantPageProps } from '@/types';

const props = defineProps<{ token: string; page: ParticipantPageProps }>();

const tab = ref('giver');

const base =
    'min-h-11 flex-1 whitespace-nowrap rounded-full border-2 border-transparent px-1 text-[13px] sm:px-3 sm:text-sm font-semibold text-ink-muted transition-colors hover:bg-cream';
</script>

<template>
    <TabsRoot v-model="tab" class="flex flex-col gap-6">
        <TabsList
            aria-label="Áreas"
            class="flex gap-0.5 rounded-full border border-line-soft bg-white p-1 sm:gap-1"
        >
            <TabsTrigger
                value="giver"
                :class="[
                    base,
                    'data-[state=active]:border-brand data-[state=active]:bg-brand data-[state=active]:text-white',
                ]"
            >
                Quem eu tirei
            </TabsTrigger>
            <TabsTrigger
                value="receiver"
                :class="[
                    base,
                    'data-[state=active]:border-pine data-[state=active]:bg-pine data-[state=active]:text-white',
                ]"
            >
                Quem me tirou
            </TabsTrigger>
            <TabsTrigger
                value="mine"
                :class="[
                    base,
                    'data-[state=active]:border-ink data-[state=active]:bg-ink data-[state=active]:text-white',
                ]"
            >
                Meus dados
            </TabsTrigger>
        </TabsList>

        <TabsContent value="giver" class="outline-offset-4">
            <GiverTab
                :key="page.group.draw_version"
                :token="token"
                :group="props.page.group"
                :match="props.page.match"
            />
        </TabsContent>
        <TabsContent value="receiver" class="outline-offset-4">
            <ReceiverTab
                v-if="page.receiving"
                :token="token"
                :receiving="page.receiving"
                :draw-version="page.group.draw_version"
            />
        </TabsContent>
        <TabsContent value="mine" class="outline-offset-4">
            <MyDataTab
                :token="token"
                :group="page.group"
                :me="page.me"
                :participants="page.participants"
                :exclusions="page.exclusions"
                :personal-url="page.personal_url"
            />
        </TabsContent>
    </TabsRoot>
</template>
