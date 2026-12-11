<x-directory.layout :title="__('directory.claim.title')" :noindex="true">
    <div class="dir-formpage">
        <h1>{{ __('directory.claim.title') }}</h1>
        @if($claim->status === 'code_sent')
            <p>{{ __('directory.claim.code_sent') }}</p>
            <form method="post" action="{{ $action }}" class="dir-form">
                @csrf
                <label>{{ __('directory.claim.code') }}<input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code"></label>
                @if($errors->any())<ul class="dir-errors">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
                <button class="dir-btn" type="submit">{{ __('directory.claim.verify') }}</button>
            </form>
        @elseif($claim->status === 'verified')
            <p class="dir-banner dir-banner-ok">{{ __('directory.claim.verified') }}</p>
        @else
            <p>{{ __('directory.claim.manual') }}</p>
        @endif
    </div>
</x-directory.layout>
