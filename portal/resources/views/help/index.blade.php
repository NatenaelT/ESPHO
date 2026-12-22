@php($cats = \App\Models\HelpArticle::CATEGORIES)
<x-layouts.public title="Help centre" description="Step-by-step guides for joining, paying dues, sharing research, events and using the ESPHO app.">
    <x-page-header eyebrow="Help centre" title="How can we help?" subtitle="Short, step-by-step guides. Most answers take less than a minute to read.">
        <form method="GET" action="{{ route('help.index') }}" class="mt-6 flex max-w-2xl gap-2" role="search">
            <label for="help-q" class="sr-only">Search the help centre</label>
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 h-5 w-5 -translate-y-1/2 text-slate-400" />
                <input id="help-q" type="search" name="q" value="{{ $q }}" placeholder="Search, e.g. pay with telebirr, reset password, certificate" class="input min-h-12 pl-10 text-base">
            </div>
            <button class="btn-accent min-h-12 px-5">Search</button>
        </form>
    </x-page-header>

    <div class="container-page py-10">
        @if ($results !== null)
            <section aria-labelledby="results-h" class="mb-12">
                <h2 id="results-h" class="text-lg font-bold text-slate-900">{{ $results->count() }} {{ Str::plural('result', $results->count()) }} for “{{ $q }}”</h2>
                @if ($results->isEmpty())
                    <x-empty class="mt-4" title="No guide matches that yet">Try other words, or <a class="link" href="{{ route('help.ticket', ['topic' => 'other']) }}">ask our team</a>.</x-empty>
                @else
                    <ul class="mt-4 grid gap-3 md:grid-cols-2">
                        @foreach ($results as $a)
                            <li><a href="{{ route('help.show', $a->slug) }}" class="card flex h-full gap-3 p-4 hover:border-brand-300"><x-icon :name="$a->categoryIcon()" class="mt-0.5 h-5 w-5 flex-none text-brand-700" />
                                <span><span class="block font-semibold text-slate-900">{{ $a->title }}</span><span class="mt-0.5 block text-sm text-slate-600">{{ $a->summary }}</span><span class="mt-1 block text-xs text-slate-400">{{ $a->categoryLabel() }}</span></span></a></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        {{-- Fast lanes for the most common jobs --}}
        <ul class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ([
                ['I want to join', 'user-plus', 'how-to-join-espho', 'bg-leaf-100 text-leaf-700'],
                ['Pay or renew', 'credit-card', 'pay-membership-dues', 'bg-amber-100 text-amber-700'],
                ['I can\'t sign in', 'key-round', 'cant-sign-in', 'bg-rose-100 text-rose-700'],
                ['Install the app', 'smartphone', 'install-the-app', 'bg-sky-100 text-sky-700'],
            ] as [$label, $ic, $slug, $tone])
                <li><a href="{{ route('help.show', $slug) }}" class="card flex h-full items-center gap-3 p-4 hover:-translate-y-0.5 hover:shadow-md"><span class="flex h-11 w-11 flex-none items-center justify-center rounded-xl {{ $tone }}"><x-icon :name="$ic" /></span><span class="font-bold text-slate-900">{{ $label }}</span></a></li>
            @endforeach
        </ul>

        <div class="mt-12 grid gap-10 lg:grid-cols-[1fr_320px]">
            <div class="space-y-10">
                @forelse ($groups as $cat => $list)
                    <section id="{{ $cat }}" aria-labelledby="h-{{ $cat }}">
                        <h2 id="h-{{ $cat }}" class="flex items-center gap-2 text-xl font-bold text-slate-900"><x-icon :name="$cats[$cat][1] ?? 'circle-help'" class="h-5 w-5 text-brand-700" />{{ $cats[$cat][0] ?? ucfirst($cat) }}</h2>
                        <ul class="card mt-4 divide-y divide-slate-100">
                            @foreach ($list as $a)
                                <li><a href="{{ route('help.show', $a->slug) }}" class="flex items-center gap-3 p-4 hover:bg-slate-50">
                                    <span class="min-w-0 flex-1"><span class="block font-semibold text-slate-900">{{ $a->title }}</span>@if ($a->summary)<span class="mt-0.5 block text-sm text-slate-600">{{ $a->summary }}</span>@endif</span>
                                    @if ($a->audience === 'staff')<span class="rounded-full bg-violet-100 px-2 py-0.5 text-xs font-medium text-violet-800">Staff</span>@endif
                                    <x-icon name="chevron-right" class="h-4 w-4 flex-none text-slate-400" /></a></li>
                            @endforeach
                        </ul>
                    </section>
                @empty
                    <x-empty title="Guides are being written">Contact support and we will help you directly.</x-empty>
                @endforelse
            </div>
            <aside class="space-y-6">
                <div class="card p-6">
                    <h2 class="flex items-center gap-2 font-bold text-slate-900"><x-icon name="messages-square" class="h-5 w-5 text-brand-700" />Still need help?</h2>
                    <p class="mt-2 text-sm text-slate-600">Send us a request. A real person from the society replies, usually within two working days.</p>
                    <a href="{{ route('help.ticket') }}" class="btn-primary mt-4 w-full"><x-icon name="send" class="h-4 w-4" />Contact support</a>
                    @if ($e = society_contact('email'))<p class="mt-3 text-center text-sm text-slate-500">or email <a class="link" href="mailto:{{ $e }}">{{ $e }}</a></p>@endif
                </div>
                @if ($popular->isNotEmpty())
                    <div class="card p-6">
                        <h2 class="font-bold text-slate-900">Most read</h2>
                        <ol class="mt-3 space-y-2 text-sm">@foreach ($popular as $a)<li><a class="link" href="{{ route('help.show', $a->slug) }}">{{ $a->title }}</a></li>@endforeach</ol>
                    </div>
                @endif
                <nav class="card p-6" aria-label="Help topics">
                    <h2 class="font-bold text-slate-900">Topics</h2>
                    <ul class="mt-3 space-y-1 text-sm">@foreach ($groups as $cat => $list)<li><a class="flex items-center justify-between rounded-lg px-2 py-1.5 hover:bg-slate-50" href="#{{ $cat }}"><span>{{ $cats[$cat][0] ?? $cat }}</span><span class="text-xs text-slate-400">{{ $list->count() }}</span></a></li>@endforeach</ul>
                </nav>
            </aside>
        </div>
    </div>
</x-layouts.public>
