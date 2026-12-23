<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookIssue;
use App\Support\Serial;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LibraryService
{
    /** Default late fine per overdue day (BDT). */
    public const FINE_PER_DAY = 10;

    public function availableCopies(Book $book): int
    {
        $out = BookIssue::query()
            ->where('book_id', $book->id)
            ->whereNull('returned_on')
            ->count();

        return max(0, (int) $book->copies - $out);
    }

    public function issue(array $data, int $userId): BookIssue
    {
        return DB::transaction(function () use ($data, $userId) {
            $book = Book::query()->lockForUpdate()->findOrFail($data['book_id']);

            if (! $book->is_active) {
                throw ValidationException::withMessages(['book_id' => 'This book is inactive.']);
            }

            if ($this->availableCopies($book) < 1) {
                throw ValidationException::withMessages(['book_id' => 'No copies available for issue.']);
            }

            $openForStudent = BookIssue::query()
                ->where('student_id', $data['student_id'])
                ->where('book_id', $book->id)
                ->whereNull('returned_on')
                ->exists();

            if ($openForStudent) {
                throw ValidationException::withMessages([
                    'student_id' => 'This student already has an open issue for this book.',
                ]);
            }

            return BookIssue::create([
                'issue_no' => Serial::next('book_issues', 'issue_no', 'LIB-'.date('y'), 4),
                'book_id' => $book->id,
                'student_id' => $data['student_id'],
                'issued_on' => $data['issued_on'],
                'due_on' => $data['due_on'],
                'returned_on' => null,
                'fine' => 0,
                'note' => $data['note'] ?? null,
                'issued_by' => $userId,
            ])->fresh(['book:id,title,author', 'student:id,name,student_uid']);
        });
    }

    public function returnBook(BookIssue $issue, array $data, int $userId): BookIssue
    {
        return DB::transaction(function () use ($issue, $data, $userId) {
            $locked = BookIssue::query()->lockForUpdate()->findOrFail($issue->id);

            if ($locked->returned_on) {
                throw ValidationException::withMessages(['returned_on' => 'This issue is already returned.']);
            }

            $returnedOn = $data['returned_on'];
            $fine = array_key_exists('fine', $data) && $data['fine'] !== null && $data['fine'] !== ''
                ? round((float) $data['fine'], 2)
                : $this->suggestedFine($locked, $returnedOn);

            $locked->update([
                'returned_on' => $returnedOn,
                'fine' => max(0, $fine),
                'note' => $data['note'] ?? $locked->note,
                'returned_by' => $userId,
            ]);

            return $locked->fresh(['book:id,title,author', 'student:id,name,student_uid']);
        });
    }

    public function suggestedFine(BookIssue $issue, ?string $returnedOn = null): float
    {
        $due = $issue->due_on?->copy()->startOfDay();
        if (! $due) {
            return 0;
        }

        $returnDay = $returnedOn
            ? \Illuminate\Support\Carbon::parse($returnedOn)->startOfDay()
            : now()->startOfDay();

        if ($returnDay->lte($due)) {
            return 0;
        }

        return round((int) $due->diffInDays($returnDay) * self::FINE_PER_DAY, 2);
    }
}
