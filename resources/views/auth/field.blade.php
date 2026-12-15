<label for="{{ $n }}">{{ $l }}</label>
<input id="{{ $n }}" name="{{ $n }}" type="{{ $t }}" value="{{ $t === 'password' ? '' : old($n) }}" required>
@error($n)<p class="salah">{{ $message }}</p>@enderror
