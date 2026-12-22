<?php

namespace App\Modules\Finance\Enums;

enum FiscalInvoiceChannel: string
{
    case EMAIL = 'email';
    case WHATSAPP = 'whatsapp';
    case APP = 'app';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
