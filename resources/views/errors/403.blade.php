<x-layouts::auth title="403 — Доступ запрещён">
    <div class="flex flex-col items-center gap-4 text-center">
        <div class="text-5xl font-bold tracking-tight text-zinc-900 dark:text-zinc-100">403</div>
        <flux:heading size="lg">Доступ запрещён</flux:heading>
        <flux:text>
            {{ $exception?->getMessage() ?: 'У вас нет прав для просмотра этой страницы.' }}
        </flux:text>
        <flux:button :href="route('home')" variant="primary" class="mt-2">
            На главную
        </flux:button>
    </div>
</x-layouts::auth>
