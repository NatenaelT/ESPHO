<x-layouts.public title="Leadership" description="Meet the ESPHO executive committee.">
    <x-page-header title="Meet our executive committee" subtitle="Our society is led by a dedicated team of professionals committed to our cause." eyebrow="Leadership" />
    <div class="container-page py-12">
        @if ($people->isEmpty())
            <x-empty title="Leadership will be listed here" />
        @else
            <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($people as $person)@include('public.partials.person-card', ['person' => $person])@endforeach
            </ul>
        @endif
    </div>
</x-layouts.public>
