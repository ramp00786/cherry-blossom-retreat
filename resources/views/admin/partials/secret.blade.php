{{-- Password box: the visible input has no name, so the plain password is never
     sent. auth.js encrypts "password|nonce" with RSA-OAEP into the hidden field. --}}
<div class="field {{ $errors->has($name) ? 'is-invalid' : '' }}">
  <label class="label" for="{{ $name }}-plain">{{ $label }}</label>
  <div class="input-wrap" data-secret data-nonce="{{ $nonce }}">
    <input class="input" id="{{ $name }}-plain" type="password" maxlength="64" autocomplete="new-password"
           spellcheck="false" autocapitalize="off" @if (!empty($required)) required @endif @if (!empty($strength)) data-strength @endif />
    <input type="hidden" name="{{ $name }}" />
    <button class="icon-btn icon-btn--sm input-wrap__btn" type="button" data-reveal aria-label="Show password">@icon('eye')</button>
  </div>
  @if (!empty($strength))
    <div class="strength" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
    <ul class="rules" data-rules>
      <li data-rule="len">{{ $min ?? 10 }}–64 characters</li>
      <li data-rule="lower">A small letter</li>
      <li data-rule="upper">A capital letter</li>
      <li data-rule="digit">A number</li>
      <li data-rule="symbol">A symbol (@ # $ % …)</li>
    </ul>
  @endif
  @error($name)<div class="error-text">@icon('alert') {{ $message }}</div>@enderror
</div>
