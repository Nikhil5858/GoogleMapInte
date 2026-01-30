@extends('partials.app')
@section('content')
<div class="container">
    <h4>Edit User</h4>

    <form method="POST" action="{{ route('users.update', $user) }}">
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label>Name</label>
            <input name="name" value="{{ $user->name }}" class="form-control" required>
        </div>

        @include('partials.map', [
            'lat' => $user->latitude,
            'lng' => $user->longitude,
            'address' => $user->address
        ])

        <button class="btn btn-success mt-3">Update</button>
    </form>
</div>
@endsection
