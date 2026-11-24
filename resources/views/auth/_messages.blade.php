@if (session('status'))
    <p class="notice">{{ session('status') }}</p>
@endif

@if ($errors->any())
    <div class="errors">
        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
