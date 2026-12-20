<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Message;
use App\Models\Conversation;
use App\Models\UserBlock;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    // Display the messaging page
    public function index()
    {
        $userId = auth()->id();

        $conversations = Conversation::where('user_one_id', $userId)
            ->orWhere('user_two_id', $userId)
            ->with(['userOne', 'userTwo'])
            ->latest('updated_at')
            ->get();

        return view('messages.index', compact('conversations'));
    }

    // Search for registered users
    public function search(Request $request)
    {
        $request->validate([
            'search' => 'required|string|min:2|max:100',
        ]);

        $users = User::where('id', '!=', auth()->id())
            ->where(function ($query) use ($request) {
                $query->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('email', 'like', '%' . $request->search . '%');
            })
            ->select('id', 'name', 'email', 'public_key')
            ->limit(10)
            ->get();

        return response()->json($users);
    }

    // Start a new conversation
    public function start(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'encrypted_key_for_me' => 'required|string',
            'encrypted_key_for_them' => 'required|string',
        ]);

        $myId = auth()->id();
        $otherId = (int) $data['user_id'];

        if ($myId === $otherId) {
            return back()->withErrors([
                'user_id' => 'You cannot start a conversation with yourself.',
            ]);
        }

        // Prevent messaging if either user has blocked the other
        $blocked = UserBlock::where(function ($query) use ($myId, $otherId) {
            $query->where('blocker_id', $myId)
                ->where('blocked_user_id', $otherId);
        })->orWhere(function ($query) use ($myId, $otherId) {
            $query->where('blocker_id', $otherId)
                ->where('blocked_user_id', $myId);
        })->exists();

        if ($blocked) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot start a conversation because one of you has blocked the other user.',
            ], 403);
        }

        $userOneId = min($myId, $otherId);
        $userTwoId = max($myId, $otherId);

        $conversation = DB::transaction(function () use (
            $data, $myId, $otherId, $userOneId, $userTwoId
        ) {
            $conversation = Conversation::firstOrCreate(
                [
                    'user_one_id' => $userOneId,
                    'user_two_id' => $userTwoId,
                ],
                [
                    'user_one_encrypted_key' => $myId === $userOneId
                        ? $data['encrypted_key_for_me']
                        : $data['encrypted_key_for_them'],

                    'user_two_encrypted_key' => $myId === $userTwoId
                        ? $data['encrypted_key_for_me']
                        : $data['encrypted_key_for_them'],
                ]
            );

            return $conversation;
        });

        return response()->json([
            'success' => true,
            'redirect_url' => route('messages.show', $conversation->id)
        ]);
    }

    // Display a conversation
    public function show(Conversation $conversation)
    {
        $userId = auth()->id();

        abort_unless(
            $conversation->user_one_id === $userId ||
            $conversation->user_two_id === $userId,
            403
        );

        $otherUser = $conversation->user_one_id === $userId
            ? $conversation->userTwo
            : $conversation->userOne;

        $messages = $conversation->messages()
            ->with('sender:id,name')
            ->orderBy('created_at')
            ->get();

        $encryptedKey = $conversation->user_one_id === $userId
            ? $conversation->user_one_encrypted_key
            : $conversation->user_two_encrypted_key;

        return view('messages.show', compact(
            'conversation',
            'otherUser',
            'messages',
            'encryptedKey'
        ));
    }

    // Store an encrypted message
    public function store(Request $request, Conversation $conversation)
    {
        $userId = auth()->id();

        abort_unless(
            $conversation->user_one_id === $userId ||
            $conversation->user_two_id === $userId,
            403
        );

        // Identify the other participant
        $otherId = $conversation->user_one_id === $userId
            ? $conversation->user_two_id
            : $conversation->user_one_id;

        // Prevent sending messages if either user has blocked the other
        $blocked = UserBlock::where(function ($query) use ($userId, $otherId) {
            $query->where('blocker_id', $userId)
                ->where('blocked_user_id', $otherId);
        })->orWhere(function ($query) use ($userId, $otherId) {
            $query->where('blocker_id', $otherId)
                ->where('blocked_user_id', $userId);
        })->exists();

        if ($blocked) {
            return back()->with(
                'error',
                'Messaging is unavailable because one of you has blocked the other.'
            );
        }

        $data = $request->validate([
            'ciphertext' => 'required|string',
            'iv' => 'required|string|max:255',
        ]);

        $conversation->messages()->create([
            'sender_id' => $userId,
            'ciphertext' => $data['ciphertext'],
            'iv' => $data['iv'],
        ]);

        // Notify only the other participant about the new message
        NotificationService::sendToUser(
            $otherId,
            'new_message',
            'You have received a new message.',
            route('messages.show', $conversation->id)
        );

        return back()->with('success', 'Encrypted message sent.');
    }

    // Register the user's public encryption key
    public function storeKeys(Request $request)
    {
        $data = $request->validate([
            'public_key' => 'required|string',
        ]);

        $user = auth()->user();

        // Do not overwrite an existing encryption key.
        if ($user->public_key && $user->public_key !== $data['public_key']) {
            return response()->json([
                'success' => false,
                'message' => 'An encryption key is already registered for this account.',
            ], 409);
        }

        $user->forceFill([
            'public_key' => $data['public_key'],
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Public encryption key registered successfully.',
        ]);
    }
}
