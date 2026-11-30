<?php

namespace App\Modules\ServiceOrder\Services;

use App\Modules\ServiceOrder\Enums\ServiceOrderStatus;
use App\Modules\ServiceOrder\Models\ServiceOrder;
use App\Modules\ServiceOrder\Models\ServiceOrderAttachment;
use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Anexos da OS em disco privado: o download passa sempre pela API autenticada.
 */
class ServiceOrderAttachmentService
{
    public const DISK = 'local';

    public const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'heic', 'doc', 'docx', 'xls', 'xlsx', 'txt'];

    public const MAX_KILOBYTES = 10240;

    /**
     * Enquanto a OS está aberta, cada anexo representa um serviço agendado
     * para o horário. Limitar a um evita encaixar vários serviços no mesmo
     * horário; depois que o técnico inicia a OS, os anexos ficam liberados.
     */
    public const MAX_WHILE_OPEN = 1;

    public const OPEN_LIMIT_MESSAGE = 'Antes de o técnico iniciar a OS, só é possível anexar 1 arquivo (cada anexo corresponde a um serviço).';

    /** Arquivos que podem acompanhar o cancelamento ou a frustração da OS. */
    public const MAX_ON_STATUS_CHANGE = 5;

    /**
     * Regras de validação de um arquivo anexado à OS.
     *
     * @return list<string>
     */
    public static function fileRules(): array
    {
        return [
            'file',
            'extensions:'.implode(',', self::ALLOWED_EXTENSIONS),
            'max:'.self::MAX_KILOBYTES,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function fileMessages(string $field): array
    {
        return [
            "{$field}.extensions" => 'Formato não permitido. Envie PDF, imagem, Word, Excel ou texto.',
            "{$field}.max" => 'O arquivo deve ter no máximo 10 MB.',
        ];
    }

    public function store(ServiceOrder $order, UploadedFile $file, User $actor): ServiceOrderAttachment
    {
        $this->assertMutable($order);
        $this->assertWithinOpenLimit($order);

        return $this->persist($order, $file, $actor);
    }

    private function persist(ServiceOrder $order, UploadedFile $file, User $actor): ServiceOrderAttachment
    {
        $path = $file->store("service-orders/{$order->uuid}", self::DISK);

        if ($path === false) {
            throw ValidationException::withMessages(['file' => ['Não foi possível salvar o arquivo.']]);
        }

        return $order->attachments()->create([
            'uploaded_by' => $actor->getKey(),
            'disk' => self::DISK,
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName() ?: basename($path), 0, 255),
            'mime_type' => $file->getClientMimeType(),
            'size_bytes' => (int) $file->getSize(),
        ])->load('uploader');
    }

    /**
     * Anexa os comprovantes enviados junto com o cancelamento ou a frustração
     * da OS (ex.: foto do local fechado). Roda depois da mudança de status,
     * então não se aplicam o bloqueio de OS cancelada nem o limite de OS aberta.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function storeForStatusChange(ServiceOrder $order, array $files, User $actor): void
    {
        foreach ($files as $file) {
            $this->persist($order, $file, $actor);
        }
    }

    public function download(ServiceOrder $order, ServiceOrderAttachment $attachment): StreamedResponse
    {
        $this->assertBelongs($order, $attachment);

        $disk = Storage::disk($attachment->disk);

        if (! $disk->exists($attachment->path)) {
            throw (new ModelNotFoundException)->setModel(ServiceOrderAttachment::class, [$attachment->uuid]);
        }

        return $disk->download($attachment->path, $attachment->original_name, array_filter([
            'Content-Type' => $attachment->mime_type,
        ]));
    }

    public function delete(ServiceOrder $order, ServiceOrderAttachment $attachment): void
    {
        $this->assertBelongs($order, $attachment);
        $this->assertMutable($order);

        Storage::disk($attachment->disk)->delete($attachment->path);
        $attachment->delete();
    }

    private function assertWithinOpenLimit(ServiceOrder $order): void
    {
        if ($order->status !== ServiceOrderStatus::OPEN) {
            return;
        }

        if ($order->attachments()->count() >= self::MAX_WHILE_OPEN) {
            throw ValidationException::withMessages(['file' => [self::OPEN_LIMIT_MESSAGE]]);
        }
    }

    private function assertBelongs(ServiceOrder $order, ServiceOrderAttachment $attachment): void
    {
        if ((int) $attachment->service_order_id !== (int) $order->getKey()) {
            throw (new ModelNotFoundException)->setModel(ServiceOrderAttachment::class, [$attachment->uuid]);
        }
    }

    private function assertMutable(ServiceOrder $order): void
    {
        if ($order->status === ServiceOrderStatus::CANCELLED) {
            throw ValidationException::withMessages([
                'status' => ['Não é possível alterar os anexos de uma OS cancelada.'],
            ]);
        }
    }
}
