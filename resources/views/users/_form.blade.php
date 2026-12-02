@php
    $isEdit = $user !== null;

    $selectedUserType = (string) old(
        'user_type',
        $user?->user_type?->value ?? ''
    );
@endphp

<form action="{{ $isEdit ? route('users.update', $user) : route('users.store') }}" method="POST">
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="form-group">
        <label for="full_name">Full Name:</label>
        <input type="text" name="full_name" id="full_name" class="form-control" value="{{ old('full_name', $user?->full_name) }}" placeholder="Enter full name" maxlength="250" required>

        @error('full_name')
            <span class="text-danger">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="email">Email:</label>
        <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $user?->email) }}" placeholder="Enter email" maxlength="225" required>

        @error('email')
            <span class="text-danger">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="password">Password:</label>
        <input type="password" name="password" id="password" class="form-control" placeholder="{{ $isEdit ? 'Leave empty to keep current password' : 'Enter password' }}" minlength="7" autocomplete="new-password" @unless ($isEdit) required @endunless>

        @error('password')
            <span class="text-danger">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="user_type">User Type:</label>

        <select name="user_type" id="user_type" class="form-control" required>
            @unless ($isEdit)
                <option value="">Select User Type</option>
            @endunless

            <option value="1" {{ $selectedUserType === '1' ? 'selected' : '' }}>
                Admin
            </option>

            <option value="2" {{ $selectedUserType === '2' ? 'selected' : '' }}>
                User
            </option>
        </select>

        @error('user_type')
            <span class="text-danger">{{ $message }}</span>
        @enderror
        
    </div>

    <div class="form-actions">
        <button type="submit" class="btn {{ $isEdit ? 'btn-update' : 'btn-add' }}">
            {{ $isEdit ? 'Update User' : 'Add User' }}
        </button>

        <a href="{{ route('users.index') }}" class="btn btn-back">
            Back
        </a>
    </div>
</form>
