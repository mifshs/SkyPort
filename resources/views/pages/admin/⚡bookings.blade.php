<?php

use App\Models\Booking;
use App\Models\Status;
use Flux\Flux;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Все заявки')] class extends Component
{
    use WithPagination;

    /** id статуса для фильтра; пустая строка — все заявки. Значение хранится в адресе: ?status=2 */
    #[Url(as: 'status')]
    public string $filter = '';

    /** Поиск по номеру рейса; значение хранится в адресе: ?q=SU */
    #[Url(as: 'q')]
    public string $search = '';

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function with(): array
    {
        $normalizedSearch = Str::of($this->search)->upper()->replaceMatches('/\s+/', '')->toString();

        return [
            'bookings' => Booking::with(['user', 'status'])
                ->when($this->filter !== '', fn ($query) => $query->where('status_id', (int) $this->filter))
                ->when(
                    $normalizedSearch !== '',
                    fn ($query) => $query->whereRaw("REPLACE(UPPER(flight), ' ', '') LIKE ?", ['%'.$normalizedSearch.'%'])
                )
                ->orderBy('departure_at')
                ->paginate(10),
            'statuses' => Status::orderBy('id')->get(),
        ];
    }

    public function updateStatus(int $bookingId, int $statusId): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403, 'Доступ запрещён');

        $booking = Booking::findOrFail($bookingId);
        $status = Status::findOrFail($statusId);

        $booking->update(['status_id' => $status->id]);

        Flux::toast(variant: 'success', text: 'Статус заявки обновлён');
    }
}; ?>

<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <flux:heading size="xl">Все заявки на услуги</flux:heading>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <flux:input
                wire:model.live.debounce.300ms="search"
                size="sm"
                class="w-full sm:w-52"
                label="Поиск по рейсу"
                placeholder="Например, SU 1234"
                clearable
            />

            <flux:select wire:model.live="filter" size="sm" class="w-full sm:w-52" label="Показать заявки">
                <flux:select.option value="">все статусы</flux:select.option>
                @foreach ($statuses as $status)
                    <flux:select.option :value="$status->id">{{ $status->title }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    @if ($bookings->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
            <flux:text>Заявок с таким статусом нет.</flux:text>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($bookings as $booking)
                <x-booking-card :booking="$booking" wire:key="admin-booking-{{ $booking->id }}">
                    <x-slot:status>
                        <flux:select
                            size="sm"
                            class="w-full sm:w-44"
                            aria-label="Статус заявки"
                            wire:change="updateStatus({{ $booking->id }}, $event.target.value)"
                        >
                            @foreach ($statuses as $status)
                                <flux:select.option :value="$status->id" :selected="$booking->status_id === $status->id">
                                    {{ $status->title }}
                                </flux:select.option>
                            @endforeach
                        </flux:select>
                    </x-slot:status>

                    <dt class="text-zinc-500 dark:text-zinc-400">Пассажир</dt>
                    <dd class="font-medium text-zinc-900 dark:text-zinc-100 break-words">{{ $booking->user->fullName() }}</dd>

                    <dt class="text-zinc-500 dark:text-zinc-400">Телефон</dt>
                    <dd class="font-medium">
                        <flux:link href="tel:{{ preg_replace('/[^+\d]/', '', $booking->user->tel) }}" class="break-all">
                            {{ $booking->user->tel }}
                        </flux:link>
                    </dd>

                    <dt class="text-zinc-500 dark:text-zinc-400">Email</dt>
                    <dd class="font-medium">
                        <flux:link href="mailto:{{ $booking->user->email }}" class="break-all">
                            {{ $booking->user->email }}
                        </flux:link>
                    </dd>
                </x-booking-card>
            @endforeach
        </div>

        <div class="pt-2">
            {{ $bookings->links() }}
        </div>
    @endif
</div>
