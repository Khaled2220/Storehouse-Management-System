@extends('layouts.app')
@section('title', 'Add User')
@section('content')

    <h2 class="text-center">Add New User</h2>

    <div class="form-container">

        @include('partials.validation-errors')

        @can('create', \App\Models\User::class)
        
            @include('users._form', ['user' => null])

        @else

            <div class="alert alert-danger">
                You are not Authorized to Create Users.
            </div>

            <a href="{{ route('users.index') }}" class="btn btn-back">
                Back
            </a>
        @endcan
    </div>
@endsection
