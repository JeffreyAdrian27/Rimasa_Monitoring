<template>
    <div
        v-if="total > perPage"
        class="px-3 sm:px-4 py-2.5 border-t border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs"
    >
        <span class="text-slate-500 tabular-nums text-center sm:text-left">
            Menampilkan <strong class="text-slate-700">{{ startIndex }}–{{ endIndex }}</strong> dari <strong class="text-slate-700">{{ total }}</strong> data
        </span>
        <div class="flex flex-wrap items-center justify-center gap-1">
            <button
                type="button"
                :disabled="page <= 1"
                @click="$emit('update:page', page - 1)"
                class="px-2.5 py-1 rounded-md border border-slate-200 bg-white hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed text-slate-700 font-medium cursor-pointer"
            >
                ‹ Prev
            </button>
            <template v-for="(item, idx) in pageItems" :key="idx">
                <span v-if="item === '...'" class="px-1.5 text-slate-400 select-none">…</span>
                <button
                    v-else
                    type="button"
                    @click="$emit('update:page', item)"
                    class="min-w-[28px] px-2 py-1 rounded-md border text-xs font-semibold tabular-nums cursor-pointer transition-colors"
                    :class="
                        item === page
                            ? 'bg-slate-900 border-slate-900 text-white'
                            : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-100'
                    "
                >
                    {{ item }}
                </button>
            </template>
            <button
                type="button"
                :disabled="page >= totalPages"
                @click="$emit('update:page', page + 1)"
                class="px-2.5 py-1 rounded-md border border-slate-200 bg-white hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed text-slate-700 font-medium cursor-pointer"
            >
                Next ›
            </button>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    page: { type: Number, required: true },
    total: { type: Number, required: true },
    perPage: { type: Number, default: 10 },
});

defineEmits(['update:page']);

const totalPages = computed(() => Math.max(1, Math.ceil(props.total / props.perPage)));
const startIndex = computed(() => (props.total === 0 ? 0 : (props.page - 1) * props.perPage + 1));
const endIndex = computed(() => Math.min(props.total, props.page * props.perPage));

const pageItems = computed(() => {
    const tp = totalPages.value;
    const cur = props.page;
    if (tp <= 5) {
        return Array.from({ length: tp }, (_, i) => i + 1);
    }
    const items = [1];
    let start = Math.max(2, cur - 1);
    let end = Math.min(tp - 1, cur + 1);
    if (cur <= 2) end = Math.min(tp - 1, 3);
    if (cur >= tp - 1) start = Math.max(2, tp - 2);
    if (start > 2) items.push('...');
    for (let i = start; i <= end; i++) items.push(i);
    if (end < tp - 1) items.push('...');
    items.push(tp);
    return items;
});
</script>
