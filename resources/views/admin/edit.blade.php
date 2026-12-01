@php
    $input = 'mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm disabled:bg-gray-50 disabled:text-gray-400 read-only:bg-gray-50 read-only:text-gray-500';
    $label = 'block text-sm font-medium text-gray-700';
    $err   = 'mt-1.5 text-sm text-red-600';
    $opt   = '<span class="text-gray-400 font-normal">(optional)</span>';
    $dateVal = $admin->birth_date ? \Illuminate\Support\Carbon::parse($admin->birth_date)->format('Y-m-d') : '';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 leading-tight">{{ __('Edit Admin') }}</h2>
                <p class="text-sm text-gray-500 mt-0.5">{{ $admin->email }}</p>
            </div>
            <a href="{{ route('admins.show', $admin) }}"
               class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl border border-gray-300 bg-white text-gray-700 text-sm font-semibold hover:bg-gray-50 transition whitespace-nowrap">
                ← Cancel
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('admins.update', $admin) }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-800">Personal Information</h3>
                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-5">
                        @foreach (['first_name' => 'First Name', 'second_name' => 'Second Name', 'third_name' => 'Third Name', 'fourth_name' => 'Fourth Name'] as $f => $l)
                            <div>
                                <label for="{{ $f }}" class="{{ $label }}">{{ $l }} <span class="text-red-500">*</span></label>
                                <input type="text" id="{{ $f }}" name="{{ $f }}" value="{{ old($f, $admin->$f) }}" required class="{{ $input }}">
                                @error($f) <p class="{{ $err }}">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                        <div>
                            <label for="name" class="{{ $label }}">Display Name {!! $opt !!}</label>
                            <input type="text" id="name" name="name" value="{{ old('name', $admin->name) }}" class="{{ $input }}">
                            @error('name') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="birth_date" class="{{ $label }}">Date of Birth {!! $opt !!}</label>
                            <input type="date" id="birth_date" name="birth_date" value="{{ old('birth_date', $dateVal) }}"
                                   max="{{ now()->subDay()->format('Y-m-d') }}" class="{{ $input }}">
                            @error('birth_date') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-800">Login Account</h3>
                    <p class="text-xs text-gray-400">Leave the password empty to keep the current one.</p>
                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div class="sm:col-span-2">
                            <label for="email" class="{{ $label }}">Email <span class="text-red-500">*</span></label>
                            <input type="email" id="email" name="email" value="{{ old('email', $admin->email) }}" required autocomplete="off"
                                   @readonly($admin->isSuperAdmin()) class="{{ $input }}">
                            @if ($admin->isSuperAdmin())
                                <p class="mt-1.5 text-xs text-gray-400">The main admin email cannot be changed.</p>
                            @endif
                            @error('email') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="password" class="{{ $label }}">New Password {!! $opt !!}</label>
                            <input type="password" id="password" name="password" autocomplete="new-password" class="{{ $input }}">
                            @error('password') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="{{ $label }}">Confirm New Password</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" class="{{ $input }}">
                        </div>

                        @unless ($admin->isSuperAdmin())
                            <div class="sm:col-span-2">
                                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $admin->is_active))
                                           class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                    Account is active (can sign in)
                                </label>
                            </div>
                        @endunless
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-800">Confirm Changes</h3>
                    <p class="text-xs text-gray-400">Enter your own password to save these changes.</p>
                    <div class="mt-4">
                        <label for="admin_password" class="{{ $label }}">Your password <span class="text-red-500">*</span></label>
                        <input type="password" id="admin_password" name="admin_password" required autocomplete="current-password" class="{{ $input }}">
                        @error('admin_password') <p class="{{ $err }}">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('admins.show', $admin) }}"
                       class="px-5 py-2.5 rounded-xl border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 transition">Cancel</a>
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold shadow-sm hover:bg-indigo-700 transition">Save changes</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
