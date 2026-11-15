<script setup>
import { computed, ref } from 'vue';
const props = defineProps({
    puzzle: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['submit']);
const config = computed(() => props.puzzle.public_config ?? {});
const pattern = computed(() => config.value.pattern ?? []);
const options = computed(() => config.value.options ?? []);
const multipleChoice = computed(
    () => config.value.answer_mode === 'multiple_choice',
);
const answer = ref('');
const ready = computed(() =>
    multipleChoice.value
        ? false
        : answer.value.trim() !== '' && !props.disabled,
);
</script>

<template>
    <div class="space-y-6">
        <div
            class="flex flex-wrap items-center justify-center gap-2 rounded-2xl bg-slate-100 p-6"
        >
            <span
                v-for="(token, index) in pattern"
                :key="index"
                :class="[
                    'grid h-14 min-w-14 place-items-center rounded-xl px-3 text-xl font-black shadow-sm',
                    token === '?'
                        ? 'bg-emerald-600 text-white'
                        : 'bg-white text-slate-700',
                ]"
                >{{ token }}</span
            >
        </div>

        <div v-if="multipleChoice" class="grid gap-3 sm:grid-cols-2">
            <button
                v-for="(option, index) in options"
                :key="index"
                type="button"
                :disabled="disabled"
                @click="emit('submit', { answer_index: index })"
                class="rounded-xl border border-slate-200 bg-white px-5 py-4 text-left text-sm font-bold text-slate-700 transition hover:border-emerald-400 hover:bg-emerald-50 disabled:opacity-40"
            >
                {{ option }}
            </button>
        </div>

        <form
            v-else
            class="flex flex-col gap-3 sm:flex-row"
            @submit.prevent="ready && emit('submit', { answer })"
        >
            <input
                v-model="answer"
                autocomplete="off"
                :disabled="disabled"
                class="h-14 min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-5 text-lg font-bold outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10"
                placeholder="What comes next?"
            />
            <button
                type="submit"
                :disabled="!ready"
                class="h-14 rounded-xl bg-[#17251f] px-8 text-sm font-bold text-white transition hover:bg-emerald-800 disabled:opacity-40"
            >
                Submit pattern →
            </button>
        </form>
    </div>
</template>
