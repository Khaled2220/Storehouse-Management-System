@extends('layouts.app')
@section('title', 'Edit Supplier')
@section('content')

    @can('update', $supplier)
   
        <h2>Edit Supplier</h2>

        @include('suppliers._form', ['supplier' => $supplier])

        <div class="back-button">
            <a href="{{ route('suppliers.index') }}" class="btn back-btn">
                Back to Suppliers
            </a>
        </div>
    @endcan
@endsection
