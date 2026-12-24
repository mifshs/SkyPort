<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['number', 'destination', 'departure_at'])]
class Flight extends Model
{
    protected function casts(): array
    {
        return [
            'departure_at' => 'datetime',
        ];
    }

    public function label(): string
    {
        return "{$this->number} — {$this->destination} ({$this->departure_at->format('d.m.Y H:i')})";
    }
}
