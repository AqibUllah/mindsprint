<script setup>
import { computed, ref } from 'vue';
const props = defineProps({
    puzzle: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['submit']);
const config = computed(() => props.puzzle.public_config ?? {});
const answer = ref('');
const letters = computed(() =>
    String(config.value.scrambled_letters ?? '')
        .split(' ')
        .filter(Boolean),
);
const ready = computed(() => answer.value.trim().length > 0 && !props.disabled);
</script>

<template>
    <form
        class="space-y-6"
        @submit.prevent="ready && emit('submit', { answer })"
    >
        <div
            class="flex flex-wrap justify-center gap-2 rounded-2xl bg-slate-100 p-6 sm:p-8"
        >
            <span
                v-for="(letter, index) in letters"
                :key="index"
                class="grid h-12 w-12 place-items-center rounded-xl bg-white text-2xl font-black shadow-sm sm:h-14 sm:w-14"
                >{{ letter }}</span
            >
        </div>
        <div>
            <label for="scramble-answer" class="text-sm font-bold">{{
                puzzle.public_data?.input_label || 'Unscramble the word'
            }}</label>
            <div class="mt-3 flex flex-col gap-3 sm:flex-row">
                <input
                    id="scramble-answer"
                    v-model="answer"
                    autocomplete="off"
                    :disabled="disabled"
                    class="h-14 min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-5 text-lg font-bold tracking-wide uppercase outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10"
                    placeholder="Your answer"
                />
                <button
                    type="submit"
                    :disabled="!ready"
                    class="h-14 rounded-xl bg-[#17251f] px-8 text-sm font-bold text-white transition hover:bg-emerald-800 disabled:opacity-40"
                >
                    Check answer →
                </button>
            </div>
        </div>
    </form>
</template>
