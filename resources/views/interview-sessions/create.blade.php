@extends('adminlte::page')

@section('title', 'Add Interview')

@section('content_header')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">Add Interview</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('interview-sessions.index') }}">Interview Sessions</a></li>
                <li class="breadcrumb-item active">Add</li>
            </ol>
        </div>
    </div>
@stop

@section('content')
    <x-adminlte-card title="Interview Details" icon="bi bi-calendar-plus" theme="primary">
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('interview-sessions.store') }}" method="POST">
            @csrf
            @include('interview-sessions._form', ['buttonText' => 'Save Interview'])
        </form>
    </x-adminlte-card>
@stop
