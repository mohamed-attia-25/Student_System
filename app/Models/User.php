<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name','first_name', 'second_name', 'third_name', 'fourth_name', 'birth_date', 'email', 'password', "role", "is_active"])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birth_date' => 'date',
            'is_active' => 'boolean',
        ];
    }


    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function isTeacher()
    {
        return $this->teacher()->exists();
    }

        public function isSuperAdmin(): bool
    {
        return $this->role === 'admin'
            && strtolower($this->email) === strtolower((string) config('app.super_admin_email'));
    }

        public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function guardian(): HasOne
    {
        return $this->hasOne(Guardian::class);
    }

    // الاسم الرباعي لو موجود، وإلا الاسم المختصر
    public function getFullNameAttribute(): string
    {
        return collect([$this->first_name, $this->second_name, $this->third_name, $this->fourth_name])
            ->filter()->implode(' ') ?: (string) $this->name;
    }
}
