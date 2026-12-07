@php
    $u = $guardian->user;
    $relLabels = ['father' => 'Father', 'mother' => 'Mother', 'guardian' => 'Guardian'];
    $statusColors = [
        'active'      => 'bg-green-100 text-green-700',
        'suspended'   => 'bg-yellow-100 text-yellow-700',
        'expelled'    => 'bg-red-100 text-red-700',
        'transferred' => 'bg-blue-100 text-blue-700',
    ];

    $personal = [
        'Full name'     => $u->full_name,
        'Email'         => $u->email,
        'National ID'   => $guardian->national_id,
        'Date of birth' => $u->birth_date?->format('d M Y'),
        'Gender'        => $guardian->gender ? ucfirst($guardian->gender) : null,
        'Birth governorate' => $guardian->birth_governorate_name,
        'Phone'         => $guardian->phone,
        'Occupation'    => $guardian->occupation,
        'Address'       => $guardian->address,
        'Notes'         => $guardian->notes,
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 leading-tight">{{ $u->full_name }}</h2>
                <p class="text-sm text-gray-500 mt-0.5">Parent details</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ $back }}"
                   class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl border border-gray-300 bg-white text-gray-700 text-sm font-semibold hover:bg-gray-50 transition whitespace-nowrap">
                    ← Back
                </a>
                <a href="{{ route('parents.edit', $guardian) }}"
                   class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition whitespace-nowrap">
                    Edit
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6"
             x-data="{
                 unlinkOpen: false,
                 unlinkUrl: '',
                 unlinkName: ''
             }"
             @keydown.escape.window="unlinkOpen = false">

            @if (session('success'))
                <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show" x-transition
                     class="flex items-center justify-between gap-3 rounded-xl bg-green-50 border border-green-200 text-green-700 px-4 py-3 text-sm">
                    <span>✅ {{ session('success') }}</span>
                    <button type="button" @click="show = false" class="text-green-700/60 hover:text-green-800 text-lg leading-none">&times;</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
                    {{ $errors->first() }}
                </div>
            @endif

            <!-- Account status -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="px-3 py-1 rounded-full text-sm font-medium {{ $u->is_active ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' }}">
                        {{ $u->is_active ? 'Login enabled' : 'Login disabled' }}
                    </span>
                </div>
                <p class="mt-3 text-xs text-gray-400">
                    The account is enabled while at least one of the children is enabled, and disabled when all of them are disabled.
                </p>
            </div>

            <!-- Personal -->
            <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-800">Personal Information</h3>
                <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4">
                    @foreach ($personal as $label => $value)
                        <div class="{{ in_array($label, ['Address', 'Notes']) ? 'sm:col-span-2' : '' }}">
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">{{ $label }}</dt>
                            <dd class="mt-1 text-sm text-gray-800 whitespace-pre-line break-words">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <!-- Children -->
            <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-800">Children</h3>
                    <span class="text-sm text-gray-400">{{ $guardian->students->count() }}</span>
                </div>

                <div class="mt-5 space-y-3">
                    @forelse ($guardian->students as $s)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 p-4">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('students.show', $s) }}"
                                       class="text-sm font-medium text-gray-800 hover:text-indigo-600 hover:underline">
                                        {{ $s->user->full_name }}
                                    </a>
                                    <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 text-xs font-medium">
                                        {{ $relLabels[$s->pivot->relationship] ?? $s->pivot->relationship }}
                                    </span>
                                    @if ($s->pivot->is_primary)
                                        <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-xs font-medium">Primary</span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $statusColors[$s->status] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ \App\Models\Student::STATUSES[$s->status] ?? $s->status }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs text-gray-500">{{ $s->student_code }} · {{ $s->user->email }}</p>
                            </div>

                            <div class="flex items-center gap-2">
                                @unless ($s->pivot->is_primary)
                                    <form method="POST" action="{{ route('students.guardians.primary', [$s, $guardian]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg border border-indigo-200 text-indigo-600 text-xs font-medium hover:bg-indigo-50 transition">
                                            Make me primary
                                        </button>
                                    </form>
                                @endunless

                                <button type="button"
                                        x-on:click="unlinkUrl = '{{ route('students.guardians.destroy', [$s, $guardian]) }}'; unlinkName = {{ Js::from($s->user->full_name) }}; unlinkOpen = true"
                                        class="px-3 py-1.5 rounded-lg border border-red-200 text-red-600 text-xs font-medium hover:bg-red-50 transition">
                                    Unlink
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="rounded-xl bg-amber-50 border border-amber-100 px-4 py-3 text-sm text-amber-700">
                            No children linked yet.
                        </p>
                    @endforelse
                </div>

                <!-- Add children -->
                <form method="POST" action="{{ route('parents.students.store', $guardian) }}"
                      class="mt-6 space-y-3 border-t border-gray-100 pt-6">
                    @csrf
                    <p class="text-sm font-medium text-gray-700">Add children</p>

                    <x-student-picker :search-url="route('students.search', ['exclude_guardian' => $guardian->id])"
                                      :suggest-url="route('students.suggest')"
                                      :suggest-params="[
                                          'first_name'       => $u->first_name,
                                          'second_name'      => $u->second_name,
                                          'third_name'       => $u->third_name,
                                          'exclude_guardian' => $guardian->id,
                                      ]" />

                    <button type="submit"
                            class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">
                        Link children
                    </button>
                </form>
            </div>

            <!-- Unlink confirmation modal -->
            <div x-show="unlinkOpen" x-cloak
                 class="fixed inset-0 z-[60] flex items-center justify-center p-4">

                <div x-show="unlinkOpen" x-transition.opacity
                     @click="unlinkOpen = false"
                     class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm"></div>

                <div x-show="unlinkOpen" x-transition
                     class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                    <div class="flex items-start gap-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244"/>
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Unlink child?</h3>
                            <p class="mt-1 text-sm text-gray-500">
                                <span class="font-semibold text-gray-700" x-text="unlinkName"></span>
                                will no longer be linked to this parent. Both accounts stay as they are.
                            </p>
                        </div>
                    </div>

                    <form method="POST" :action="unlinkUrl" class="mt-6 flex justify-end gap-3">
                        @csrf
                        @method('DELETE')
                        <button type="button" @click="unlinkOpen = false"
                                class="px-4 py-2 rounded-xl text-sm font-medium text-gray-600 hover:bg-gray-100 transition">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-4 py-2 rounded-xl bg-red-600 text-white text-sm font-semibold hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition">
                            Yes, unlink
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
