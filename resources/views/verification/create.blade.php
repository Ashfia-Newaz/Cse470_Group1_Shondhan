@extends('layouts.app')

@section('title', 'Official verification')

@section('content')
    <h1>Official account verification</h1>
    <p>Police officers, ward officials and NGO workers can request a verified badge. An admin checks your ID before approving.</p>

    @if (auth()->user()->is_verified)
        <div class="alert alert-success">Your account is verified. @include('partials.verified-badge', ['user' => auth()->user()])</div>
    @else
        @if ($latest)
            <div class="alert {{ $latest->status === 'rejected' ? 'alert-error' : 'alert-success' }}">
                Last request: <strong>{{ ucfirst($latest->status) }}</strong>
                @if ($latest->status === 'rejected' && $latest->admin_note) <br>Reason: {{ $latest->admin_note }} @endif
            </div>
        @endif

        @if (! $latest || $latest->status !== 'pending')
            <form method="POST" action="{{ route('verification.store') }}" enctype="multipart/form-data">
                @csrf
                <p><label>Organization<br>
                    <input type="text" name="organization" value="{{ old('organization') }}" required style="width:100%;" placeholder="e.g. Mirpur Police Station"></label></p>
                <p><label>Designation<br>
                    <input type="text" name="designation" value="{{ old('designation') }}" required style="width:100%;" placeholder="e.g. Sub-Inspector"></label></p>
                <p><label>ID number<br>
                    <input type="text" name="id_number" value="{{ old('id_number') }}" required style="width:100%;"></label></p>
                <p><label>Photo of ID card (JPG or PNG, max 2 MB)<br>
                    <input type="file" name="proof" accept=".jpg,.jpeg,.png" required></label></p>
                <p><label>Note (optional)<br>
                    <textarea name="note" rows="3" style="width:100%;">{{ old('note') }}</textarea></label></p>
                <button class="btn">Submit for verification</button>
            </form>
        @endif
    @endif
@endsection
