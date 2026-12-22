@extends('adminlte::page')

@section('title', 'Edit Interview')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Edit Interview</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('interview-sessions.index') }}">Interview Sessions</a></li>
                <li class="breadcrumb-item active">Edit</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
    <x-adminlte-card title="Interview: {{ $interviewSession->candidate_name }}" icon="bi bi-pencil-square" theme="primary">
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('interview-sessions.update', $interviewSession) }}" method="POST">
            @csrf
            @method('PUT')
            @include('interview-sessions._form', ['buttonText' => 'Update Interview'])
        </form>
    </x-adminlte-card>
@stop
