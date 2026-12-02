@extends('layouts.app')

@section('content')
<div class="container">
    <h2>Edit Stock Movement</h2>

    <form action="{{ route('stock-movements.update', $movement) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="product_id">Product</label>

            <select name="product_id" id="product_id" class="form-control" required>
                <option value="">Select Product</option>

                @foreach ($products as $product)               
                    <option value="{{ $product->id }}"
                        {{ old('product_id', $movement->product_id) == $product->id ? 'selected' : '' }}>
                        {{ $product->name }} (Available: {{ $product->quantity }})
                    </option>
                @endforeach
            </select>

            @error('product_id')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label for="type">Movement Type</label>

            <select name="type" id="type" class="form-control" required>
                <option value="in" {{ old('type', $movement->type) == 'in' ? 'selected' : '' }}>
                    Stock In
                </option>

                <option value="out" {{ old('type', $movement->type) == 'out' ? 'selected' : '' }}>
                    Stock Out
                </option>
            </select>

            @error('type')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group" id="supplier-field">
            <label for="supplier_id">Supplier</label>

            <select name="supplier_id" id="supplier_id" class="form-control">
                <option value="">Select Supplier</option>

                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}"
                        {{ old('supplier_id', $movement->supplier_id) == $supplier->id ? 'selected' : '' }}>
                        {{ $supplier->name }}
                    </option>
                @endforeach
            </select>

            @error('supplier_id')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label for="quantity">Quantity</label>
            <input type="number" name="quantity" id="quantity" class="form-control" min="1" value="{{ old('quantity', $movement->quantity) }}" required>

            @error('quantity')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label for="movement_date">Movement Date</label>
            <input type="date" name="movement_date" id="movement_date" class="form-control" value="{{ old('movement_date', $movement->movement_date->format('Y-m-d')) }}" required>

            @error('movement_date')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label for="note">Note</label>
            
            <textarea name="note" id="note" class="form-control" rows="4">{{ old('note', $movement->note) }}</textarea>

            @error('note')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label for="attachment">Attachment</label>

            @if ($movement->attachment)
                <p>
                    Current attachment:
                    <a href="{{ asset('storage/' . $movement->attachment) }}" target="_blank">
                        View Attachment
                    </a>
                </p>
            @else
                <p>No attachment uploaded.</p>
            @endif

            <input type="file" name="attachment" id="attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png">

            <small class="text-muted">
                Leave empty to keep the current attachment. Maximum size: 5 MB.
            </small>

            @error('attachment')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="btn btn-success">
            Save 
        </button>

        <a href="{{ route('stock-movements.index') }}" class="btn btn-default">
            Back to stock-movement
        </a>
    </form>
</div>
@endsection
