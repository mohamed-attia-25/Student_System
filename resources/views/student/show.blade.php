@php
    $u = $student->user;
    $remaining = \App\Models\Student::MAX_GUARDIANS - $student->guardians->count();

    $statusColors = [
        'active'      => 'bg-green-100 text-green-700',
        'suspended'   => 'bg-yellow-100 text-yellow-700',
        'expelled'    => 'bg-red-100 text-red-700',
        'transferred' => 'bg-blue-100 text-blue-700',
    ];
    $relLabels = ['father' => 'Father', 'mother' => 'Mother', 'guardian' => 'Guardian'];

    $personal = [
        'Full name'    => $u->full_name,
        'Email'        => $u->email,
        'National ID'  => $student->national_id,
        'Date of birth'=> $u->birth_date?->format('d M Y'),
        'Gender'       => $student->gender ? ucfirst($student->gender) : null,
        'Birth governorate' => $student->birth_governorate_name,
        'Phone'        => $student->phone,
        'Address'      => $student->address,
    ];
    $school = [
        'Student code'    => $student->student_code,
        'Enrollment date' => $student->enrollment_date?->format('d M Y'),
        'Added on'        => $student->created_at?->format('d M Y'),
        'Notes'           => $student->notes,
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 leading-tight">{{ $u->full_name }}</h2>
                <p class="text-sm text-gray-500 mt-0.5">Student details</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ $back }}"
                   class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl border border-gray-300 bg-white text-gray-700 text-sm font-semibold hover:bg-gray-50 transition whitespace-nowrap">
                    ← Back
                </a>
                <a href="{{ route('students.edit', $student) }}"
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
                 unlinkName: '',
                 unlinkIsPrimary: false,
                 unlinkHasOther: false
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

            <!-- Status -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-wrap items-center gap-3">
                <span class="px-3 py-1 rounded-full text-sm font-medium {{ $statusColors[$student->status] ?? 'bg-gray-100 text-gray-700' }}">
                    {{ \App\Models\Student::STATUSES[$student->status] ?? $student->status }}
                </span>
                <span class="px-3 py-1 rounded-full text-sm font-medium {{ $u->is_active ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' }}">
                    {{ $u->is_active ? 'Login enabled' : 'Login disabled' }}
                </span>
            </div>

            <!-- Personal -->
            <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-800">Personal Information</h3>
                <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4">
                    @foreach ($personal as $label => $value)
                        <div class="{{ in_array($label, ['Address']) ? 'sm:col-span-2' : '' }}">
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">{{ $label }}</dt>
                            <dd class="mt-1 text-sm text-gray-800 break-words">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <!-- School -->
            <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-800">School Information</h3>
                <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4">
                    @foreach ($school as $label => $value)
                        <div class="{{ $label === 'Notes' ? 'sm:col-span-2' : '' }}">
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">{{ $label }}</dt>
                            <dd class="mt-1 text-sm text-gray-800 whitespace-pre-line break-words">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <!-- Parents -->
            <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-800">Parents</h3>
                    <span class="text-sm text-gray-400">
                        {{ $student->guardians->count() }}/{{ \App\Models\Student::MAX_GUARDIANS }}
                    </span>
                </div>

                <div class="mt-5 space-y-3">
                    @forelse ($student->guardians as $g)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 p-4">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-medium text-gray-800">{{ $g->user->full_name }}</p>
                                    <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 text-xs font-medium">
                                        {{ $relLabels[$g->pivot->relationship] ?? $g->pivot->relationship }}
                                    </span>
                                    @if ($g->pivot->is_primary)
                                        <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-xs font-medium">Primary</span>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-xs text-gray-500">
                                    {{ collect([$g->user->email, $g->phone])->filter()->implode(' · ') }}
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
                                @unless ($g->pivot->is_primary)
                                    <form method="POST" action="{{ route('students.guardians.primary', [$student, $g]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg border border-indigo-200 text-indigo-600 text-xs font-medium hover:bg-indigo-50 transition">
                                            Make primary
                                        </button>
                                    </form>
                                @endunless

                                <button type="button"
                                        @click="unlinkUrl = '{{ route('students.guardians.destroy', [$student, $g]) }}';
                                                unlinkName = @js($g->user->full_name);
                                                unlinkIsPrimary = @js((bool) $g->pivot->is_primary);
                                                unlinkHasOther = @js($student->guardians->count() > 1);
                                                unlinkOpen = true"
                                        class="px-3 py-1.5 rounded-lg border border-red-200 text-red-600 text-xs font-medium hover:bg-red-50 transition">
                                    Unlink
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="rounded-xl bg-amber-50 border border-amber-100 px-4 py-3 text-sm text-amber-700">
                            No parents linked yet.
                        </p>
                    @endforelse
                </div>

                @if ($remaining > 0)
                    <form method="POST" action="{{ route('students.guardians.store', $student) }}"
                          class="mt-6 space-y-3 border-t border-gray-100 pt-6">
                        @csrf
                        <p class="text-sm font-medium text-gray-700">Add a parent</p>

                        <x-guardian-picker :search-url="route('parents.search', ['exclude_student' => $student->id])"
                                           :max="$remaining"
                                           :show-primary="$student->guardians->isEmpty()"
                                           :suggest-url="route('parents.suggest')"
                                           :suggest-params="[
                                               'second_name'     => $u->second_name,
                                               'third_name'      => $u->third_name,
                                               'fourth_name'     => $u->fourth_name,
                                               'exclude_student' => $student->id,
                                           ]" />

                        <button type="submit"
                                class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">
                            Link parent
                        </button>
                    </form>
                @else
                    <p class="mt-4 text-xs text-gray-400">
                        This student has the maximum number of parents. Unlink one to add another.
                    </p>
                @endif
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
                            <h3 class="text-lg font-semibold text-gray-800">Unlink parent?</h3>
                            <p class="mt-1 text-sm text-gray-500">
                                <span class="font-semibold text-gray-700" x-text="unlinkName"></span>
                                will no longer be linked to this student. Both accounts stay as they are.
                            </p>
                            <p class="mt-2 text-sm text-indigo-600" x-show="unlinkIsPrimary && unlinkHasOther" x-cloak>
                                The other parent will become the primary contact.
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
