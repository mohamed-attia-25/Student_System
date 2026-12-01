@php
    $fullName = collect([$admin->first_name, $admin->second_name, $admin->third_name, $admin->fourth_name])->filter()->implode(' ') ?: $admin->name;
    $isSuper = auth()->user()->isSuperAdmin();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 leading-tight">{{ __('Admin Details') }}</h2>
                <p class="text-sm text-gray-500 mt-0.5">Profile and account information.</p>
            </div>
            <a href="{{ route('admins.index') }}"
               class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl border border-gray-300 bg-white text-gray-700 text-sm font-semibold hover:bg-gray-50 transition whitespace-nowrap">
                ← Back
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6"
             x-data="{ confirmOpen: @js(old('_modal') === 'delete') }" @keydown.escape.window="confirmOpen = false">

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

            <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                    <div class="flex items-center gap-4">
                        <div class="h-16 w-16 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-2xl font-bold">
                            {{ mb_strtoupper(mb_substr($admin->first_name ?: $admin->name, 0, 1)) }}
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-gray-800">{{ $fullName }}</h3>
                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                @if ($admin->isSuperAdmin())
                                    <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-xs font-medium">Main admin</span>
                                @endif
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $admin->is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                    {{ $admin->is_active ? 'Active' : 'Disabled' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    @if ($isSuper)
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admins.edit', $admin) }}"
                               class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">Edit</a>
                            @unless ($admin->isSuperAdmin())
                                <button type="button" @click="confirmOpen = true"
                                        class="px-4 py-2 rounded-xl border border-red-200 text-red-600 text-sm font-medium hover:bg-red-50 transition">Delete</button>
                            @endunless
                        </div>
                    @endif
                </div>
            </div>

            <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-800">Information</h3>
                <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-5">
                    <div><dt class="text-xs text-gray-400">Full name</dt><dd class="mt-0.5 text-sm font-medium text-gray-800">{{ $fullName }}</dd></div>
                    <div><dt class="text-xs text-gray-400">Display name</dt><dd class="mt-0.5 text-sm font-medium text-gray-800">{{ $admin->name ?: '—' }}</dd></div>
                    <div><dt class="text-xs text-gray-400">Email</dt><dd class="mt-0.5 text-sm font-medium text-gray-800 break-all">{{ $admin->email }}</dd></div>
                    <div><dt class="text-xs text-gray-400">Date of birth</dt><dd class="mt-0.5 text-sm font-medium text-gray-800">{{ $admin->birth_date ? \Illuminate\Support\Carbon::parse($admin->birth_date)->format('d M Y') : '—' }}</dd></div>
                    <div><dt class="text-xs text-gray-400">Added on</dt><dd class="mt-0.5 text-sm font-medium text-gray-800">{{ $admin->created_at?->format('d M Y, h:i A') ?: '—' }}</dd></div>
                    <div><dt class="text-xs text-gray-400">Last updated</dt><dd class="mt-0.5 text-sm font-medium text-gray-800">{{ $admin->updated_at?->format('d M Y, h:i A') ?: '—' }}</dd></div>
                </dl>
            </div>

            @if ($isSuper && ! $admin->isSuperAdmin())
                <!-- Delete modal (password) -->
                <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4">
                    <div x-show="confirmOpen" x-transition.opacity @click="confirmOpen = false"
                         class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm"></div>
                    <div x-show="confirmOpen" x-transition class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                        <h3 class="text-lg font-semibold text-gray-800">Delete admin?</h3>
                        <p class="mt-2 text-sm text-gray-500">
                            You are about to delete <span class="font-semibold text-gray-700">{{ $fullName }}</span>. This cannot be undone.
                        </p>
                        <form method="POST" action="{{ route('admins.destroy', $admin) }}" class="mt-5">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="_modal" value="delete">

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
