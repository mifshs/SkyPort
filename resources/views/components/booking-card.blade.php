@props(['booking'])

@php
    $badgeColor = match ($booking->status->title) {
        'подтверждена' => 'blue',
        'услуга оказана' => 'green',
        'отменена' => 'red',
        default => 'zinc',
    };
@endphp

<article {{ $attributes->class('rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-700 dark:bg-zinc-900 min-w-0') }}>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <flux:heading size="lg" class="break-words">{{ $booking->service }}</flux:heading>
            <flux:text class="mt-0.5 text-sm break-words">
                Рейс {{ $booking->flight }}, вылет {{ $booking->departure_at->format('d.m.Y в H:i') }}
            </flux:text>
        </div>

        <div class="shrink-0">
            @isset($status)
                {{ $status }}
            @else
                <flux:badge :color="$badgeColor" size="sm">{{ $booking->status->title }}</flux:badge>
            @endisset
        </div>
    </div>

    <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-2.5 text-sm sm:grid-cols-[11rem_1fr]">
        {{ $slot }}

        <dt class="text-zinc-500 dark:text-zinc-400">Пассажиров</dt>
        <dd class="font-medium text-zinc-900 dark:text-zinc-100">{{ $booking->passengers }}</dd>

        @if ($booking->wishes)
            <dt class="text-zinc-500 dark:text-zinc-400">Пожелания</dt>
            <dd class="font-medium text-zinc-900 dark:text-zinc-100 break-words">{{ $booking->wishes }}</dd>
        @endif

        <dt class="text-zinc-500 dark:text-zinc-400">Способ оплаты</dt>
        <dd class="font-medium text-zinc-900 dark:text-zinc-100 break-words">{{ $booking->payment }}</dd>

        <dt class="text-zinc-500 dark:text-zinc-400">Стоимость</dt>
        <dd class="font-semibold text-zinc-900 dark:text-zinc-100">
            {{ number_format($booking->total_price, 0, ',', ' ') }} ₽
        </dd>
    </dl>

    @isset($actions)
        <footer class="mt-4 flex flex-wrap justify-end gap-2">
            {{ $actions }}
        </footer>
    @endisset
</article>
