<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import EngineRenderer from '@/components/PuzzleEngines/EngineRenderer.vue';

interface Badge {
    slug: string;
    name: string;
    description: string;
    emoji: string;
}
interface Guess {
    id: number;
    guess: string;
    is_correct: boolean;
    attempt_number: number;
}
interface Puzzle {
    slug: string;
    title: string;
    description: string;
    difficulty: string;
    time_limit_seconds: number;
    max_attempts: number;
    game_engine: string;
    engine_label: string;
    attempt_label: string;
    engine_state: Record<string, unknown>;
    public_config: Record<string, unknown>;
    public_data: {
        intro: string;
        clues: { code: string; hint: string }[];
        rules: string[];
        input_label: string;
    };
}

const props = defineProps<{
    game: {
        id: string;
        status: 'playing' | 'won' | 'lost';
        attempts_count: number;
        score: number;
        elapsed_seconds: number;
        remaining_seconds: number;
        awarded_badges: Badge[];
        claimed: boolean;
        player_name: string | null;
        player_rank: number | null;
        guesses: Guess[];
    };
    puzzle: Puzzle;
}>();

const page = usePage();
const remaining = ref(props.game.remaining_seconds);
const submitting = ref(false);
const claimForm = useForm<{ display_name: string; avatar: File | null }>({
    display_name: '',
    avatar: null,
});
const avatarPreview = ref<string | null>(null);
let timer: ReturnType<typeof setInterval> | undefined;
let expirySent = false;

const flashResult = computed(
    () =>
        (page.props as any).flash?.engine_result as {
            accepted?: boolean;
            completed?: boolean;
            message?: string;
        } | null,
);
const formattedTime = computed(
    () =>
        `${String(Math.floor(remaining.value / 60)).padStart(2, '0')}:${String(remaining.value % 60).padStart(2, '0')}`,
);
const attemptsProgress = computed(() =>
    Math.min(
        100,
        (props.game.attempts_count / props.puzzle.max_attempts) * 100,
    ),
);
const elapsedLabel = computed(
    () =>
        `${Math.floor(props.game.elapsed_seconds / 60)}m ${props.game.elapsed_seconds % 60}s`,
);
const canPlay = computed(
    () =>
        props.game.status === 'playing' &&
        remaining.value > 0 &&
        !submitting.value,
);

const submitEngine = (payload: Record<string, any>) => {
    if (!canPlay.value) return;
    submitting.value = true;
    router.post(`/play/${props.game.id}/guess`, payload, {
        preserveScroll: true,
        onFinish: () => {
            submitting.value = false;
        },
    });
};

const expire = () => {
    if (expirySent || props.game.status !== 'playing') return;
    expirySent = true;
    router.post(`/play/${props.game.id}/expire`, {}, { preserveScroll: true });
};

const submitClaim = () =>
    claimForm.post(`/play/${props.game.id}/claim`, {
        forceFormData: true,
        preserveScroll: true,
    });

const chooseAvatar = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    claimForm.avatar = file;
    avatarPreview.value = file ? URL.createObjectURL(file) : null;
};

watch(
    () => props.game.remaining_seconds,
    (value) => {
        if (props.game.status === 'playing' && !expirySent)
            remaining.value = value;
    },
);

onMounted(() => {
    if (props.game.status !== 'playing') return;
    timer = setInterval(() => {
        if (remaining.value > 0) remaining.value -= 1;
        if (remaining.value <= 0) {
            remaining.value = 0;
            expire();
        }
    }, 1000);
});

onUnmounted(() => {
    if (timer) clearInterval(timer);
    if (avatarPreview.value) URL.revokeObjectURL(avatarPreview.value);
});
</script>

