@if ($v === 'minimal')
    <section class="container-page pb-4">
        <div class="flex flex-col items-start justify-between gap-4 border-t border-slate-200 pt-8 sm:flex-row sm:items-center">
            <p class="text-lg font-semibold text-slate-900">Ready to join a national effort for children with cancer?</p>
            <a href="{{ route('membership') }}" class="btn-accent"><x-icon name="badge-check" />See membership options</a>
        </div>
    </section>
@else
    <section class="container-page pb-4">
        <div class="overflow-hidden rounded-3xl bg-gradient-to-r from-leaf-600 to-leaf-700 px-6 py-10 text-white sm:px-12 sm:py-12">
            <div class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 class="text-2xl font-bold sm:text-3xl">Join the movement</h2>
                    <p class="mt-2 max-w-xl text-leaf-50">Become part of a national effort to transform childhood cancer care. Apply in minutes and pay with telebirr, CBE Birr or card.</p>
                </div>
                <a href="{{ route('membership') }}" class="btn flex-none bg-white px-6 text-base text-leaf-700 hover:bg-leaf-50"><x-icon name="badge-check" />See membership options</a>
            </div>
        </div>
    </section>
@endif
