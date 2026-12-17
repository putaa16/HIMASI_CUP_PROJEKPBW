@if($errors->any())
  <div class="notice error" role="alert">
    @foreach($errors->all() as $err)
      <div>{{ $err }}</div>
    @endforeach
  </div>
@endif
