@php
    $user = $teacher->user;
    $input = 'mt-1 block w-full rounded-xl border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm disabled:bg-gray-50 disabled:text-gray-400';
    $label = 'block text-sm font-medium text-gray-700';
    $err   = 'mt-1.5 text-sm text-red-600';
    $opt   = '<span class="text-gray-400 font-normal">(optional)</span>';

    $dateVal = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('Y-m-d') : '';

    $deptData = $departments->map(fn ($d) => [
        'id'    => $d->id,
        'name'  => $d->name,
        'specs' => $d->specializations->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
    ])->values();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 leading-tight">{{ __('Edit Teacher') }}</h2>
                <p class="text-sm text-gray-500 mt-0.5">
                    Teacher code: <span class="font-mono text-gray-700">{{ $teacher->teacher_code }}</span>
                </p>
            </div>
            <a href="{{ $back }}"
               class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl border border-gray-300 bg-white text-gray-700 text-sm font-semibold hover:bg-gray-50 transition whitespace-nowrap">
                ← Cancel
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

            <form action="{{ route('teachers.update', $teacher) }}" method="POST" class="space-y-6"
                  x-data="{
                      departments: @js($deptData),
                      departmentId: @js((string) old('department_id', $teacher->department_id)),
                      specId: @js((string) old('specialization_id', $teacher->specialization_id)),
                      get specs() {
                          const d = this.departments.find(d => String(d.id) === String(this.departmentId));
                          return d ? d.specs : [];
                      }
                  }">
                @csrf
                @method('PUT')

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
                            <p class="text-xs text-gray-400">Full name (four parts) and contact details.</p>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="first_name" class="{{ $label }}">First Name <span class="text-red-500">*</span></label>
                            <input type="text" id="first_name" name="first_name" value="{{ old('first_name', $user->first_name) }}" required class="{{ $input }}">
                            @error('first_name') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="second_name" class="{{ $label }}">Second Name <span class="text-red-500">*</span></label>
                            <input type="text" id="second_name" name="second_name" value="{{ old('second_name', $user->second_name) }}" required class="{{ $input }}">
                            @error('second_name') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="third_name" class="{{ $label }}">Third Name <span class="text-red-500">*</span></label>
                            <input type="text" id="third_name" name="third_name" value="{{ old('third_name', $user->third_name) }}" required class="{{ $input }}">
                            @error('third_name') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="fourth_name" class="{{ $label }}">Fourth Name <span class="text-red-500">*</span></label>
                            <input type="text" id="fourth_name" name="fourth_name" value="{{ old('fourth_name', $user->fourth_name) }}" required class="{{ $input }}">
                            @error('fourth_name') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="name" class="{{ $label }}">Display Name {!! $opt !!}</label>
                            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" placeholder="Defaults to the first name" class="{{ $input }}">
                            @error('name') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="birth_date" class="{{ $label }}">Date of Birth {!! $opt !!}</label>
                            <input type="date" id="birth_date" name="birth_date" value="{{ old('birth_date', $dateVal($user->birth_date)) }}"
                                   max="{{ now()->subDay()->format('Y-m-d') }}" class="{{ $input }}">
                            @error('birth_date') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="gender" class="{{ $label }}">Gender {!! $opt !!}</label>
                            <select id="gender" name="gender" class="{{ $input }}">
                                <option value="">—</option>
                                <option value="male" @selected(old('gender', $teacher->gender) === 'male')>Male</option>
                                <option value="female" @selected(old('gender', $teacher->gender) === 'female')>Female</option>
                            </select>
                            @error('gender') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="phone" class="{{ $label }}">Phone {!! $opt !!}</label>
                            <input type="text" id="phone" name="phone" value="{{ old('phone', $teacher->phone) }}" class="{{ $input }}">
                            @error('phone') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="emergency_contact" class="{{ $label }}">Emergency Contact {!! $opt !!}</label>
                            <input type="text" id="emergency_contact" name="emergency_contact" value="{{ old('emergency_contact', $teacher->emergency_contact) }}" class="{{ $input }}">
                            @error('emergency_contact') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address" class="{{ $label }}">Address {!! $opt !!}</label>
                            <input type="text" id="address" name="address" value="{{ old('address', $teacher->address) }}" class="{{ $input }}">
                            @error('address') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <!-- Work info -->
                <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 00-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0112 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 01-.673-.38m0 0A2.18 2.18 0 013 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 013.413-.387m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.894m7.5 0a48.667 48.667 0 00-7.5 0M12 12.75h.008v.008H12v-.008z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Work Information</h3>
                            <p class="text-xs text-gray-400">Department, specialization, status and employment details.</p>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="department_id" class="{{ $label }}">Department {!! $opt !!}</label>
                            <select id="department_id" name="department_id" class="{{ $input }}"
                                    x-model="departmentId" @change="specId = ''">
                                <option value="">— Select department —</option>
                                <template x-for="d in departments" :key="d.id">
                                    <option :value="d.id" x-text="d.name" :selected="String(d.id) === String(departmentId)"></option>
                                </template>
                            </select>
                            @error('department_id') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="specialization_id" class="{{ $label }}">Specialization {!! $opt !!}</label>
                            <select id="specialization_id" name="specialization_id" class="{{ $input }}"
                                    x-model="specId" :disabled="!departmentId || specs.length === 0">
                                <option value="">— Select specialization —</option>
                                <template x-for="s in specs" :key="s.id">
                                    <option :value="s.id" x-text="s.name" :selected="String(s.id) === String(specId)"></option>
                                </template>
                            </select>
                            <p class="mt-1.5 text-xs text-gray-400" x-show="!departmentId">Choose a department first.</p>
                            <p class="mt-1.5 text-xs text-gray-400" x-show="departmentId && specs.length === 0" x-cloak>
                                This department has no specializations yet.
                            </p>
                            @error('specialization_id') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="qualification" class="{{ $label }}">Qualification {!! $opt !!}</label>
                            <select id="qualification" name="qualification" class="{{ $input }}">
                                <option value="">— Select qualification —</option>
                                @foreach (\App\Models\Teacher::QUALIFICATIONS as $q)
                                    <option value="{{ $q }}" @selected(old('qualification', $teacher->qualification) === $q)>{{ $q }}</option>
                                @endforeach
                            </select>
                            @error('qualification') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="hire_date" class="{{ $label }}">Hire Date {!! $opt !!}</label>
                            <input type="date" id="hire_date" name="hire_date" value="{{ old('hire_date', $dateVal($teacher->hire_date)) }}" class="{{ $input }}">
                            @error('hire_date') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="status" class="{{ $label }}">Status <span class="text-red-500">*</span></label>
                            <select id="status" name="status" required class="{{ $input }}">
                                @foreach (\App\Models\Teacher::STATUSES as $value => $text)
                                    <option value="{{ $value }}" @selected(old('status', $teacher->status) === $value)>{{ $text }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1.5 text-xs text-gray-400">"Active" and "On leave" teachers can sign in. Any other status disables the login.</p>
                            @error('status') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="notes" class="{{ $label }}">Notes {!! $opt !!}</label>
                            <textarea id="notes" name="notes" rows="3" class="{{ $input }}">{{ old('notes', $teacher->notes) }}</textarea>
                            @error('notes') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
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
                            <p class="text-xs text-gray-400">Leave the password empty to keep the current one.</p>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div class="sm:col-span-2">
                            <label for="email" class="{{ $label }}">Email <span class="text-red-500">*</span></label>
                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="off" class="{{ $input }}">
                            @error('email') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>

                        <div x-data="{ show: false }">
                            <label for="password" class="{{ $label }}">New Password {!! $opt !!}</label>
                            <div class="relative">
                                <input :type="show ? 'text' : 'password'" id="password" name="password" autocomplete="new-password" class="{{ $input }} pr-14">
                                <button type="button" @click="show = !show"
                                        class="absolute inset-y-0 right-0 mt-1 px-3 text-xs font-medium text-gray-400 hover:text-indigo-600"
                                        x-text="show ? 'Hide' : 'Show'"></button>
                            </div>
                            @error('password') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>

                        <div x-data="{ show: false }">
                            <label for="password_confirmation" class="{{ $label }}">Confirm New Password</label>
                            <div class="relative">
                                <input :type="show ? 'text' : 'password'" id="password_confirmation" name="password_confirmation" autocomplete="new-password" class="{{ $input }} pr-14">
                                <button type="button" @click="show = !show"
                                        class="absolute inset-y-0 right-0 mt-1 px-3 text-xs font-medium text-gray-400 hover:text-indigo-600"
                                        x-text="show ? 'Hide' : 'Show'"></button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Confirm with admin password -->
                <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-100 shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-800">Confirm Changes</h3>
                    <p class="text-xs text-gray-400">Enter your own password to save these changes.</p>

                    <div class="mt-4">
                        <label for="admin_password" class="{{ $label }}">Your password <span class="text-red-500">*</span></label>
                        <input type="password" id="admin_password" name="admin_password" required autocomplete="current-password" class="{{ $input }}">
                        @error('admin_password') <p class="{{ $err }}">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center justify-end gap-3">
                    <a href="{{ $back }}"
                       class="px-5 py-2.5 rounded-xl border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                        Cancel
                    </a>
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition">
                        Save changes
                    </button>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
