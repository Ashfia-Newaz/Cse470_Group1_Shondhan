@extends('layouts.app')

@section('title', 'Case discussion')

@section('content')
    <h1>Case #{{ $caseId }}: comments and tips</h1>
    @include('partials.case-feedback', ['caseId' => $caseId])
@endsection
