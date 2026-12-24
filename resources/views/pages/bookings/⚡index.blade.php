<?php

use App\Models\Status;
use Flux\Flux;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Мои заявки')] class extends Component
{
    public function with(): array
    {
        return [
            'bookings' => auth()->user()->bookings()->with('status')->latest()->get(),
        ];
    }

    public function cancel(int $bookingId): void
    {
        // Ищем только среди заявок текущего пользователя: чужая заявка даст 404
        $booking = auth()->user()->bookings()->findOrFail($bookingId);

        abort_unless(
            $booking->isCancellable(),
            403,
            'Отменить заявку можно только в статусе «новая» не позже чем за 2 часа до вылета'
        );

        $booking->update(['status_id' => Status::where('title', Status::CANCELLED)->value('id')]);

        Flux::toast(variant: 'success', text: 'Заявка отменена');
    }
}; ?>

<div class="mx-auto w-full max-w-3xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <flux:heading size="xl">Мои заявки</flux:heading>
        <flux:button :href="route('bookings.create')" variant="primary" icon="plus" wire:navigate>
            Заказать услугу
        </flux:button>
    </div>

    @if (session('success'))
        <flux:callout variant="success" icon="check-circle" :heading="session('success')" />
    @endif

    @if ($bookings->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
            <flux:text>У вас пока нет заявок на услуги аэропорта.</flux:text>
            <div class="mt-4">
                <flux:button :href="route('bookings.create')" variant="primary" wire:navigate>
                    Заказать первую услугу
                </flux:button>
            </div>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($bookings as $booking)
                <x-booking-card :booking="$booking" wire:key="booking-{{ $booking->id }}">
                    @if ($booking->isCancellable())
                        <x-slot:actions>
                            <flux:button
                                size="sm"
                                variant="danger"
                                wire:click="cancel({{ $booking->id }})"
                                wire:confirm="Отменить заявку на услугу «{{ $booking->service }}»?"
                            >
                                Отменить заявку
                            </flux:button>
                        </x-slot:actions>
                    @endif
                </x-booking-card>
            @endforeach
        </div>
    @endif
</div>
