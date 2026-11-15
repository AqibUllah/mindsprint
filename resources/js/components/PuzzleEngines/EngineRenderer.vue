<script setup>
import { computed } from 'vue';
import CrackTheCode from './CrackTheCode.vue';
import WordScramble from './WordScramble.vue';
import WordSearch from './WordSearch.vue';
import NumberSequence from './NumberSequence.vue';
import LogicGrid from './LogicGrid.vue';
import FlowPuzzle from './FlowPuzzle.vue';
import SlidingPuzzle from './SlidingPuzzle.vue';
import MemoryMatch from './MemoryMatch.vue';
import Sudoku from './Sudoku.vue';
import Maze from './Maze.vue';
import SpotTheDifference from './SpotTheDifference.vue';
import PatternRecognition from './PatternRecognition.vue';
import JigsawPuzzle from './JigsawPuzzle.vue';
import ThreeDPuzzle from './ThreeDPuzzle.vue';

const props = defineProps({
    puzzle: { type: Object, required: true },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['submit']);

const engines = {
    crack_the_code: CrackTheCode,
    word_scramble: WordScramble,
    word_search: WordSearch,
    number_sequence: NumberSequence,
    logic_grid: LogicGrid,
    flow_puzzle: FlowPuzzle,
    sliding_puzzle: SlidingPuzzle,
    memory_match: MemoryMatch,
    sudoku: Sudoku,
    maze: Maze,
    spot_the_difference: SpotTheDifference,
    pattern_recognition: PatternRecognition,
    jigsaw_puzzle: JigsawPuzzle,
    '3d_puzzle': ThreeDPuzzle,
};
const currentEngine = computed(() => engines[props.puzzle.game_engine] ?? null);
</script>

<template>
    <component
        :is="currentEngine"
        v-if="currentEngine"
        :puzzle="puzzle"
        :disabled="disabled"
        @submit="(payload) => emit('submit', payload)"
    />
    <div
        v-else
        class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center text-sm font-semibold text-amber-800"
    >
        This game engine is not available in the browser yet.
    </div>
</template>
