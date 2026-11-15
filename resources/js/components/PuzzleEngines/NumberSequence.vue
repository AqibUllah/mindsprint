<script setup>
import { computed, ref } from 'vue';
const props = defineProps({
    puzzle: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['submit']);
const config = computed(() => props.puzzle.public_config ?? {});
const sequence = computed(() => config.value.sequence ?? []);
const missingPositions = computed(() => config.value.missing_positions ?? []);
const answers = ref(
    Array.from({ length: missingPositions.value.length }, () => ''),
);
const ready = computed(
    () =>
        answers.value.every((value) => String(value).trim() !== '') &&
        !props.disabled,
);
const answerFor = (index) => {
    const position = missingPositions.value.indexOf(index);
    return position === -1 ? null : answers.value[position];
};
</script>

<template>
    <form
        class="space-y-6"
        @submit.prevent="ready && emit('submit', { answers })"
    >
        <div
            class="flex flex-wrap items-center justify-center gap-2 rounded-2xl bg-slate-100 p-6"
        >
            <template v-for="(token, index) in sequence" :key="index">
                <input
                    v-if="missingPositions.includes(index)"
                    v-model="answers[missingPositions.indexOf(index)]"
                    :disabled="disabled"
                    inputmode="text"
                    class="h-14 w-16 rounded-xl border-2 border-emerald-300 bg-white text-center text-xl font-black outline-none focus:border-emerald-600"
                    placeholder="?"
                />
                <span
                    v-else
                    class="grid h-14 min-w-14 place-items-center rounded-xl bg-white px-3 text-xl font-black text-slate-700 shadow-sm"
                    >{{ token }}</span
                >
            </template>
        </div>
        <button
            type="submit"
            :disabled="!ready"
            class="w-full rounded-xl bg-[#17251f] px-6 py-4 text-sm font-bold text-white transition hover:bg-emerald-800 disabled:opacity-40"
        >
            Complete the sequence →
        </button>
    </form>
</template>
