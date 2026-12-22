<?php

namespace App\Modules\Finance\Enums;

enum FiscalInvoiceStatus: string
{
    /** Pedido de emissão em andamento; ainda sem confirmação do gateway. */
    case ISSUING = 'issuing';
    /** Aceita pelo gateway, aguardando a prefeitura. */
    case PROCESSING = 'processing';
    case AUTHORIZED = 'authorized';
    case CANCELED = 'canceled';
    case ERROR = 'error';

    public function label(): string
    {
        return match ($this) {
            self::ISSUING => 'Emitindo',
            self::PROCESSING => 'Aguardando a prefeitura',
            self::AUTHORIZED => 'Emitida',
            self::CANCELED => 'Cancelada',
            self::ERROR => 'Erro na emissão',
        };
    }
}
