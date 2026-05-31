<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Services\AiService;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function __construct(private AiService $ai) {}

    // Show the chat page
    public function index()
    {
        $sessionId = session()->getId();

        // Load previous messages for this session
        $messages = ChatMessage::where('session_id', $sessionId)
            ->orderBy('created_at')
            ->get();

        return view('chat', compact('messages'));
    }

    // Handle a new message submission
    public function send(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:2000',
            'model'   => 'required|string',
        ]);

        $sessionId = session()->getId();
        $model     = $request->input('model');

        // Save the user's message
        ChatMessage::create([
            'session_id' => $sessionId,
            'role'       => 'user',
            'content'    => $request->input('message'),
            'model'      => $model,
        ]);

        // Load the full conversation history for context
        $history = ChatMessage::where('session_id', $sessionId)
            ->orderBy('created_at')
            ->get()
            ->map(fn($m) => ['role' => $m->role, 'content' => $m->content])
            ->toArray();

        // Call the AI with debug error catch
        try {
            $aiReply = $this->ai->chat($history, $model);
        } catch (\Exception $e) {
            return response()->json(['reply' => 'DEBUG ERROR: ' . $e->getMessage()]);
        }

        // Save the AI's reply
        ChatMessage::create([
            'session_id' => $sessionId,
            'role'       => 'assistant',
            'content'    => $aiReply,
            'model'      => $model,
        ]);

        return response()->json(['reply' => $aiReply]);
    }

    // Clear the chat history
    public function clear()
    {
        ChatMessage::where('session_id', session()->getId())->delete();
        return redirect()->route('chat');
    }
}