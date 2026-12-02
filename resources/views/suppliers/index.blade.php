@extends('layouts.app')
@section('title', 'Suppliers List')
@section('content')

    @can('create', \App\Models\Supplier::class)

        <h2>Suppliers List</h2>
        
        <a href="{{ route('suppliers.create') }}" class="btn add-product-btn">
            Add New Supplier
        </a>
    @endcan
    
    <br><br>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @include('partials.validation-errors')

    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>Logo</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Products Count</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($suppliers as $supplier)
                <tr>
                    <td>
                        @if ($supplier->logo)
                            <img src="{{ asset('storage/'.$supplier->logo) }}"  alt="{{ $supplier->name }} Logo" width="60" height="60" style="object-fit: contain;">
    
                        @else
                            No Logo
                        @endif
                    </td>

                    <td>{{ $supplier->name }}</td>

                    <td>{{ $supplier->contact_email ?? 'Not Specified' }}</td>

                    <td>{{ $supplier->phone ?? 'Not Specified' }}</td>

                    <td>{{ $supplier->products_count }}</td>

                    <td>
                        <button type="button" class="btn show-detail-btn" onclick="window.location.href='{{ route('suppliers.show', $supplier) }}'">
                            Show Details
                        </button>
                    </td>
                </tr>
            
            @empty
                <tr>
                    <td colspan="6" class="text-center">
                        No Suppliers Found.
                    </td>
                </tr>
                
            @endforelse
        </tbody>
    </table>

    @if (method_exists($suppliers, 'links'))
        {{ $suppliers->withQueryString()->links() }}
    @endif
@endsection
