<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookIssue;
use App\Models\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class BookIssueSeeder extends Seeder
{
    public function run(): void
    {
        $catalogue = [
            ['title' => 'হাজার বছর ধরে', 'author' => 'জহির রায়হান', 'category' => 'উপন্যাস', 'shelf' => 'A-1', 'copies' => 5],
            ['title' => 'পদ্মানদীর মাঝি', 'author' => 'মানিক বন্দ্যোপাধ্যায়', 'category' => 'উপন্যাস', 'shelf' => 'A-2', 'copies' => 4],
            ['title' => 'সোনার তরী', 'author' => 'রবীন্দ্রনাথ ঠাকুর', 'category' => 'কবিতা', 'shelf' => 'B-1', 'copies' => 6],
            ['title' => 'ইংরেজি ব্যাকরণ', 'author' => 'P.C. Wren', 'category' => 'পাঠ্য', 'shelf' => 'C-1', 'copies' => 10],
            ['title' => 'গণিত সহায়িকা', 'author' => 'NCTB', 'category' => 'পাঠ্য', 'shelf' => 'C-2', 'copies' => 8],
            ['title' => 'বিজ্ঞান কৌতূহল', 'author' => 'মুহম্মদ জাফর ইকবাল', 'category' => 'বিজ্ঞান', 'shelf' => 'D-1', 'copies' => 5],
            ['title' => 'বাংলাদেশের ইতিহাস', 'author' => 'সিরাজুল ইসলাম', 'category' => 'ইতিহাস', 'shelf' => 'E-1', 'copies' => 4],
            ['title' => 'অ্যাডভেঞ্চার স্টোরিজ', 'author' => 'Enid Blyton', 'category' => 'গল্প', 'shelf' => 'F-1', 'copies' => 6],
        ];

        $books = collect($catalogue)->map(fn (array $row) => Book::query()->updateOrCreate(
            ['title' => $row['title']],
            [
                'author' => $row['author'],
                'category' => $row['category'],
                'shelf' => $row['shelf'],
                'copies' => $row['copies'],
                'isbn' => null,
            ],
        ))->values();

        $students = Student::query()
            ->where('status', 'active')
            ->orderBy('id')
            ->get(['id']);

        if ($students->isEmpty() || $books->isEmpty()) {
            return;
        }

        foreach ($students as $index => $student) {
            $bookA = $books[$index % $books->count()];
            $bookB = $books[($index + 3) % $books->count()];

            // Outstanding issue (not returned)
            $this->ensureIssue(
                studentId: $student->id,
                bookId: $bookA->id,
                issuedOn: Carbon::now()->subDays(8 + ($index % 5))->toDateString(),
                dueOn: Carbon::now()->addDays(($index % 2 === 0) ? -2 : 6)->toDateString(),
                returnedOn: null,
                fine: ($index % 2 === 0) ? 50 : 0,
            );

            // Returned issue for every other student
            if ($index % 2 === 0) {
                $this->ensureIssue(
                    studentId: $student->id,
                    bookId: $bookB->id,
                    issuedOn: Carbon::now()->subDays(40)->toDateString(),
                    dueOn: Carbon::now()->subDays(26)->toDateString(),
                    returnedOn: Carbon::now()->subDays(28)->toDateString(),
                    fine: 0,
                );
            }
        }
    }

    private function ensureIssue(
        int $studentId,
        int $bookId,
        string $issuedOn,
        string $dueOn,
        ?string $returnedOn,
        float $fine,
    ): void {
        $exists = BookIssue::query()
            ->where('student_id', $studentId)
            ->where('book_id', $bookId)
            ->whereDate('issued_on', $issuedOn)
            ->exists();

        if ($exists) {
            return;
        }

        BookIssue::query()->create([
            'student_id' => $studentId,
            'book_id' => $bookId,
            'issued_on' => $issuedOn,
            'due_on' => $dueOn,
            'returned_on' => $returnedOn,
            'fine' => $fine,
        ]);
    }
}
