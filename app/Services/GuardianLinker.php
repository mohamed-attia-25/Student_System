<?php

namespace App\Services;

use App\Models\Guardian;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GuardianLinker
{
    public function link(Student $student, Guardian $guardian, bool $primary = false, ?string $relationship = null): void
    {
        $relationship = $relationship ?? 'guardian';

        DB::transaction(function () use ($student, $guardian, $primary, $relationship) {
            $this->lock($student);

            $current = DB::table('parent_student')->where('student_id', $student->id)->pluck('parent_id');

            if ($current->contains($guardian->id)) {
                $this->fail('guardians', 'This parent is already linked to the student.');
            }
            if ($current->count() >= Student::MAX_GUARDIANS) {
                $this->fail('guardians', 'A student can have at most ' . Student::MAX_GUARDIANS . ' parents.');
            }

            // قواعد العلاقات:
            //  - أب واحد وأم واحدة بس
            //  - الوصي ما يتجمعش مع الأب أو الأم
            $relations = DB::table('parent_student')->where('student_id', $student->id)->pluck('relationship');

            // قاعدة النوع: الذكر أب أو وصي بس، والأنثى أم أو وصي بس
            if ($guardian->gender === 'male' && $relationship === 'mother') {
                $this->fail('guardians', 'A male parent cannot be linked as a mother.');
            }
            if ($guardian->gender === 'female' && $relationship === 'father') {
                $this->fail('guardians', 'A female parent cannot be linked as a father.');
            }

            if ($relationship === 'guardian') {
                if ($relations->contains('father') || $relations->contains('mother')) {
                    $this->fail('guardians', 'A student who has a father or a mother cannot have a guardian.');
                }
            } else {
                if ($relations->contains('guardian')) {
                    $this->fail('guardians', 'A student who has a guardian cannot have a father or a mother.');
                }
                if ($relations->contains($relationship)) {
                    $this->fail('guardians', "This student already has a {$relationship}.");
                }
            }

            // أول ولي أمر بيبقى الأساسي تلقائي
            $makePrimary = $primary || $current->isEmpty();
            if ($makePrimary) {
                DB::table('parent_student')->where('student_id', $student->id)->update(['is_primary' => false]);
            }

            DB::table('parent_student')->insert([
                'parent_id'    => $guardian->id,
                'student_id'   => $student->id,
                'is_primary'   => $makePrimary,
                'relationship' => $relationship,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            $guardian->syncAccountStatus();
        });
    }

    /** ربط أكتر من ولي أمر بطالب (عند إنشاء الطالب أو من صفحته) */
    public function linkMany(Student $student, array $guardianIds, ?int $primaryId = null, array $relationships = []): void
    {
        $ids = array_values(array_unique(array_map('intval', $guardianIds)));
        if ($ids === []) {
            return;
        }
        if ($primaryId !== null && !in_array($primaryId, $ids, true)) {
            $this->fail('primary_guardian_id', 'The primary parent must be one of the selected parents.');
        }

        DB::transaction(function () use ($student, $ids, $primaryId, $relationships) {
            foreach ($ids as $id) {
                $this->link($student, Guardian::findOrFail($id), $id === $primaryId, $relationships[$id] ?? null);
            }
        });
    }

    /** ربط أكتر من طالب بولي أمر (عند إنشاء ولي الأمر أو من صفحته) */
    public function linkStudents(Guardian $guardian, array $studentIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $studentIds)));

        DB::transaction(function () use ($guardian, $ids) {
            foreach ($ids as $id) {
                $this->link(Student::findOrFail($id), $guardian);
            }
        });
    }

    public function setPrimary(Student $student, Guardian $guardian): void
    {
        DB::transaction(function () use ($student, $guardian) {
            $this->lock($student);
            $this->assertLinked($student, $guardian);

            DB::table('parent_student')->where('student_id', $student->id)->update(['is_primary' => false]);
            DB::table('parent_student')
                ->where('student_id', $student->id)
                ->where('parent_id', $guardian->id)
                ->update(['is_primary' => true, 'updated_at' => now()]);
        });
    }

    public function unlink(Student $student, Guardian $guardian): void
    {
        DB::transaction(function () use ($student, $guardian) {
            $this->lock($student);
            $this->assertLinked($student, $guardian);

            $wasPrimary = (bool) DB::table('parent_student')
                ->where('student_id', $student->id)->where('parent_id', $guardian->id)->value('is_primary');

            DB::table('parent_student')
                ->where('student_id', $student->id)->where('parent_id', $guardian->id)->delete();

            // لو اللي اتشال هو الأساسي وفيه ولي أمر تاني، يبقى التاني هو الأساسي
            if ($wasPrimary) {
                $nextId = DB::table('parent_student')->where('student_id', $student->id)->value('parent_id');
                if ($nextId) {
                    DB::table('parent_student')
                        ->where('student_id', $student->id)->where('parent_id', $nextId)
                        ->update(['is_primary' => true, 'updated_at' => now()]);
                }
            }

            // حساب ولي الأمر بيتحدد من حالة أبنائه اللي فضلوا
            $guardian->refresh()->syncAccountStatus();
        });
    }

    // قفل صف الطالب عشان طلبين في نفس اللحظة ميعدّوش الحد (2)
    private function lock(Student $student): void
    {
        Student::whereKey($student->id)->lockForUpdate()->firstOrFail();
    }

    private function assertLinked(Student $student, Guardian $guardian): void
    {
        $exists = DB::table('parent_student')
            ->where('student_id', $student->id)->where('parent_id', $guardian->id)->exists();

        if (!$exists) {
            $this->fail('guardians', 'This parent is not linked to the student.');
        }
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
