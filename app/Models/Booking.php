<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service', 'flight', 'departure_at', 'passengers', 'wishes', 'payment', 'status_id'])]
class Booking extends Model
{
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

    /**
     * Отменить заявку пассажир может, только пока её не обработал администратор.
     */
    public function isCancellable(): bool
    {
        return $this->status->title === Status::NEW;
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
