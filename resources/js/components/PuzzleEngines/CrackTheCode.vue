<script setup>
import { computed, ref } from 'vue';
const props = defineProps({
    puzzle: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['submit']);
const config = computed(() => props.puzzle.public_config ?? {});
const answer = ref('');
const clues = computed(() => props.puzzle.public_data?.clues ?? []);
const length = computed(() => Number(config.value.code_length ?? 3));
const charset = computed(() => config.value.character_set ?? 'numeric');
const inputMode = computed(() =>
    charset.value === 'numeric' ? 'numeric' : 'text',
);
const pattern = computed(() =>
    charset.value === 'numeric'
        ? '[0-9]*'
        : charset.value === 'alphabetic'
          ? '[A-Za-z]*'
          : '[A-Za-z0-9]*',
);
const ready = computed(
    () => answer.value.length === length.value && !props.disabled,
);
const submit = () => {
    if (!ready.value) return;
    emit('submit', { answer: answer.value });
};
</script>

<template>
    <div class="space-y-7">
        <div
            v-if="clues.length"
            class="divide-y divide-slate-200 border-y border-slate-200"
        >
            <div
                v-for="(clue, index) in clues"
                :key="`${index}-${clue.code}`"
                class="grid grid-cols-[76px_minmax(0,1fr)] items-center gap-4 py-5 sm:grid-cols-[100px_minmax(0,1fr)] sm:gap-6"
            >
                <span
                    class="font-mono text-2xl font-bold tracking-[.17em] text-[#17251f] sm:text-3xl"
                    >{{ clue.code }}</span
                >
                <div class="flex min-w-0 items-start gap-3">
                    <span
                        class="pt-0.5 text-[10px] font-black tracking-wider text-emerald-700"
                        >0{{ index + 1 }}</span
                    >
                    <p class="text-sm leading-6 text-slate-600">
                        {{ clue.hint }}
                    </p>
                </div>
            </div>
        </div>

        <form @submit.prevent="submit">
            <label for="code-answer" class="text-sm font-bold">{{
                puzzle.public_data?.input_label || 'Enter the code'
            }}</label>
            <div class="mt-3 flex flex-col gap-3 sm:flex-row">
                <input
                    id="code-answer"
                    v-model="answer"
                    :inputmode="inputMode"
                    :maxlength="length"
                    :pattern="pattern"
                    autocomplete="off"
                    class="h-14 min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-5 font-mono text-xl font-bold tracking-[.25em] text-[#17251f] uppercase transition outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10"
                    :placeholder="`Enter ${length} characters`"
                    :disabled="disabled"
                />
                <button
                    type="submit"
                    :disabled="!ready"
                    class="h-14 rounded-xl bg-[#17251f] px-8 text-sm font-bold text-white transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-40"
                >
                    Submit answer →
                </button>
            </div>
        </form>
    </div>
</template>