<template>
    <Head :title="`${puzzle.title} — MindSprint`" />

    <div class="min-h-screen bg-[#f7f8f4] text-[#17231f] selection:bg-lime-200">
        <header
            class="mx-auto flex max-w-6xl items-center justify-between px-5 py-6 sm:px-8"
        >
            <a
                href="/"
                class="flex items-center gap-3"
                aria-label="MindSprint home"
            >
                <span
                    class="grid h-10 w-10 place-items-center rounded-[14px] bg-[#17251f] text-lg text-lime-300"
                    >✳</span
                >
                <span class="text-lg font-black tracking-tight"
                    >mind<span class="text-emerald-600">sprint</span></span
                >
            </a>
            <a
                href="/"
                class="text-sm font-semibold text-slate-500 transition hover:text-emerald-700"
                >← Back to puzzles</a
            >
        </header>

        <main class="mx-auto max-w-6xl px-5 pt-5 pb-20 sm:px-8">
            <div
                class="mb-10 flex flex-wrap items-end justify-between gap-5 border-b border-slate-200/80 pb-7"
            >
                <div class="max-w-3xl">
                    <div
                        class="flex items-center gap-2 text-[11px] font-black tracking-[.2em] text-emerald-700 uppercase"
                    >
                        <span>{{ puzzle.engine_label }}</span>
                        <span class="text-slate-300">/</span>
                        <span>{{ puzzle.difficulty }}</span>
                    </div>
                    <h1
                        class="mt-3 text-4xl font-black tracking-[-.045em] sm:text-5xl"
                    >
                        {{ puzzle.title
                        }}<span class="text-emerald-600">.</span>
                    </h1>
                    <p
                        class="mt-3 text-sm leading-6 text-slate-500 sm:text-base"
                    >
                        {{ puzzle.description }}
                    </p>
                </div>

                <div
                    v-if="game.status === 'playing'"
                    class="flex items-center gap-3 rounded-full border border-slate-200 bg-white px-4 py-2.5"
                >
                    <span
                        class="h-2 w-2 rounded-full"
                        :class="
                            remaining <= 30 ? 'bg-rose-500' : 'bg-emerald-500'
                        "
                    ></span>
                    <span
                        class="text-[10px] font-black tracking-[.16em] text-slate-400 uppercase"
                        >Time left</span
                    >
                    <span
                        class="font-mono text-xl font-bold tabular-nums"
                        :class="
                            remaining <= 30 ? 'text-rose-600' : 'text-[#17251f]'
                        "
                        >{{ formattedTime }}</span
                    >
                </div>
            </div>

            <div
                v-if="game.status === 'playing'"
                class="grid gap-12 lg:grid-cols-[minmax(0,1fr)_260px] lg:gap-14"
            >
                <section class="min-w-0">
                    <div
                        class="flex flex-wrap items-start justify-between gap-4"
                    >
                        <div>
                            <p
                                class="text-[11px] font-black tracking-[.2em] text-emerald-700 uppercase"
                            >
                                Your mission
                            </p>
                            <h2
                                class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl"
                            >
                                {{ puzzle.public_data.intro }}
                            </h2>
                        </div>
                        <span
                            class="shrink-0 text-xs font-bold text-slate-400 tabular-nums"
                            >{{ game.attempts_count }}
                            <span class="font-medium"
                                >/ {{ puzzle.max_attempts }}
                                {{ puzzle.attempt_label.toLowerCase() }}</span
                            ></span
                        >
                    </div>

                    <div
                        v-if="puzzle.public_data.rules?.length"
                        class="mt-6 border-l-2 border-emerald-300 py-1 pl-5"
                    >
                        <p
                            class="text-[10px] font-black tracking-[.18em] text-emerald-800 uppercase"
                        >
                            Keep in mind
                        </p>
                        <ul class="mt-2 grid gap-x-8 gap-y-2 sm:grid-cols-2">
                            <li
                                v-for="rule in puzzle.public_data.rules"
                                :key="rule"
                                class="flex items-start gap-2 text-xs leading-5 text-slate-500"
                            >
                                <span class="font-black text-emerald-600"
                                    >✓</span
                                ><span>{{ rule }}</span>
                            </li>
                        </ul>
                    </div>

                    <div
                        v-if="flashResult"
                        class="mt-6 rounded-2xl border px-5 py-4 text-sm font-semibold"
                        :class="
                            flashResult.accepted
                                ? 'border-emerald-200 bg-emerald-50 text-emerald-900'
                                : 'border-rose-200 bg-rose-50 text-rose-800'
                        "
                    >
                        {{ flashResult.message }}
                    </div>

                    <div class="mt-8">
                        <EngineRenderer
                            :puzzle="puzzle"
                            :disabled="!canPlay"
                            @submit="submitEngine"
                        />
                    </div>

                    <div
                        v-if="game.guesses.length"
                        class="mt-9 border-t border-slate-200 pt-6"
                    >
                        <div class="mb-4 flex items-center justify-between">
                            <h3 class="text-sm font-bold">Your recent moves</h3>
                            <span class="text-xs text-slate-400"
                                >{{ game.guesses.length }} recorded</span
                            >
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span
                                v-for="item in game.guesses.slice(-12)"
                                :key="item.id"
                                class="rounded-full px-3 py-1.5 text-xs font-semibold"
                                :class="
                                    item.is_correct
                                        ? 'bg-emerald-50 text-emerald-800'
                                        : 'bg-slate-100 text-slate-500'
                                "
                            >
                                {{ item.guess }}
                                <span class="ml-1">{{
                                    item.is_correct ? '✓' : '×'
                                }}</span>
                            </span>
                        </div>
                    </div>
                </section>

                <aside
                    class="border-t border-slate-200 pt-7 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-8"
                >
                    <section>
                        <div class="flex items-center justify-between">
                            <h3
                                class="text-[11px] font-black tracking-[.18em] text-slate-500 uppercase"
                            >
                                Challenge progress
                            </h3>
                            <span class="text-sm text-slate-400">◷</span>
                        </div>
                        <div class="mt-5 flex items-end gap-2">
                            <span
                                class="text-5xl font-bold tracking-tight tabular-nums"
                                >{{ game.attempts_count }}</span
                            >
                            <span class="pb-1.5 text-xs text-slate-400"
                                >of {{ puzzle.max_attempts }}
                                {{ puzzle.attempt_label.toLowerCase() }}</span
                            >
                        </div>
                        <div
                            class="mt-4 h-1.5 overflow-hidden rounded-full bg-slate-200"
                        >
                            <div
                                class="h-full rounded-full bg-emerald-500 transition-all"
                                :style="{ width: `${attemptsProgress}%` }"
                            ></div>
                        </div>
                    </section>

                    <section class="mt-9 border-t border-slate-200 pt-7">
                        <h3
                            class="text-[11px] font-black tracking-[.18em] text-slate-500 uppercase"
                        >
                            Potential rewards
                        </h3>
                        <div class="mt-5 space-y-5">
                            <div class="flex items-start gap-3">
                                <span class="text-xl leading-none">🏅</span>
                                <div>
                                    <p class="text-sm font-bold">
                                        Puzzle solver
                                    </p>
                                    <p
                                        class="mt-0.5 text-xs leading-5 text-slate-400"
                                    >
                                        Complete this
                                        {{ puzzle.engine_label.toLowerCase() }}
                                        challenge
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <span class="text-xl leading-none">⚡</span>
                                <div>
                                    <p class="text-sm font-bold">
                                        Speed Genius
                                    </p>
                                    <p
                                        class="mt-0.5 text-xs leading-5 text-slate-400"
                                    >
                                        Finish in 30 seconds or less
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <span class="text-xl leading-none">💎</span>
                                <div>
                                    <p class="text-sm font-bold">
                                        Flawless Mind
                                    </p>
                                    <p
                                        class="mt-0.5 text-xs leading-5 text-slate-400"
                                    >
                                        Keep your mistakes to zero
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <p
                        class="mt-8 border-t border-slate-200 pt-5 text-xs leading-5 text-slate-400"
                    >
                        One entry per puzzle on this browser. Your result can be
                        added to the public leaderboard if you win.
                    </p>
                </aside>
            </div>

            <section
                v-else-if="game.status === 'won'"
                class="mx-auto max-w-2xl py-8 text-center sm:py-12"
            >
                <div
                    class="mx-auto grid h-20 w-20 place-items-center rounded-full bg-lime-100 text-4xl"
                >
                    🏆
                </div>
                <p
                    class="mt-6 text-[11px] font-black tracking-[.2em] text-emerald-700 uppercase"
                >
                    Challenge completed
                </p>
                <h2 class="mt-2 text-4xl font-black tracking-tight">
                    You solved it!
                </h2>
                <p class="mt-3 text-sm text-slate-500">
                    A sharp solve. Here's how you did.
                </p>
                <div
                    class="mt-8 grid grid-cols-3 gap-3 border-y border-slate-200 py-6"
                >
                    <div>
                        <div class="text-2xl font-black text-emerald-700">
                            {{ game.score }}
                        </div>
                        <div
                            class="mt-1 text-[10px] font-bold tracking-wider text-slate-400 uppercase"
                        >
                            Points
                        </div>
                    </div>
                    <div>
                        <div class="text-2xl font-black">
                            {{ game.attempts_count }}
                        </div>
                        <div
                            class="mt-1 text-[10px] font-bold tracking-wider text-slate-400 uppercase"
                        >
                            {{ puzzle.attempt_label }}
                        </div>
                    </div>
                    <div>
                        <div class="text-2xl font-black">
                            {{ elapsedLabel }}
                        </div>
                        <div
                            class="mt-1 text-[10px] font-bold tracking-wider text-slate-400 uppercase"
                        >
                            Time
                        </div>
                    </div>
                </div>
                <div v-if="game.awarded_badges.length" class="mt-8">
                    <p
                        class="text-[11px] font-black tracking-[.18em] text-slate-400 uppercase"
                    >
                        Badges unlocked
                    </p>
                    <div class="mt-4 flex flex-wrap justify-center gap-3">
                        <div
                            v-for="badge in game.awarded_badges"
                            :key="badge.slug"
                            class="min-w-36 border-b border-slate-200 px-4 py-3 text-left"
                        >
                            <div class="text-xl">{{ badge.emoji }}</div>
                            <div class="mt-1 text-xs font-black">
                                {{ badge.name }}
                            </div>
                            <div
                                class="mt-1 text-[10px] leading-4 text-slate-500"
                            >
                                {{ badge.description }}
                            </div>
                        </div>
                    </div>
                </div>
                <div
                    v-if="game.claimed"
                    class="mt-8 border-y border-emerald-200 py-5"
                >
                    <div class="text-sm font-bold text-emerald-900">
                        Result added to the leaderboard
                    </div>
                    <div class="mt-2 text-sm text-emerald-800">
                        {{ game.player_name
                        }}<span v-if="game.player_rank">
                            · Rank #{{ game.player_rank }}</span
                        >
                    </div>
                    <div class="mt-1 text-xs text-emerald-700">
                        Your score is now part of the competition.
                    </div>
                </div>
                <form
                    v-else
                    class="mx-auto mt-9 max-w-lg text-left"
                    @submit.prevent="submitClaim"
                >
                    <h3 class="text-xl font-black">Claim your winning spot</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Choose the name people will see on the leaderboard. No
                        account required.
                    </p>
                    <label
                        class="mt-5 block text-xs font-bold text-slate-600"
                        for="display_name"
                        >Your player name</label
                    >
                    <input
                        id="display_name"
                        v-model="claimForm.display_name"
                        maxlength="32"
                        required
                        placeholder="e.g. PuzzleMaster"
                        class="mt-2 h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10"
                    />
                    <p
                        v-if="claimForm.errors.display_name"
                        class="mt-1 text-xs text-rose-600"
                    >
                        {{ claimForm.errors.display_name }}
                    </p>
                    <label class="mt-5 block text-xs font-bold text-slate-600"
                        >Avatar
                        <span class="font-medium text-slate-400"
                            >(optional)</span
                        ></label
                    >
                    <div class="mt-2 flex items-center gap-4">
                        <div
                            class="grid h-14 w-14 place-items-center overflow-hidden rounded-full bg-slate-100 text-2xl text-slate-400"
                        >
                            <img
                                v-if="avatarPreview"
                                :src="avatarPreview"
                                class="h-full w-full object-cover"
                                alt="Avatar preview"
                            /><span v-else>☺</span>
                        </div>
                        <input
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            class="block w-full text-xs text-slate-500 file:mr-3 file:rounded-full file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-xs file:font-bold file:text-emerald-800 hover:file:bg-emerald-50"
                            @change="chooseAvatar"
                        />
                    </div>
                    <p
                        v-if="claimForm.errors.avatar"
                        class="mt-1 text-xs text-rose-600"
                    >
                        {{ claimForm.errors.avatar }}
                    </p>
                    <button
                        type="submit"
                        :disabled="
                            claimForm.processing ||
                            claimForm.display_name.trim().length < 2
                        "
                        class="mt-6 w-full rounded-xl bg-[#17251f] px-6 py-4 text-sm font-bold text-white transition hover:bg-emerald-800 disabled:opacity-40"
                    >
                        {{
                            claimForm.processing
                                ? 'Saving your result…'
                                : 'Add me to the leaderboard →'
                        }}
                    </button>
                </form>
                <a
                    href="/"
                    class="mt-8 inline-flex text-sm font-bold text-slate-500 transition hover:text-emerald-700"
                    >Explore other puzzles →</a
                >
            </section>

            <section v-else class="mx-auto max-w-xl py-10 text-center sm:py-14">
                <div
                    class="mx-auto grid h-20 w-20 place-items-center rounded-full bg-orange-100 text-4xl"
                >
                    🛡️
                </div>
                <p
                    class="mt-6 text-[11px] font-black tracking-[.2em] text-orange-600 uppercase"
                >
                    Challenge ended
                </p>
                <h2 class="mt-2 text-4xl font-black tracking-tight">
                    That one got away.
                </h2>
                <p class="mt-3 text-sm leading-6 text-slate-500">
                    You used {{ game.attempts_count }}
                    {{ puzzle.attempt_label.toLowerCase() }}. Every puzzle makes
                    you sharper.
                </p>
                <div
                    v-if="game.awarded_badges.length"
                    class="mx-auto mt-7 inline-flex items-center gap-3 border-y border-orange-200 py-4 text-left"
                >
                    <span class="text-2xl">{{
                        game.awarded_badges[0].emoji
                    }}</span>
                    <span
                        ><span class="block text-sm font-bold">{{
                            game.awarded_badges[0].name
                        }}</span
                        ><span class="block text-xs text-slate-500">{{
                            game.awarded_badges[0].description
                        }}</span></span
                    >
                </div>
                <p
                    class="mx-auto mt-7 max-w-md text-xs leading-5 text-slate-400"
                >
                    This puzzle allows one entry per browser to keep the
                    competition fair. You can still try another challenge.
                </p>
                <a
                    href="/"
                    class="mt-8 inline-flex rounded-xl bg-[#17251f] px-7 py-4 text-sm font-bold text-white transition hover:bg-emerald-800"
                    >Explore other puzzles →</a
                >
            </section>
        </main>
    </div>
</template>
