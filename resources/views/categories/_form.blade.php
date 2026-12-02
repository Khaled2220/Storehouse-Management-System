@include('partials.validation-errors')

<form class="category-form" method="POST" action="{{ $action }}">
    @csrf

    @if ($httpMethod !== 'POST')
        @method($httpMethod)
    @endif

    <div class="form-group">
        <label for="name">Category Name:</label>
        <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $category?->name) }}" required autofocus>

        @error('name')
            <small class="text-danger">{{ $message }}</small>
        @enderror
    </div>

    <div class="action-buttons">
        <button type="submit" class="btn {{ $buttonClass }}">
            {{ $buttonText }}
        </button>
    </div>
</form>
