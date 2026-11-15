<script setup>
import { computed } from 'vue';
const props = defineProps({
    puzzle: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['submit']);
const config = computed(() => props.puzzle.public_config ?? {});
const found = computed(() => (props.puzzle.engine_state?.found ?? []).length);
const total = computed(() => Number(config.value.difference_count ?? 0));

function clickImage(event) {
    if (props.disabled) return;
    const rect = event.currentTarget.getBoundingClientRect();
    const x = ((event.clientX - rect.left) / rect.width) * 100;
    const y = ((event.clientY - rect.top) / rect.height) * 100;
    emit('submit', {
        point: { x: Number(x.toFixed(2)), y: Number(y.toFixed(2)) },
    });
}
</script>

<template>
    <div class="space-y-5">
        <div class="flex items-center justify-between text-sm">
            <p class="text-slate-500">Click each difference on either image.</p>
            <span class="font-bold text-emerald-700"
                >{{ found }} / {{ total }} found</span
            >
        </div>
        <div
            v-if="config.original_url && config.modified_url"
            class="grid gap-3 sm:grid-cols-2"
        >
            <button
                type="button"
                :disabled="disabled"
                @click="clickImage"
                class="overflow-hidden rounded-xl border border-slate-200 bg-slate-100"
            >
                <img
                    :src="config.original_url"
                    alt="Original scene"
                    class="h-full w-full object-contain"
                />
            </button>
            <button
                type="button"
                :disabled="disabled"
                @click="clickImage"
                class="overflow-hidden rounded-xl border border-slate-200 bg-slate-100"
            >
                <img
                    :src="config.modified_url"
                    alt="Changed scene"
                    class="h-full w-full object-contain"
                />
            </button>
        </div>
        <p
            v-else
            class="rounded-xl bg-amber-50 p-4 text-sm font-semibold text-amber-800"
        >
            This puzzle still needs its two images.
        </p>
        <p class="text-center text-xs text-slate-400">
            Wrong clicks use an attempt. Finding a difference does not.
        </p>
    </div>
</template>
