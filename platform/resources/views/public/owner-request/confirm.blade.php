<x-layouts.public :title="__('privacy.confirm_title_'.$kind)">
    <h1>{{ __('privacy.confirm_title_'.$kind) }}</h1>
    <p>{{ __('privacy.confirm_body_'.$kind, ['days' => config('privacy.deletion_grace_days')]) }}</p>
    {{-- Posljedicu ima tek POST na isti potpisani link; GET samo prikazuje ovu stranicu. --}}
    <form method="POST" action="{{ request()->fullUrl() }}">
        @csrf
        <button class="btn" type="submit">{{ __('privacy.confirm_button_'.$kind) }}</button>
    </form>
</x-layouts.public>
