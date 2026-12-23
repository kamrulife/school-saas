<?php

namespace App\Services;

use App\Models\Question;
use App\Models\QuestionGroup;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class QuestionImporter
{
    public const BD_BANK = 'data/question_bank_bd.json';

    /** Extra packs: primary classes + remaining subjects. */
    public const BANK_FILES = [
        'data/question_bank_bd.json',
        'data/question_bank_all_classes.json',
    ];

    /** Bangla group names for the subjects the Bangladesh bank uses. */
    private const SUBJECT_GROUPS = [
        'Agricultural Studies' => 'কৃষিশিক্ষা',
        'Home Science' => 'গার্হস্থ্য বিজ্ঞান',
        'Higher Mathematics' => 'উচ্চতর গণিত',
        'Accounting' => 'হিসাববিজ্ঞান',
        'Finance and Banking' => 'ফিন্যান্স ও ব্যাংকিং',
        'Finance, Banking and Insurance' => 'ফিন্যান্স, ব্যাংকিং ও বীমা',
        'Business Entrepreneurship' => 'ব্যবসায় উদ্যোগ',
        'History' => 'ইতিহাস',
        'Geography' => 'ভূগোল',
        'Civics and Citizenship' => 'নাগরিক ও নাগরিকতা',
        'Civics' => 'পৌরনীতি',
        'Economics' => 'অর্থনীতি',
        'Management' => 'ব্যবস্থাপনা',
        'Statistics' => 'পরিসংখ্যান',
        'Logic' => 'যুক্তিবিদ্যা',
        'Social Work' => 'সমাজকর্ম',
        'Physical Education' => 'শারীরিক শিক্ষা',
        'Arts and Crafts' => 'চারু ও কারুকলা',
        'Bangla' => 'বাংলা',
        'English' => 'ইংরেজি',
        'Mathematics' => 'গণিত',
        'Science' => 'বিজ্ঞান',
        'Bangladesh and Global Studies' => 'বাংলাদেশ ও বিশ্বপরিচয়',
        'ICT' => 'তথ্য ও যোগাযোগ প্রযুক্তি',
        'Religion' => 'ইসলাম ও নৈতিক শিক্ষা',
        'Physics' => 'পদার্থবিজ্ঞান',
        'Chemistry' => 'রসায়ন',
        'Biology' => 'জীববিজ্ঞান',
    ];

    private ?Collection $classes = null;

    private ?Collection $subjects = null;

    /** @var array<string, int> */
    private array $groups = [];

    /**
     * Import the bundled Bangladesh (NCTB) question bank. Safe to run again:
     * a question that already exists for the same class is skipped.
     *
     * @return array{imported: int, skipped: int}
     */
    public function importBangladeshBank(?int $userId = null): array
    {
        $imported = 0;
        $skipped = 0;

        foreach (self::BANK_FILES as $file) {
            $path = database_path($file);
            if (! is_file($path)) {
                continue;
            }

            $result = $this->importBlocks(json_decode((string) file_get_contents($path), true) ?: [], $userId);
            $imported += $result['imported'];
            $skipped += $result['skipped'];
        }

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @return array{imported: int, skipped: int}
     */
    private function importBlocks(array $blocks, ?int $userId): array
    {
        $imported = 0;
        $skipped = 0;

        foreach ($blocks as $block) {
            $classIds = collect($block['classes'] ?: [null])->map(fn ($name) => $name ? $this->classId($name) : null);
            $groupName = $block['group'] ?? (self::SUBJECT_GROUPS[$block['subject'] ?? ''] ?? ($block['subject'] ?? 'সাধারণ'));

            foreach ($classIds as $classId) {
                if ($block['classes'] && ! $classId) {
                    $skipped += count($block['items']);

                    continue;
                }

                foreach ($block['items'] as [$level, $text, $options, $answer]) {
                    $row = [
                        'type' => $options === null ? 'true_false' : 'single',
                        'level' => $level,
                        'school_class_id' => $classId,
                        'subject_id' => ! empty($block['subject']) ? $this->subjectId($block['subject'], $classId) : null,
                        'question_group_id' => $this->groupId($groupName),
                        'question' => $text,
                        'option_1' => $options[0] ?? null,
                        'option_2' => $options[1] ?? null,
                        'option_3' => $options[2] ?? null,
                        'option_4' => $options[3] ?? null,
                        'answer' => (string) $answer,
                        'mark' => 1,
                        'created_by' => $userId,
                    ];

                    $this->insertUnlessExists($row) ? $imported++ : $skipped++;
                }
            }
        }

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    /**
     * Import a CSV in the school1 format:
     * question type, question group, question level, question, mark, option_1..option_4, answer.
     *
     * @param  array{school_class_id?: ?int, section_id?: ?int, subject_id?: ?int}  $defaults
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function importCsv(string $path, array $defaults, ?int $userId = null): array
    {
        $handle = fopen($path, 'r');
        $imported = 0;
        $skipped = 0;
        $errors = [];
        $line = 0;

        while (($cols = fgetcsv($handle, 0, ',')) !== false) {
            $line++;
            if ($line === 1) {
                continue;
            }
            $cols = array_map(fn ($v) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $v)), $cols);
            if (count(array_filter($cols, fn ($v) => $v !== '')) === 0) {
                continue;
            }

            [$type, $group, $level, $text, $mark] = array_pad(array_slice($cols, 0, 5), 5, '');
            $options = array_pad(array_slice($cols, 5, 4), 4, '');
            $rawAnswer = $cols[9] ?? '';

            $type = $this->normalizeType($type);
            if (! $type || $text === '') {
                $errors[] = "Line {$line}: unknown question type or empty question.";
                $skipped++;

                continue;
            }

            $answer = $this->normalizeAnswer($type, $rawAnswer, $options);
            if ($answer === null) {
                $errors[] = "Line {$line}: answer \"{$rawAnswer}\" is not valid for a {$type} question.";
                $skipped++;

                continue;
            }

            $row = [
                'type' => $type,
                'level' => $this->normalizeLevel($level),
                'school_class_id' => $defaults['school_class_id'] ?? null,
                'section_id' => $defaults['section_id'] ?? null,
                'subject_id' => $defaults['subject_id'] ?? null,
                'question_group_id' => $group !== '' ? $this->groupId($group) : null,
                'question' => $text,
                'option_1' => $options[0] ?: null,
                'option_2' => $options[1] ?: null,
                'option_3' => $options[2] ?: null,
                'option_4' => $options[3] ?: null,
                'answer' => $answer,
                'mark' => is_numeric($mark) ? (float) $mark : 1,
                'created_by' => $userId,
            ];

            $this->insertUnlessExists($row) ? $imported++ : $skipped++;
        }

        fclose($handle);

        return ['imported' => $imported, 'skipped' => $skipped, 'errors' => array_slice($errors, 0, 20)];
    }

    public static function sampleCsv(): string
    {
        return implode("\n", [
            'question type,question group,question level,question,mark,option_1,option_2,option_3,option_4,answer',
            'single_choice,বিজ্ঞান,easy,পানির রাসায়নিক সংকেত কোনটি?,1,H2O,CO2,O2,NaCl,option_1',
            'multi_choice,গণিত,medium,নিচের কোনগুলো মৌলিক সংখ্যা?,1,2,4,5,9,"[""option_1"",""option_3""]"',
            'true_false,সাধারণ জ্ঞান,easy,ঢাকা বাংলাদেশের রাজধানী।,1,,,,,TRUE',
            'descriptive,বাংলা,hard,ভাষা আন্দোলনের তাৎপর্য লেখো।,5,,,,,ভাষা আন্দোলন বাঙালির জাতীয় চেতনার ভিত্তি...',
        ])."\n";
    }

    private function insertUnlessExists(array $row): bool
    {
        $exists = Question::query()
            ->where('question', $row['question'])
            ->where('school_class_id', $row['school_class_id'])
            ->exists();

        if ($exists) {
            return false;
        }

        Question::create($row);

        return true;
    }

    private function normalizeType(string $type): ?string
    {
        return match (Str::lower(str_replace([' ', '-'], '_', $type))) {
            'single_choice', 'single', 'mcq', '1' => 'single',
            'multi_choice', 'multiple_choice', 'multi', '2' => 'multi',
            'true_false', 'truefalse', 'tf', '3' => 'true_false',
            'descriptive', 'written', 'cq', '4' => 'descriptive',
            default => null,
        };
    }

    private function normalizeLevel(string $level): string
    {
        return match (Str::lower($level)) {
            'easy', '1', 'সহজ' => 'easy',
            'hard', '3', 'কঠিন' => 'hard',
            default => 'medium',
        };
    }

    /** @param list<string> $options */
    private function normalizeAnswer(string $type, string $answer, array $options): ?string
    {
        if ($type === 'descriptive') {
            return $answer;
        }

        if ($type === 'true_false') {
            return match (Str::lower($answer)) {
                'true', '1', 'yes', 'সত্য', 'হ্যাঁ' => 'true',
                'false', '2', '0', 'no', 'মিথ্যা', 'না' => 'false',
                default => null,
            };
        }

        $decoded = json_decode($answer, true);
        $parts = is_array($decoded) ? $decoded : preg_split('/[,;|\s]+/', $answer);
        $numbers = collect($parts)
            ->map(fn ($p) => $this->optionNumber((string) $p, $options))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        if ($numbers->isEmpty() || ($type === 'single' && $numbers->count() !== 1)) {
            return null;
        }

        return $numbers->implode(',');
    }

    /** "option_2", "2", "B"/"খ" or the option's own text → 2. */
    private function optionNumber(string $value, array $options): ?int
    {
        $value = trim($value);
        $plain = Str::lower(str_replace('option_', '', $value));

        if (in_array($plain, ['1', '2', '3', '4'], true)) {
            return (int) $plain;
        }

        $letters = ['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4, 'ক' => 1, 'খ' => 2, 'গ' => 3, 'ঘ' => 4];
        if (isset($letters[$plain])) {
            return $letters[$plain];
        }

        $index = array_search($value, $options, true);

        return $index === false ? null : $index + 1;
    }

    private function classId(string $name): ?int
    {
        $this->classes ??= SchoolClass::get(['id', 'name']);
        $number = (int) preg_replace('/\D/', '', $name);

        $match = $this->classes->first(fn ($c) => Str::lower($c->name) === Str::lower($name))
            ?? ($number ? $this->classes->first(fn ($c) => (int) preg_replace('/\D/', '', $c->name) === $number && preg_match('/\d/', $c->name)) : null);

        return $match?->id;
    }

    private function subjectId(string $name, ?int $classId): ?int
    {
        $this->subjects ??= Subject::get(['id', 'name', 'school_class_id']);
        $named = $this->subjects->filter(fn ($s) => Str::lower($s->name) === Str::lower($name));

        return ($named->firstWhere('school_class_id', $classId) ?? $named->firstWhere('school_class_id', null))?->id;
    }

    private function groupId(string $name): int
    {
        return $this->groups[$name] ??= QuestionGroup::firstOrCreate(['name' => mb_substr($name, 0, 120)])->id;
    }
}
