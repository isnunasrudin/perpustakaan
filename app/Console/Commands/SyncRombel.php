<?php

namespace App\Console\Commands;

use App\Models\Alumnus;
use App\Models\Classroom;
use App\Models\User;
use App\Services\RombelService;
use App\Support\ConsoleProgress;
use Illuminate\Console\Command;

class SyncRombel extends Command
{
    protected $signature = 'sip:sync-rombel
        {--write : Benar-benar memperbarui nama & kelas (tanpa ini = dry-run)}';

    protected $description = 'Pisahkan akhiran nomor rombel dari nama siswa/alumni dan tetapkan kelas rombel (mis. XI TKJ 1)';

    public function handle(RombelService $rombel): int
    {
        $write = (bool) $this->option('write');

        $this->info($write ? 'MODE: MENULIS ke database' : 'MODE: DRY-RUN (tidak ada perubahan)');

        $students = User::query()
            ->where('role', 'siswa')
            ->whereNotNull('class_id')
            ->get();

        $updatedStudents = 0;
        $createdClasses = 0;
        $classes = [];

        $progress = new ConsoleProgress($this->output);
        $progress->start('Sinkronisasi rombel siswa', $students->count());

        foreach ($students as $index => $student) {
            $progress->setProgress($index);
            ['name' => $name, 'rombel' => $rombelNumber] = $rombel->split($student->name);

            if ($rombelNumber === null) {
                continue;
            }

            $base = Classroom::query()->find($student->class_id);

            if (! $base instanceof Classroom) {
                continue;
            }

            $target = $rombel->classroomFor($base, $rombelNumber, $write);

            if ($target === null) {
                continue;
            }

            $isNewClass = $write ? $target->wasRecentlyCreated : ! $target->exists;

            if ($isNewClass && ! isset($classes[$target->name])) {
                $classes[$target->name] = true;
                $createdClasses++;
            }

            if ($write) {
                $student->forceFill(['name' => $name, 'class_id' => $target->id])->save();
            }

            $updatedStudents++;
        }

        $progress->finish();

        $alumniQuery = Alumnus::query()->get();
        $updatedAlumni = 0;
        $newBases = [];
        $skippedAlumni = 0;

        $progress->start('Sinkronisasi rombel alumni', $alumniQuery->count());

        foreach ($alumniQuery as $index => $person) {
            $progress->setProgress($index);
            ['name' => $name, 'rombel' => $rombelNumber] = $rombel->split($person->name);

            if ($rombelNumber === null) {
                continue;
            }

            $base = $rombel->baseClassroomFor($person) ?? $rombel->legacyClassroom($person, $write);

            if (! $base instanceof Classroom) {
                $skippedAlumni++;

                continue;
            }

            $baseIsNew = $write ? $base->wasRecentlyCreated : ! $base->exists;

            if ($baseIsNew && ! isset($newBases[$base->name])) {
                $newBases[$base->name] = true;
            }

            $target = $rombel->classroomFor($base, $rombelNumber, $write);

            if ($target === null) {
                continue;
            }

            $isNewClass = $write ? $target->wasRecentlyCreated : ! $target->exists;

            if ($isNewClass && ! isset($classes[$target->name])) {
                $classes[$target->name] = true;
                $createdClasses++;
            }

            if ($write) {
                $person->forceFill([
                    'name' => $name,
                    'class_id' => $target->id,
                    'classroom_name' => $target->name,
                ])->save();
            }

            $updatedAlumni++;
        }

        $progress->finish();

        $this->newLine();
        $this->line(($write ? 'diperbarui' : 'akan diperbarui').' siswa: '.$updatedStudents);
        $this->line(($write ? 'diperbarui' : 'akan diperbarui').' alumni: '.$updatedAlumni);
        $this->line('kelas rombel baru: '.$createdClasses);
        $this->line('kelas dasar arsip baru: '.count($newBases));

        if ($skippedAlumni > 0) {
            $this->line('alumni tidak dapat dipetakan ke kelas: '.$skippedAlumni);
        }

        return self::SUCCESS;
    }
}
