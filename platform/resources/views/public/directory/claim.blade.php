<x-directory.layout :title="__('directory.claim.title')" :noindex="true">
    <div class="dir-formpage">
        <h1>{{ __('directory.claim.title') }}</h1>
        <p>{{ __('directory.claim.intro', ['name' => $p->name]) }}</p>
        <ol class="dir-steps"><li>{{ __('directory.claim.step1') }}</li><li>{{ __('directory.claim.step2') }}</li><li>{{ __('directory.claim.step3') }}</li></ol>
        <form method="post" action="{{ route('directory.claim.submit', $p->slug) }}" class="dir-form">
            @csrf
            <label>{{ __('directory.form.name') }}<input name="contact_name" value="{{ old('contact_name') }}" required maxlength="120"></label>
            <label>{{ __('directory.form.email') }}<input type="email" name="contact_email" value="{{ old('contact_email') }}" required maxlength="200"></label>
            <label>{{ __('directory.form.phone') }}<input name="contact_phone" value="{{ old('contact_phone') }}" maxlength="60"></label>
            <label>{{ __('directory.form.message') }}<textarea name="message" rows="4" maxlength="1000">{{ old('message') }}</textarea></label>
            <input type="text" name="website_url" value="" tabindex="-1" autocomplete="off" class="dir-hp" aria-hidden="true">
            @if($errors->any())<ul class="dir-errors">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
            <button class="dir-btn" type="submit">{{ __('directory.claim.submit') }}</button>
        </form>
    </div>
</x-directory.layout>
