@extends('layouts.app')
@section('title', 'Categories List')
@section('content')

    <h2>Categories List</h2>

    @include('partials.validation-errors')

    @php
        $isAdmin = auth()->user()?->isAdmin();
    @endphp

    @can('create', \App\Models\Category::class)
        <div class="add-button">
            <a href="{{ route('categories.create') }}" class="btn add-btn">
                Add New Category
            </a>
        </div>
    @endcan

    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Category Name</th>
                    <th>Show Products</th>

                    @if ($isAdmin)
                        <th>Action</th>
                    @endif
                </tr>
            </thead>

            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td>{{ $category->id }}</td>
                        <td>{{ $category->name }}</td>

                        <td>
                            <a href="{{ route('products.index', ['category_id' => $category->id]) }}" class="btn show-products-btn">
                                Show Products
                            </a>
                        </td>

                        @if ($isAdmin)
                            <td>
                                <div class="action-buttons">
                                    @can('update', $category)
                                        <a href="{{ route('categories.edit', $category) }}" class="btn edit-btn">
                                            Edit
                                        </a>
                                    @endcan

                                    @can('delete', $category)
                                        <form action="{{ route('categories.destroy', $category) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this category?');">
                                            @csrf
                                            @method('DELETE')
                                        
                                            <button type="submit" class="btn delete-btn">
                                                <span class="glyphicon glyphicon-trash"></span>
                                                Delete
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        @endif
                    </tr>
                
                @empty
                    <tr>
                        <td colspan="{{ $isAdmin ? 4 : 3 }}" class="text-center">
                            No categories found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
