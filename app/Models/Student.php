<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Student extends Model
{
    protected $guarded = ['id'];

    // أقصى عدد أولياء أمور للطالب
    public const MAX_GUARDIANS = 2;

    public const STATUSES = [
        'active'      => 'Active',
        'suspended'   => 'Suspended',
        'expelled'    => 'Expelled',
        'transferred' => 'Transferred',
    ];

    // الحالات اللي الحساب فيها شغال (is_active = true)
    public const LOGIN_STATUSES = ['active', 'suspended'];

    protected function casts(): array
    {
        return [
            'enrollment_date' => 'date',
        ];
    }

    // كود الطالب بيتولد تلقائي زي كود المدرس: S-123456
    protected static function booted(): void
    {
        static::creating(function (Student $student) {
            if (!$student->student_code) {
                do {
                    $code = 'S-' . random_int(100000, 999999);
                } while (static::where('student_code', $code)->exists());

                $student->student_code = $code;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'parent_student', 'student_id', 'parent_id')
            ->withPivot(['is_primary', 'relationship'])
            ->withTimestamps();
    }

    public function primaryGuardian(): ?Guardian
    {
        return $this->guardians()->wherePivot('is_primary', true)->first();
    }

        // اسم المحافظة من الكود: $student->birth_governorate_name
    public function getBirthGovernorateNameAttribute(): ?string
    {
        return \App\Support\EgyptianNationalId::GOVERNORATES[$this->birth_governorate] ?? null;
    }
}
