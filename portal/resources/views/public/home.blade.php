<x-layouts.public :description="config('society.tagline')">
    {{-- Sections, their order and layouts are chosen under Admin > Website > Appearance. --}}
    @foreach (\App\Support\Appearance::sections() as $key => $section)
        @continue(! $section['visible'])
        @include('public.home.'.$key, ['v' => $section['variant']])
    @endforeach
</x-layouts.public>
