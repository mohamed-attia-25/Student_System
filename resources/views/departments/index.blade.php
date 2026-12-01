<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 leading-tight">{{ __('Departments & Specializations') }}</h2>
                <p class="text-sm text-gray-500 mt-0.5">Browse departments and their specializations.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ $back }}"
                   class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl border border-gray-300 bg-white text-gray-700 text-sm font-semibold hover:bg-gray-50 transition whitespace-nowrap">
                    ← Cancel
                </a>
                <a href="{{ route('departments.create') }}"
                   class="inline-flex items-center justify-center gap-1.5 px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition whitespace-nowrap">
                    <span class="text-base leading-none">+</span> Add Department
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6"
             x-data="{
                 confirmOpen: {{ $errors->has('password') ? 'true' : 'false' }},
                 deleteUrl: @js(old('_url', '')),
                 deleteName: @js(old('_name', '')),
                 ask(url, name) { this.deleteUrl = url; this.deleteName = name; this.confirmOpen = true; }
             }"
             @keydown.escape.window="confirmOpen = false">

            @if (session('success'))
                <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show" x-transition
                     class="flex items-center justify-between gap-3 rounded-xl bg-green-50 border border-green-200 text-green-700 px-4 py-3 text-sm">
                    <span>✅ {{ session('success') }}</span>
                    <button type="button" @click="show = false" class="text-green-700/60 hover:text-green-800 text-lg leading-none">&times;</button>
                </div>
            @endif

            @error('delete')
                <div class="rounded-xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">{{ $message }}</div>
            @enderror

            <!-- Search -->
            <form method="GET" action="{{ route('departments.index') }}"
                  class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm">
                <div class="flex flex-col sm:flex-row gap-3">
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <input type="text" name="search" value="{{ $search }}"
                               placeholder="Search by department or specialization..."
                               class="block w-full pl-9 rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>
                    <div class="flex gap-2">
                        <button type="submit"
                                class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">
                            Search
                        </button>
                        @if ($search !== '')
                            <a href="{{ route('departments.index') }}"
                               class="px-4 py-2 rounded-xl border border-gray-200 text-gray-600 text-sm font-medium hover:bg-gray-50 transition">
                                Clear
                            </a>
                        @endif
                    </div>
                </div>
                @if ($search !== '')
                    <p class="mt-3 text-xs text-gray-500">
                        {{ $departments->total() }} result(s) for
                        <span class="font-semibold text-gray-700">"{{ $search }}"</span>
                    </p>
                @endif
            </form>

            <!-- Departments -->
            @forelse ($departments as $department)
                <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <div class="h-11 w-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">
                                {{ mb_strtoupper(mb_substr($department->name, 0, 1)) }}
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">{{ $department->name }}</h3>
                                <p class="text-xs text-gray-400">{{ $department->specializations_count }} specialization(s)</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('departments.show', $department) }}"
                               class="px-3.5 py-1.5 rounded-lg border border-gray-200 text-gray-600 text-xs font-medium hover:bg-gray-50 transition">
                                Show
                            </a>
                            <a href="{{ route('departments.edit', $department) }}"
                               class="px-3.5 py-1.5 rounded-lg border border-indigo-200 text-indigo-600 text-xs font-medium hover:bg-indigo-50 transition">
                                Edit
                            </a>
                            <button type="button"
                                    @click="ask('{{ route('departments.destroy', $department) }}', @js($department->name))"
                                    class="px-3.5 py-1.5 rounded-lg border border-red-200 text-red-600 text-xs font-medium hover:bg-red-50 transition">
                                Delete
                            </button>
                        </div>
                    </div>

                    <!-- Specializations (read only) -->
                    <div class="mt-5 pt-4 border-t border-gray-100 flex flex-wrap gap-2">
                        @forelse ($department->specializations as $spec)
                            <span class="inline-flex items-center px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 text-sm">
                                {{ $spec->name }}
                            </span>
                        @empty
                            <p class="text-sm text-gray-400">No specializations yet.</p>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl p-10 border border-gray-100 shadow-sm text-center">
                    <p class="text-4xl">🏷️</p>
                    <p class="mt-2 text-gray-500">
                        {{ $search !== '' ? 'No departments or specializations match your search.' : 'No departments yet.' }}
                    </p>
                    @if ($search === '')
                        <a href="{{ route('departments.create') }}"
                           class="mt-4 inline-flex px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">
                            + Add Department
                        </a>
                    @endif
                </div>
            @endforelse

            {{ $departments->links() }}

            <!-- Delete confirmation modal (needs password) -->
            <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4">
                <div x-show="confirmOpen" x-transition.opacity @click="confirmOpen = false"
                     class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm"></div>

                <div x-show="confirmOpen" x-transition class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                    <h3 class="text-lg font-semibold text-gray-800">Delete department?</h3>
                    <p class="mt-2 text-sm text-gray-500">
                        You are about to delete <span class="font-semibold text-gray-700" x-text="deleteName"></span>.
                        Its specializations will be deleted too.
                    </p>

                    <form method="POST" :action="deleteUrl" class="mt-5">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="_url" :value="deleteUrl">
                        <input type="hidden" name="_name" :value="deleteName">

                        <label class="block text-sm font-medium text-gray-700">Confirm your password</label>
                        <input type="password" name="password" required autocomplete="current-password"
                               class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        @error('password') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror

                        <div class="mt-6 flex justify-end gap-3">
                            <button type="button" @click="confirmOpen = false"
                                    class="px-4 py-2 rounded-xl text-sm font-medium text-gray-600 hover:bg-gray-100 transition">Cancel</button>
                            <button type="submit"
                                    class="px-4 py-2 rounded-xl bg-red-600 text-white text-sm font-semibold hover:bg-red-700 transition">
                                Yes, delete
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
