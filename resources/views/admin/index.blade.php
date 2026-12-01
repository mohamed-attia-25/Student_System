<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 leading-tight">{{ __('Manage Admins') }}</h2>
                <p class="text-sm text-gray-500 mt-0.5">{{ $admins->total() }} {{ Str::plural('admin', $admins->total()) }} in the system.</p>
            </div>
            @if (auth()->user()->isSuperAdmin())
                <a href="{{ route('admins.create') }}"
                   class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">
                    + Add Admin
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4"
             x-data="{
                 confirmOpen: @js(old('_modal') === 'delete'),
                 deleteUrl: @js(old('_url', '')),
                 deleteName: @js(old('_name', ''))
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

            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm">
                <form method="GET" action="{{ route('admins.index') }}" class="mb-5 flex flex-col sm:flex-row gap-3">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Search by name or email..."
                           class="block w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    <div class="flex gap-2">
                        <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">Search</button>
                        @if ($search !== '')
                            <a href="{{ route('admins.index') }}" class="px-4 py-2 rounded-xl border border-gray-300 text-gray-600 text-sm font-medium hover:bg-gray-50 transition">Clear</a>
                        @endif
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 border-b">
                                <th class="py-2 pr-4 font-medium">#</th>
                                <th class="py-2 pr-4 font-medium">Admin</th>
                                <th class="py-2 pr-4 font-medium">Status</th>
                                <th class="py-2 font-medium text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($admins as $admin)
                                @php
                                    $fullName = collect([$admin->first_name, $admin->second_name, $admin->third_name, $admin->fourth_name])->filter()->implode(' ') ?: $admin->name;
                                @endphp
                                <tr>
                                    <td class="py-3 pr-4 text-gray-400">{{ $admins->firstItem() + $loop->index }}</td>
                                    <td class="py-3 pr-4">
                                        <div class="font-medium text-gray-800">
                                            {{ $fullName }}
                                            @if ($admin->isSuperAdmin())
                                                <span class="ml-1 px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-xs font-medium">Main admin</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-gray-500">{{ $admin->email }}</div>
                                    </td>
                                    <td class="py-3 pr-4">
                                        <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $admin->is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                            {{ $admin->is_active ? 'Active' : 'Disabled' }}
                                        </span>
                                    </td>
                                    <td class="py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('admins.show', $admin) }}"
                                           class="px-3 py-1.5 rounded-lg border border-indigo-200 text-indigo-600 text-xs font-medium hover:bg-indigo-50 transition">Show</a>

                                        @if (auth()->user()->isSuperAdmin())
                                            <a href="{{ route('admins.edit', $admin) }}"
                                               class="ml-1 px-3 py-1.5 rounded-lg border border-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-50 transition">Edit</a>
                                            @unless ($admin->isSuperAdmin())
                                                <button type="button"
                                                        @click="deleteUrl = '{{ route('admins.destroy', $admin) }}'; deleteName = @js($fullName); confirmOpen = true"
                                                        class="ml-1 px-3 py-1.5 rounded-lg border border-red-200 text-red-600 text-xs font-medium hover:bg-red-50 transition">Delete</button>
                                            @endunless
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-10 text-center text-gray-500">No admins found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">{{ $admins->links() }}</div>
            </div>

            @if (auth()->user()->isSuperAdmin())
                <!-- Delete modal (password) -->
                <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4">
                    <div x-show="confirmOpen" x-transition.opacity @click="confirmOpen = false"
                         class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm"></div>
                    <div x-show="confirmOpen" x-transition class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                        <h3 class="text-lg font-semibold text-gray-800">Delete admin?</h3>
                        <p class="mt-2 text-sm text-gray-500">
                            You are about to delete <span class="font-semibold text-gray-700" x-text="deleteName"></span>
                            and their account. This cannot be undone.
                        </p>
                        <form method="POST" :action="deleteUrl" class="mt-5">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="_modal" value="delete">
                            <input type="hidden" name="_url" :value="deleteUrl">
                            <input type="hidden" name="_name" :value="deleteName">

                            <label class="block text-sm font-medium text-gray-700">Confirm your password</label>
                            <input type="password" name="admin_password" required autocomplete="current-password"
                                   class="mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            @error('admin_password') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror

                            <div class="mt-6 flex justify-end gap-3">
                                <button type="button" @click="confirmOpen = false"
                                        class="px-4 py-2 rounded-xl text-sm font-medium text-gray-600 hover:bg-gray-100 transition">Cancel</button>
                                <button type="submit"
                                        class="px-4 py-2 rounded-xl bg-red-600 text-white text-sm font-semibold hover:bg-red-700 transition">Yes, delete</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
