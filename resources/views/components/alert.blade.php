@if(session('ok'))
  <div class="notice success" role="status">{{ session('ok') }}</div>
@endif
@if($errors->any())
  <div class="notice error" role="alert">
    @foreach($errors->all() as $err)
      <div>{{ $err }}</div>
    @endforeach
  </div>
@endif
