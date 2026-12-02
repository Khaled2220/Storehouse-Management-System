@extends('layouts.app')
@section('title', 'Edit User')
@section('content')

    <h2 class="text-center">Edit User</h2>

    <div class="form-container">

        @include('partials.validation-errors')    

        @can('update', $user)

            @include('users._form', ['user' => $user])

        @else

            <div class="alert alert-danger">
                You are not Authorized to Update this User.
            </div>

            <a href="{{ route('users.index') }}" class="btn btn-back">
                Back 
            </a>
        @endcan
    </div>
@endsection
