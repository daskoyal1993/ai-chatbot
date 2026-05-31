<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>AI Chatbot</title>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, sans-serif; background: #f5f5f5; height: 100vh; display: flex; flex-direction: column; }
        .header { background: #fff; border-bottom: 1px solid #e5e5e5; padding: 1rem 1.5rem; display: flex; align-items: center; gap: 1rem; }
        .header h1 { font-size: 1.1rem; font-weight: 600; }
        select { border: 1px solid #ddd; border-radius: 6px; padding: 4px 10px; font-size: 13px; background: #fff; }
        .messages { flex: 1; overflow-y: auto; padding: 1.5rem; display: flex; flex-direction: column; gap: 12px; }
        .bubble { max-width: 75%; padding: 10px 14px; border-radius: 12px; font-size: 14px; line-height: 1.6; white-space: pre-wrap; }
        .bubble.user { background: #2563eb; color: #fff; align-self: flex-end; border-bottom-right-radius: 4px; }
        .bubble.assistant { background: #fff; border: 1px solid #e5e5e5; align-self: flex-start; border-bottom-left-radius: 4px; }
        .bubble.thinking { color: #888; font-style: italic; }
        .input-row { background: #fff; border-top: 1px solid #e5e5e5; padding: 1rem 1.5rem; display: flex; gap: 8px; }
        .input-row textarea { flex: 1; border: 1px solid #ddd; border-radius: 8px; padding: 8px 12px; font-size: 14px; resize: none; font-family: inherit; }
        .input-row button { background: #2563eb; color: #fff; border: none; border-radius: 8px; padding: 8px 18px; cursor: pointer; font-size: 14px; }
        .input-row button:disabled { opacity: 0.5; cursor: not-allowed; }
        .clear-btn { background: none; border: 1px solid #ddd; color: #666; border-radius: 6px; padding: 4px 10px; font-size: 12px; cursor: pointer; margin-left: auto; }
    </style>
</head>
<body x-data="chatApp()" x-init="init()">

    <div class="header">
        <h1>AI Chatbot</h1>
        <select x-model="selectedModel">
            <optgroup label="Anthropic (Claude)">
                <option value="claude-sonnet-4-5">Claude Sonnet 4.5 (Recommended)</option>
                <option value="claude-haiku-4-5-20251001">Claude Haiku 4.5 (Fast)</option>
                <option value="claude-opus-4-6">Claude Opus 4.6 (Most powerful)</option>
            </optgroup>
            <optgroup label="Local — Ollama">
                <option value="llama3.2">Llama 3.2 (local)</option>
                <option value="llama3.2:1b">Llama 3.2 1B (local, lightweight)</option>
            </optgroup>
            <optgroup label="Cloud — Groq (free)">
                <option value="llama-3.1-8b-instant">Llama 3.1 (Groq)</option>
                <option value="mixtral-8x7b-32768">Mixtral (Groq)</option>
            </optgroup>
        </select>
        <form method="POST" action="{{ route('chat.clear') }}" style="margin-left:auto">
            @csrf
            <button type="submit" class="clear-btn">Clear chat</button>
        </form>
    </div>

    <div class="messages" id="messages">
        @foreach($messages as $msg)
            <div class="bubble {{ $msg->role }}">{{ $msg->content }}</div>
        @endforeach
        <template x-if="thinking">
            <div class="bubble assistant thinking">Thinking...</div>
        </template>
    </div>

    <div class="input-row">
        <textarea
            x-model="userMessage"
            @keydown.enter.prevent="if(!$event.shiftKey) sendMessage()"
            placeholder="Type a message... (Enter to send, Shift+Enter for new line)"
            rows="2"
            :disabled="thinking"
        ></textarea>
        <button @click="sendMessage" :disabled="thinking || !userMessage.trim()">Send</button>
    </div>

    <script>
    function chatApp() {
        return {
            userMessage: '',
            selectedModel: 'claude-sonnet-4-5',
            thinking: false,

            init() {
                this.scrollToBottom();
            },

            async sendMessage() {
                if (!this.userMessage.trim() || this.thinking) return;

                const message = this.userMessage;
                this.userMessage = '';
                this.thinking = true;

                // Show user bubble immediately
                this.addBubble('user', message);
                this.scrollToBottom();

                try {
                    const response = await fetch('{{ route('chat.send') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({
                            message: message,
                            model: this.selectedModel,
                        }),
                    });

                    const data = await response.json();
                    this.addBubble('assistant', data.reply);

                } catch (error) {
                    this.addBubble('assistant', 'Error: Could not reach the AI. Is Ollama running?');
                } finally {
                    this.thinking = false;
                    this.scrollToBottom();
                }
            },

            addBubble(role, content) {
                const messagesEl = document.getElementById('messages');
                const div = document.createElement('div');
                div.className = 'bubble ' + role;
                div.textContent = content;
                messagesEl.appendChild(div);
            },

            scrollToBottom() {
                this.$nextTick(() => {
                    const el = document.getElementById('messages');
                    el.scrollTop = el.scrollHeight;
                });
            },
        }
    }
    </script>
</body>
</html>