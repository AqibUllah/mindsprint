<script setup>
import { computed, ref, watch } from 'vue';
const props = defineProps({
    puzzle: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['submit']);
const config = computed(() => props.puzzle.public_config ?? {});
const pairs = computed(() => config.value.pairs ?? []);
const storedPaths = computed(() => props.puzzle.engine_state?.paths ?? {});
const pendingPairs = computed(() =>
    pairs.value.filter((pair) => !storedPaths.value[pair.color]),
);
const blocked = computed(
    () =>
        new Set(
            (config.value.blocked_cells ?? []).map(
                (cell) => `${cell[0]}:${cell[1]}`,
            ),
        ),
);
const selectedColor = ref(pendingPairs.value[0]?.color ?? '');
const path = ref([]);
const activePair = computed(
    () =>
        pendingPairs.value.find((pair) => pair.color === selectedColor.value) ??
        null,
);
const rows = computed(() => Number(config.value.rows ?? 6));
const columns = computed(() => Number(config.value.columns ?? 6));
const allConnected = computed(() => pendingPairs.value.length === 0);

watch(pendingPairs, (items) => {
    if (!items.some((pair) => pair.color === selectedColor.value))
        selectedColor.value = items[0]?.color ?? '';
});
watch(
    () => props.puzzle.engine_state,
    () => {
        path.value = [];
    },
);

function same(a, b) {
    return a && b && a[0] === b[0] && a[1] === b[1];
}
function isBlocked(row, column) {
    return blocked.value.has(`${row}:${column}`);
}
function tap(row, column) {
    if (props.disabled || !activePair.value || isBlocked(row, column)) return;
    const cell = [row, column];
    if (!path.value.length) {
        if (!same(cell, activePair.value.start)) return;
        path.value = [cell];
        return;
    }
    const last = path.value[path.value.length - 1];
    if (same(cell, last) || path.value.some((item) => same(item, cell))) return;
    if (Math.abs(cell[0] - last[0]) + Math.abs(cell[1] - last[1]) !== 1) return;
    path.value.push(cell);
    if (same(cell, activePair.value.end)) {
        emit('submit', { color: activePair.value.color, path: path.value });
        path.value = [];
    }
}
function isEndpoint(row, column) {
    return pairs.value.some(
        (pair) =>
            same(pair.start, [row, column]) || same(pair.end, [row, column]),
    );
}
function endpointColor(row, column) {
    return (
        pairs.value.find(
            (item) =>
                same(item.start, [row, column]) ||
                same(item.end, [row, column]),
        )?.color ?? 'transparent'
    );
}
function storedPathColor(row, column) {
    for (const [color, cells] of Object.entries(storedPaths.value)) {
        if (cells.some((cell) => same(cell, [row, column]))) return color;
    }
    return null;
}
</script>

<template>
    <div class="space-y-5">
        <p class="text-sm text-slate-500">
            Connect each matching pair. Select a color, start at its dot, and
            click adjacent cells to draw the path.
        </p>
        <p
            v-if="allConnected"
            class="rounded-xl bg-emerald-50 px-4 py-3 text-center text-sm font-bold text-emerald-800"
        >
            All pairs connected.
        </p>
        <label v-else class="block text-sm font-bold text-slate-700"
            >Color pair
            <select
                v-model="selectedColor"
                :disabled="disabled"
                class="mt-2 w-full rounded-xl border border-slate-200 bg-white px-3 py-3"
            >
                <option
                    v-for="pair in pendingPairs"
                    :key="pair.color"
                    :value="pair.color"
                >
                    {{ pair.color }}
                </option>
            </select>
        </label>
        <div
            class="mx-auto grid max-w-md gap-1 rounded-2xl bg-slate-200 p-2"
            :style="{
                gridTemplateColumns: `repeat(${columns}, minmax(0, 1fr))`,
            }"
        >
            <template v-for="row in rows" :key="row">
                <button
                    v-for="column in columns"
                    :key="`${row - 1}-${column - 1}`"
                    type="button"
                    :disabled="disabled"
                    @click="tap(row - 1, column - 1)"
                    :class="[
                        'aspect-square rounded-md border border-slate-300 transition',
                        isBlocked(row - 1, column - 1)
                            ? '!bg-slate-800'
                            : 'bg-white',
                        path.some((cell) => same(cell, [row - 1, column - 1]))
                            ? 'ring-4 ring-emerald-400 ring-inset'
                            : '',
                    ]"
                    :style="{
                        backgroundColor:
                            storedPathColor(row - 1, column - 1) || undefined,
                    }"
                >
                    <span
                        v-if="isEndpoint(row - 1, column - 1)"
                        class="mx-auto block h-5 w-5 rounded-full"
                        :style="{
                            backgroundColor: endpointColor(row - 1, column - 1),
                        }"
                    ></span>
                </button>
            </template>
        </div>
        <button
            type="button"
            :disabled="disabled"
            @click="path = []"
            class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-bold text-slate-600"
        >
            Reset current path
        </button>
    </div>
</template>
