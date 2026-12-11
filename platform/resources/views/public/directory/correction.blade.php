<x-directory.layout :title="__('directory.correction.title')" :noindex="true">
    <div class="dir-formpage">
        <h1>{{ __('directory.correction.title') }}</h1>
        <p>{{ __('directory.correction.intro', ['name' => $p->name]) }}</p>
        <form method="post" action="{{ route('directory.correction.submit', $p->slug) }}" class="dir-form">
            @csrf
            <fieldset><legend>{{ __('directory.correction.kind') }}</legend>
                <label class="dir-check"><input type="radio" name="kind" value="correction" checked> {{ __('directory.correction.kind_correction') }}</label>
                <label class="dir-check"><input type="radio" name="kind" value="removal"> {{ __('directory.correction.kind_removal') }}</label>
            </fieldset>
            <label>{{ __('directory.form.message') }}<textarea name="message" rows="4" maxlength="1000" required>{{ old('message') }}</textarea></label>
            <label>{{ __('directory.form.email_optional') }}<input type="email" name="contact_email" value="{{ old('contact_email') }}" maxlength="200"></label>
            <input type="text" name="website_url" value="" tabindex="-1" autocomplete="off" class="dir-hp" aria-hidden="true">
            @if($errors->any())<ul class="dir-errors">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
            <button class="dir-btn" type="submit">{{ __('directory.correction.submit') }}</button>
        </form>
    </div>
</x-directory.layout>
