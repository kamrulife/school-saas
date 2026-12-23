<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookIssue;
use App\Services\LibraryService;
use App\Support\Lookups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LibraryController extends Controller
{
    public function index(): Response
    {
        $today = now()->toDateString();
        $openQuery = BookIssue::query()->whereNull('returned_on');

        $overdue = (clone $openQuery)
            ->with(['book:id,title,author', 'student:id,name,student_uid'])
            ->whereDate('due_on', '<', $today)
            ->orderBy('due_on')
            ->limit(20)
            ->get()
            ->map(fn (BookIssue $i) => $this->issueCard($i, true));

        $recent = BookIssue::query()
            ->with(['book:id,title', 'student:id,name,student_uid'])
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(fn (BookIssue $i) => $this->issueCard($i));

        $totalCopies = (int) Book::query()->sum('copies');
        $issuedNow = (clone $openQuery)->count();

        return Inertia::render('Admin/Library/Index', [
            'stats' => [
                ['label' => 'Titles', 'value' => Book::query()->count()],
                ['label' => 'Total copies', 'value' => $totalCopies],
                ['label' => 'Available', 'value' => max(0, $totalCopies - $issuedNow)],
                ['label' => 'Issued now', 'value' => $issuedNow],
                ['label' => 'Overdue', 'value' => (clone $openQuery)->whereDate('due_on', '<', $today)->count()],
                ['label' => 'Fines collected', 'value' => (float) BookIssue::query()->whereNotNull('returned_on')->sum('fine'), 'money' => true],
            ],
            'overdue' => $overdue,
            'recent' => $recent,
            'fine_per_day' => LibraryService::FINE_PER_DAY,
        ]);
    }

    public function books(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        $books = Book::query()
            ->withCount(['issues as open_issues_count' => fn ($query) => $query->whereNull('returned_on')])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('title', 'like', "%{$q}%")
                        ->orWhere('author', 'like', "%{$q}%")
                        ->orWhere('isbn', 'like', "%{$q}%")
                        ->orWhere('accession_no', 'like', "%{$q}%")
                        ->orWhere('category', 'like', "%{$q}%");
                });
            })
            ->orderBy('title')
            ->limit(300)
            ->get()
            ->map(fn (Book $b) => [
                'id' => $b->id,
                'accession_no' => $b->accession_no,
                'title' => $b->title,
                'author' => $b->author,
                'publisher' => $b->publisher,
                'published_year' => $b->published_year,
                'isbn' => $b->isbn,
                'category' => $b->category,
                'shelf' => $b->shelf,
                'copies' => (int) $b->copies,
                'available' => max(0, (int) $b->copies - (int) $b->open_issues_count),
                'issued' => (int) $b->open_issues_count,
                'note' => $b->note,
                'is_active' => (bool) $b->is_active,
            ]);

        return Inertia::render('Admin/Library/Books', [
            'books' => $books,
            'filters' => ['q' => $q],
        ]);
    }

    public function storeBook(Request $request): RedirectResponse
    {
        $data = $this->validateBook($request);
        Book::create($data + ['is_active' => $data['is_active'] ?? true]);

        return back()->with('success', 'Book added to catalogue.');
    }

    public function updateBook(Request $request, Book $book): RedirectResponse
    {
        $data = $this->validateBook($request, $book->id);
        $book->update($data);

        return back()->with('success', 'Book updated.');
    }

    public function destroyBook(Book $book): RedirectResponse
    {
        if ($book->issues()->whereNull('returned_on')->exists()) {
            throw ValidationException::withMessages([
                'book' => 'Cannot delete a book with open issues. Return copies first.',
            ]);
        }

        $book->delete();

        return back()->with('success', 'Book deleted.');
    }

    public function issues(Request $request): Response
    {
        $status = $request->query('status', 'open');
        if (! in_array($status, ['open', 'overdue', 'returned', 'all'], true)) {
            $status = 'open';
        }

        $today = now()->toDateString();
        $query = BookIssue::query()
            ->with(['book:id,title,author,category', 'student:id,name,student_uid,roll_no'])
            ->latest('id');

        if ($status === 'open') {
            $query->whereNull('returned_on');
        } elseif ($status === 'overdue') {
            $query->whereNull('returned_on')->whereDate('due_on', '<', $today);
        } elseif ($status === 'returned') {
            $query->whereNotNull('returned_on');
        }

        $rows = $query->limit(150)->get()->map(fn (BookIssue $i) => $this->issueCard($i, true));

        $books = Book::query()
            ->where('is_active', true)
            ->withCount(['issues as open_issues_count' => fn ($q) => $q->whereNull('returned_on')])
            ->orderBy('title')
            ->get()
            ->map(fn (Book $b) => [
                'id' => $b->id,
                'label' => $b->title.($b->author ? " — {$b->author}" : ''),
                'available' => max(0, (int) $b->copies - (int) $b->open_issues_count),
            ])
            ->filter(fn ($b) => $b['available'] > 0)
            ->values();

        return Inertia::render('Admin/Library/Issues', [
            'rows' => $rows,
            'filters' => ['status' => $status],
            'books' => $books,
            'lookups' => Lookups::many(['students']),
            'fine_per_day' => LibraryService::FINE_PER_DAY,
            'defaults' => [
                'issued_on' => now()->toDateString(),
                'due_on' => now()->addDays(14)->toDateString(),
                'returned_on' => now()->toDateString(),
            ],
        ]);
    }

    public function storeIssue(Request $request, LibraryService $library): RedirectResponse
    {
        $data = $request->validate([
            'book_id' => ['required', 'exists:books,id'],
            'student_id' => ['required', 'exists:students,id'],
            'issued_on' => ['required', 'date'],
            'due_on' => ['required', 'date', 'after_or_equal:issued_on'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $library->issue($data, (int) $request->user()->id);

        return back()->with('success', 'Book issued successfully.');
    }

    public function returnIssue(Request $request, BookIssue $issue, LibraryService $library): RedirectResponse
    {
        $data = $request->validate([
            'returned_on' => ['required', 'date', 'after_or_equal:'.$issue->issued_on?->toDateString()],
            'fine' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $library->returnBook($issue, $data, (int) $request->user()->id);

        return back()->with('success', 'Book returned.');
    }

    private function validateBook(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'accession_no' => ['nullable', 'string', 'max:40', Rule::unique('books', 'accession_no')->ignore($ignoreId)],
            'title' => ['required', 'string', 'max:160'],
            'author' => ['nullable', 'string', 'max:120'],
            'publisher' => ['nullable', 'string', 'max:120'],
            'published_year' => ['nullable', 'integer', 'min:1800', 'max:'.((int) date('Y') + 1)],
            'isbn' => ['nullable', 'string', 'max:30'],
            'category' => ['nullable', 'string', 'max:60'],
            'shelf' => ['nullable', 'string', 'max:30'],
            'copies' => ['required', 'integer', 'min:1', 'max:10000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }

    private function issueCard(BookIssue $i, bool $withSuggested = false): array
    {
        $open = $i->returned_on === null;
        $overdue = $open && $i->due_on && $i->due_on->lt(now()->startOfDay());
        $card = [
            'id' => $i->id,
            'issue_no' => $i->issue_no,
            'book' => $i->book?->title,
            'author' => $i->book?->author,
            'category' => $i->book?->category,
            'student' => $i->student?->name,
            'student_uid' => $i->student?->student_uid,
            'issued_on' => $i->issued_on?->toDateString(),
            'due_on' => $i->due_on?->toDateString(),
            'returned_on' => $i->returned_on?->toDateString(),
            'fine' => (float) $i->fine,
            'note' => $i->note,
            'open' => $open,
            'overdue' => (bool) $overdue,
            'status' => $open ? ($overdue ? 'overdue' : 'open') : 'returned',
        ];

        if ($withSuggested && $open) {
            $card['suggested_fine'] = app(LibraryService::class)->suggestedFine($i);
        }

        return $card;
    }
}
