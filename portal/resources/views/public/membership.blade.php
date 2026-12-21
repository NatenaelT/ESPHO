<x-layouts.public title="Membership" description="Eligibility, benefits, categories, fees and how to apply or renew.">
    <x-page-header :title="$intro?->title ?? 'Membership'" :subtitle="$intro?->excerpt ?? 'Eligibility, benefits, categories and how to apply.'">
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('register') }}" class="btn-accent">Apply now</a>
            <a href="{{ auth()->check() ? route('member.dashboard') : route('login') }}" class="btn border border-white/40 text-white hover:bg-white/10">Sign in to renew</a>
        </div>
    </x-page-header>
    <div class="container-page py-12">
        @if ($intro)<div class="prose-content max-w-3xl text-lg">{!! render_markdown($intro->body) !!}</div>@endif

        <h2 class="mt-12 text-2xl font-bold text-slate-900">Ways to join</h2>
        <p class="mt-1 text-sm text-slate-500">Fees are shown in Ethiopian birr and come from the society's approved fee schedule.</p>
        @if ($categories->isEmpty())
            <x-empty class="mt-6" title="Categories are being finalised">Please check back soon.</x-empty>
        @else
            @php($groups = $categories->groupBy('member_type'))
            <nav class="mt-4 flex flex-wrap gap-2" aria-label="Membership types">
                @foreach ($groups as $type => $_)<a href="#type-{{ $type }}" class="btn-secondary btn-sm">{{ config('society.member_types.'.$type.'.label', ucfirst($type)) }}</a>@endforeach
            </nav>
            @foreach ($groups as $type => $group)
                <section id="type-{{ $type }}" class="mt-10 scroll-mt-24">
                    <h3 class="text-xl font-bold text-slate-900">{{ config('society.member_types.'.$type.'.label', ucfirst($type)) }}</h3>
                    <p class="mt-1 max-w-3xl text-slate-600">{{ config('society.member_types.'.$type.'.intro') }}</p>
                    <div class="mt-5 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($group as $c)
                            <div class="card flex flex-col p-6">
                                <div class="flex items-start justify-between gap-2">
                                    <h4 class="text-lg font-bold text-slate-900">{{ $c->name }}</h4>
                                    @if ($c->voting_rights)<span class="shrink-0 rounded-full bg-brand-100 px-2 py-0.5 text-xs font-semibold text-brand-800">Voting</span>@endif
                                </div>
                                @if ($c->description)<p class="mt-1 text-sm text-slate-600">{{ $c->description }}</p>@endif
                                <p class="mt-4 text-3xl font-extrabold text-brand-700">
                                    @if ($c->current_fee){{ $c->current_fee->amount_minor === 0 ? 'No fee' : money($c->current_fee->amount_minor, $c->current_fee->currency) }}
                                        <span class="text-sm font-medium text-slate-500">/ {{ $c->current_fee->billing_period === 'calendar' ? 'calendar year' : $c->current_fee->period_months.' months' }}</span>
                                    @else<span class="text-base font-medium text-slate-500">Fee to be announced</span>@endif
                                </p>
                                @if ($c->representatives)<p class="mt-1 text-sm text-slate-600">Includes {{ $c->representatives }} named {{ Str::plural('representative', $c->representatives) }}</p>@endif
                                @if ($c->eligibility)<div class="mt-4"><p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Who can join</p><div class="prose-content text-sm">{!! render_markdown($c->eligibility) !!}</div></div>@endif
                                @if ($c->benefits)<div class="mt-2"><p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Benefits</p><div class="prose-content text-sm">{!! render_markdown($c->benefits) !!}</div></div>@endif
                                @if ($c->verification_note)<p class="mt-3 text-xs text-slate-500">We verify: {{ $c->verification_note }}</p>@endif
                                <a href="{{ auth()->check() ? route('member.application.edit') : route('register') }}" class="btn-primary mt-auto">Apply</a>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        @endif

        <div class="mt-14 grid gap-6 lg:grid-cols-3">
            <div class="card p-6 lg:col-span-2">
                <h2 class="text-xl font-bold text-slate-900">How it works</h2>
                <ol class="mt-4 space-y-4">
                    @foreach ([
                        ['Create your account', 'Register and verify your email address.'],
                        ['Complete your application', 'Choose a category, add your professional details and upload any required documents.'],
                        ['Review', 'The membership officer reviews your application. You can track its status and make corrections if asked.'],
                        ['Pay your dues', 'Pay securely online through Chapa, or by approved bank transfer.'],
                        ['Welcome!', 'Download your receipt, digital membership card and certificate.'],
                    ] as $i => [$t, $d])
                        <li class="flex gap-4"><span class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-brand-700 text-sm font-bold text-white">{{ $i + 1 }}</span>
                            <div><p class="font-semibold text-slate-900">{{ $t }}</p><p class="text-sm text-slate-600">{{ $d }}</p></div></li>
                    @endforeach
                </ol>
            </div>
            <div class="card p-6">
                <h2 class="text-xl font-bold text-slate-900">More information</h2>
                <ul class="mt-4 space-y-2">
                    @forelse ($pages as $p)
                        <li><a href="{{ route('page', $p->slug) }}" class="link">{{ $p->title }}</a></li>
                    @empty<li class="text-sm text-slate-500">Guides and FAQs will be published here.</li>@endforelse
                </ul>
            </div>
        </div>
    </div>
</x-layouts.public>
