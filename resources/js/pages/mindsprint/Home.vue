<script setup lang="ts">
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';

interface Puzzle {
    id: number;
    slug: string;
    title: string;
    description: string;
    game_engine: string;
    engine_label: string;
    difficulty: string;
    time_limit_seconds: number;
    max_attempts: number;
    play_url: string;
    attempt_status: 'playing' | 'won' | 'lost' | null;
    attempt_url: string | null;
}

interface Player {
    id: number;
    name: string;
    avatar_url: string | null;
    score: number;
    puzzles_solved: number;
}

const props = defineProps<{
    puzzles: Puzzle[];
    topPlayers: Player[];
    stats: { active_puzzles: number; players: number; solves: number };
}>();

const formatNumber = (value: number) => new Intl.NumberFormat().format(value);
const currentYear = new Date().getFullYear();
const podiumPlayers = computed(() => [
    props.topPlayers[1] ?? null,
    props.topPlayers[0] ?? null,
    props.topPlayers[2] ?? null,
]);
const initials = (name: string) =>
    name
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase();
const startPuzzle = (puzzle: Puzzle) => {
    if (puzzle.attempt_url) {
        router.visit(puzzle.attempt_url);
        return;
    }
    router.post(puzzle.play_url, {}, { preserveScroll: true });
};

const engineIcons: Record<string, string> = {
    crack_the_code: '🔐',
    word_scramble: '🔤',
    word_search: '🔎',
    number_sequence: '🔢',
    logic_grid: '🧠',
    flow_puzzle: '🧩',
    sliding_puzzle: '🪟',
    memory_match: '🃏',
    sudoku: '▦',
    maze: '🌀',
    spot_the_difference: '👀',
    pattern_recognition: '✳',
    jigsaw_puzzle: '🖼',
    '3d_puzzle': '🧊',
};
const engineIcon = (engine: string) => engineIcons[engine] ?? '🧩';

const places = [
    {
        label: '1ST',
        icon: '👑',
        color: 'from-amber-300 to-yellow-500',
        height: 'h-36',
    },
    {
        label: '2ND',
        icon: '🥈',
        color: 'from-slate-200 to-slate-400',
        height: 'h-28',
    },
    {
        label: '3RD',
        icon: '🥉',
        color: 'from-orange-300 to-orange-500',
        height: 'h-24',
    },
];
</script>

