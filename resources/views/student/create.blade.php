@php
    $backUrl = session('students.back', route('dashboard'));
    $input = 'mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm disabled:bg-gray-50 disabled:text-gray-400 read-only:bg-gray-50 read-only:text-gray-500';
    $label = 'block text-sm font-medium text-gray-700';
    $err   = 'mt-1.5 text-sm text-red-600';
    $opt   = '<span class="text-gray-400 font-normal">(optional)</span>';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 leading-tight">{{ __('Add Student') }}</h2>
                <p class="text-sm text-gray-500 mt-0.5">Create a student account and profile.</p>
            </div>
            <a href="{{ $backUrl }}"
               class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl border border-gray-300 bg-white text-gray-700 text-sm font-semibold hover:bg-gray-50 transition whitespace-nowrap">
                ← Back
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if ($errors->any())
                <div class="rounded-xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
                    Please fix the highlighted fields and try again.
                </div>
            @endif

            <form action="{{ route('students.store') }}" method="POST" class="space-y-6"
                  x-data="studentCreateForm({
                      govs: @js(\App\Support\EgyptianNationalId::GOVERNORATES),
                      nid: @js((string) old('national_id', '')),
                      birth: @js((string) old('birth_date', '')),
                      gender: @js((string) old('gender', '')),
                  })"
                  x-effect="fillFromId()">
                @csrf

                <!-- Personal info -->
                <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Personal Information</h3>
                            <p class="text-xs text-gray-400">Full name (four parts) and national ID.</p>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="first_name" class="{{ $label }}">First Name <span class="text-red-500">*</span></label>
                            <input type="text" id="first_name" name="first_name" value="{{ old('first_name') }}" required class="{{ $input }}">
                            @error('first_name') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="second_name" class="{{ $label }}">Second Name <span class="text-red-500">*</span></label>
                            <input type="text" id="second_name" name="second_name" value="{{ old('second_name') }}" required class="{{ $input }}">
                            @error('second_name') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="third_name" class="{{ $label }}">Third Name <span class="text-red-500">*</span></label>
                            <input type="text" id="third_name" name="third_name" value="{{ old('third_name') }}" required class="{{ $input }}">
                            @error('third_name') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="fourth_name" class="{{ $label }}">Fourth Name <span class="text-red-500">*</span></label>
                            <input type="text" id="fourth_name" name="fourth_name" value="{{ old('fourth_name') }}" required class="{{ $input }}">
                            @error('fourth_name') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="name" class="{{ $label }}">Display Name {!! $opt !!}</label>
                            <input type="text" id="name" name="name" value="{{ old('name') }}" placeholder="Defaults to the first name" class="{{ $input }}">
                            @error('name') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>

                        <!-- National ID: بيملّي التاريخ والنوع والمحافظة -->
                        <div class="sm:col-span-2">
                            <label for="national_id" class="{{ $label }}">National ID {!! $opt !!}</label>
                            <input type="text" id="national_id" name="national_id" x-model="nid"
                                   @input="nid = nid.replace(/\D/g, '')"
                                   maxlength="14" inputmode="numeric" autocomplete="off"
                                   placeholder="14 digits" class="{{ $input }}">
                            <p class="mt-1.5 text-xs text-green-600" x-show="parsed" x-cloak>
                                ✓ Birth date, gender and governorate were filled from the national ID.
                            </p>
                            <p class="mt-1.5 text-xs text-amber-600" x-show="nid.length === 14 && !parsed" x-cloak>
                                This national ID doesn't look valid.
                            </p>
                            @error('national_id') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="birth_date" class="{{ $label }}">Date of Birth {!! $opt !!}</label>
                            <input type="date" id="birth_date" name="birth_date" x-model="birth" :readonly="!!parsed"
                                   max="{{ now()->subDay()->format('Y-m-d') }}" class="{{ $input }}">
                            @error('birth_date') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="gender" class="{{ $label }}">Gender {!! $opt !!}</label>
                            <select id="gender" name="gender" x-model="gender" :disabled="!!parsed" class="{{ $input }}">
                                <option value="">—</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                            </select>
                            @error('gender') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}">Birth Governorate</label>
                            <input type="text" readonly tabindex="-1" :value="parsed ? parsed.gov : ''"
                                   placeholder="Filled from the national ID" class="{{ $input }}">
                        </div>
                        <div>
                            <label for="phone" class="{{ $label }}">Phone {!! $opt !!}</label>
                            <input type="text" id="phone" name="phone" value="{{ old('phone') }}" class="{{ $input }}">
                            @error('phone') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address" class="{{ $label }}">Address {!! $opt !!}</label>
                            <input type="text" id="address" name="address" value="{{ old('address') }}" class="{{ $input }}">
                            @error('address') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <!-- School info -->
                <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422A12.083 12.083 0 0112 21.5a12.083 12.083 0 01-6.16-10.922L12 14z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">School Information</h3>
                            <p class="text-xs text-gray-400">The student code is generated automatically.</p>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="enrollment_date" class="{{ $label }}">Enrollment Date {!! $opt !!}</label>
                            <input type="date" id="enrollment_date" name="enrollment_date" value="{{ old('enrollment_date') }}" class="{{ $input }}">
                            @error('enrollment_date') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="notes" class="{{ $label }}">Notes {!! $opt !!}</label>
                            <textarea id="notes" name="notes" rows="3" class="{{ $input }}">{{ old('notes') }}</textarea>
                            @error('notes') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <!-- Parents -->
                <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-4.13a4 4 0 11-8 0 4 4 0 018 0zm6 0a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Parents</h3>
                            <p class="text-xs text-gray-400">
                                Link up to {{ \App\Models\Student::MAX_GUARDIANS }} parents. You can also do this later.
                            </p>
                        </div>
                    </div>

                    <div class="mt-6">
                        <x-guardian-picker :search-url="route('parents.search')"
                                           :max="\App\Models\Student::MAX_GUARDIANS"
                                           :suggest-url="route('parents.suggest')"
                                           :watch-names="true" />
                    </div>
                </div>

                <!-- Account info -->
                <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Login Account</h3>
                            <p class="text-xs text-gray-400">The student will use these to sign in.</p>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div class="sm:col-span-2">
                            <label for="email" class="{{ $label }}">Email <span class="text-red-500">*</span></label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="off" class="{{ $input }}">
                            @error('email') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>

                        <div x-data="{ show: false }">
                            <label for="password" class="{{ $label }}">Password <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <input :type="show ? 'text' : 'password'" id="password" name="password" required autocomplete="new-password" class="{{ $input }} pr-14">
                                <button type="button" @click="show = !show"
                                        class="absolute inset-y-0 right-0 mt-1 px-3 text-xs font-medium text-gray-400 hover:text-indigo-600"
                                        x-text="show ? 'Hide' : 'Show'"></button>
                            </div>
                            @error('password') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>

                        <div x-data="{ show: false }">
                            <label for="password_confirmation" class="{{ $label }}">Confirm Password <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <input :type="show ? 'text' : 'password'" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" class="{{ $input }} pr-14">
                                <button type="button" @click="show = !show"
                                        class="absolute inset-y-0 right-0 mt-1 px-3 text-xs font-medium text-gray-400 hover:text-indigo-600"
                                        x-text="show ? 'Hide' : 'Show'"></button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center justify-end gap-3">
                    <a href="{{ $backUrl }}"
                       class="px-5 py-2.5 rounded-xl border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                        Cancel
                    </a>
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition">
                        Add Student
                    </button>
                </div>
            </form>

        </div>
    </div>

    <script>
        // بيفك الرقم القومي في المتصفح عشان يملّي الحقول، والسيرفر بيعيد الحساب وقت الحفظ
        window.studentCreateForm = (cfg) => ({
            govs: cfg.govs,
            nid: cfg.nid,
            birth: cfg.birth,
            gender: cfg.gender,

            get parsed() {
                const id = this.nid;
                if (!/^[23]\d{13}$/.test(id)) return null;

                const year  = (id[0] === '2' ? 1900 : 2000) + parseInt(id.substr(1, 2), 10);
                const month = parseInt(id.substr(3, 2), 10);
                const day   = parseInt(id.substr(5, 2), 10);

                const d = new Date(year, month - 1, day);
                if (d.getFullYear() !== year || d.getMonth() !== month - 1 || d.getDate() !== day || d > new Date()) return null;

                const gov = this.govs[id.substr(7, 2)];
                if (!gov) return null;

                const pad = (n) => String(n).padStart(2, '0');
                return {
                    birth: year + '-' + pad(month) + '-' + pad(day),
                    gender: parseInt(id[12], 10) % 2 === 1 ? 'male' : 'female',
                    gov: gov,
                };
            },

            fillFromId() {
                const p = this.parsed;
                if (p) { this.birth = p.birth; this.gender = p.gender; }
            },
        });
    </script>
</x-app-layout>
