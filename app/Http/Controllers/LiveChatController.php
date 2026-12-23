<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TeacherSubject;
use App\Models\User;
use App\Support\WebUploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class LiveChatController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $this->touch($user);

        return Inertia::render($request->is('portal/*') ? 'Portal/Chat/Live' : 'Admin/Chat/Live', [
            'bootstrap' => $this->bootstrap($user),
        ]);
    }

    public function state(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->touch($user);

        return response()->json($this->bootstrap($user));
    }

    public function poll(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->touch($user);
        $conversationId = (int) $request->query('conversation');
        $after = (int) $request->query('after');

        $messages = [];
        $typing = false;
        if ($conversationId) {
            $conversation = $this->conversationFor($user, $conversationId);
            $messages = ChatMessage::query()
                ->where('conversation_id', $conversation->id)
                ->when($after, fn ($q) => $q->where('id', '>', $after)->orderBy('id')->limit(100))
                ->when(! $after, fn ($q) => $q->orderByDesc('id')->limit(100))
                ->get()
                ->sortBy('id')
                ->values()
                ->map(fn (ChatMessage $message) => $this->messageRow($message, $user->id))
                ->all();
            $otherId = (int) ($conversation->user_one_id === $user->id ? $conversation->user_two_id : $conversation->user_one_id);
            $typing = Cache::has($this->typingKey($conversation->id, $otherId));
        }

        return response()->json([
            'conversations' => $this->conversations($user),
            'messages' => $messages,
            'typing' => $typing,
        ]);
    }

    public function send(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'with' => ['required', 'integer', 'exists:users,id'],
            'body' => ['required', 'string', 'max:2000'],
        ]);
        $body = trim($data['body']);
        if ($body === '') {
            return response()->json(['message' => 'Write a message.'], 422);
        }

        abort_unless((bool) $user->school_id, 403);
        $other = User::query()
            ->whereNotNull('school_id')
            ->where('school_id', $user->school_id)
            ->findOrFail($data['with']);
        abort_unless($this->canChat($user, $other), 403);

        $conversation = $this->findOrMake($user, $other);
        $message = ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'body' => $body,
        ]);
        $conversation->update([
            'last_body' => mb_substr($body, 0, 180),
            'last_message_at' => now(),
        ]);
        Cache::forget($this->typingKey($conversation->id, $user->id));

        return response()->json([
            'conversation_id' => $conversation->id,
            'message' => $this->messageRow($message, $user->id),
        ]);
    }

    public function read(Request $request): JsonResponse
    {
        $user = $request->user();
        $conversation = $this->conversationFor($user, (int) $request->input('conversation'));
        ChatMessage::query()
            ->where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function typing(Request $request): JsonResponse
    {
        $user = $request->user();
        $conversation = $this->conversationFor($user, (int) $request->input('conversation'));
        Cache::put($this->typingKey($conversation->id, $user->id), 1, now()->addSeconds(4));

        return response()->json(['ok' => true]);
    }

    /** @return array<string, mixed> */
    private function bootstrap(User $user): array
    {
        return [
            'me' => $this->person($user, collect(), collect()),
            'contacts' => $this->contacts($user),
            'conversations' => $this->conversations($user),
        ];
    }

    private function canChat(User $a, User $b): bool
    {
        if ($a->id === $b->id || ! $a->school_id || $a->school_id !== $b->school_id) {
            return false;
        }

        $pair = [$a->role, $b->role];
        sort($pair);

        return in_array($pair, [
            [User::ROLE_ADMIN, User::ROLE_STAFF],
            [User::ROLE_ADMIN, User::ROLE_TEACHER],
            [User::ROLE_ACCOUNTANT, User::ROLE_ADMIN],
            [User::ROLE_ADMIN, User::ROLE_STUDENT],
            [User::ROLE_STUDENT, User::ROLE_TEACHER],
        ], true);
    }

    /** @return list<array<string, mixed>> */
    private function contacts(User $user): array
    {
        if (! $user->school_id) {
            return [];
        }

        $query = User::query()
            ->whereNotNull('school_id')
            ->where('school_id', $user->school_id)
            ->whereKeyNot($user->id)
            ->orderBy('name');

        if (in_array($user->role, [User::ROLE_STAFF, User::ROLE_ACCOUNTANT], true)) {
            $query->where('role', User::ROLE_ADMIN);
        } elseif ($user->role === User::ROLE_STUDENT) {
            $classId = Student::query()->where('user_id', $user->id)->value('school_class_id');
            $teacherIds = $classId
                ? TeacherSubject::query()->where('school_class_id', $classId)->pluck('user_id')
                : collect();
            $query->where(function ($inner) use ($teacherIds) {
                $inner->where('role', User::ROLE_ADMIN);
                if ($teacherIds->isNotEmpty()) {
                    $inner->orWhereIn('id', $teacherIds);
                } else {
                    $inner->orWhere('role', User::ROLE_TEACHER);
                }
            });
        } elseif ($user->role === User::ROLE_TEACHER) {
            $classIds = TeacherSubject::query()->where('user_id', $user->id)->pluck('school_class_id')->filter();
            $studentUserIds = Student::query()
                ->when($classIds->isNotEmpty(), fn ($q) => $q->whereIn('school_class_id', $classIds))
                ->whereNotNull('user_id')
                ->pluck('user_id');
            $query->where(function ($inner) use ($studentUserIds) {
                $inner->where('role', User::ROLE_ADMIN);
                $inner->orWhere(function ($students) use ($studentUserIds) {
                    $students->where('role', User::ROLE_STUDENT)
                        ->whereIn('id', $studentUserIds->isNotEmpty() ? $studentUserIds : [-1]);
                });
            });
        } elseif ($user->isAdmin()) {
            $this->linkStaffLogins();
            $query->whereIn('role', [User::ROLE_STAFF, User::ROLE_ACCOUNTANT, User::ROLE_TEACHER, User::ROLE_STUDENT]);
        } else {
            return [];
        }

        return $this->people($query->limit(400)->get(['id', 'name', 'role', 'avatar']));
    }

    /** @return list<array<string, mixed>> */
    private function conversations(User $user): array
    {
        if (! $user->school_id) {
            return [];
        }

        $rows = ChatConversation::query()
            ->with(['userOne:id,name,role,avatar', 'userTwo:id,name,role,avatar'])
            ->where(fn ($q) => $q->where('user_one_id', $user->id)->orWhere('user_two_id', $user->id))
            ->orderByDesc('last_message_at')
            ->limit(80)
            ->get();

        $ids = $rows->pluck('id');
        $unread = $ids->isEmpty()
            ? collect()
            : ChatMessage::query()
                ->whereIn('conversation_id', $ids)
                ->where('sender_id', '!=', $user->id)
                ->whereNull('read_at')
                ->selectRaw('conversation_id, count(*) as total')
                ->groupBy('conversation_id')
                ->pluck('total', 'conversation_id');

        $people = collect($this->people($rows->map(fn (ChatConversation $row) => $row->otherUser($user->id))))->keyBy('id');

        return $rows->map(function (ChatConversation $row) use ($user, $unread, $people) {
            $other = $row->otherUser($user->id);
            if (! $other || ! $other->school_id || $other->school_id !== $user->school_id) {
                return null;
            }

            return [
                'id' => $row->id,
                'person' => $people[$other->id] ?? null,
                'last_body' => (string) ($row->last_body ?? ''),
                'last_message_at' => $row->last_message_at?->toIso8601String(),
                'unread' => (int) ($unread[$row->id] ?? 0),
            ];
        })->filter(fn ($row) => $row && $row['person'])->values()->all();
    }

    private function conversationFor(User $user, int $id): ChatConversation
    {
        abort_unless((bool) $user->school_id, 403);
        $conversation = ChatConversation::query()->findOrFail($id);
        abort_unless($conversation->involves($user->id) && (int) $conversation->school_id === (int) $user->school_id, 403);

        return $conversation;
    }

    private function findOrMake(User $a, User $b): ChatConversation
    {
        $one = min($a->id, $b->id);
        $two = max($a->id, $b->id);

        return ChatConversation::query()->firstOrCreate(
            ['user_one_id' => $one, 'user_two_id' => $two],
        );
    }

    /** @param \Illuminate\Support\Collection<int, User> $users */
    private function people($users): array
    {
        $list = collect($users)->filter()->values();
        if ($list->isEmpty()) {
            return [];
        }
        $ids = $list->pluck('id');
        $students = Student::query()->whereIn('user_id', $ids)->get(['user_id', 'name', 'photo', 'school_class_id'])->keyBy('user_id');
        $classes = SchoolClass::query()->whereIn('id', $students->pluck('school_class_id')->filter())->pluck('name', 'id');
        $employees = Employee::query()->whereIn('user_id', $ids)->get(['user_id', 'name', 'photo', 'designation'])->keyBy('user_id');

        return $list->map(fn (User $user) => $this->person($user, $students, $classes, $employees))->all();
    }

    private function person(User $user, $students, $classes, $employees = null): array
    {
        $student = $students->get($user->id);
        $employee = $employees?->get($user->id);
        $photo = $user->avatarUrl();
        if (! $photo && $student) {
            $photo = $student->photoUrl();
        }
        if (! $photo && $employee) {
            $photo = WebUploads::url($employee->photo);
        }

        $subtitle = '';
        if ($student) {
            $subtitle = (string) ($classes[$student->school_class_id] ?? '');
        } elseif ($employee) {
            $subtitle = (string) ($employee->designation ?? '');
        }

        return [
            'id' => $user->id,
            'name' => $student?->name ?: ($employee?->name ?: $user->name),
            'role' => $user->role,
            'subtitle' => $subtitle,
            'photo' => $photo,
            'online' => Cache::has($this->onlineKey($user->id)),
        ];
    }

    /** Office staff are employee records. Give each one a chat login if they have none. */
    private function linkStaffLogins(): void
    {
        $employees = Employee::query()
            ->where('status', 'active')
            ->where('web_group', 'staff')
            ->whereNull('user_id')
            ->get();

        foreach ($employees as $employee) {
            $username = 'staff'.$employee->id;
            $email = 'staff'.$employee->id.'@school.local';
            $account = User::query()->where('username', $username)->orWhere('email', $email)->first();

            if (! $account) {
                $plain = 'Staff'.$employee->id.'#26';
                $account = User::create([
                    'name' => $employee->name,
                    'email' => $email,
                    'username' => $username,
                    'role' => User::ROLE_STAFF,
                    'school_id' => $employee->school_id,
                    'branch_id' => $employee->branch_id,
                    'password' => $plain,
                    'portal_password' => $plain,
                ]);
            }

            $employee->user_id = $account->id;
            $employee->save();
        }
    }

    private function messageRow(ChatMessage $message, int $me): array
    {
        return [
            'id' => $message->id,
            'body' => $message->body,
            'mine' => (int) $message->sender_id === $me,
            'read' => $message->read_at !== null,
            'at' => $message->created_at?->toIso8601String(),
        ];
    }

    private function touch(User $user): void
    {
        Cache::put($this->onlineKey($user->id), 1, now()->addSeconds(20));
    }

    private function onlineKey(int $userId): string
    {
        return 'chat-online-'.$userId;
    }

    private function typingKey(int $conversationId, int $userId): string
    {
        return 'chat-typing-'.$conversationId.'-'.$userId;
    }
}
