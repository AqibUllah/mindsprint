<script setup>
import { computed, ref } from 'vue';
const props = defineProps({
    puzzle: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['submit']);
const config = computed(() => props.puzzle.public_config ?? {});
const size = computed(() => Number(config.value.size ?? 9));
const initial = computed(() => config.value.initial_grid ?? []);
const grid = ref(initial.value.map((row) => [...row]));
const ready = computed(
    () =>
        grid.value.every((row) =>
            row.every(
                (value) => Number(value) >= 1 && Number(value) <= size.value,
            ),
        ) && !props.disabled,
);
const fixed = (row, column) =>
    Number(initial.value?.[row]?.[column] ?? 0) !== 0;
const submit = () => {
    if (!ready.value) return;
    emit('submit', {
        grid: grid.value.map((row) => row.map((value) => Number(value))),
    });
};
</script>

<template>
    <div class="space-y-5">
        <div
            class="mx-auto grid max-w-xl gap-px overflow-hidden rounded-xl border-2 border-slate-700 bg-slate-400"
            :style="{ gridTemplateColumns: `repeat(${size}, minmax(0, 1fr))` }"
        >
            <template v-for="(row, rowIndex) in grid" :key="rowIndex">
                <input
                    v-for="(value, columnIndex) in row"
                    :key="`${rowIndex}-${columnIndex}`"
                    v-model="grid[rowIndex][columnIndex]"
                    :disabled="disabled || fixed(rowIndex, columnIndex)"
                    inputmode="numeric"
                    maxlength="1"
                    :class="[
                        'aspect-square min-w-0 bg-white text-center text-base font-bold outline-none focus:bg-emerald-50 sm:text-xl',
                        fixed(rowIndex, columnIndex)
                            ? 'text-slate-900'
                            : 'text-emerald-700',
                        columnIndex % (config.box_columns || 3) === 0 &&
                        columnIndex !== 0
                            ? 'border-l-2 border-l-slate-500'
                            : '',
                        rowIndex % (config.box_rows || 3) === 0 &&
                        rowIndex !== 0
                            ? 'border-t-2 border-t-slate-500'
                            : '',
                    ]"
                />
            </template>
        </div>
        <button
            type="button"
            :disabled="!ready"
            @click="submit"
            class="w-full rounded-xl bg-[#17251f] px-6 py-4 text-sm font-bold text-white transition hover:bg-emerald-800 disabled:opacity-40"
        >
            Submit Sudoku grid →
        </button>
    </div>
</template>
