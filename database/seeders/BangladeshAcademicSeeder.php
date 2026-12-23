<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Subject;
use Illuminate\Database\Seeder;

/** NCTB-style academic year, classes and subjects for a Bangladesh school. */
class BangladeshAcademicSeeder extends Seeder
{
    public function run(): void
    {
        $this->sessions();
        $classes = $this->classes();
        $this->sections($classes);
        $this->shifts();
        $this->subjects($classes);
    }

    private function sessions(): void
    {
        AcademicSession::query()->update(['is_current' => false]);

        foreach ([
            ['2024', '2024-01-01', '2024-12-31', false],
            ['2025', '2025-01-01', '2025-12-31', false],
            ['2026', '2026-01-01', '2026-12-31', true],
            ['2027', '2027-01-01', '2027-12-31', false],
        ] as [$name, $start, $end, $current]) {
            AcademicSession::updateOrCreate(
                ['name' => $name],
                ['starts_on' => $start, 'ends_on' => $end, 'is_current' => $current],
            );
        }
    }

    /** @return array<string, SchoolClass> keyed by name */
    private function classes(): array
    {
        $names = [
            'Play', 'Nursery', 'KG',
            'Class 1', 'Class 2', 'Class 3', 'Class 4', 'Class 5',
            'Class 6', 'Class 7', 'Class 8',
            'Class 9', 'Class 10',
            'Class 11', 'Class 12',
        ];

        $out = [];

        foreach ($names as $i => $name) {
            $out[$name] = SchoolClass::updateOrCreate(['name' => $name], ['position' => $i]);
        }

        return $out;
    }

    /** @param  array<string, SchoolClass>  $classes */
    private function sections(array $classes): void
    {
        foreach ($classes as $class) {
            foreach (['A', 'B'] as $section) {
                Section::firstOrCreate([
                    'school_class_id' => $class->id,
                    'name' => $section,
                ]);
            }
        }
    }

    private function shifts(): void
    {
        foreach (['Morning', 'Day'] as $name) {
            Shift::firstOrCreate(['name' => $name]);
        }
    }

    /** @param  array<string, SchoolClass>  $classes */
    private function subjects(array $classes): void
    {
        // Taught in every class (pre-primary through HSC).
        foreach ([
            ['Bangla', 'BAN'],
            ['English', 'ENG'],
            ['Mathematics', 'MATH'],
            ['Religion', 'REL'],
            ['Physical Education', 'PE'],
            ['Arts and Crafts', 'ART'],
        ] as [$name, $code]) {
            Subject::firstOrCreate(['name' => $name, 'school_class_id' => null], ['code' => $code]);
        }

        $this->forClasses($classes, ['Class 3', 'Class 4', 'Class 5'], [
            ['Bangladesh and Global Studies', 'BGS'],
            ['Science', 'SCI'],
        ]);

        $this->forClasses($classes, ['Class 6', 'Class 7', 'Class 8'], [
            ['Bangladesh and Global Studies', 'BGS'],
            ['Science', 'SCI'],
            ['ICT', 'ICT'],
            ['Agricultural Studies', 'AG'],
            ['Home Science', 'HS'],
        ]);

        $this->forClasses($classes, ['Class 9', 'Class 10'], [
            ['Bangladesh and Global Studies', 'BGS'],
            ['ICT', 'ICT'],
            ['Physics', 'PHY'],
            ['Chemistry', 'CHE'],
            ['Biology', 'BIO'],
            ['Higher Mathematics', 'HMTH'],
            ['Accounting', 'ACC'],
            ['Finance and Banking', 'FIN'],
            ['Business Entrepreneurship', 'BENT'],
            ['History', 'HIS'],
            ['Geography', 'GEO'],
            ['Civics and Citizenship', 'CIV'],
            ['Economics', 'ECO'],
            ['Agricultural Studies', 'AG'],
        ]);

        $this->forClasses($classes, ['Class 11', 'Class 12'], [
            ['ICT', 'ICT'],
            ['Physics', 'PHY'],
            ['Chemistry', 'CHE'],
            ['Biology', 'BIO'],
            ['Higher Mathematics', 'HMTH'],
            ['Statistics', 'STAT'],
            ['Accounting', 'ACC'],
            ['Management', 'MGT'],
            ['Finance, Banking and Insurance', 'FIN'],
            ['History', 'HIS'],
            ['Civics', 'CIV'],
            ['Economics', 'ECO'],
            ['Logic', 'LOG'],
            ['Social Work', 'SW'],
        ]);
    }

    /**
     * @param  array<string, SchoolClass>  $classes
     * @param  list<string>  $classNames
     * @param  list<array{0: string, 1: string}>  $subjects
     */
    private function forClasses(array $classes, array $classNames, array $subjects): void
    {
        foreach ($classNames as $className) {
            $class = $classes[$className] ?? null;

            if (! $class) {
                continue;
            }

            foreach ($subjects as [$name, $code]) {
                Subject::firstOrCreate(
                    ['name' => $name, 'school_class_id' => $class->id],
                    ['code' => $code],
                );
            }
        }
    }
}
