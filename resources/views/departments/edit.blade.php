<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 leading-tight">{{ __('Edit Department') }}</h2>
                <p class="text-sm text-gray-500 mt-0.5">Update the department and manage its specializations.</p>
            </div>
            <a href="{{ $back }}"
               class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl border border-gray-300 bg-white text-gray-700 text-sm font-semibold hover:bg-gray-50 transition whitespace-nowrap">
                ← Cancel
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6"
             x-data="{
                 modal: @js(old('_modal', '')),
                 url: @js(old('_url', '')),
                 itemName: @js(old('_name', '')),
                 editName: @js(old('_modal') === 'edit' ? old('name', '') : ''),
                 openAdd() { this.modal = 'add'; },
                 openEdit(url, name) { this.url = url; this.editName = name; this.modal = 'edit'; },
                 openDelete(url, name) { this.url = url; this.itemName = name; this.modal = 'delete'; },
                 close() { this.modal = ''; }
             }"
             @keydown.escape.window="close()">

            @if (session('success'))
                <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show" x-transition
                     class="flex items-center justify-between gap-3 rounded-xl bg-green-50 border border-green-200 text-green-700 px-4 py-3 text-sm">
                    <span>✅ {{ session('success') }}</span>
                    <button type="button" @click="show = false" class="text-green-700/60 hover:text-green-800 text-lg leading-none">&times;</button>
                </div>
            @endif

            <!-- Department name -->
            <form method="POST" action="{{ route('departments.update', $department) }}"
                  class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm space-y-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="dept">

                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">Department name</label>
                    <input type="text" id="name" name="name" required
                           value="{{ old('_modal') === 'dept' ? old('name') : $department->name }}"
                           class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    @if (old('_modal') === 'dept') @error('name') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror @endif
                </div>

                <div>
                    <label for="dept_password" class="block text-sm font-medium text-gray-700">Confirm your password</label>
                    <input type="password" id="dept_password" name="password" required autocomplete="current-password"
                           class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    @if (old('_modal') === 'dept') @error('password') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror @endif
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                            class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition whitespace-nowrap">
                        Save changes
                    </button>
                </div>
            </form>

            <!-- Specializations -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm">
                <div class="flex items-center justify-between gap-3 p-6 border-b border-gray-100">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Specializations</h3>
                        <p class="text-xs text-gray-400">{{ $department->specializations->count() }} in this department</p>
                    </div>
                    <button type="button" @click="openAdd()"
                            class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition whitespace-nowrap">
                        + Add Specialization
                    </button>
                </div>

                <ul class="divide-y divide-gray-100">
                    @forelse ($department->specializations as $spec)
                        <li class="flex items-center justify-between gap-3 px-6 py-3 hover:bg-gray-50 transition">
                            <span class="inline-flex items-center px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 text-sm">
                                {{ $spec->name }}
                            </span>
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        @click="openEdit('{{ route('specializations.update', $spec) }}', @js($spec->name))"
                                        class="px-3.5 py-1.5 rounded-lg border border-indigo-200 text-indigo-600 text-xs font-medium hover:bg-indigo-50 transition">
                                    Edit
                                </button>
                                <button type="button"
                                        @click="openDelete('{{ route('specializations.destroy', $spec) }}', @js($spec->name))"
                                        class="px-3.5 py-1.5 rounded-lg border border-red-200 text-red-600 text-xs font-medium hover:bg-red-50 transition">
                                    Delete
                                </button>
                            </div>
                        </li>
                    @empty
                        <li class="px-6 py-10 text-center">
                            <p class="text-3xl">🏷️</p>
                            <p class="mt-2 text-sm text-gray-400">No specializations yet.</p>
                        </li>
                    @endforelse
                </ul>
            </div>

            <!-- Add specialization modal (password) -->
            <div x-show="modal === 'add'" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4">
                <div x-show="modal === 'add'" x-transition.opacity @click="close()"
                     class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm"></div>
                <div x-show="modal === 'add'" x-transition class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                    <h3 class="text-lg font-semibold text-gray-800">Add specialization</h3>
                    <p class="mt-1 text-sm text-gray-500">Department: {{ $department->name }}</p>

                    <form method="POST" action="{{ route('departments.specializations.store', $department) }}" class="mt-5 space-y-4">
                        @csrf
                        <input type="hidden" name="_modal" value="add">

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Specialization name</label>
                            <input type="text" name="name" required placeholder="e.g. Physics"
                                   value="{{ old('_modal') === 'add' ? old('name') : '' }}"
                                   class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            @if (old('_modal') === 'add') @error('name') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror @endif
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Confirm your password</label>
                            <input type="password" name="password" required autocomplete="current-password"
                                   class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            @if (old('_modal') === 'add') @error('password') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror @endif
                        </div>

                        <div class="flex justify-end gap-3 pt-2">
                            <button type="button" @click="close()"
                                    class="px-4 py-2 rounded-xl text-sm font-medium text-gray-600 hover:bg-gray-100 transition">Cancel</button>
                            <button type="submit"
                                    class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">Add</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Edit specialization modal -->
            <div x-show="modal === 'edit'" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4">
                <div x-show="modal === 'edit'" x-transition.opacity @click="close()"
                     class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm"></div>
                <div x-show="modal === 'edit'" x-transition class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                    <h3 class="text-lg font-semibold text-gray-800">Edit specialization</h3>

                                        <form method="POST" :action="url" class="mt-5 space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_modal" value="edit">
                        <input type="hidden" name="_url" :value="url">

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Specialization name</label>
                            <input type="text" name="name" required x-model="editName"
                                   class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            @if (old('_modal') === 'edit') @error('name') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror @endif
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Confirm your password</label>
                            <input type="password" name="password" required autocomplete="current-password"
                                   class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            @if (old('_modal') === 'edit') @error('password') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror @endif
                        </div>

                        <div class="flex justify-end gap-3 pt-2">
                            <button type="button" @click="close()"
                                    class="px-4 py-2 rounded-xl text-sm font-medium text-gray-600 hover:bg-gray-100 transition">Cancel</button>
                            <button type="submit"
                                    class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">Save</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Delete specialization modal (password) -->
            <div x-show="modal === 'delete'" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4">
                <div x-show="modal === 'delete'" x-transition.opacity @click="close()"
                     class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm"></div>
                <div x-show="modal === 'delete'" x-transition class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                    <h3 class="text-lg font-semibold text-gray-800">Delete specialization?</h3>
                    <p class="mt-2 text-sm text-gray-500">
                        You are about to delete <span class="font-semibold text-gray-700" x-text="itemName"></span>.
                    </p>

                    <form method="POST" :action="url" class="mt-5">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="_modal" value="delete">
                        <input type="hidden" name="_url" :value="url">
                        <input type="hidden" name="_name" :value="itemName">

                        <label class="block text-sm font-medium text-gray-700">Confirm your password</label>
                        <input type="password" name="password" required autocomplete="current-password"
                               class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        @if (old('_modal') === 'delete') @error('password') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror @endif

                        <div class="mt-6 flex justify-end gap-3">
                            <button type="button" @click="close()"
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
