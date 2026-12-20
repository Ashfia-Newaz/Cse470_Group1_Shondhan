
@extends('layouts.app')

@section('title', 'Report and Block Users')

@section('content')
<div class="container py-4">

    <h2 class="mb-4">Report and Block Users</h2>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Submit a report --}}
    <div class="card p-4 mb-4">
        <h4>Report a User</h4>
        <p>Report inappropriate comments, tips, or messages. Upload a screenshot as evidence.</p>

        <form action="{{ route('reports.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="mb-3">
                <label class="form-label">Select User</label>
                <select name="reported_user_id" class="form-select" required>
                    <option value="">Choose a user</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ old('reported_user_id') == $user->id ? 'selected' : '' }}>
                            {{ $user->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Describe the incident</label>
                <textarea name="description" class="form-control" rows="4" maxlength="2000" required>{{ old('description') }}</textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Screenshot Evidence</label>
                <input type="file" name="evidence" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                <small class="text-muted">Allowed: JPG, JPEG, PNG, WEBP. Maximum size: 5 MB.</small>
            </div>

            <button type="submit" class="btn btn-danger">Submit Report</button>
        </form>
    </div>

    {{-- Block a user --}}
    <div class="card p-4 mb-4">
        <h4>Block a User</h4>
        <p>Blocking a user does not require submitting a report.</p>

        <form action="{{ route('reports.block') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label class="form-label">Select User</label>
                <select name="blocked_user_id" class="form-select" required>
                    <option value="">Choose a user</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn btn-warning">Block User</button>
        </form>
    </div>

    {{-- Blocked users --}}
    <div class="card p-4 mb-4">
        <h4>Blocked Users</h4>

        @forelse($blockedUsers as $block)
            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                <span>{{ $block->blockedUser->name }}</span>

                <form action="{{ route('reports.unblock', $block->blocked_user_id) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-success">Unblock</button>
                </form>
            </div>
        @empty
            <p class="text-muted mb-0">You haven't blocked anyone.</p>
        @endforelse
    </div>

    {{-- Report history --}}
    <div class="card p-4">
        <h4>My Submitted Reports</h4>

        @forelse($reports as $report)
            <div class="border-bottom py-3">
                <p><strong>Reported User:</strong> {{ $report->reportedUser->name }}</p>

                <p><strong>Description:</strong> {{ $report->description }}</p>

                <p>
                    <strong>Status:</strong>
                    @if($report->status === 'pending')
                        <span class="badge bg-warning text-dark">Pending</span>
                    @elseif($report->status === 'accepted')
                        <span class="badge bg-success">Accepted</span>
                    @else
                        <span class="badge bg-danger">Rejected</span>
                    @endif
                </p>

                <p>
                    <strong>Submitted:</strong>
                    {{ $report->created_at->format('d M Y, h:i A') }}
                </p>
            </div>
        @empty
            <p class="text-muted mb-0">You haven't submitted any reports yet.</p>
        @endforelse
    </div>

</div>
@endsection
