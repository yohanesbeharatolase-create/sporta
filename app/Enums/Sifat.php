<?php

namespace App\Enums;

enum Sifat: string
{
    case Biasa = 'biasa';
    case Penting = 'penting';
    case Segera = 'segera';
    case Rahasia = 'rahasia';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
