<x-layouts.public title="Contact support">
    <x-page-header eyebrow="Help centre" title="Contact support" subtitle="Tell us what you need. You will get a reference number and can follow the conversation online." />
    <div class="container-page grid gap-8 py-10 lg:grid-cols-[1fr_320px]">
        <form method="POST" action="{{ route('help.ticket.store') }}" class="card space-y-5 p-6 sm:p-8">
            @csrf
            <x-flash />
            @guest
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field name="name" label="Your name" required autocomplete="name" />
                    <x-field name="email" type="email" label="Email for our reply" required autocomplete="email" />
                </div>
            @else
                <p class="rounded-lg bg-slate-50 p-3 text-sm text-slate-600">Sending as <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }}). You can follow it under <a class="link" href="{{ route('member.support') }}">Help &amp; support</a> in your account.</p>
            @endguest
            <x-select name="topic" label="What is it about?" :options="\App\Models\ContactMessage::TOPICS" :value="$topic" placeholder="Choose a topic" required />
            <x-field name="subject" label="Subject" required maxlength="150" />
            <x-field name="message" type="textarea" label="How can we help?" rows="7" required help="Include what you tried and any error message. Never include patient information or card details." />
            <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <button class="btn-primary"><x-icon name="send" class="h-4 w-4" />Send request</button>
        </form>
        <aside class="space-y-4 text-sm text-slate-600">
            <div class="card p-5"><p class="font-semibold text-slate-900">Quick answers</p><ul class="mt-2 space-y-1.5"><li><a class="link" href="{{ route('help.show', 'cant-sign-in') }}">I can't sign in</a></li><li><a class="link" href="{{ route('help.show', 'pay-membership-dues') }}">How do I pay?</a></li><li><a class="link" href="{{ route('help.show', 'download-receipt-card-certificate') }}">Where is my receipt or card?</a></li></ul></div>
            <div class="card p-5"><p class="font-semibold text-slate-900">Other ways to reach us</p>
                @if ($e = society_contact('email'))<p class="mt-2 flex items-center gap-2"><x-icon name="mail" class="h-4 w-4" /><a class="link" href="mailto:{{ $e }}">{{ $e }}</a></p>@endif
                @if ($p = society_contact('phone'))<p class="mt-1 flex items-center gap-2"><x-icon name="phone" class="h-4 w-4" /><a class="link" href="tel:{{ preg_replace('/[^+\d]/', '', $p) }}">{{ $p }}</a></p>@endif
            </div>
        </aside>
    </div>
</x-layouts.public>