<template>
    <Head title="MindSprint - Give your brain a worthy opponent" />

    <div class="min-h-screen bg-[#f6f7f2] text-[#17211e] selection:bg-lime-200">
        <header
            class="relative z-10 mx-auto flex max-w-7xl items-center justify-between px-5 py-5 sm:px-8"
        >
            <a
                href="/"
                class="flex items-center gap-3"
                aria-label="MindSprint home"
            >
                <span
                    class="grid h-11 w-11 place-items-center rounded-2xl bg-[#17211e] text-xl text-lime-300 shadow-lg shadow-slate-900/10"
                    >✳</span
                >
                <span class="text-xl font-black tracking-tight"
                    >mind<span class="text-emerald-600">sprint</span
                    ><span class="ml-1 text-xs font-bold text-slate-400"
                        >®</span
                    ></span
                >
            </a>
            <nav
                class="hidden items-center gap-8 text-sm font-semibold text-slate-500 md:flex"
            >
                <a href="#games" class="transition hover:text-emerald-700"
                    >Explore games</a
                >
                <a href="#leaderboard" class="transition hover:text-emerald-700"
                    >Leaderboard</a
                >
                <a href="#how-to-play" class="transition hover:text-emerald-700"
                    >How to play</a
                >
            </nav>
            <a
                href="#games"
                class="rounded-full bg-[#17211e] px-5 py-3 text-sm font-bold text-white transition hover:bg-emerald-800"
                >Play a puzzle <span class="ml-1 text-lime-300">↗</span></a
            >
        </header>

        <main>
            <section class="mx-auto max-w-7xl px-5 pt-4 pb-12 sm:px-8 sm:pt-8">
                <div
                    class="relative isolate overflow-hidden rounded-[2rem] bg-[#17251f] px-6 py-12 text-white shadow-2xl shadow-emerald-950/10 sm:px-12 sm:py-16 lg:px-16"
                >
                    <div
                        class="absolute -top-32 -right-20 -z-10 h-96 w-96 rounded-full bg-emerald-400/20 blur-3xl"
                    ></div>
                    <div
                        class="absolute right-1/3 -bottom-40 -z-10 h-80 w-80 rounded-full bg-lime-300/10 blur-3xl"
                    ></div>
                    <div
                        class="absolute top-8 right-10 hidden rotate-12 text-[12rem] leading-none text-white/[0.035] select-none lg:block"
                    >
                        ✳
                    </div>

                    <div
                        class="grid items-center gap-12 lg:grid-cols-[1.15fr_.85fr]"
                    >
                        <div class="max-w-2xl">
                            <div
                                class="mb-7 inline-flex items-center gap-2 rounded-full border border-lime-200/20 bg-lime-200/10 px-4 py-2 text-xs font-bold tracking-[.18em] text-lime-200 uppercase"
                            >
                                <span
                                    class="h-2 w-2 animate-pulse rounded-full bg-lime-300"
                                ></span>
                                Think different. Play smarter.
                            </div>
                            <h1
                                class="text-5xl leading-[1.02] font-black tracking-[-.055em] sm:text-6xl lg:text-7xl"
                            >
                                Give your brain a
                                <span class="text-lime-300">worthy</span>
                                opponent.
                            </h1>
                            <p
                                class="mt-6 max-w-xl text-base leading-7 text-emerald-50/70 sm:text-lg"
                            >
                                Tiny puzzles. Big brain energy. Solve
                                challenges, collect badges, and earn your place
                                on the board.
                            </p>
                            <div class="mt-9 flex flex-wrap items-center gap-4">
                                <a
                                    href="#games"
                                    class="rounded-full bg-lime-300 px-7 py-4 text-sm font-black text-[#17251f] shadow-lg shadow-lime-300/10 transition hover:-translate-y-0.5 hover:bg-lime-200"
                                    >Find your first challenge
                                    <span class="ml-2">→</span></a
                                >
                                <span class="text-sm font-medium text-white/50"
                                    >No signup. Just play.</span
                                >
                            </div>
                            <div
                                class="mt-12 flex flex-wrap gap-x-8 gap-y-4 border-t border-white/10 pt-7"
                            >
                                <div>
                                    <div class="text-2xl font-black text-white">
                                        {{ formatNumber(stats.active_puzzles) }}
                                    </div>
                                    <div
                                        class="mt-1 text-xs font-semibold tracking-wider text-white/45 uppercase"
                                    >
                                        Live puzzles
                                    </div>
                                </div>
                                <div>
                                    <div class="text-2xl font-black text-white">
                                        {{ formatNumber(stats.players) }}
                                    </div>
                                    <div
                                        class="mt-1 text-xs font-semibold tracking-wider text-white/45 uppercase"
                                    >
                                        Players joined
                                    </div>
                                </div>
                                <div>
                                    <div class="text-2xl font-black text-white">
                                        {{ formatNumber(stats.solves) }}
                                    </div>
                                    <div
                                        class="mt-1 text-xs font-semibold tracking-wider text-white/45 uppercase"
                                    >
                                        Puzzles solved
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="relative mx-auto w-full max-w-md">
                            <div
                                class="absolute top-12 -left-7 h-24 w-24 rounded-3xl border border-lime-200/20 bg-lime-300/10 backdrop-blur-sm"
                            ></div>
                            <div
                                class="absolute -right-5 bottom-10 h-20 w-20 rotate-12 rounded-3xl bg-emerald-300/10"
                            ></div>
                            <div
                                class="relative rounded-[2rem] border border-white/10 bg-white/[0.07] p-5 shadow-2xl backdrop-blur-md sm:p-7"
                            >
                                <div class="flex items-center justify-between">
                                    <span
                                        class="text-xs font-bold tracking-[.16em] text-white/50 uppercase"
                                        >Today's brain teaser</span
                                    >
                                    <span
                                        class="rounded-full bg-lime-300/15 px-3 py-1 text-[10px] font-black tracking-wider text-lime-200 uppercase"
                                        >3 min</span
                                    >
                                </div>
                                <div class="mt-7 text-center">
                                    <div
                                        class="mx-auto grid h-20 w-20 place-items-center rounded-3xl bg-lime-300 text-4xl text-[#17251f] shadow-xl shadow-lime-300/15"
                                    >
                                        ⌘
                                    </div>
                                    <h2 class="mt-5 text-2xl font-black">
                                        Crack the code
                                    </h2>
                                    <p class="mt-2 text-sm text-white/50">
                                        Five clues. One secret code.
                                    </p>
                                </div>
                                <div class="mt-7 grid grid-cols-5 gap-2">
                                    <div
                                        v-for="(digit, index) in [
                                            '6',
                                            '8',
                                            '2',
                                            '?',
                                            '?',
                                        ]"
                                        :key="index"
                                        class="grid aspect-square place-items-center rounded-xl border border-white/10 bg-white/[0.06] text-xl font-black text-lime-200"
                                    >
                                        {{ digit }}
                                    </div>
                                </div>
                                <div
                                    class="mt-5 flex items-center justify-between rounded-2xl bg-black/20 px-4 py-3 text-xs text-white/55"
                                >
                                    <span
                                        >Logic level
                                        <b class="text-white">Medium</b></span
                                    ><span
                                        >Attempts
                                        <b class="text-white">08 max</b></span
                                    >
                                </div>
                                <div
                                    class="mt-4 flex items-center gap-2 text-xs font-semibold text-lime-200"
                                >
                                    <span>✦</span> Can you solve it before the
                                    clock runs out?
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section id="games" class="mx-auto max-w-7xl px-5 py-12 sm:px-8">
                <div
                    class="mb-8 flex flex-wrap items-end justify-between gap-4"
                >
                    <div>
                        <p
                            class="text-xs font-black tracking-[.2em] text-emerald-700 uppercase"
                        >
                            Choose your challenge
                        </p>
                        <h2
                            class="mt-2 text-3xl font-black tracking-tight sm:text-4xl"
                        >
                            Pick a game. Get in the zone.
                        </h2>
                        <p class="mt-2 text-sm text-slate-500">
                            No account needed. Your first challenge is one click
                            away.
                        </p>
                    </div>
                    <span
                        class="rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-500"
                        >{{ String(puzzles.length).padStart(2, '0') }} games
                        live</span
                    >
                </div>

                <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="puzzle in puzzles"
                        :key="puzzle.id"
                        class="group relative overflow-hidden rounded-[1.75rem] border border-emerald-950/5 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-emerald-950/5"
                    >
                        <div
                            class="absolute -top-8 -right-8 h-32 w-32 rounded-full bg-lime-100 transition group-hover:scale-125"
                        ></div>
                        <div class="relative flex items-center justify-between">
                            <span
                                class="grid h-14 w-14 place-items-center rounded-2xl bg-[#17251f] text-2xl text-lime-300"
                                >{{ engineIcon(puzzle.game_engine) }}</span
                            ><span
                                class="rounded-full bg-emerald-50 px-3 py-1 text-[10px] font-black tracking-wider text-emerald-700 uppercase"
                                >{{ puzzle.difficulty }}</span
                            >
                        </div>
                        <p
                            class="relative mt-5 text-[10px] font-black tracking-[.16em] text-slate-400 uppercase"
                        >
                            {{ puzzle.engine_label }}
                        </p>
                        <h3 class="relative mt-1 text-xl font-black">
                            {{ puzzle.title }}
                        </h3>
                        <p
                            class="relative mt-2 min-h-12 text-sm leading-6 text-slate-500"
                        >
                            {{ puzzle.description }}
                        </p>
                        <div
                            class="relative mt-6 flex items-center justify-between border-t border-slate-100 pt-5 text-xs font-semibold text-slate-400"
                        >
                            <span
                                >◷
                                {{ Math.ceil(puzzle.time_limit_seconds / 60) }}
                                min</span
                            ><span>{{ puzzle.max_attempts }} attempts</span>
                        </div>
                        <button
                            @click="startPuzzle(puzzle)"
                            class="relative mt-5 w-full rounded-full px-5 py-3.5 text-sm font-black transition"
                            :class="
                                puzzle.attempt_status
                                    ? 'border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                                    : 'bg-[#17251f] text-white hover:bg-emerald-800'
                            "
                        >
                            <span v-if="puzzle.attempt_status === 'playing'"
                                >Continue challenge
                                <span class="ml-1 text-emerald-500"
                                    >↗</span
                                ></span
                            >
                            <span v-else-if="puzzle.attempt_status === 'won'"
                                >View completed result
                                <span class="ml-1 text-emerald-600"
                                    >✓</span
                                ></span
                            >
                            <span v-else-if="puzzle.attempt_status === 'lost'"
                                >View attempt <span class="ml-1">↗</span></span
                            >
                            <span v-else
                                >Play now
                                <span class="ml-1 text-lime-300">↗</span></span
                            >
                        </button>
                    </article>
                    <article
                        v-if="!puzzles.length"
                        class="rounded-[1.75rem] border border-dashed border-slate-300 bg-white/60 p-10 text-center md:col-span-2 lg:col-span-3"
                    >
                        <div class="text-3xl">🧩</div>
                        <h3 class="mt-3 text-xl font-black">
                            No live puzzles yet
                        </h3>
                        <p class="mt-2 text-sm text-slate-500">
                            An admin can publish the first challenge from the
                            Filament dashboard.
                        </p>
                    </article>
                </div>
            </section>

            <section
                id="leaderboard"
                class="mx-auto max-w-7xl px-5 py-14 sm:px-8"
            >
                <div
                    class="overflow-hidden rounded-[2rem] bg-[#e9eee5] px-6 py-10 sm:px-10 lg:px-14"
                >
                    <div
                        class="grid gap-10 lg:grid-cols-[.85fr_1.15fr] lg:items-center"
                    >
                        <div>
                            <p
                                class="text-xs font-black tracking-[.2em] text-emerald-700 uppercase"
                            >
                                The minds behind the scores
                            </p>
                            <h2 class="mt-3 text-4xl font-black tracking-tight">
                                The leaderboard is waiting for
                                <span class="text-emerald-700">you.</span>
                            </h2>
                            <p
                                class="mt-4 max-w-md text-sm leading-7 text-slate-500"
                            >
                                Every solve counts. Every point matters. Play
                                your best game and claim your place among the
                                sharpest minds.
                            </p>
                            <a
                                href="#games"
                                class="mt-7 inline-flex rounded-full bg-[#17251f] px-6 py-3.5 text-sm font-black text-white transition hover:bg-emerald-800"
                                >Earn your first points
                                <span class="ml-2 text-lime-300">→</span></a
                            >
                        </div>
                        <div class="grid grid-cols-3 items-end gap-3 sm:gap-5">
                            <div
                                v-for="(place, index) in [
                                    places[1],
                                    places[0],
                                    places[2],
                                ]"
                                :key="place.label"
                                class="text-center"
                            >
                                <div class="mb-3 flex flex-col items-center">
                                    <div
                                        class="mb-2 grid h-14 w-14 place-items-center overflow-hidden rounded-full border-4 border-white bg-white text-xl font-black text-emerald-800 shadow-md"
                                    >
                                        <img
                                            v-if="
                                                podiumPlayers[index]?.avatar_url
                                            "
                                            :src="
                                                podiumPlayers[index]
                                                    ?.avatar_url ?? undefined
                                            "
                                            class="h-full w-full object-cover"
                                            alt="Player avatar"
                                        />
                                        <span v-else>{{
                                            podiumPlayers[index]
                                                ? initials(
                                                      podiumPlayers[index]
                                                          ?.name ?? '',
                                                  )
                                                : '✦'
                                        }}</span>
                                    </div>
                                    <div
                                        class="max-w-full truncate text-xs font-black text-[#17251f] sm:text-sm"
                                    >
                                        {{
                                            podiumPlayers[index]?.name ??
                                            'Open spot'
                                        }}
                                    </div>
                                    <div
                                        class="mt-1 text-[10px] font-semibold text-slate-500"
                                    >
                                        {{
                                            podiumPlayers[index]
                                                ? formatNumber(
                                                      podiumPlayers[index]
                                                          ?.score ?? 0,
                                                  ) + ' pts'
                                                : 'Be the first'
                                        }}
                                    </div>
                                </div>
                                <div
                                    :class="[
                                        'flex flex-col items-center justify-center rounded-t-2xl bg-gradient-to-b px-2 text-white shadow-lg',
                                        place.color,
                                        place.height,
                                    ]"
                                >
                                    <span class="text-2xl">{{
                                        place.icon
                                    }}</span
                                    ><span
                                        class="mt-1 text-xs font-black tracking-widest text-[#17251f]/70"
                                        >{{ place.label }}</span
                                    >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section
                id="how-to-play"
                class="mx-auto max-w-7xl px-5 py-14 sm:px-8"
            >
                <div class="text-center">
                    <p
                        class="text-xs font-black tracking-[.2em] text-emerald-700 uppercase"
                    >
                        Simple as that
                    </p>
                    <h2
                        class="mt-2 text-3xl font-black tracking-tight sm:text-4xl"
                    >
                        Three steps. One sharper you.
                    </h2>
                </div>
                <div class="mt-10 grid gap-5 md:grid-cols-3">
                    <div
                        class="rounded-3xl border border-slate-200 bg-white p-6"
                    >
                        <span class="text-sm font-black text-emerald-700"
                            >01 / PLAY</span
                        >
                        <div class="mt-5 text-3xl">🧩</div>
                        <h3 class="mt-4 font-black">Pick a challenge</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-500">
                            Jump straight into a puzzle. No account or signup to
                            slow you down.
                        </p>
                    </div>
                    <div
                        class="rounded-3xl border border-slate-200 bg-white p-6"
                    >
                        <span class="text-sm font-black text-emerald-700"
                            >02 / SOLVE</span
                        >
                        <div class="mt-5 text-3xl">⚡</div>
                        <h3 class="mt-4 font-black">Beat the clock</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-500">
                            Think carefully, use fewer attempts, and score more
                            points.
                        </p>
                    </div>
                    <div
                        class="rounded-3xl border border-slate-200 bg-white p-6"
                    >
                        <span class="text-sm font-black text-emerald-700"
                            >03 / CLAIM</span
                        >
                        <div class="mt-5 text-3xl">🏆</div>
                        <h3 class="mt-4 font-black">Own your result</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-500">
                            Win a puzzle, choose your player name, collect
                            badges, and join the board.
                        </p>
                    </div>
                </div>
            </section>
        </main>

        <footer class="mt-10 border-t border-slate-200 bg-white">
            <div
                class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-8 text-sm sm:px-8"
            >
                <div class="font-black">
                    mind<span class="text-emerald-600">sprint</span
                    ><span class="ml-2 text-xs font-normal text-slate-400"
                        >A little challenge goes a long way.</span
                    >
                </div>
                <div class="text-xs font-medium text-slate-400">
                    © {{ currentYear }} MindSprint. Keep your mind moving.
                </div>
            </div>
        </footer>
    </div>
</template>
