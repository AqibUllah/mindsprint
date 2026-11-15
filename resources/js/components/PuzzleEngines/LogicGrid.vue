<script setup>
import { computed, reactive } from 'vue';
const props = defineProps({
    puzzle: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['submit']);
const config = computed(() => props.puzzle.public_config ?? {});
const rows = computed(() => config.value.rows ?? []);
const columns = computed(() => config.value.columns ?? []);
const clues = computed(() => config.value.clues ?? []);
const assignment = reactive({});
const ready = computed(
    () => rows.value.every((row) => assignment[row]) && !props.disabled,
);
</script>

<template>
    <form
        class="space-y-6"
        @submit.prevent="
            ready && emit('submit', { assignment: { ...assignment } })
        "
    >
        <div
            v-if="clues.length"
            class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-5"
        >
            <p
                class="text-[10px] font-black tracking-[.18em] text-emerald-800 uppercase"
            >
                Clues
            </p>
            <ul class="mt-3 space-y-2 text-sm leading-6 text-emerald-950">
                <li
                    v-for="(clue, index) in clues"
                    :key="index"
                    class="flex gap-2"
                >
                    <span class="font-black text-emerald-600">•</span
                    ><span>{{ clue }}</span>
                </li>
            </ul>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200">
            <div
                v-for="row in rows"
                :key="row"
                class="grid gap-3 border-b border-slate-200 p-3 last:border-b-0 sm:grid-cols-[1fr_1fr] sm:items-center"
            >
                <span class="text-sm font-bold text-slate-700">{{ row }}</span>
                <select
                    v-model="assignment[row]"
                    :disabled="disabled"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-emerald-500"
                >
                    <option value="">Choose an option</option>
                    <option
                        v-for="column in columns"
                        :key="column"
                        :value="column"
                    >
                        {{ column }}
                    </option>
                </select>
            </div>
        </div>

        <button
            type="submit"
            :disabled="!ready"
            class="w-full rounded-xl bg-[#17251f] px-6 py-4 text-sm font-bold text-white transition hover:bg-emerald-800 disabled:opacity-40"
        >
            Submit logic grid →
        </button>
    </form>
</template>
