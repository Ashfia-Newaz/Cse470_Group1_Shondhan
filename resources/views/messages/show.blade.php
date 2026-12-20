
@extends('layouts.app')

@section('title', 'Chat with ' . $otherUser->name)

@section('content')
<script type="module">
    import * as messagingCrypto from '{{ asset('js/messaging-crypto.js') }}';
    window.messagingCrypto = messagingCrypto;
</script>

<div class="container">
    <div class="mb-3">
        <a href="{{ route('messages.index') }}">← Back to Messages</a>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>
                {{ $otherUser->name }}

                @if (!$otherUser->isSafe())
                    <span class="badge" style="background-color: #dc3545; color: white;">
                        Not Safe
                    </span>
                @endif
            </h3>
            <small>{{ $otherUser->email }}</small>
            <div class="text-muted">
                Private conversation — encrypted messages
            </div>
        </div>

        <div class="card-body" id="messageList"
             style="height: 400px; overflow-y: auto;">

            @forelse($messages as $message)
                <div class="mb-3">
                    <strong>
                        {{ $message->sender_id == auth()->id()
                            ? 'You'
                            : $otherUser->name }}

                        @if ($message->sender_id != auth()->id() && !$otherUser->isSafe())
                            <span class="badge" style="background-color: #dc3545; color: white;">
                                Not Safe
                            </span>
                        @endif
                    </strong>

                    <div class="message-content"
                         data-ciphertext="{{ $message->ciphertext }}"
                         data-iv="{{ $message->iv }}">
                        Decrypting message...
                    </div>

                    <small class="text-muted">
                        {{ $message->created_at->format('d M Y, h:i A') }}
                    </small>
                </div>
            @empty
                <p id="emptyMessages">No messages yet. Start the conversation!</p>
            @endforelse
        </div>

        <div class="card-footer">
            <div id="chatStatus" class="alert alert-warning" style="display: none;"></div>

            <form id="messageForm"
                  method="POST"
                  action="{{ route('messages.store', $conversation->id) }}">
                @csrf

                <input type="hidden" name="ciphertext" id="ciphertext">
                <input type="hidden" name="iv" id="iv">

                <div class="input-group">
                    <input
                        type="text"
                        id="messageInput"
                        class="form-control"
                        placeholder="Write a message..."
                        autocomplete="off"
                        required
                    >

                    <button type="submit" id="sendButton" class="btn btn-primary">
                        Send
                    </button>
                </div>
            </form>

            <small class="text-muted d-block mt-2">
                Messages will be encrypted before being sent.
            </small>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', async function () {

    const currentUserId = @json(auth()->id());
    const encryptedKey = @json($encryptedKey);

    const messageList = document.getElementById('messageList');
    const messageForm = document.getElementById('messageForm');
    const messageInput = document.getElementById('messageInput');
    const sendButton = document.getElementById('sendButton');
    const chatStatus = document.getElementById('chatStatus');

    let conversationKey = null;
    let encryptionReady = false;

    function showError(message) {
        chatStatus.textContent = message;
        chatStatus.style.display = 'block';
    }

    // Initialize encryption and decrypt the conversation key.
    async function initializeChat() {
        try {
            if (!window.messagingCrypto) {
                throw new Error('Encryption module is not loaded. Please refresh the page.');
            }

            if (!encryptedKey) {
                throw new Error('Conversation encryption key is missing.');
            }

            const keys = await window.messagingCrypto.getOrCreateUserKeys(
                currentUserId
            );

            conversationKey =
                await window.messagingCrypto.decryptConversationKey(
                    encryptedKey,
                    keys.privateKey
                );

            encryptionReady = true;

            // Decrypt previously received messages.
            const encryptedMessages =
                document.querySelectorAll('.message-content');

            for (const messageElement of encryptedMessages) {
                try {
                    const plaintext =
                        await window.messagingCrypto.decryptMessage(
                            messageElement.dataset.ciphertext,
                            messageElement.dataset.iv,
                            conversationKey
                        );

                    messageElement.textContent = plaintext;

                } catch (error) {
                    console.error('Message decryption failed:', error);
                    messageElement.textContent =
                        'Unable to decrypt this message.';
                }
            }

            messageList.scrollTop = messageList.scrollHeight;

        } catch (error) {
            console.error('Chat initialization failed:', error);
            showError(
                'Unable to open this encrypted conversation: ' + error.message
            );
        }
    }

    await initializeChat();

    // Encrypt and send messages.
    messageForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        try {
            if (!encryptionReady || !conversationKey) {
                throw new Error('Encryption is not ready. Please refresh the page.');
            }

            const message = messageInput.value.trim();

            if (!message) {
                return;
            }

            sendButton.disabled = true;
            sendButton.textContent = 'Sending...';

            // Encrypt the message before submitting it.
            const encryptedMessage =
                await window.messagingCrypto.encryptMessage(
                    message,
                    conversationKey
                );

            // Only ciphertext and IV are submitted to Laravel.
            document.getElementById('ciphertext').value =
                encryptedMessage.ciphertext;

            document.getElementById('iv').value =
                encryptedMessage.iv;

            messageForm.submit();

        } catch (error) {
            console.error('Message sending failed:', error);

            alert(error.message || 'Unable to send message.');

            sendButton.disabled = false;
            sendButton.textContent = 'Send';
        }
    });

});
</script>
@endsection
