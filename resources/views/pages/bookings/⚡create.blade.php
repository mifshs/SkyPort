<?php

use App\Models\Booking;
use App\Models\Flight;
use App\Models\Status;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Заказ услуги')] class extends Component
{
    public string $service = '';

    public ?int $flightId = null;

    public string $departure_at = '';

    public ?int $passengers = 1;

    public string $wishes = '';

    public string $payment = '';

    public function updatedFlightId(mixed $value): void
    {
        $flight = $value ? Flight::find((int) $value) : null;
        $this->departure_at = $flight ? $flight->departure_at->format('Y-m-d\TH:i') : '';
    }

    #[Computed]
    public function previewTotal(): int
    {
        if (! $this->service || ! $this->passengers || $this->passengers < 1) {
            return 0;
        }

        return Booking::calculateTotal($this->service, min($this->passengers, Booking::MAX_PASSENGERS));
    }

    public function with(): array
    {
        return [
            'flights' => Flight::where('departure_at', '>', now())
                ->orderBy('departure_at')
                ->get(),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'service' => ['required', Rule::in(Booking::SERVICES)],
            'flightId' => ['required', 'integer', Rule::exists('flights', 'id')],
            'passengers' => ['required', 'integer', 'min:1', 'max:'.Booking::MAX_PASSENGERS],
            'wishes' => ['nullable', 'string', 'max:500'],
            'payment' => ['required', Rule::in(Booking::PAYMENTS)],
        ];
    }

    public function save(): void
    {
        $data = $this->validate();
        $flight = Flight::findOrFail($data['flightId']);

        if (! $flight->departure_at->isFuture()) {
            $this->addError('flightId', 'Вылет должен быть позже текущего времени.');

            return;
        }

        auth()->user()->bookings()->create([
            'service' => $data['service'],
            'flight' => $flight->number,
            'departure_at' => $flight->departure_at,
            'passengers' => $data['passengers'],
            // Стоимость всегда пересчитывается на сервере
            'total_price' => Booking::calculateTotal($data['service'], $data['passengers']),
            'wishes' => trim($data['wishes'] ?? '') ?: null,
            'payment' => $data['payment'],
            'status_id' => Status::where('title', Status::NEW)->value('id'),
        ]);

        session()->flash('success', 'Заявка принята. Статус заявки — «новая».');
        $this->redirectRoute('bookings.index', navigate: true);
    }
}; ?>

<div class="mx-auto w-full max-w-2xl space-y-6">
    <div>
        <flux:heading size="xl">Заказ услуги</flux:heading>
        <flux:text class="mt-1">Выберите услугу и рейс — время вылета и стоимость подставятся автоматически.</flux:text>
    </div>

    <form wire:submit="save" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <flux:select wire:model.live="service" label="Услуга" placeholder="Выберите услугу" required>
                @foreach (App\Models\Booking::SERVICE_PRICES as $item => $price)
                    <flux:select.option :value="$item">
                        {{ $item }} — {{ number_format($price, 0, ',', ' ') }} ₽
                    </flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <div class="sm:col-span-2">
            <flux:select wire:model.live="flightId" label="Рейс" placeholder="Выберите рейс" required>
                @foreach ($flights as $flight)
                    <flux:select.option :value="$flight->id">{{ $flight->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <flux:input
            wire:model="departure_at"
            type="datetime-local"
            label="Дата и время вылета"
            description="Подставляется автоматически из выбранного рейса"
            readonly
            disabled
        />

        <flux:input
            wire:model.live="passengers"
            type="number"
            label="Количество пассажиров"
            min="1"
            :max="App\Models\Booking::MAX_PASSENGERS"
            required
        />

        <div class="sm:col-span-2">
            <flux:textarea
                wire:model="wishes"
                label="Пожелания"
                rows="3"
                maxlength="500"
                placeholder="Необязательно: детское кресло, помощь с багажом"
            />
        </div>

        <div class="sm:col-span-2">
            <flux:radio.group wire:model="payment" label="Способ оплаты" required>
                @foreach (App\Models\Booking::PAYMENTS as $method)
                    <flux:radio :value="$method" :label="$method" />
                @endforeach
            </flux:radio.group>
        </div>

        @if ($this->previewTotal > 0)
            <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 sm:col-span-2">
                <span class="text-zinc-500 dark:text-zinc-400">Предварительная стоимость:</span>
                <span class="ms-1 font-semibold text-zinc-900 dark:text-zinc-100">
                    {{ number_format($this->previewTotal, 0, ',', ' ') }} ₽
                </span>
            </div>
        @endif

        <div class="flex flex-col-reverse gap-3 sm:col-span-2 sm:flex-row sm:justify-end">
            <flux:button :href="route('bookings.index')" wire:navigate class="w-full sm:w-auto">
                Отмена
            </flux:button>
            <flux:button type="submit" variant="primary" class="w-full sm:w-auto">
                Заказать
            </flux:button>
        </div>
    </form>
</div>
