@extends('layouts.app')
@section('title', 'Add New Product')
@section('content')

    @can('create', \App\Models\Product::class)
 
        <h2>Add New Product</h2>

        @include('products._form')

        <div class="back-button">
            <a href="{{ route('products.index') }}" class="btn back-btn">
                Back to Products
            </a>
        </div>
    @endcan
@endsection