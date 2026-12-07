<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Guardian extends Model
{
    protected $table = 'parents';

    protected $guarded = ['id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'parent_student', 'parent_id', 'student_id')
            ->withPivot(['is_primary', 'relationship'])
            ->withTimestamps();
    }

    // اسم المحافظة من الكود: $guardian->birth_governorate_name
    public function getBirthGovernorateNameAttribute(): ?string
    {
        return \App\Support\EgyptianNationalId::GOVERNORATES[$this->birth_governorate] ?? null;
    }

        /**
     * حساب ولي الأمر شغال لو أي واحد من أبنائه حسابه شغال.
     * لو كل أبنائه متقفلين يتقفل. ولو ملوش أبناء نسيبه زي ما هو.
     */
    public function syncAccountStatus(): void
    {
        $children = $this->students()->with('user')->get();

        if ($children->isEmpty()) {
            return;
        }

        $active = $children->contains(fn ($s) => (bool) $s->user->is_active);

        if ((bool) $this->user->is_active !== $active) {
            $this->user->update(['is_active' => $active]);
        }
    }
}
