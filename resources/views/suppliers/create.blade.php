@extends('layouts.app')
@section('title', 'Add New Supplier')
@section('content')
 
    @can('create', \App\Models\Supplier::class)

        <h2>Add New Supplier</h2>

        @include('partials.validation-errors')

        @include('suppliers._form', ['supplier' => null])
        
        <div class="back-button">
            <a href="{{ route('suppliers.index') }}" class="btn back-btn">
                Back to Suppliers
            </a>
        </div>
    @endcan    
@endsection
