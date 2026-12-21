<template>
    <div class="min-h-screen flex bg-slate-50">
        <!-- Sidebar -->
        <aside
            :class="[
                'no-print fixed inset-y-0 left-0 z-40 h-dvh bg-slate-900 text-slate-100 flex flex-col shrink-0 transition-all duration-300 ease-in-out lg:sticky lg:top-0 lg:h-screen overflow-hidden max-w-[85vw]',
                mobileOpen ? 'translate-x-0 w-64' : '-translate-x-full w-64',
                desktopOpen ? 'lg:translate-x-0 lg:w-64 lg:opacity-100' : 'lg:-translate-x-full lg:w-0 lg:opacity-0'
            ]"
        >
            <div class="h-16 px-4 flex items-center justify-between gap-2 border-b border-slate-800 min-w-[16rem]">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 flex items-center justify-center shrink-0">
                        <img src="/images/rimasa-icon.png?v=2" alt="Rimasa" class="w-full h-full object-contain" />
                    </div>
                    <div class="leading-tight">
                        <div class="font-semibold text-sm tracking-tight text-white">RIMASA</div>
                        <div class="text-[11px] text-slate-400">Fleet & Crew Monitoring</div>
                    </div>
                </div>
                <button
                    type="button"
                    @click="closeSidebar"
                    title="Tutup Sidebar"
                    aria-label="Tutup sidebar"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-transform duration-200 hover:rotate-90 cursor-pointer shrink-0"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <!-- Sidebar Menu Search -->
            <div class="px-3 pt-3 pb-1 min-w-[16rem]">
                <div class="relative">
                    <Search class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                        v-model="menuSearch"
                        type="text"
                        placeholder="Cari menu..."
                        aria-label="Cari menu sidebar"
                        @keydown.esc="menuSearch = ''"
                        @keydown.enter.prevent="navigateFirstMatch"
                        class="w-full h-8 pl-8 pr-7 rounded-lg bg-slate-800/80 border border-slate-700/80 text-xs text-slate-100 placeholder-slate-400 focus:outline-none focus:border-sky-500 focus:ring-1 focus:ring-sky-500 transition-colors"
                    />
                    <button
                        v-if="menuSearch"
                        type="button"
                        @click="menuSearch = ''"
                        title="Hapus pencarian"
                        aria-label="Hapus pencarian menu"
                        class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white cursor-pointer"
                    >
                        <X class="w-3.5 h-3.5" />
                    </button>
                </div>
            </div>

            <nav class="flex-1 overflow-y-auto no-scrollbar px-3 py-3 space-y-3">
                <template v-for="(items, group) in filteredGroupedNav" :key="group">
                    <!-- Section Heading for Master menus -->
                    <div
                        v-if="group === firstMasterGroup"
                        class="pt-2 px-3 -mb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400"
                    >
                        Master
                    </div>

                    <!-- Skip standalone 'Potongan' because it renders nested inside Master Tunjangan & Potongan -->
                    <template v-if="group === 'Potongan'" />

                    <!-- Standalone Menu Item without group label (e.g. Master Proyek / Lokasi) -->
                    <div v-else-if="group === 'Standalone'" class="space-y-0.5">
                        <router-link
                            v-for="item in items"
                            :key="item.key"
                            :to="item.route_path"
                            @click="mobileOpen = false"
                            class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors"
                            :class="
                                $route.path === item.route_path
                                    ? 'bg-sky-600 text-white'
                                    : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                            "
                        >
                            <component :is="iconFor(item.key)" class="w-4 h-4 shrink-0 text-sky-400" />
                            <span class="leading-snug text-left">{{ item.name }}</span>
                        </router-link>
                    </div>

                    <!-- Collapsible Parent Menu: Master Tunjangan & Potongan (with nested Potongan submenu) -->
                    <div v-else-if="group === 'Master Tunjangan & Potongan'">
                        <button
                            type="button"
                            @click="toggleGroup(group)"
                            class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-sm font-medium transition-colors cursor-pointer"
                            :class="
                                isGroupActive([...items, ...filteredPotonganItems])
                                    ? 'bg-slate-800 text-white'
                                    : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                            "
                        >
                            <span class="flex items-center gap-2.5 min-w-0">
                                <Coins class="w-4 h-4 shrink-0 text-sky-400" />
                                <span class="leading-snug text-left">Master Tunjangan & Potongan</span>
                            </span>
                            <ChevronDown
                                class="w-4 h-4 shrink-0 text-slate-400 transition-transform duration-150"
                                :class="isGroupOpen(group) ? 'rotate-180' : ''"
                            />
                        </button>
                        <div v-show="isGroupOpen(group)" class="mt-1 ml-4 pl-3 border-l border-slate-800 space-y-0.5">
                            <router-link
                                v-for="item in items"
                                :key="item.key"
                                :to="item.route_path"
                                @click="mobileOpen = false"
                                class="flex items-center gap-2.5 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors"
                                :class="
                                    $route.path === item.route_path
                                        ? 'bg-sky-600 text-white'
                                        : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                                "
                            >
                                <component :is="iconFor(item.key)" class="w-3.5 h-3.5 shrink-0" />
                                <span class="truncate">{{ item.name }}</span>
                            </router-link>

                            <!-- Nested Collapsible Submenu: Potongan -->
                            <div v-if="filteredPotonganItems.length">
                                <button
                                    type="button"
                                    @click="toggleGroup('Potongan')"
                                    class="w-full flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors cursor-pointer"
                                    :class="
                                        isGroupActive(filteredPotonganItems)
                                            ? 'bg-slate-800 text-white'
                                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                                    "
                                >
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <Scissors class="w-3.5 h-3.5 shrink-0 text-rose-400" />
                                        <span class="truncate">Potongan</span>
                                    </span>
                                    <ChevronDown
                                        class="w-3.5 h-3.5 shrink-0 text-slate-400 transition-transform duration-150"
                                        :class="isGroupOpen('Potongan') ? 'rotate-180' : ''"
                                    />
                                </button>
                                <div v-show="isGroupOpen('Potongan')" class="mt-0.5 ml-3 pl-3 border-l border-slate-800 space-y-0.5">
                                    <router-link
                                        v-for="sub in filteredPotonganItems"
                                        :key="sub.key"
                                        :to="sub.route_path"
                                        @click="mobileOpen = false"
                                        class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs font-medium transition-colors"
                                        :class="
                                            $route.path === sub.route_path
                                                ? 'bg-sky-600 text-white'
                                                : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                                        "
                                    >
                                        <component :is="iconFor(sub.key)" class="w-3.5 h-3.5 shrink-0" />
                                        <span class="truncate">{{ sub.name }}</span>
                                    </router-link>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Special Collapsible Parent Menu for Master Crew & Master Armada -->
                    <div v-else-if="group === 'Master Crew' || group === 'Master Armada'">
                        <button
                            type="button"
                            @click="toggleGroup(group)"
                            class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-sm font-medium transition-colors cursor-pointer"
                            :class="
                                isGroupActive(items)
                                    ? 'bg-slate-800 text-white'
                                    : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                            "
                        >
                            <span class="flex items-center gap-2.5 min-w-0">
                                <component :is="group === 'Master Crew' ? Users : Ship" class="w-4 h-4 shrink-0 text-sky-400" />
                                <span class="truncate">{{ group }}</span>
                            </span>
                            <ChevronDown
                                class="w-4 h-4 shrink-0 text-slate-400 transition-transform duration-150"
                                :class="isGroupOpen(group) ? 'rotate-180' : ''"
                            />
                        </button>
                        <div v-show="isGroupOpen(group)" class="mt-1 ml-4 pl-3 border-l border-slate-800 space-y-0.5">
                            <router-link
                                v-for="item in items"
                                :key="item.key"
                                :to="item.route_path"
                                @click="mobileOpen = false"
                                class="flex items-center gap-2.5 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors"
                                :class="
                                    $route.path === item.route_path
                                        ? 'bg-sky-600 text-white'
                                        : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                                "
                            >
                                <component :is="iconFor(item.key)" class="w-3.5 h-3.5 shrink-0" />
                                <span class="truncate">{{ item.name }}</span>
                            </router-link>
                        </div>
                    </div>

                    <!-- Collapsible Parent Menu for Monitoring Dokumen Armada -->
                    <div v-else-if="group === 'Dokumen'" class="pt-2">
                        <div class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            {{ group }}
                        </div>
                        <button
                            type="button"
                            @click="toggleGroup('Monitoring Dokumen Armada')"
                            class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-sm font-medium transition-colors cursor-pointer"
                            :class="
                                isDokumenActive
                                    ? 'bg-slate-800 text-white'
                                    : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                            "
                        >
                            <span class="flex items-center gap-2.5 min-w-0">
                                <FileText class="w-4 h-4 shrink-0 text-sky-400" />
                                <span class="leading-snug text-left">Dokumen Armada</span>
                            </span>
                            <ChevronDown
                                class="w-4 h-4 shrink-0 text-slate-400 transition-transform duration-150"
                                :class="isGroupOpen('Monitoring Dokumen Armada') ? 'rotate-180' : ''"
                            />
                        </button>
                        <div v-show="isGroupOpen('Monitoring Dokumen Armada')" class="mt-1 ml-4 pl-3 border-l border-slate-800 space-y-0.5">
                            <router-link
                                v-for="sub in filteredDokumenSubmenus"
                                :key="sub.route_path"
                                :to="sub.route_path"
                                @click="mobileOpen = false"
                                class="flex items-center gap-2.5 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors"
                                :class="
                                    $route.path === sub.route_path
                                        ? 'bg-sky-600 text-white'
                                        : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                                "
                            >
                                <component :is="sub.icon" class="w-3.5 h-3.5 shrink-0" />
                                <span class="leading-snug text-left">{{ sub.name }}</span>
                            </router-link>
                        </div>
                    </div>

                    <!-- Collapsible Parent Menu for Asuransi Armada -->
                    <div v-else-if="group === 'Asuransi'" class="pt-2">
                        <div class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            {{ group }}
                        </div>
                        <button
                            type="button"
                            @click="toggleGroup('Asuransi Armada')"
                            class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-sm font-medium transition-colors cursor-pointer"
                            :class="
                                isAsuransiActive
                                    ? 'bg-slate-800 text-white'
                                    : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                            "
                        >
                            <span class="flex items-center gap-2.5 min-w-0">
                                <ShieldAlert class="w-4 h-4 shrink-0 text-sky-400" />
                                <span class="leading-snug text-left">Asuransi Armada</span>
                            </span>
                            <ChevronDown
                                class="w-4 h-4 shrink-0 text-slate-400 transition-transform duration-150"
                                :class="isGroupOpen('Asuransi Armada') ? 'rotate-180' : ''"
                            />
                        </button>
                        <div v-show="isGroupOpen('Asuransi Armada')" class="mt-1 ml-4 pl-3 border-l border-slate-800 space-y-0.5">
                            <router-link
                                v-for="sub in filteredAsuransiSubmenus"
                                :key="sub.route_path"
                                :to="sub.route_path"
                                @click="mobileOpen = false"
                                class="flex items-center gap-2.5 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors"
                                :class="
                                    $route.path === sub.route_path
                                        ? 'bg-sky-600 text-white'
                                        : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                                "
                            >
                                <component :is="sub.icon" class="w-3.5 h-3.5 shrink-0" />
                                <span class="leading-snug text-left">{{ sub.name }}</span>
                            </router-link>
                        </div>
                    </div>

                    <!-- Standard Groups -->
                    <div v-else class="pt-2">
                        <div class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            {{ group }}
                        </div>
                        <div class="space-y-0.5">
                            <router-link
                                v-for="item in items"
                                :key="item.key"
                                :to="item.route_path"
                                @click="mobileOpen = false"
                                class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors"
                                :class="
                                    $route.path === item.route_path
                                        ? 'bg-sky-600 text-white'
                                        : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                                "
                            >
                                <component :is="iconFor(item.key)" class="w-4 h-4 shrink-0" />
                                <span class="leading-snug text-left">{{ item.name }}</span>
                            </router-link>
                        </div>
                    </div>
                </template>

                <!-- Empty state when search yields no menu -->
                <div
                    v-if="isMenuSearching && Object.keys(filteredGroupedNav).length === 0"
                    class="px-3 py-6 text-center space-y-2"
                >
                    <div class="text-xs text-slate-400">Menu "<span class="text-slate-200 font-medium">{{ menuSearch.trim() }}</span>" tidak ditemukan.</div>
                    <button
                        type="button"
                        @click="menuSearch = ''"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-medium bg-slate-800 hover:bg-slate-700 text-sky-400 transition-colors cursor-pointer"
                    >
                        Reset pencarian
                    </button>
                </div>
            </nav>

            <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div class="min-w-0">
                        <div class="text-sm font-medium text-white truncate">{{ authStore.user?.name }}</div>
                        <div class="text-xs text-slate-400 uppercase tracking-wide">{{ roleLabel }}</div>
                    </div>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-emerald-500/15 text-emerald-300 border border-emerald-500/20">
                        <ShieldCheck class="w-3 h-3" /> Sesi Aman
                    </span>
                </div>
                <div class="space-y-1.5">
                    <button
                        @click="openChangePasswordModal"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-xs font-semibold bg-slate-800/80 hover:bg-sky-600 text-slate-200 hover:text-white transition-colors cursor-pointer"
                    >
                        <KeyRound class="w-3.5 h-3.5" />
                        <span>Ganti Password</span>
                        <span
                            v-if="recommendChangePassword"
                            title="Disarankan mengganti password sementara"
                            class="w-2 h-2 rounded-full bg-amber-400 shrink-0"
                        />
                    </button>
                    <button
                        @click="authStore.logout()"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-xs font-semibold bg-slate-800 hover:bg-rose-600 text-slate-200 hover:text-white transition-colors cursor-pointer"
                    >
                        <LogOut class="w-3.5 h-3.5" />
                        Keluar (Logout)
                    </button>
                </div>
            </div>
        </aside>

        <!-- Mobile overlay -->
        <transition
            enter-active-class="transition-opacity duration-200"
            leave-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            leave-to-class="opacity-0"
        >
            <div
                v-if="mobileOpen"
                class="fixed inset-0 z-30 bg-slate-950/60 lg:hidden"
                @click="mobileOpen = false"
            />
        </transition>

        <!-- Main content -->
        <div class="flex-1 flex flex-col min-w-0 overflow-x-hidden transition-all duration-300">
            <header class="no-print h-14 sm:h-16 bg-white border-b border-slate-200 px-3 sm:px-6 lg:px-8 flex items-center justify-between gap-2 sticky top-0 z-30">
                <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                    <!-- Animated Hamburger (appears smoothly only when sidebar is closed) -->
                    <button
                        type="button"
                        @click="openSidebar"
                        title="Buka Sidebar"
                        aria-label="Buka sidebar"
                        class="shrink-0 rounded-lg text-slate-700 hover:bg-slate-100 flex flex-col items-center justify-center gap-[5px] transition-all duration-300 ease-in-out overflow-hidden cursor-pointer"
                        :class="isSidebarOpen ? 'w-0 h-9 opacity-0 scale-75 -mr-2 sm:-mr-3 pointer-events-none' : 'w-9 h-9 opacity-100 scale-100'"
                    >
                        <span class="block w-5 h-[2px] bg-current rounded-full" />
                        <span class="block w-5 h-[2px] bg-current rounded-full" />
                        <span class="block w-5 h-[2px] bg-current rounded-full" />
                    </button>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-base font-semibold text-slate-900 truncate">{{ currentPageTitle }}</h1>
                    </div>
                </div>
                <div class="flex items-center gap-2 sm:gap-3 text-xs text-slate-600 shrink-0">
                    <div class="inline-flex items-center font-mono text-xs sm:text-sm font-semibold text-slate-900 tabular-nums tracking-tight select-none">
                        <span
                            v-for="(ch, idx) in clockChars"
                            :key="idx"
                            class="relative inline-flex items-center justify-center overflow-hidden h-5"
                            :class="ch === ':' ? 'w-1.5 sm:w-2 text-slate-400' : 'w-[8px] sm:w-[10px]'"
                        >
                            <span v-if="ch === ':'" class="leading-5">:</span>
                            <transition v-else name="digit-roll" mode="out-in">
                                <span :key="ch" class="inline-block leading-5">{{ ch }}</span>
                            </transition>
                        </span>
                    </div>
                    <span class="hidden md:block h-3.5 w-px bg-slate-200" />
                    <span class="hidden md:inline-flex items-center gap-1.5 font-medium text-slate-600 tabular-nums">
                        <CalendarDays class="w-3.5 h-3.5 text-slate-400" />
                        {{ todayDateLabel }}
                    </span>
                </div>
            </header>

            <main class="relative flex-1 p-3 sm:p-5 lg:p-8 max-w-7xl w-full mx-auto min-w-0">
                <transition
                    enter-active-class="transition-opacity duration-150"
                    leave-active-class="transition-opacity duration-150"
                    enter-from-class="opacity-0"
                    leave-to-class="opacity-0"
                >
                    <div
                        v-if="loadingState.isLoading"
                        class="no-print fixed inset-0 top-14 sm:top-16 z-30 bg-white/75 backdrop-blur-[2px] flex items-center justify-center transition-all duration-300"
                        :class="desktopOpen ? 'lg:left-64' : 'lg:left-0'"
                        role="status"
                        aria-label="Loading"
                    >
                        <svg class="w-12 h-12 spinner-arc" viewBox="0 0 50 50">
                            <circle
                                cx="25"
                                cy="25"
                                r="20"
                                fill="none"
                                stroke="#0061c2"
                                stroke-width="4.5"
                            />
                        </svg>
                    </div>
                </transition>
                <div
                    v-if="recommendChangePassword && !pwReminderDismissed"
                    class="no-print mb-4 px-4 py-3 rounded-xl bg-amber-50 border border-amber-200 flex flex-wrap items-center justify-between gap-3 text-xs text-amber-900"
                >
                    <div class="flex items-center gap-2.5 min-w-0">
                        <KeyRound class="w-4 h-4 text-amber-600 shrink-0" />
                        <span>
                            <strong>Pengingat Keamanan:</strong> Akun Anda masih menggunakan password awal/reset dari Admin. Disarankan untuk segera mengganti password pribadi Anda (opsional).
                        </span>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            @click="openChangePasswordModal"
                            class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-500 text-white font-semibold cursor-pointer whitespace-nowrap"
                        >
                            Ubah Password
                        </button>
                        <button
                            type="button"
                            @click="pwReminderDismissed = true"
                            title="Tutup pengingat"
                            class="p-1.5 rounded-lg text-amber-700 hover:bg-amber-100 cursor-pointer"
                        >
                            <X class="w-4 h-4" />
                        </button>
                    </div>
                </div>
                <slot />
            </main>
        </div>

        <!-- Modal Ganti Password (Self-Service) -->
        <div v-if="showPwModal" class="no-print fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-3 sm:p-4">
            <div class="bg-white rounded-xl max-w-md w-full max-h-[90vh] overflow-y-auto p-4 sm:p-6 shadow-2xl space-y-4">
                <div class="border-b border-slate-200 pb-3">
                    <h3 class="text-sm font-bold text-slate-900">Ganti Password Akun</h3>
                    <p class="text-xs text-slate-500">{{ authStore.user?.name }} ({{ authStore.user?.username }})</p>
                </div>

                <div
                    v-if="recommendChangePassword"
                    class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium"
                >
                    Akun Anda masih menggunakan password sementara dari Admin. Disarankan untuk menggantinya dengan password pribadi Anda.
                </div>

                <div v-if="pwNotice" class="p-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-medium">
                    {{ pwNotice }}
                </div>
                <div v-if="pwError" class="p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                    {{ pwError }}
                </div>

                <form @submit.prevent="submitChangePassword" class="space-y-3">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Password Lama</label>
                        <div class="relative">
                            <input
                                v-model="pwForm.current_password"
                                :type="pwVisible.current ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                class="w-full pl-3 pr-9 py-2 rounded-lg border border-slate-300 text-sm"
                            />
                            <button
                                type="button"
                                @click="pwVisible.current = !pwVisible.current"
                                class="absolute inset-y-0 right-0 px-2.5 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer"
                            >
                                <EyeOff v-if="pwVisible.current" class="w-4 h-4" />
                                <Eye v-else class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Password Baru (min. 8 karakter, huruf besar, kecil &amp; angka)</label>
                        <div class="relative">
                            <input
                                v-model="pwForm.new_password"
                                :type="pwVisible.next ? 'text' : 'password'"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                class="w-full pl-3 pr-9 py-2 rounded-lg border border-slate-300 text-sm"
                            />
                            <button
                                type="button"
                                @click="pwVisible.next = !pwVisible.next"
                                class="absolute inset-y-0 right-0 px-2.5 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer"
                            >
                                <EyeOff v-if="pwVisible.next" class="w-4 h-4" />
                                <Eye v-else class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Konfirmasi Password Baru</label>
                        <div class="relative">
                            <input
                                v-model="pwForm.new_password_confirmation"
                                :type="pwVisible.confirm ? 'text' : 'password'"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                class="w-full pl-3 pr-9 py-2 rounded-lg border border-slate-300 text-sm"
                            />
                            <button
                                type="button"
                                @click="pwVisible.confirm = !pwVisible.confirm"
                                class="absolute inset-y-0 right-0 px-2.5 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer"
                            >
                                <EyeOff v-if="pwVisible.confirm" class="w-4 h-4" />
                                <Eye v-else class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="showPwModal = false"
                            class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="pwSaving"
                            class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-xs font-semibold cursor-pointer"
                        >
                            {{ pwSaving ? 'Menyimpan...' : 'Simpan Password' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import {
    Anchor,
    Banknote,
    BellRing,
    Briefcase,
    Building2,
    CalendarCheck,
    CalendarDays,
    CalendarRange,
    CheckCircle2,
    ChevronDown,
    ClipboardCheck,
    ClipboardList,
    Clock,
    Coins,
    Eye,
    EyeOff,
    FileSpreadsheet,
    FileText,
    HeartPulse,
    KeyRound,
    LayoutDashboard,
    Lock,
    LogOut,
    MapPin,
    Menu,
    Navigation,
    ReceiptText,
    Scissors,
    Search,
    ShieldAlert,
    ShieldCheck,
    Ship,
    Table2,
    Utensils,
    Users,
    UserCog,
    UserMinus,
    Wallet,
    X,
} from 'lucide-vue-next';
import { authStore } from '@/stores/auth';
import { apiRequest, loadingState } from '@/services/api';

const route = useRoute();
const router = useRouter();
const mobileOpen = ref(false);
const desktopOpen = ref(true);
const menuSearch = ref('');
const windowWidth = ref(typeof window !== 'undefined' ? window.innerWidth : 1280);

function onWindowResize() {
    windowWidth.value = window.innerWidth;
}

const nowTick = ref(new Date());
let clockTimer = null;

onMounted(() => {
    window.addEventListener('resize', onWindowResize);
    clockTimer = setInterval(() => {
        nowTick.value = new Date();
    }, 1000);
});
onBeforeUnmount(() => {
    window.removeEventListener('resize', onWindowResize);
    if (clockTimer) clearInterval(clockTimer);
});

const isSidebarOpen = computed(() => (windowWidth.value < 1024 ? mobileOpen.value : desktopOpen.value));

function openSidebar() {
    if (windowWidth.value < 1024) {
        mobileOpen.value = true;
    } else {
        desktopOpen.value = true;
    }
}

function closeSidebar() {
    if (windowWidth.value < 1024) {
        mobileOpen.value = false;
    } else {
        desktopOpen.value = false;
    }
}
const showPwModal = ref(false);
const recommendChangePassword = computed(() => Boolean(authStore.user?.must_change_password));
const pwReminderDismissed = ref(false);
const pwSaving = ref(false);
const pwNotice = ref('');
const pwError = ref('');
const pwForm = reactive({ current_password: '', new_password: '', new_password_confirmation: '' });
const pwVisible = reactive({ current: false, next: false, confirm: false });

function openChangePasswordModal() {
    mobileOpen.value = false;
    pwNotice.value = '';
    pwError.value = '';
    pwForm.current_password = '';
    pwForm.new_password = '';
    pwForm.new_password_confirmation = '';
    pwVisible.current = false;
    pwVisible.next = false;
    pwVisible.confirm = false;
    showPwModal.value = true;
}

async function submitChangePassword() {
    pwNotice.value = '';
    pwError.value = '';
    pwSaving.value = true;
    try {
        const res = await apiRequest('/api/auth/change-password', {
            method: 'POST',
            body: JSON.stringify(pwForm),
        });
        if (res.user) {
            authStore.user = res.user;
        } else if (authStore.user) {
            authStore.user.must_change_password = false;
        }
        pwNotice.value = res.message;
        pwForm.current_password = '';
        pwForm.new_password = '';
        pwForm.new_password_confirmation = '';
        if (showPwModal.value === false) {
            // Forced change completed: reload current route data cleanly
            window.location.reload();
        }
    } catch (e) {
        pwError.value = e.message || 'Gagal mengganti password.';
    } finally {
        pwSaving.value = false;
    }
}
const openGroups = reactive({
    'Master Crew': true,
    'Master Armada': true,
    'Master Tunjangan & Potongan': true,
    Potongan: true,
    'Monitoring Dokumen Armada': true,
    'Asuransi Armada': true,
});

const dokumenSubmenus = [
    { name: 'Matriks Lintas Kapal', route_path: '/dokumen/matriks', icon: Table2 },
    { name: 'Daftar Dokumen', route_path: '/dokumen', icon: FileText },
    { name: 'Sertifikat Wajib per Kapal', route_path: '/dokumen/kelengkapan', icon: ClipboardCheck },
    { name: 'Peringatan Dini & PO', route_path: '/dokumen/peringatan', icon: BellRing },
];

const isDokumenActive = computed(() => dokumenSubmenus.some((s) => s.route_path === route.path));

const asuransiSubmenus = [
    { name: 'Daftar Polis & Coverage', route_path: '/asuransi', icon: ShieldCheck },
    { name: 'Klaim Asuransi', route_path: '/asuransi/klaim', icon: ClipboardList },
    { name: 'Perusahaan & Agen', route_path: '/asuransi/master', icon: Building2 },
    { name: 'Peringatan & Gap Asuransi', route_path: '/asuransi/peringatan', icon: ShieldAlert },
];

const isAsuransiActive = computed(() => asuransiSubmenus.some((s) => s.route_path === route.path));

const potonganItems = computed(() => groupedNav.value['Potongan'] || []);

const masterGroupKeys = ['Master Crew', 'Master Armada', 'Standalone', 'Master Tunjangan & Potongan'];
const menuSearchQuery = computed(() => menuSearch.value.trim().toLowerCase());
const isMenuSearching = computed(() => menuSearchQuery.value.length > 0);

function isGroupOpen(group) {
    return isMenuSearching.value || !!openGroups[group];
}

const filteredPotonganItems = computed(() => {
    const q = menuSearchQuery.value;
    if (!q) return potonganItems.value;
    if ('potongan'.includes(q)) return potonganItems.value;
    return potonganItems.value.filter((item) => item.name.toLowerCase().includes(q));
});

const filteredDokumenSubmenus = computed(() => {
    const q = menuSearchQuery.value;
    if (!q) return dokumenSubmenus;
    if ('dokumen armada'.includes(q)) return dokumenSubmenus;
    return dokumenSubmenus.filter((sub) => sub.name.toLowerCase().includes(q));
});

const filteredAsuransiSubmenus = computed(() => {
    const q = menuSearchQuery.value;
    if (!q) return asuransiSubmenus;
    if ('asuransi armada'.includes(q)) return asuransiSubmenus;
    return asuransiSubmenus.filter((sub) => sub.name.toLowerCase().includes(q));
});

const filteredGroupedNav = computed(() => {
    const q = menuSearchQuery.value;
    if (!q) return groupedNav.value;

    const result = {};
    for (const [group, items] of Object.entries(groupedNav.value)) {
        if (group === 'Potongan') continue;

        if (group === 'Dokumen') {
            if (filteredDokumenSubmenus.value.length > 0) {
                result[group] = items;
            }
            continue;
        }

        if (group === 'Asuransi') {
            if (filteredAsuransiSubmenus.value.length > 0) {
                result[group] = items;
            }
            continue;
        }

        if (group === 'Master Tunjangan & Potongan') {
            const matchedDirect = 'master tunjangan'.includes(q)
                ? items
                : items.filter((item) => item.name.toLowerCase().includes(q));
            if (matchedDirect.length > 0 || filteredPotonganItems.value.length > 0) {
                result[group] = matchedDirect;
            }
            continue;
        }

        if (group !== 'Standalone' && group.toLowerCase().includes(q)) {
            result[group] = items;
            continue;
        }

        const matched = items.filter((item) => item.name.toLowerCase().includes(q));
        if (matched.length > 0) {
            result[group] = matched;
        }
    }
    return result;
});

const firstMasterGroup = computed(() => {
    const keys = Object.keys(filteredGroupedNav.value);
    return keys.find((k) => masterGroupKeys.includes(k)) || null;
});

function navigateFirstMatch() {
    if (!isMenuSearching.value) return;
    for (const [group, items] of Object.entries(filteredGroupedNav.value)) {
        if (group === 'Dokumen' && filteredDokumenSubmenus.value.length > 0) {
            router.push(filteredDokumenSubmenus.value[0].route_path);
            mobileOpen.value = false;
            return;
        }
        if (group === 'Asuransi' && filteredAsuransiSubmenus.value.length > 0) {
            router.push(filteredAsuransiSubmenus.value[0].route_path);
            mobileOpen.value = false;
            return;
        }
        if (items.length > 0) {
            router.push(items[0].route_path);
            mobileOpen.value = false;
            return;
        }
        if (group === 'Master Tunjangan & Potongan' && filteredPotonganItems.value.length > 0) {
            router.push(filteredPotonganItems.value[0].route_path);
            mobileOpen.value = false;
            return;
        }
    }
}

function toggleGroup(group) {
    openGroups[group] = !openGroups[group];
}

function isGroupActive(items) {
    return items.some((i) => i.route_path === route.path);
}

const groupedNav = computed(() => {
    const groups = {};
    for (const perm of Object.values(authStore.permissions)) {
        if (!perm.can_view) continue;
        if (!groups[perm.group_name]) groups[perm.group_name] = [];
        groups[perm.group_name].push(perm);
    }
    return groups;
});

const currentPageTitle = computed(() => {
    if (route.meta?.title) return route.meta.title;
    const found = Object.values(authStore.permissions).find((p) => p.route_path === route.path);
    return found ? found.name : 'Rimasa Monitoring';
});

const todayDateLabel = computed(() => {
    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(nowTick.value);
});

const clockChars = computed(() => {
    const d = nowTick.value;
    const pad = (n) => String(n).padStart(2, '0');
    return `${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`.split('');
});

const roleLabel = computed(() => (authStore.user?.role_type === 'admin' ? 'Admin' : 'Pegawai'));

function iconFor(key) {
    const map = {
        dashboard: LayoutDashboard,
        dashboard_crew: CalendarRange,
        master_crew: Users,
        absensi_harian: CalendarCheck,
        acc_absensi: CheckCircle2,
        master_armada: Ship,
        posisi_armada: Navigation,
        master_proyek: Briefcase,
        master_tunjangan: Coins,
        uang_makan: Utensils,
        potongan_kasbon: Banknote,
        potongan_bpjs: HeartPulse,
        potongan_klaim: ReceiptText,
        slip_gaji: Wallet,
        rekap_gaji: FileSpreadsheet,
        rekap_tunjangan: Coins,
        resign_settlement: UserMinus,
        master_dokumen: FileText,
        master_asuransi: ShieldAlert,
        hak_akses: UserCog,
        sesi_audit: ShieldCheck,
    };
    return map[key] || LayoutDashboard;
}
</script>

<style scoped>
.digit-roll-enter-active,
.digit-roll-leave-active {
    transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.2s ease;
}
.digit-roll-enter-from {
    transform: translateY(-75%);
    opacity: 0;
}
.digit-roll-leave-to {
    transform: translateY(75%);
    opacity: 0;
}
</style>
