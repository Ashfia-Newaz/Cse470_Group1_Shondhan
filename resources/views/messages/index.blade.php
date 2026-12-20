
@extends('layouts.app')

@section('title', 'Messages')

@section('content')

<script type="module">
    import * as messagingCrypto from '{{ asset('js/messaging-crypto.js') }}';
    window.messagingCrypto = messagingCrypto;
</script>

<div class="container">
    <h1>Messages</h1>
    <p>Search for registered users and start a private conversation.</p>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div id="encryptionStatus" class="alert alert-warning" style="display: none;"></div>

    {{-- Search users --}}
    <div class="card p-3 mb-4">
        <h3>Find People</h3>

        <input
            type="text"
            id="userSearch"
            class="form-control"
            placeholder="Search by name or email..."
            autocomplete="off"
        >

        <div id="searchResults" class="mt-3"></div>
    </div>

    {{-- Existing conversations --}}
    <h3>Your Conversations</h3>

    @forelse($conversations as $conversation)
        @php
            $otherUser = $conversation->user_one_id == auth()->id()
                ? $conversation->userTwo
                : $conversation->userOne;
        @endphp

        <a href="{{ route('messages.show', $conversation->id) }}"
           class="text-decoration-none text-dark">
            <div class="card p-3 mb-2">
                <strong>{{ $otherUser->name }}</strong>
                <small>{{ $otherUser->email }}</small>
                <small class="text-muted">Open conversation</small>
            </div>
        </a>
    @empty
        <p>You don't have any conversations yet.</p>
    @endforelse
</div>

<script>
document.addEventListener('DOMContentLoaded', async function () {
    console.log('Messages JavaScript is running');

    const searchInput = document.getElementById('userSearch');
    const results = document.getElementById('searchResults');
    const encryptionStatus = document.getElementById('encryptionStatus');

    const currentUserId = @json(auth()->id());
    const registeredPublicKey = @json(auth()->user()->public_key);

    let searchTimeout;
    let currentPublicKey = null;
    let encryptionReady = false;

    // Automatically create or retrieve this account's encryption keys.
    async function initializeEncryption() {
        try {
            console.log('Starting encryption initialization');
            if (!window.messagingCrypto) {
                throw new Error('Encryption module is not loaded. Please refresh the page.');
            }

            const keys = await window.messagingCrypto.getOrCreateUserKeys(
                currentUserId
            );
            console.log('User encryption keys generated/retrieved:', keys);

            currentPublicKey = await window.messagingCrypto.exportPublicKey(
                keys.publicKey
            );
            console.log('Public key exported successfully');
            // Register the public key if this account does not have one yet.
            if (!registeredPublicKey) {
                const response = await fetch('{{ route("messages.keys") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        public_key: currentPublicKey
                    })
                });

                const data = await response.json();
                console.log('Public key registration response:', response.status, data);

                if (!response.ok) {
                    throw new Error(data.message || 'Unable to register encryption key.');
                }
            } else if (registeredPublicKey !== currentPublicKey) {
                throw new Error(
                    'The saved encryption key does not match this browser. Browser data may have been cleared.'
                );
            }

            encryptionReady = true;
            console.log('Encryption is ready!');
            encryptionStatus.style.display = 'none';

        } catch (error) {
            console.error('Encryption initialization failed:', error);

            encryptionStatus.textContent =
                'Messaging setup could not be completed: ' + error.message;

            encryptionStatus.style.display = 'block';
        }
    }

    await initializeEncryption();

    // User search
    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimeout);

        const query = this.value.trim();

        if (query.length < 2) {
            results.innerHTML = '';
            return;
        }

        searchTimeout = setTimeout(async function () {
            try {
                const response = await fetch(
                    '{{ route("messages.search") }}?search=' +
                    encodeURIComponent(query),
                    {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }
                );

                if (!response.ok) {
                    throw new Error('Search failed');
                }

                const users = await response.json();

                results.innerHTML = '';

                if (users.length === 0) {
                    results.textContent = 'No users found.';
                    return;
                }

                users.forEach(function (user) {
                    const item = document.createElement('div');
                    item.className = 'border rounded p-2 mb-2';

                    const name = document.createElement('strong');
                    const email = document.createElement('div');
                    email.textContent = user.email;
                    name.textContent = user.name;

                    
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'btn btn-primary btn-sm mt-2';
                    button.textContent = 'Start Conversation';

                    button.disabled = !encryptionReady || !user.public_key;

                    // Create a conversation when clicked.
                    button.addEventListener('click', async function () {
                        try {
                            if (!encryptionReady || !currentPublicKey) {
                                throw new Error('Your encryption setup is not ready. Please refresh the page.');
                            }

                            if (!user.public_key) {
                                throw new Error('This user has not activated messaging yet.');
                            }

                            button.disabled = true;
                            button.textContent = 'Creating conversation...';

                            // Generate a random AES conversation key.
                            const conversationKey =
                                await window.messagingCrypto.generateConversationKey();

                            // Encrypt the conversation key for both users.
                            const encryptedKeyForMe =
                                await window.messagingCrypto.encryptConversationKey(
                                    conversationKey,
                                    currentPublicKey
                                );

                            const encryptedKeyForThem =
                                await window.messagingCrypto.encryptConversationKey(
                                    conversationKey,
                                    user.public_key
                                );

                            // Send the encrypted keys to Laravel.
                            const response = await fetch('{{ route("messages.start") }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'X-Requested-With': 'XMLHttpRequest'
                                },
                                body: JSON.stringify({
                                    user_id: user.id,
                                    encrypted_key_for_me: encryptedKeyForMe,
                                    encrypted_key_for_them: encryptedKeyForThem
                                })
                            });

                            const data = await response.json();

                            if (!response.ok) {
                                throw new Error(
                                    data.message || 'Unable to create conversation.'
                                );
                            }

                            // Open the newly created conversation.
                            if (data.redirect_url) {
                                window.location.href = data.redirect_url;
                            } else {
                                throw new Error('Conversation was created, but no redirect URL was returned.');
                            }

                        } catch (error) {
                            console.error('Conversation creation error:', error);

                            alert(error.message || 'Something went wrong.');

                            button.disabled = false;
                            button.textContent = 'Start Conversation';
                        }
                    });

                    item.appendChild(name);
                    item.appendChild(email);
                    item.appendChild(button);

                    if (!user.public_key) {
                        const note = document.createElement('small');
                        note.className = 'd-block text-muted mt-1';
                        note.textContent = 'This user needs to open Messages to activate messaging.';
                        item.appendChild(note);
                    }

                    results.appendChild(item);
                });

            } catch (error) {
                console.error(error);
                results.textContent =
                    'Unable to search users. Please try again.';
            }
        }, 300);
    });
});
</script>
@endsection

