<script setup>
import { computed, ref } from 'vue';
const props = defineProps({
    puzzle: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['submit']);
const config = computed(() => props.puzzle.public_config ?? {});
const start = ref(null);
const selected = ref([]);
const rows = computed(() => config.value.grid ?? []);
const words = computed(() => config.value.words ?? []);
const foundWords = computed(() => props.puzzle.engine_state?.found_words ?? []);

function chooseCell(row, column) {
    if (props.disabled) return;
    if (!start.value) {
        start.value = { row, column };
        selected.value = [{ row, column }];
        return;
    }
    const rowDelta = row - start.value.row;
    const colDelta = column - start.value.column;
    const steps = Math.max(Math.abs(rowDelta), Math.abs(colDelta));
    if (
        !steps ||
        (rowDelta !== 0 &&
            colDelta !== 0 &&
            Math.abs(rowDelta) !== Math.abs(colDelta))
    ) {
        start.value = { row, column };
        selected.value = [{ row, column }];
        return;
    }
    const rs = rowDelta === 0 ? 0 : Math.sign(rowDelta);
    const cs = colDelta === 0 ? 0 : Math.sign(colDelta);
    selected.value = Array.from({ length: steps + 1 }, (_, i) => ({
        row: start.value.row + rs * i,
        column: start.value.column + cs * i,
    }));
}
function submitSelection() {
    if (props.disabled || selected.value.length < 2) return;
    emit('submit', { coordinates: selected.value });
    start.value = null;
    selected.value = [];
}
function isSelected(row, column) {
    return selected.value.some(
        (cell) => cell.row === row && cell.column === column,
    );
}
</script>

<template>
    <div class="space-y-5">
        <p class="text-sm text-slate-500">
            Select the first and last letter of a hidden word in a straight
            line.
        </p>
        <div class="flex flex-wrap gap-2">
            <span
                v-for="word in words"
                :key="word"
                :class="[
                    'rounded-full px-3 py-1 text-xs font-bold',
                    foundWords.includes(word)
                        ? 'bg-emerald-100 text-emerald-800 line-through'
                        : 'bg-slate-100 text-slate-600',
                ]"
                >{{ word }}</span
            >
        </div>
        <div
            class="mx-auto grid max-w-xl gap-1"
            :style="{
                gridTemplateColumns: `repeat(${config.columns || 10}, minmax(0, 1fr))`,
            }"
        >
            <template v-for="(row, rowIndex) in rows" :key="rowIndex">
                <button
                    v-for="(letter, columnIndex) in row"
                    :key="`${rowIndex}-${columnIndex}`"
                    type="button"
                    :disabled="disabled"
                    @click="chooseCell(rowIndex, columnIndex)"
                    :class="[
                        'aspect-square rounded-md border text-sm font-bold transition sm:text-base',
                        isSelected(rowIndex, columnIndex)
                            ? 'border-emerald-600 bg-emerald-600 text-white'
                            : 'border-slate-200 bg-white text-slate-700 hover:border-emerald-300',
                    ]"
                >
                    {{ letter }}
                </button>
            </template>
        </div>
        <div class="flex gap-3">
            <button
                type="button"
                :disabled="disabled || selected.length < 2"
                @click="submitSelection"
                class="flex-1 rounded-xl bg-[#17251f] px-4 py-3 text-sm font-bold text-white transition hover:bg-emerald-800 disabled:opacity-40"
            >
                Submit selected word
            </button>
            <button
                type="button"
                :disabled="disabled"
                @click="
                    start = null;
                    selected = [];
                "
                class="rounded-xl border border-slate-200 px-4 py-3 text-sm font-bold text-slate-600"
            >
                Clear
            </button>
        </div>
    </div>
</template>
