<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Models\WaliLink;
use App\Services\MatrimonialNotificationService;
use App\Services\MessageModerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageApiController extends Controller
{
    public function __construct(
        protected MessageModerationService $moderationService,
        protected MatrimonialNotificationService $notificationService
    ) {}

    public function conversations(Request $request): JsonResponse
    {
        $user = $request->user();

        $conversations = Conversation::whereHas('participants', function ($q) use ($user) {
            $q->where('conversation_participants.user_id', $user->id);
        })->with([
            'participants:id,name,role,is_verified',
            'latestMessage.sender:id,name,role',
        ])->latest('updated_at')->get();

        $conversations = $conversations->reject(
            fn (Conversation $conversation): bool => $this->hasBlockedParticipant($conversation, $user)
        )->values();

        return response()->json([
            'status' => 'success',
            'data' => $conversations,
        ]);
    }

    public function messages(Request $request, int $conversationId): JsonResponse
    {
        $user = $request->user();

        $conversation = Conversation::with(['participants:id,name,role,is_verified'])
            ->findOrFail($conversationId);

        if (! $conversation->participants->contains('id', $user->id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        if ($this->hasBlockedParticipant($conversation, $user)) {
            return response()->json(['status' => 'error', 'message' => 'This conversation is unavailable because one of the profiles has been blocked.'], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $conversation->messages()
                ->with('sender:id,name,role')
                ->latest('created_at')
                ->limit(50)
                ->get()
                ->reverse()
                ->values(),
        ]);
    }

    public function send(Request $request, int $conversationId): JsonResponse
    {
        $request->validate(['body' => 'required|string|max:2000']);
        $user = $request->user();

        $conversation = Conversation::with('participants')->findOrFail($conversationId);
        if (! $conversation->participants->contains('id', $user->id)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        if ($this->hasBlockedParticipant($conversation, $user)) {
            return response()->json(['status' => 'error', 'message' => 'This conversation is unavailable because one of the profiles has been blocked.'], 403);
        }

        if ($conversation->isLocked()) {
            return response()->json(['status' => 'error', 'message' => 'Conversation is locked'], 422);
        }

        $isViewOnlyChaperone = $conversation->participants->firstWhere('id', $user->id)?->pivot->role === 'wali_chaperone'
            && WaliLink::where('wali_user_id', $user->id)
                ->whereIn('seeker_user_id', $conversation->participants->pluck('id'))
                ->where('status', 'active')
                ->where('permission_level', 'view_only')
                ->exists();

        if ($isViewOnlyChaperone) {
            return response()->json(['status' => 'error', 'message' => 'Your guardian permission is set to View Only.'], 403);
        }

        $scan = $this->moderationService->scanMessage($request->body, $conversation, $user);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'body' => $scan['sanitized_body'],
            'is_flagged' => $scan['is_flagged'],
            'flag_reason' => $scan['flag_reason'],
        ]);

        $conversation->touch();

        $this->notificationService->messageSent($message, $conversation, $user);

        if ($scan['is_flagged']) {
            AuditLog::record($user->id, 'message_flagged', 'Message', $message->id, ['reason' => $scan['flag_reason']]);
        }

        return response()->json([
            'status' => 'success',
            'data' => $message,
            'safety_warning' => $scan['is_flagged'] ? $scan['flag_reason'] : null,
        ], 201);
    }

    private function hasBlockedParticipant(Conversation $conversation, User $user): bool
    {
        return $conversation->participants
            ->filter(fn (User $participant): bool => $participant->isSeeker() && $participant->id !== $user->id)
            ->contains(fn (User $participant): bool => $user->hasBlockedRelationshipWith($participant));
    }
}
