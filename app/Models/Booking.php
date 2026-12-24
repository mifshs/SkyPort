<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service', 'flight', 'departure_at', 'passengers', 'total_price', 'wishes', 'payment', 'status_id'])]
class Booking extends Model
{
    /** @var array<string, int> */
    public const SERVICE_PRICES = [
        'Бизнес-зал' => 3500,
        'Быстрый проход Fast Track' => 2500,
        'Встреча и сопровождение' => 4000,
        'Упаковка багажа' => 800,
        'Камера хранения' => 500,
    ];

    public const SERVICES = [
        'Бизнес-зал',
        'Быстрый проход Fast Track',
        'Встреча и сопровождение',
        'Упаковка багажа',
        'Камера хранения',
    ];

    public const MAX_PASSENGERS = 9;

    public const PAYMENTS = [
        'Банковская карта',
        'Наличные на стойке',
        'Мили авиакомпании',
    ];

    protected function casts(): array
    {
        return [
            'departure_at' => 'datetime',
        ];
    }

    public static function calculateTotal(string $service, int $passengers): int
    {
        return (self::SERVICE_PRICES[$service] ?? 0) * $passengers;
    }

    /**
     * Отменить заявку можно только в статусе «новая» и если до вылета больше 2 часов.
     */
    public function isCancellable(): bool
    {
        return $this->status->title === Status::NEW
            && now()->addHours(2)->lessThan($this->departure_at);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }
}
