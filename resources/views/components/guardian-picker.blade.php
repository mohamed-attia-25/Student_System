@props([
    'searchUrl',
    'max' => 2,
    'initial' => [],
    'showPrimary' => true,
    'suggestUrl' => null,
    'suggestParams' => [],
    'watchNames' => false,
    'taken' => [],
])
@php
    // لو الفورم رجعت بخطأ، بنرجّع الاختيارات اللي كانت مختارة
    $restored = json_decode(old('guardians_snapshot', '[]'), true) ?: $initial;
@endphp

<div x-data="guardianPicker({
        url: @js($searchUrl),
        max: @js($max),
        initial: @js($restored),
        primaryId: @js(old('primary_guardian_id')),
        suggestUrl: @js($suggestUrl),
        suggestParams: @js($suggestParams),
        watchNames: @js($watchNames),
        taken: @js($taken),
     })"
     @click.outside="open = false"
     class="space-y-3">

    <!-- Selected parents -->
    <ul class="space-y-2" x-show="selected.length" x-cloak>
        <template x-for="g in selected" :key="g.id">
            <li class="rounded-xl border border-gray-200 bg-white p-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-gray-800" x-text="g.name"></p>
                        <p class="truncate text-xs text-gray-500" x-text="g.subtitle"></p>
                    </div>
                    <button type="button" @click="remove(g.id)"
                            class="text-xs font-medium text-red-600 hover:underline">Remove</button>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-4">
                    <label class="flex items-center gap-2 text-xs text-gray-600">
                        Relationship
                        <select :name="'relationships[' + g.id + ']'" x-model="g.relationship"
                                class="rounded-lg border-gray-300 py-1 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="father" :disabled="isTaken('father', g.id) || !fits('father', g.gender)">Father</option>
                            <option value="mother" :disabled="isTaken('mother', g.id) || !fits('mother', g.gender)">Mother</option>
                            <option value="guardian" :disabled="isTaken('guardian', g.id)">Guardian</option>
                        </select>
                    </label>

                    @if ($showPrimary)
                        <template x-if="selected.length > 1">
                            <label class="flex cursor-pointer items-center gap-1.5 text-xs text-gray-600">
                                <input type="radio" class="h-3.5 w-3.5 text-indigo-600 focus:ring-indigo-500"
                                       :checked="primaryId === g.id" @change="primaryId = g.id">
                                Primary contact
                            </label>
                        </template>
                        <template x-if="selected.length === 1">
                            <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-xs font-medium">
                                Primary contact
                            </span>
                        </template>
                    @endif
                </div>

                <input type="hidden" name="guardian_ids[]" :value="g.id">
            </li>
        </template>
    </ul>

    @if ($showPrimary)
        <input type="hidden" name="primary_guardian_id" :value="primaryId ?? ''">
    @endif
    <input type="hidden" name="guardians_snapshot" :value="JSON.stringify(selected)">

    <!-- Suggestions (based on the student's name and siblings) -->
    @if ($suggestUrl)
        <div x-show="visibleSuggestions.length && !full" x-cloak
             class="rounded-xl border border-indigo-100 bg-indigo-50/60 p-3">
            <p class="text-xs font-semibold text-indigo-700">Suggested parents</p>
            <ul class="mt-2 space-y-2">
                <template x-for="s in visibleSuggestions" :key="s.id">
                    <li class="flex items-center justify-between gap-3 rounded-lg border border-gray-100 bg-white px-3 py-2">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-gray-800" x-text="s.name"></p>
                            <p class="truncate text-xs text-gray-500" x-text="s.subtitle"></p>
                            <p class="text-xs text-indigo-600" x-text="s.reason"></p>
                        </div>
                        <button type="button" @click="add(s)"
                                class="shrink-0 rounded-lg border border-indigo-200 px-3 py-1.5 text-xs font-medium text-indigo-600 hover:bg-indigo-50 transition">
                            Add
                        </button>
                    </li>
                </template>
            </ul>
        </div>
    @endif

    <!-- Search -->
    <div class="relative">
        <input type="search" autocomplete="off" x-model="q" @input="search()"
               @focus="open = results.length > 0" :disabled="full"
               placeholder="Search parent by name, email or phone..."
               class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm disabled:bg-gray-50 disabled:text-gray-400">

        <p class="mt-1.5 text-xs text-amber-600" x-show="full" x-cloak>
            Maximum of {{ $max }} parents reached.
        </p>

        <div x-show="open" x-cloak
             class="absolute z-20 mt-1 max-h-72 w-full overflow-auto rounded-xl border border-gray-200 bg-white shadow-lg">
            <p class="px-3 py-2 text-sm text-gray-500" x-show="loading">Searching...</p>
            <p class="px-3 py-2 text-sm text-gray-500" x-show="!loading && results.length === 0">No parents found.</p>

            <template x-for="r in results" :key="r.id">
                <button type="button" @click="add(r)" :disabled="r.disabled || isSelected(r.id)"
                        class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50">
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-medium text-gray-800" x-text="r.name"></span>
                        <span class="block truncate text-xs text-gray-500" x-text="r.subtitle"></span>
                    </span>
                    <span class="shrink-0 text-xs text-gray-500"
                          x-text="isSelected(r.id) ? 'Added' : r.meta"></span>
                </button>
            </template>
        </div>
    </div>

    @error('guardian_ids')          <p class="text-sm text-red-600">{{ $message }}</p> @enderror
    @error('guardians')             <p class="text-sm text-red-600">{{ $message }}</p> @enderror
    @error('primary_guardian_id')   <p class="text-sm text-red-600">{{ $message }}</p> @enderror
    @error('relationships.*')       <p class="text-sm text-red-600">{{ $message }}</p> @enderror
</div>

@once
    <script>
        window.guardianPicker = (cfg) => ({
            q: '', results: [], open: false, loading: false, timer: null, seq: 0,
            suggestions: [], suggestTimer: null, suggestSeq: 0,
            selected: (cfg.initial || []).map(g => ({ ...g, relationship: g.relationship || 'guardian' })),
            primaryId: cfg.primaryId ? Number(cfg.primaryId) : null,

            get full() { return this.selected.length >= cfg.max; },
            isSelected(id) { return this.selected.some(s => s.id === id); },
            // الذكر أب أو وصي، والأنثى أم أو وصي (لو النوع مجهول مفيش قيد)
            fits(rel, gender) {
                if (!gender) return true;
                if (rel === 'father') return gender === 'male';
                if (rel === 'mother') return gender === 'female';
                return true;
            },
            isTaken(rel, exceptId = null) {
                // العلاقات الموجودة فعلًا + المختارة دلوقتي (ما عدا الكارت الحالي)
                const others = [
                    ...(cfg.taken || []),
                    ...this.selected.filter(o => o.id !== exceptId).map(o => o.relationship),
                ];

                if (rel === 'guardian') {
                    return others.includes('father') || others.includes('mother');
                }
                return others.includes(rel) || others.includes('guardian');
            },
            get visibleSuggestions() { return this.suggestions.filter(s => !this.isSelected(s.id)); },

            init() {
                if (!cfg.suggestUrl) return;

                if (cfg.watchNames) {
                    // صفحة إضافة طالب: الاقتراحات بتتحدث وإنت بتكتب الأسماء
                    ['second_name', 'third_name', 'fourth_name'].forEach(id => {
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
                return { second_name: v('second_name'), third_name: v('third_name'), fourth_name: v('fourth_name') };
            },

            queueSuggest() {
                clearTimeout(this.suggestTimer);
                this.suggestTimer = setTimeout(() => this.loadSuggestions(this.currentNames()), 400);
            },

            async loadSuggestions(params) {
                // لازم الاسم التاني والتالت على الأقل
                if (!params.second_name || !params.third_name) { this.suggestions = []; return; }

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
                if (this.full || item.disabled || this.isSelected(item.id)) return;
                // لو الاقتراح فيه علاقة مقترحة (أب/أم) بنختارها تلقائي، إلا لو العلاقة دي محجوزة
                let rel = item.suggested_relationship || 'guardian';
                if (this.isTaken(rel) || !this.fits(rel, item.gender)) {
                    rel = ['father', 'mother', 'guardian'].find(r => !this.isTaken(r) && this.fits(r, item.gender)) || 'guardian';
                }
                this.selected.push({ ...item, relationship: rel });
                if (this.primaryId === null) this.primaryId = item.id; // أول واحد = الأساسي
                this.q = ''; this.results = []; this.open = false;
            },

            remove(id) {
                this.selected = this.selected.filter(s => s.id !== id);
                if (this.primaryId === id) this.primaryId = this.selected[0]?.id ?? null;
            },
        });
    </script>
@endonce
