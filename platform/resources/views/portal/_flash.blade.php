@if(session('status'))<div class="pw-alert ok" role="status">{{ session('status') }}</div>@endif
@if($errors->any())
    <div class="pw-alert bad" role="alert">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
@endif
