<template>
    <div ref="rootRef" class="relative" :class="compact ? 'w-full sm:w-auto sm:min-w-[140px]' : 'w-full'">
        <button
            type="button"
            :disabled="disabled"
            @click="toggleOpen"
            class="w-full flex items-center justify-between gap-1.5 rounded-lg border border-slate-300 bg-white text-left transition-colors focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed cursor-pointer"
            :class="compact ? 'px-2.5 h-[34px] text-xs' : 'px-3 h-[38px] text-sm'"
        >
            <span class="truncate" :class="selectedOption ? 'text-slate-900' : 'text-slate-400'">
                {{ selectedOption ? selectedOption.label : placeholder }}
            </span>
            <span class="flex items-center gap-1 shrink-0 text-slate-400">
                <span
                    v-if="clearable && selectedOption && !disabled"
                    @click.stop="selectOption(emptyValue)"
                    class="hover:text-slate-700 px-0.5 leading-none"
                    title="Kosongkan"
                >
                    ✕
                </span>
                <ChevronDown class="w-3.5 h-3.5 transition-transform" :class="open ? 'rotate-180' : ''" />
            </span>
        </button>

        <div
            v-if="open && !disabled"
            class="absolute left-0 right-0 mt-1 z-30 bg-white border border-slate-200 rounded-lg shadow-lg overflow-hidden min-w-[180px] max-w-[calc(100vw-2rem)]"
        >
            <div class="p-1.5 border-b border-slate-100 bg-slate-50">
                <input
                    ref="searchInputRef"
                    v-model="query"
                    type="text"
                    placeholder="Ketik untuk cari..."
                    @keydown.esc.prevent="open = false"
                    @keydown.enter.prevent="selectFirstMatch"
                    class="w-full px-2.5 py-1.5 rounded-md border border-slate-200 bg-white text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-sky-500"
                />
            </div>
            <div class="max-h-48 overflow-y-auto py-1">
                <button
                    v-if="clearable"
                    type="button"
                    @click="selectOption(emptyValue)"
                    class="w-full px-3 py-1.5 text-left text-xs text-slate-500 hover:bg-slate-50 cursor-pointer"
                >
                    {{ placeholder }}
                </button>
                <button
                    v-for="opt in filteredOptions"
                    :key="String(opt.value)"
                    type="button"
                    @click="selectOption(opt.value)"
                    class="w-full px-3 py-1.5 text-left text-xs flex items-center justify-between gap-2 cursor-pointer transition-colors"
                    :class="
                        opt.value === modelValue
                            ? 'bg-sky-50 text-sky-700 font-semibold'
                            : 'text-slate-700 hover:bg-slate-50'
                    "
                >
                    <span class="truncate">{{ opt.label }}</span>
                    <span v-if="opt.badge" class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-slate-600 shrink-0">
                        {{ opt.badge }}
                    </span>
                </button>
                <div v-if="!filteredOptions.length && !canCreate" class="px-3 py-2 text-xs text-slate-400 text-center">
                    Tidak ditemukan
                </div>
                <button
                    v-if="canCreate"
                    type="button"
                    @click="triggerCreate"
                    class="w-full px-3 py-2 text-left text-xs font-semibold text-sky-700 bg-sky-50/70 hover:bg-sky-100 border-t border-slate-100 flex items-center gap-1.5 cursor-pointer transition-colors"
                >
                    <span>{{ createLabel }}</span>
                    <span class="truncate font-bold">"{{ query.trim() }}"</span>
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { ChevronDown } from 'lucide-vue-next';

const props = defineProps({
    modelValue: { type: [String, Number, null], default: null },
    options: { type: Array, default: () => [] }, // [{ value, label, badge? }]
    placeholder: { type: String, default: '-- Pilih --' },
    disabled: { type: Boolean, default: false },
    compact: { type: Boolean, default: false },
    clearable: { type: Boolean, default: true },
    emptyValue: { type: [String, Number, null], default: null },
    creatable: { type: Boolean, default: false },
    createLabel: { type: String, default: '+ Tambah' },
});

const emit = defineEmits(['update:modelValue', 'change', 'create']);

const rootRef = ref(null);
const searchInputRef = ref(null);
const open = ref(false);
const query = ref('');

const selectedOption = computed(() => props.options.find((o) => o.value === props.modelValue) || null);

const filteredOptions = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return props.options;
    return props.options.filter(
        (o) =>
            String(o.label || '').toLowerCase().includes(q) ||
            String(o.badge || '').toLowerCase().includes(q)
    );
});

async function toggleOpen() {
    if (props.disabled) return;
    open.value = !open.value;
    if (open.value) {
        query.value = '';
        await nextTick();
        searchInputRef.value?.focus();
    }
}

function selectOption(val) {
    emit('update:modelValue', val);
    emit('change', val);
    open.value = false;
    query.value = '';
}

const canCreate = computed(() => {
    if (!props.creatable) return false;
    const q = query.value.trim().toLowerCase();
    if (!q) return false;
    return !props.options.some((o) => String(o.label || '').trim().toLowerCase() === q);
});

function triggerCreate() {
    const val = query.value.trim();
    if (!val) return;
    emit('create', val);
    open.value = false;
    query.value = '';
}

function selectFirstMatch() {
    if (filteredOptions.value.length > 0) {
        selectOption(filteredOptions.value[0].value);
    } else if (canCreate.value) {
        triggerCreate();
    }
}

function onClickOutside(e) {
    if (rootRef.value && !rootRef.value.contains(e.target)) {
        open.value = false;
    }
}

onMounted(() => document.addEventListener('mousedown', onClickOutside));
onBeforeUnmount(() => document.removeEventListener('mousedown', onClickOutside));
</script>
