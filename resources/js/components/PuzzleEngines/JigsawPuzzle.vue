<script setup>
import { computed, ref, watch } from 'vue';
const props = defineProps({
    puzzle: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['submit']);
const config = computed(() => props.puzzle.public_config ?? {});
const rows = computed(() => Number(config.value.rows ?? 3));
const columns = computed(() => Number(config.value.columns ?? 3));
const arrangement = ref([...(config.value.initial ?? [])]);
const selected = ref(null);
const ready = computed(
    () =>
        arrangement.value.length ===
            Number(config.value.total ?? rows.value * columns.value) &&
        !props.disabled,
);

watch(
    () => props.puzzle.public_config,
    () => {
        arrangement.value = [...(props.puzzle.public_config?.initial ?? [])];
    },
);

function swap(index) {
    if (props.disabled) return;
    if (selected.value === null) {
        selected.value = index;
        return;
    }
    if (selected.value === index) {
        selected.value = null;
        return;
    }
    const next = [...arrangement.value];
    [next[selected.value], next[index]] = [next[index], next[selected.value]];
    arrangement.value = next;
    selected.value = null;
}
function pieceStyle(piece) {
    if (!config.value.image_url) return {};
    const row = Math.floor(piece / columns.value);
    const column = piece % columns.value;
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
            Click two pieces to swap them. Rebuild the picture in the correct
            order.
        </p>
        <div
            class="mx-auto grid max-w-xl gap-1 rounded-xl bg-slate-800 p-1"
            :style="{
                gridTemplateColumns: `repeat(${columns}, minmax(0, 1fr))`,
            }"
        >
            <button
                v-for="(piece, index) in arrangement"
                :key="index"
                type="button"
                :disabled="disabled"
                @click="swap(index)"
                class="relative aspect-square overflow-hidden rounded-sm bg-slate-200 bg-cover transition"
                :class="
                    selected === index
                        ? 'ring-4 ring-emerald-400 ring-inset'
                        : ''
                "
                :style="pieceStyle(piece)"
            >
                <span
                    v-if="config.show_numbers"
                    class="absolute bottom-1 left-1 rounded bg-white/80 px-1.5 py-0.5 text-[10px] font-black text-slate-700"
                    >{{ piece + 1 }}</span
                >
            </button>
        </div>
        <button
            type="button"
            :disabled="!ready"
            @click="emit('submit', { arrangement })"
            class="w-full rounded-xl bg-[#17251f] px-6 py-4 text-sm font-bold text-white transition hover:bg-emerald-800 disabled:opacity-40"
        >
            Check jigsaw →
        </button>
    </div>
</template>
