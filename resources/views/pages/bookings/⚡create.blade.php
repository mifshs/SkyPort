<?php

use App\Models\Booking;
use App\Models\Status;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Заказ услуги')] class extends Component
{
    public string $service = '';

    public string $flight = '';

    public string $departure_at = '';

    public ?int $passengers = 1;

    public string $wishes = '';

    public string $payment = '';

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'service' => ['required', Rule::in(Booking::SERVICES)],
            'flight' => ['required', 'regex:/^[A-Z0-9]{2} \d{3,4}$/'],
            'departure_at' => ['required', 'date', 'after:now'],
            'passengers' => ['required', 'integer', 'min:1', 'max:'.Booking::MAX_PASSENGERS],
            'wishes' => ['nullable', 'string', 'max:500'],
            'payment' => ['required', Rule::in(Booking::PAYMENTS)],
        ];
    }

    public function save(): void
    {
        // «su1234» и «SU 1234» приводим к единому виду до проверки
        $this->flight = Str::of($this->flight)->upper()
            ->replaceMatches('/\s+/', '')
            ->replaceMatches('/^(.{2})(\d+)$/', '$1 $2')
            ->toString();

        $data = $this->validate();
        $data['wishes'] = trim($data['wishes'] ?? '') ?: null;
        $data['status_id'] = Status::where('title', Status::NEW)->value('id');

        auth()->user()->bookings()->create($data);

        session()->flash('success', 'Заявка принята. Статус заявки — «новая».');
        $this->redirectRoute('bookings.index', navigate: true);
    }
}; ?>

<div class="mx-auto w-full max-w-2xl space-y-6">
    <div>
        <flux:heading size="xl">Заказ услуги</flux:heading>
        <flux:text class="mt-1">Укажите рейс — диспетчер аэропорта подтвердит заявку.</flux:text>
    </div>

    <form wire:submit="save" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <flux:select wire:model="service" label="Услуга" placeholder="Выберите услугу" required>
                @foreach (App\Models\Booking::SERVICES as $item)
                    <flux:select.option :value="$item">{{ $item }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <flux:input
            wire:model="flight"
            label="Номер рейса"
            description="Как в билете, например SU 1234"
            maxlength="7"
            autocapitalize="characters"
            placeholder="SU 1234"
            required
        />

        <flux:input
            wire:model="passengers"
            type="number"
            label="Количество пассажиров"
            min="1"
            :max="App\Models\Booking::MAX_PASSENGERS"
            required
        />

        <div class="sm:col-span-2">
            <flux:input
                wire:model="departure_at"
                type="datetime-local"
                label="Дата и время вылета"
                :min="now()->format('Y-m-d\TH:i')"
                required
            />
        </div>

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
