@extends('main')
@section('content')
<div class="parent-container" style="padding: 2rem; max-width: 560px; margin: 2rem auto;">
    <h2 style="margin-bottom: 1rem;">Change Password</h2>

    @if (session('status'))
        <div class="my-alert alert-success" style="margin-bottom: 1rem; padding: 0.75rem 1rem; background: #d4edda; color: #155724; border-radius: 0.5rem;">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="my-alert alert-danger" style="margin-bottom: 1rem; padding: 0.75rem 1rem; background: #f82b2b1a; border-left: 5px solid #d63031; color: #d63031; border-radius: 0.25rem;">
            <ul style="margin: 0; padding-left: 1.25rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" autocomplete="off">
        @csrf
        <div style="margin-bottom: 1rem;">
            <label for="current_password" style="display:block; font-weight:600; margin-bottom:0.25rem;">Current password</label>
            <input type="password" name="current_password" id="current_password" required
                   style="width:100%; padding:0.55rem 0.7rem; border:1px solid #e0e0e0; border-radius:0.5rem;">
        </div>

        <div style="margin-bottom: 1rem;">
            <label for="password" style="display:block; font-weight:600; margin-bottom:0.25rem;">New password</label>
            <input type="password" name="password" id="password" required
                   style="width:100%; padding:0.55rem 0.7rem; border:1px solid #e0e0e0; border-radius:0.5rem;">
            <small style="color:#636e72;">At least 12 characters with upper, lower, digit, and symbol. Cannot match any of your last 5 passwords.</small>
        </div>

        <div style="margin-bottom: 1.25rem;">
            <label for="password_confirmation" style="display:block; font-weight:600; margin-bottom:0.25rem;">Confirm new password</label>
            <input type="password" name="password_confirmation" id="password_confirmation" required
                   style="width:100%; padding:0.55rem 0.7rem; border:1px solid #e0e0e0; border-radius:0.5rem;">
        </div>

        <button type="submit"
                style="padding:0.55rem 1.3rem; border:none; background:#2975da; color:white; border-radius:2rem; cursor:pointer; font-weight:700;">
            Update password
        </button>
    </form>
</div>
@endsection
