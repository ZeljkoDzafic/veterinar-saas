<x-directory.layout :title="$heading" :noindex="true">
    <div class="dir-formpage"><x-directory.silhouette kind="dog" /><h1>{{ $heading }}</h1><p>{{ $text }}</p>
        <p><a class="dir-btn dir-btn-ghost" href="{{ route('directory.index') }}">{{ __('directory.back') }}</a></p></div>
</x-directory.layout>
