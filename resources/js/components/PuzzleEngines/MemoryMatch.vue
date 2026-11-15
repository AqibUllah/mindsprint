<script setup>
import { computed, ref, watch } from 'vue';
const props = defineProps({
    puzzle: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['submit']);
const config = computed(() => props.puzzle.public_config ?? {});
const cards = computed(() => config.value.cards ?? []);
const matched = computed(() =>
    (props.puzzle.engine_state?.matched ?? []).map(Number),
);
const selected = ref([]);
const columns = computed(() => Number(config.value.columns ?? 4));

watch(
    () => props.puzzle.engine_state,
    () => {
        selected.value = [];
    },
);

function isMatched(index) {
    return matched.value.includes(index);
}
function isOpen(index) {
    return selected.value.includes(index);
}
function choose(index) {
    if (props.disabled || isMatched(index) || isOpen(index)) return;
    selected.value.push(index);
    if (selected.value.length === 2) {
        emit('submit', { cards: [...selected.value] });
    }
}
</script>

<template>
    <div class="space-y-5">
        <div class="flex items-center justify-between text-sm">
            <p class="text-slate-500">
                Flip two cards to find a matching pair.
            </p>
            <span class="font-bold text-emerald-700"
                >{{ matched.length / 2 }} / {{ config.total_pairs }} pairs</span
            >
        </div>
        <div
            class="mx-auto grid max-w-xl gap-2"
            :style="{
                gridTemplateColumns: `repeat(${columns}, minmax(0, 1fr))`,
            }"
        >
            <button
                v-for="(card, index) in cards"
                :key="index"
                type="button"
                :disabled="disabled || isMatched(index)"
                @click="choose(index)"
                class="aspect-square overflow-hidden rounded-xl border-2 text-lg font-black transition"
                :class="
                    isMatched(index)
                        ? 'border-emerald-300 bg-emerald-50 text-emerald-700'
                        : isOpen(index)
                          ? 'border-emerald-500 bg-white'
                          : 'border-slate-200 bg-slate-800 text-transparent hover:bg-slate-700'
                "
            >
                <img
                    v-if="(isOpen(index) || isMatched(index)) && card.image_url"
                    :src="card.image_url"
                    :alt="card.label"
                    class="h-full w-full object-cover"
                />
                <span v-else>{{
                    isOpen(index) || isMatched(index) ? card.label : '?'
                }}</span>
            </button>
        </div>
    </div>
</template>
