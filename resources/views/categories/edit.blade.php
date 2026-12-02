@extends('layouts.app')
@section('title', 'Edit Category')
@section('content')

    @can('update', $category)

        <h2>Edit Category</h2>

        @include('categories._form', [
            'action' => route('categories.update', $category),
            'httpMethod' => 'PUT',
            'category' => $category,
            'buttonText' => 'Update Category',
            'buttonClass' => 'update-btn',
        ])
   
        <div class="back-button">
            <a href="{{ route('categories.index') }}" class="btn back-btn">
                Back to Categories
            </a>
        </div>
    @endcan    
@endsection