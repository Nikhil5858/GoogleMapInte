@extends('partials.app')
@section('content')
<div class="container">
    <h4>Add User</h4>

    <form method="POST" action="{{ route('users.store') }}">
        @csrf

        <div class="mb-3">
            <label>Name</label>
            <input name="name" class="form-control" required>
        </div>

        @include('partials.map', [
            'lat' => 22.4707,
            'lng' => 70.0577,
            'address' => 'Jamnagar, Gujarat, India'
        ])

        <button class="btn btn-primary mt-3">Save</button>
    </form>
</div>
@endsection
