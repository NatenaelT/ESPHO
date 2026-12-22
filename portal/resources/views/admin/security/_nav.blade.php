<nav class="mb-6 flex flex-wrap gap-2" aria-label="Security">
    <a href="{{ route('admin.security.index') }}" class="btn-sm {{ request()->routeIs('admin.security.index') ? 'btn-primary' : 'btn-secondary' }}"><x-icon name="monitor-smartphone" class="h-4 w-4" />Active sessions</a>
    <a href="{{ route('admin.security.history') }}" class="btn-sm {{ request()->routeIs('admin.security.history') && request('tab') !== 'failed' ? 'btn-primary' : 'btn-secondary' }}"><x-icon name="history" class="h-4 w-4" />Sign-in history</a>
    <a href="{{ route('admin.security.history', ['tab' => 'failed']) }}" class="btn-sm {{ request('tab') === 'failed' ? 'btn-primary' : 'btn-secondary' }}"><x-icon name="shield-alert" class="h-4 w-4" />Failed attempts</a>
</nav>
