@php
    $user = $teacher->user;
    $fullName = trim(implode(' ', array_filter([$user->first_name, $user->second_name, $user->third_name, $user->fourth_name]))) ?: $user->name;
    $statusLabel = \App\Models\Teacher::STATUSES[$teacher->status] ?? ucfirst((string) $teacher->status);
    $badge = match ($teacher->status) {
        'active'    => 'bg-green-50 text-green-700 border-green-200',
        'on_leave'  => 'bg-yellow-50 text-yellow-700 border-yellow-200',
        'retired'   => 'bg-blue-50 text-blue-700 border-blue-200',
        'dismissed' => 'bg-red-50 text-red-700 border-red-200',
        'missing'   => 'bg-orange-50 text-orange-700 border-orange-200',
        default     => 'bg-gray-100 text-gray-600 border-gray-200',
    };
    $date = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d M Y') : '—';
    $val  = fn ($v) => filled($v) ? $v : '—';

    // [label, value, wide?]
    $personal = [
        ['Full name', $fullName],
        ['Display name', $val($user->name)],
        ['Date of birth', $date($user->birth_date)],
        ['Gender', $val(ucfirst((string) $teacher->gender))],
        ['Phone', $val($teacher->phone)],
        ['Emergency contact', $val($teacher->emergency_contact)],
        ['Address', $val($teacher->address), true],
    ];

    $work = [
        ['Department', $val($teacher->department?->name)],
        ['Specialization', $val($teacher->specialization?->name)],
        ['Qualification', $val($teacher->qualification)],
        ['Hire date', $date($teacher->hire_date)],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 leading-tight">{{ __('Teacher Details') }}</h2>
                <p class="text-sm text-gray-500 mt-0.5">Profile, work and account information.</p>
            </div>
            <a href="{{ $back }}"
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

            <!-- Profile card -->
            <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                    <div class="flex items-center gap-4">
                        <div class="h-16 w-16 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-2xl font-bold">
                            {{ mb_strtoupper(mb_substr($user->first_name ?: $user->name, 0, 1)) }}
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-gray-800">{{ $fullName }}</h3>
                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-gray-100 text-gray-600 text-xs font-mono">{{ $teacher->teacher_code }}</span>
                                <span class="px-2.5 py-0.5 rounded-full border text-xs font-medium {{ $badge }}">{{ $statusLabel }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('teachers.edit', $teacher) }}"
                           class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">
                            Edit
                        </a>
                        <button type="button" @click="confirmOpen = true"
                                class="px-4 py-2 rounded-xl border border-red-200 text-red-600 text-sm font-medium hover:bg-red-50 transition">
                            Delete
                        </button>
                    </div>
                </div>
            </div>

            <!-- Personal info -->
            <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-800">Personal Information</h3>
                <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-5">
                    @foreach ($personal as $row)
                        <div class="{{ ($row[2] ?? false) ? 'sm:col-span-2' : '' }}">
                            <dt class="text-xs text-gray-400">{{ $row[0] }}</dt>
                            <dd class="mt-0.5 text-sm font-medium text-gray-800">{{ $row[1] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <!-- Work info -->
            <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-800">Work Information</h3>
                <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-5">
                    @foreach ($work as $row)
                        <div>
                            <dt class="text-xs text-gray-400">{{ $row[0] }}</dt>
                            <dd class="mt-0.5 text-sm font-medium text-gray-800">{{ $row[1] }}</dd>
                        </div>
                    @endforeach
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-gray-400">Notes</dt>
                        <dd class="mt-0.5 text-sm text-gray-700 whitespace-pre-line">{{ $val($teacher->notes) }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Account -->
            <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-800">Login Account</h3>
                <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-5">
                    <div>
                        <dt class="text-xs text-gray-400">Email</dt>
                        <dd class="mt-0.5 text-sm font-medium text-gray-800 break-all">{{ $user->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-400">Can sign in</dt>
                        <dd class="mt-0.5 text-sm font-medium {{ $user->is_active ? 'text-green-600' : 'text-red-600' }}">
                            {{ $user->is_active ? 'Yes' : 'No' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-400">Added on</dt>
                        <dd class="mt-0.5 text-sm font-medium text-gray-800">{{ $teacher->created_at?->format('d M Y, h:i A') ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-400">Last updated</dt>
                        <dd class="mt-0.5 text-sm font-medium text-gray-800">{{ $teacher->updated_at?->format('d M Y, h:i A') ?: '—' }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Delete confirmation modal (password) -->
            <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4">
                <div x-show="confirmOpen" x-transition.opacity @click="confirmOpen = false"
                     class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm"></div>
                <div x-show="confirmOpen" x-transition class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                    <h3 class="text-lg font-semibold text-gray-800">Delete teacher?</h3>
                    <p class="mt-2 text-sm text-gray-500">
                        You are about to delete <span class="font-semibold text-gray-700">{{ $fullName }}</span>
                        and their login account. This cannot be undone.
                    </p>

                    <form method="POST" action="{{ route('teachers.destroy', $teacher) }}" class="mt-5">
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
