@extends('layouts.app')
@section('title', 'Edit Product')
@section('content')

    @can('update', $product)

        <h2>Edit Product</h2>

        @include('products._form')
    
        <div class="back-button">
            <a href="{{ route('products.index') }}" class="btn back-btn">
                Back to Products
            </a>
        </div>
    @endcan
@endsection
