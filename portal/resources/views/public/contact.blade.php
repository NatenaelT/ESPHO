<x-layouts.public title="Contact us">
    <x-page-header title="Contact us" subtitle="Questions about membership, events or resources? We are happy to help." />
    <div class="container-page grid gap-10 py-12 lg:grid-cols-[1fr_340px]">
        <div class="card p-6 sm:p-8">
            <x-flash />
            <form method="POST" action="{{ route('contact.send') }}" class="grid gap-5 sm:grid-cols-2">
                @csrf
                <x-field name="name" label="Your name" :value="auth()->user()?->name" required autocomplete="name" />
                <x-field name="email" type="email" label="Email address" :value="auth()->user()?->email" required autocomplete="email" />
                <div class="sm:col-span-2"><x-field name="subject" label="Subject" required /></div>
                <div class="sm:col-span-2"><x-field name="message" type="textarea" label="Message" rows="6" required help="Please do not include patient names or clinical information." /></div>
                <div class="hidden" aria-hidden="true"><label>Leave empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <div class="sm:col-span-2"><button class="btn-primary">Send message</button></div>
            </form>
        </div>
        <aside class="space-y-6">
            <div class="card p-6 text-sm">
                <h2 class="font-bold text-slate-900">Official contact</h2>
                <dl class="mt-3 space-y-2">
                    <div><dt class="text-slate-500">Email</dt><dd>{{ config('society.contact.email') ?? 'To be published' }}</dd></div>
                    <div><dt class="text-slate-500">Phone</dt><dd>{{ config('society.contact.phone') ?? 'To be published' }}</dd></div>
                    <div><dt class="text-slate-500">Address</dt><dd>{{ config('society.contact.address') ?? 'To be published' }}</dd></div>
                </dl>
            </div>
            <div class="card p-6 text-sm">
                <h2 class="font-bold text-slate-900">Policies</h2>
                <ul class="mt-3 space-y-2">@forelse ($policies as $p)<li><a class="link" href="{{ route('page', $p->slug) }}">{{ $p->title }}</a></li>@empty<li class="text-slate-500">Policies will be published here.</li>@endforelse</ul>
            </div>
        </aside>
    </div>
</x-layouts.public>
