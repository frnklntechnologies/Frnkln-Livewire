{{-- Result of the last contact form submission (flash message or the first validation error). --}}
@if(session('success'))
    <div class="landor-alert" role="status">{{ session('success') }}</div>
@endif
@if(isset($errors) && $errors->any())
    <div class="landor-alert is-error" role="alert">{{ $errors->first() }}</div>
@endif
