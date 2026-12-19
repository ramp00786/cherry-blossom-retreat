<div class="field">
  <label class="label" for="captcha">Security code <span class="label__opt">type the letters you see</span></label>
  <div class="captcha">
    <img src="{{ route('admin.captcha') }}?t={{ microtime(true) }}" alt="Security code image" id="captchaImg" width="190" height="48" />
    <button class="icon-btn" type="button" id="captchaRefresh" aria-label="Show a new code" title="New code">@icon('refresh')</button>
  </div>
  <input class="input mt-1" id="captcha" name="captcha" required maxlength="5" minlength="5" autocomplete="off" autocapitalize="characters" spellcheck="false" inputmode="text" pattern="[A-Za-z0-9]{5}" />
</div>
