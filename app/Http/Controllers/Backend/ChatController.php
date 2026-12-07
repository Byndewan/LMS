<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ChatMessage;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    /** Only what the chat UI shows; never email, phone, address, etc. */
    private const PUBLIC_FIELDS = ['id', 'name', 'photo', 'role'];

    private static function publicUser(?User $user): ?array
    {
        return $user ? $user->only(self::PUBLIC_FIELDS) : null;
    }

    public function SendMessage(Request $request)
    {
        $request->validate([
            'msg' => ['required', 'string', 'max:2000'],
            'receiver_id' => ['required', 'integer', 'exists:users,id', 'not_in:'.Auth::id()],
        ]);

        ChatMessage::create([
            'sender_id' => Auth::id(),
            'receiver_id' => $request->receiver_id,
            'msg' => $request->msg,
            'created_at' => Carbon::now(),
        ]);

        return response()->json(['message' => 'Message Send Successfully!']);
    }

    public function GetAllUsers()
    {
        $me = Auth::id();
        $chats = ChatMessage::with(['sender:id,name,photo,role', 'receiver:id,name,photo,role'])
                ->where(fn ($q) => $q->where('sender_id', $me)->orWhere('receiver_id', $me))
                ->orderBy('id', 'desc')
                ->get();

        return $chats->flatMap(fn ($chat) => [$chat->sender, $chat->receiver])
            ->filter()
            ->unique('id')
            ->map(fn ($user) => self::publicUser($user))
            ->values();
    }

    public function UserMsgById($userId)
    {
        $user = User::findOrFail($userId);
        $me = Auth::id();

        $messages = ChatMessage::where(function ($q) use ($userId, $me) {
                $q->where('sender_id', $me)->where('receiver_id', $userId);
            })->orWhere(function ($q) use ($userId, $me) {
                $q->where('sender_id', $userId)->where('receiver_id', $me);
            })
            ->with('user:id,name,photo,role')
            ->orderBy('id')
            ->get();

        return response()->json([
            'user' => self::publicUser($user),
            'messages' => $messages,
        ]);
    }

    public function InstructorLiveChat()
    {
        return view('instructor.chat.live_chat');
    }
}
