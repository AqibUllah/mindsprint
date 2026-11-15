<script setup>
import { computed } from 'vue';
const props = defineProps({
    puzzle: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['submit']);
const config = computed(() => props.puzzle.public_config ?? {});
const arrangement = computed(
    () => props.puzzle.engine_state?.arrangement ?? config.value.initial ?? [],
);
const rows = computed(() => Number(config.value.rows ?? 3));
const columns = computed(() => Number(config.value.columns ?? 3));
const imageMode = computed(
    () => config.value.tile_mode === 'image' && config.value.image_url,
);
const blankIndex = computed(() => arrangement.value.indexOf(0));

function canMove(index) {
    const blank = blankIndex.value;
    if (index === blank) return false;
    const row = Math.floor(index / columns.value);
    const column = index % columns.value;
    const blankRow = Math.floor(blank / columns.value);
    const blankColumn = blank % columns.value;
    return Math.abs(row - blankRow) + Math.abs(column - blankColumn) === 1;
}
function move(value, index) {
    if (props.disabled || !canMove(index)) return;
    emit('submit', { move: value });
}
function tileStyle(value) {
    if (!imageMode.value) return {};
    const target = value - 1;
    const row = Math.floor(target / columns.value);
    const column = target % columns.value;
    return {
        backgroundImage: `url(${config.value.image_url})`,
        backgroundSize: `${columns.value * 100}% ${rows.value * 100}%`,
        backgroundPosition: `${columns.value > 1 ? (column / (columns.value - 1)) * 100 : 0}% ${rows.value > 1 ? (row / (rows.value - 1)) * 100 : 0}%`,
    };
}
</script>

<template>
    <div class="space-y-5">
        <p class="text-sm text-slate-500">
            Slide a tile into the empty space. Arrange the board into the
            correct order.
        </p>
        <div
            class="mx-auto grid max-w-md gap-2 rounded-2xl bg-slate-800 p-2"
            :style="{
                gridTemplateColumns: `repeat(${columns}, minmax(0, 1fr))`,
            }"
        >
            <button
                v-for="(value, index) in arrangement"
                :key="index"
                type="button"
                :disabled="disabled || value === 0"
                @click="move(value, index)"
                :class="[
                    'grid aspect-square place-items-center rounded-lg text-2xl font-black transition',
                    value === 0
                        ? 'cursor-default bg-slate-800'
                        : 'bg-white text-slate-800 shadow-sm hover:bg-emerald-50',
                    canMove(index) ? 'ring-2 ring-emerald-300 ring-inset' : '',
                ]"
                :style="tileStyle(value)"
            >
                <span
                    v-if="value !== 0 && (!imageMode || config.show_numbers)"
                    class="rounded bg-white/80 px-2 py-0.5"
                    >{{ value }}</span
                >
            </button>
        </div>
        <p class="text-center text-xs text-slate-400">
            Each tile move uses one attempt.
        </p>
    </div>
</template>
