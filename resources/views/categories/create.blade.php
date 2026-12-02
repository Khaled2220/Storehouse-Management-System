@extends('layouts.app')
@section('title', 'Add New Category')
@section('content')

    @can('create', \App\Models\Category::class)

        <h2>Add New Category</h2>

        @include('categories._form', [
            'action' => route('categories.store'),
            'httpMethod' => 'POST',
            'category' => null,
            'buttonText' => 'Save Category',
            'buttonClass' => 'save-btn',
        ])
   
        <div class="back-button">
            <a href="{{ route('categories.index') }}" class="btn back-btn">
                Back to Categories
            </a>
        </div>
    @endcan    
@endsection
