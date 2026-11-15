<script setup>
import { computed, ref } from 'vue';
const props = defineProps({
    puzzle: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['submit']);
const config = computed(() => props.puzzle.public_config ?? {});
const grid = computed(() => config.value.grid ?? []);
const walls = computed(() => config.value.walls ?? {});
const start = computed(() => config.value.start);
const end = computed(() => config.value.end);
const diagonal = computed(() => Boolean(config.value.allow_diagonal));
const path = ref([]);
const same = (a, b) => a && b && a[0] === b[0] && a[1] === b[1];
const isWall = (row, column) => Boolean(walls.value?.[row]?.[column]);
const isPath = (row, column) =>
    path.value.some((cell) => same(cell, [row, column]));

function tap(row, column) {
    if (props.disabled || isWall(row, column)) return;
    const cell = [row, column];
    if (!path.value.length) {
        if (same(cell, start.value)) path.value = [cell];
        return;
    }
    const last = path.value[path.value.length - 1];
    if (same(cell, last) || isPath(row, column)) return;
    const rowDistance = Math.abs(cell[0] - last[0]);
    const columnDistance = Math.abs(cell[1] - last[1]);
    const adjacent =
        rowDistance + columnDistance === 1 ||
        (diagonal.value && rowDistance === 1 && columnDistance === 1);
    if (!adjacent) return;
    path.value.push(cell);
    if (same(cell, end.value)) {
        emit('submit', { path: path.value.map((item) => [item[0], item[1]]) });
    }
}
</script>

<template>
    <div class="space-y-5">
        <p class="text-sm text-slate-500">
            Start at <b>S</b> and draw a path to <b>E</b>. Click adjacent cells
            one at a time.
        </p>
        <div
            class="mx-auto grid max-w-xl gap-1 rounded-xl bg-slate-200 p-2"
            :style="{
                gridTemplateColumns: `repeat(${config.columns}, minmax(0, 1fr))`,
            }"
        >
            <template v-for="(row, rowIndex) in grid" :key="rowIndex">
                <button
                    v-for="(cell, columnIndex) in row"
                    :key="`${rowIndex}-${columnIndex}`"
                    type="button"
                    :disabled="disabled"
                    @click="tap(rowIndex, columnIndex)"
                    :class="[
                        'grid aspect-square place-items-center rounded text-xs font-black transition sm:text-sm',
                        isWall(rowIndex, columnIndex)
                            ? 'bg-slate-800 text-slate-800'
                            : 'bg-white',
                        isPath(rowIndex, columnIndex)
                            ? '!bg-emerald-500 text-white'
                            : '',
                    ]"
                >
                    {{ cell === '#' ? '' : cell }}
                </button>
            </template>
        </div>
        <button
            type="button"
            :disabled="disabled"
            @click="path = []"
            class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-bold text-slate-600"
        >
            Clear path
        </button>
    </div>
</template>
