
@extends('layouts.app')

@section('title', 'Manage User Reports')

@section('content')
<div class="container py-4">

    <h2 class="mb-4">Manage User Reports</h2>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <p class="mb-0">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @forelse($reports as $report)
        <div class="card p-4 mb-4">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5>Report #{{ $report->id }}</h5>

                @if($report->status === 'pending')
                    <span class="badge bg-warning text-dark">Pending</span>
                @elseif($report->status === 'accepted')
                    <span class="badge bg-success">Accepted</span>
                @else
                    <span class="badge bg-danger">Rejected</span>
                @endif
            </div>

            <p>
                <strong>Reported by:</strong>
                {{ $report->reporter->name }}
            </p>

            <p>
                <strong>Reported user:</strong>
                {{ $report->reportedUser->name }}
            </p>

            <p>
                <strong>Description:</strong><br>
                {{ $report->description }}
            </p>

            <p>
                <strong>Evidence:</strong>
            </p>

            <a href="{{ asset('storage/' . $report->evidence_path) }}" target="_blank">
                <img
                    src="{{ asset('storage/' . $report->evidence_path) }}"
                    alt="Report evidence"
                    style="max-width: 300px; max-height: 250px; object-fit: contain;"
                    class="img-thumbnail mb-3"
                >
            </a>

            <p>
                <strong>Submitted:</strong>
                {{ $report->created_at->format('d M Y, h:i A') }}
            </p>

            @if($report->status !== 'pending')
                <p>
                    <strong>Reviewed by:</strong>
                    {{ $report->reviewer->name ?? 'Admin unavailable' }}
                </p>

                <p>
                    <strong>Admin note:</strong>
                    {{ $report->admin_note ?? 'No note provided.' }}
                </p>

                <p>
                    <strong>Reviewed at:</strong>
                    {{ $report->reviewed_at?->format('d M Y, h:i A') ?? 'N/A' }}
                </p>
            @else
                <hr>

                <form action="{{ route('admin.reports.review', $report->id) }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Admin Note (Optional)</label>
                        <textarea
                            name="admin_note"
                            class="form-control"
                            rows="3"
                            maxlength="2000"
                            placeholder="Write a note about your decision..."
                        ></textarea>
                    </div>

                    <button
                        type="submit"
                        name="status"
                        value="accepted"
                        class="btn btn-success"
                    >
                        Accept Report
                    </button>

                    <button
                        type="submit"
                        name="status"
                        value="rejected"
                        class="btn btn-danger"
                    >
                        Reject Report
                    </button>
                </form>
            @endif

        </div>
    @empty
        <div class="card p-4">
            <p class="text-muted mb-0">No reports have been submitted yet.</p>
        </div>
    @endforelse

</div>
@endsection
