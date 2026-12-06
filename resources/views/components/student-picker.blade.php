@props([
    'searchUrl',
    'initial' => [],
    'suggestUrl' => null,
    'suggestParams' => [],
    'watchNames' => false,
])
@php
    // لو الفورم رجعت بخطأ، بنرجّع الاختيارات اللي كانت مختارة
    $restored = json_decode(old('students_snapshot', '[]'), true) ?: $initial;
@endphp

<div x-data="studentPicker({
        url: @js($searchUrl),
        initial: @js($restored),
        suggestUrl: @js($suggestUrl),
        suggestParams: @js($suggestParams),
        watchNames: @js($watchNames),
     })"
     @click.outside="open = false"
     class="space-y-3">

    <!-- Selected students -->
    <ul class="space-y-2" x-show="selected.length" x-cloak>
        <template x-for="s in selected" :key="s.id">
            <li class="flex items-start justify-between gap-3 rounded-xl border border-gray-200 bg-white p-3">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium text-gray-800" x-text="s.name"></p>
                    <p class="truncate text-xs text-gray-500" x-text="s.subtitle"></p>
                </div>
                <button type="button" @click="remove(s.id)"
                        class="shrink-0 text-xs font-medium text-red-600 hover:underline">Remove</button>
                <input type="hidden" name="student_ids[]" :value="s.id">
            </li>
        </template>
    </ul>

    <input type="hidden" name="students_snapshot" :value="JSON.stringify(selected)">

    <!-- Suggestions (based on the parent's name) -->
    @if ($suggestUrl)
        <div x-show="visibleSuggestions.length" x-cloak
             class="rounded-xl border border-indigo-100 bg-indigo-50/60 p-3">
            <p class="text-xs font-semibold text-indigo-700">Suggested students</p>
            <ul class="mt-2 space-y-2">
                <template x-for="s in visibleSuggestions" :key="s.id">
                    <li class="flex items-center justify-between gap-3 rounded-lg border border-gray-100 bg-white px-3 py-2">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-gray-800" x-text="s.name"></p>
                            <p class="truncate text-xs text-gray-500" x-text="s.subtitle"></p>
                            <p class="text-xs text-indigo-600" x-text="s.reason"></p>
                        </div>
                        <button type="button" @click="add(s)" :disabled="s.disabled"
                                class="shrink-0 rounded-lg border border-indigo-200 px-3 py-1.5 text-xs font-medium text-indigo-600 hover:bg-indigo-50 transition disabled:cursor-not-allowed disabled:opacity-50"
                                x-text="s.disabled ? (s.disabled_reason || 'Full') : 'Add'"></button>
                    </li>
                </template>
            </ul>
        </div>
    @endif

    <!-- Search -->
    <div class="relative">
        <input type="search" autocomplete="off" x-model="q" @input="search()"
               @focus="open = results.length > 0"
               placeholder="Search student by name, code, national ID or phone..."
               class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">

        <div x-show="open" x-cloak
             class="absolute z-20 mt-1 max-h-72 w-full overflow-auto rounded-xl border border-gray-200 bg-white shadow-lg">
            <p class="px-3 py-2 text-sm text-gray-500" x-show="loading">Searching...</p>
            <p class="px-3 py-2 text-sm text-gray-500" x-show="!loading && results.length === 0">No students found.</p>

            <template x-for="r in results" :key="r.id">
                <button type="button" @click="add(r)" :disabled="r.disabled || isSelected(r.id)"
                        class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50">
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-medium text-gray-800" x-text="r.name"></span>
                        <span class="block truncate text-xs text-gray-500" x-text="r.subtitle"></span>
                    </span>
                    <span class="shrink-0 text-xs"
                          :class="r.disabled ? 'text-red-600' : 'text-gray-500'"
                          x-text="isSelected(r.id) ? 'Added' : (r.disabled ? (r.disabled_reason || 'Full') : r.meta)"></span>
                </button>
            </template>
        </div>
    </div>

    @error('student_ids')    <p class="text-sm text-red-600">{{ $message }}</p> @enderror
    @error('student_ids.*')  <p class="text-sm text-red-600">{{ $message }}</p> @enderror
    @error('guardians')      <p class="text-sm text-red-600">{{ $message }}</p> @enderror
</div>

@once
    <script>
        window.studentPicker = (cfg) => ({
            q: '', results: [], open: false, loading: false, timer: null, seq: 0,
            suggestions: [], suggestTimer: null, suggestSeq: 0,
            selected: cfg.initial || [],

            isSelected(id) { return this.selected.some(s => s.id === id); },
            get visibleSuggestions() { return this.suggestions.filter(s => !this.isSelected(s.id)); },

            init() {
                if (!cfg.suggestUrl) return;

                if (cfg.watchNames) {
                    // صفحة إضافة ولي أمر: الاقتراحات بتتحدث وإنت بتكتب الأسماء
                    ['first_name', 'second_name', 'third_name'].forEach(id => {
                        const el = document.getElementById(id);
                        if (el) el.addEventListener('input', () => this.queueSuggest());
                    });
                    this.queueSuggest();
                } else {
                    this.loadSuggestions(cfg.suggestParams || {});
                }
            },

            currentNames() {
                const v = (id) => (document.getElementById(id)?.value || '').trim();
                return { first_name: v('first_name'), second_name: v('second_name'), third_name: v('third_name') };
            },

            queueSuggest() {
                clearTimeout(this.suggestTimer);
                this.suggestTimer = setTimeout(() => this.loadSuggestions(this.currentNames()), 400);
            },

            async loadSuggestions(params) {
                // لازم الاسم الأول والتاني على الأقل
                if (!params.first_name || !params.second_name) { this.suggestions = []; return; }

                const mine = ++this.suggestSeq;
                try {
                    const u = new URL(cfg.suggestUrl, window.location.origin);
                    Object.entries(params).forEach(([k, v]) => { if (v) u.searchParams.set(k, v); });
                    const r = await fetch(u, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    if (mine === this.suggestSeq) this.suggestions = r.ok ? (await r.json()).data : [];
                } catch (e) {
                    if (mine === this.suggestSeq) this.suggestions = [];
                }
            },

            search() {
                clearTimeout(this.timer);
                if (this.q.trim().length < 2) { this.results = []; this.open = false; return; }
                this.timer = setTimeout(async () => {
                    const mine = ++this.seq; // نتجاهل الردود المتأخرة
                    this.loading = true; this.open = true;
                    try {
                        const u = new URL(cfg.url, window.location.origin);
                        u.searchParams.set('q', this.q.trim());
                        const r = await fetch(u, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                        if (mine === this.seq) this.results = r.ok ? (await r.json()).data : [];
                    } catch (e) { if (mine === this.seq) this.results = []; }
                    finally { if (mine === this.seq) this.loading = false; }
                }, 300);
            },

            add(item) {
                if (item.disabled || this.isSelected(item.id)) return;
                this.selected.push(item);
                this.q = ''; this.results = []; this.open = false;
            },

            remove(id) {
                this.selected = this.selected.filter(s => s.id !== id);
            },
        });
    </script>
@endonce
