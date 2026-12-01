<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\SendSupportReplyRequest;
use App\Models\Message;
use App\Models\User;
use App\Services\MessageService;
use App\Services\SupportTicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SupportMessagesController extends Controller
{
    /** @var list<string> */
    public const SENDER_FILTERS = ['all', 'learners', 'instructors'];

    public function __construct(
        protected MessageService $messageService,
        protected SupportTicketService $supportTicketService
    ) {}

    public function index(Request $request): Response
    {
        $admin = $request->user();

        $annotated = $this->supportTicketService->getAnnotatedConversations();

        $folder = $request->string('folder')->toString() === 'archived' ? 'archived' : 'inbox';
        $sender = $this->resolveSenderFilter($request);

        $partitioned = $annotated->partition(fn (array $c): bool => $c['is_archived'] === false);
        [$inbox, $archived] = [$partitioned[0]->values(), $partitioned[1]->values()];

        $folderConversations = $folder === 'archived' ? $archived : $inbox;

        $senderCounts = collect(self::SENDER_FILTERS)
            ->mapWithKeys(fn (string $filter): array => [
                $filter => $folderConversations->filter(fn (array $c): bool => $this->matchesSender($c['user'], $filter))->count(),
            ]);

        $conversations = $folderConversations
            ->filter(fn (array $c): bool => $this->matchesSender($c['user'], $sender))
            ->map(fn (array $c): array => [
                'user' => [
                    'id' => $c['user']->id,
                    'name' => $c['user']->name,
                    'role' => $c['user']->role?->value,
                ],
                'latest_message' => [
                    'message' => $c['latest_message']->message,
                    'is_own' => $c['latest_message']->from === $admin->id,
                    'is_support' => $c['latest_message']->from !== $c['user']->id,
                    'sender_name' => $c['latest_message']->sender?->name,
                    'created_at' => $c['latest_message']->created_at?->toIso8601String(),
                ],
            ])
            ->values();

        $selectedUserId = $request->integer('user') ?: null;
        $selectedUser = $selectedUserId
            ? User::select('id', 'name', 'email', 'role')->find($selectedUserId)
            : null;

        $thread = null;
        $selectedIsArchived = false;
        if ($selectedUser) {
            $selectedIsArchived = $annotated
                ->firstWhere(fn (array $c): bool => $c['user']->id === $selectedUser->id)['is_archived'] ?? false;

            $this->supportTicketService->markAsRead($selectedUser);

            $thread = $this->supportTicketService
                ->getThread($selectedUser, 100)
                ->map(fn (Message $m) => [
                    'id' => $m->id,
                    'message' => $m->message,
                    'is_own' => $m->from !== $selectedUser->id,
                    'sender_name' => $m->sender?->name,
                    'created_at' => $m->created_at?->toIso8601String(),
                ])
                ->values();
        }

        return Inertia::render('SupportMessages/Index', [
            'conversations' => $conversations,
            'selectedUser' => $selectedUser,
            'selectedIsArchived' => $selectedIsArchived,
            'thread' => $thread,
            'folder' => $folder,
            'sender' => $sender,
            'senderCounts' => $senderCounts,
            'inboxCount' => $inbox->filter(fn (array $c): bool => $this->matchesSender($c['user'], $sender))->count(),
            'archivedCount' => $archived->filter(fn (array $c): bool => $this->matchesSender($c['user'], $sender))->count(),
        ]);
    }

    public function store(SendSupportReplyRequest $request, User $user): RedirectResponse
    {
        $this->messageService->sendMessage(
            $request->user(),
            $user,
            $request->validated('message')
        );

        return back()->with('success', 'Reply sent.');
    }

    public function archive(Request $request, User $user): RedirectResponse
    {
        $this->supportTicketService->archive($request->user(), $user);

        return redirect()
            ->route('support-messages.index', $this->senderQuery($request))
            ->with('success', 'Ticket closed.');
    }

    public function reopen(Request $request, User $user): RedirectResponse
    {
        $this->supportTicketService->reopen($user);

        return redirect()
            ->route('support-messages.index', $this->senderQuery($request))
            ->with('success', 'Ticket reopened.');
    }

    private function resolveSenderFilter(Request $request): string
    {
        $sender = $request->string('sender')->toString();

        return in_array($sender, self::SENDER_FILTERS, true) ? $sender : 'all';
    }

    /**
     * Keep a non-default sender filter across redirects back to the inbox.
     *
     * @return array<string, string>
     */
    private function senderQuery(Request $request): array
    {
        $sender = $this->resolveSenderFilter($request);

        return $sender === 'all' ? [] : ['sender' => $sender];
    }

    /**
     * Whether the conversation participant's account type matches the sender filter.
     */
    private function matchesSender(User $participant, string $filter): bool
    {
        return match ($filter) {
            'learners' => $participant->role === UserRole::STUDENT,
            'instructors' => $participant->role === UserRole::INSTRUCTOR,
            default => true,
        };
    }
}
