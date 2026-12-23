<?php

namespace App\Modules\Wiki\Http\Controllers;

use App\Modules\Shared\Http\Controllers\ApiController;
use App\Modules\Wiki\Http\Requests\SaveWikiEquipmentModelRequest;
use App\Modules\Wiki\Http\Requests\SaveWikiManufacturerRequest;
use App\Modules\Wiki\Models\WikiEquipmentModel;
use App\Modules\Wiki\Models\WikiManufacturer;
use App\Modules\Wiki\Support\WikiHtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Leitura para a equipe de qualquer empresa; escrita só no umbrella (rotas).
 */
class WikiEquipmentController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->denyPortalUsers($request);

        $manufacturers = WikiManufacturer::query()
            ->with('models:id,uuid,wiki_manufacturer_id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (WikiManufacturer $manufacturer): array => [
                'id' => $manufacturer->uuid,
                'name' => $manufacturer->name,
                'port' => $manufacturer->port,
                'models' => $manufacturer->models->map(fn (WikiEquipmentModel $model): array => [
                    'id' => $model->uuid,
                    'name' => $model->name,
                ])->values(),
            ]);

        return $this->success($manufacturers);
    }

    public function show(Request $request, WikiEquipmentModel $wikiModel): JsonResponse
    {
        $this->denyPortalUsers($request);

        return $this->success($this->present($wikiModel));
    }

    public function storeManufacturer(SaveWikiManufacturerRequest $request): JsonResponse
    {
        $manufacturer = WikiManufacturer::query()->create($request->validated());

        return $this->created($this->presentManufacturer($manufacturer), 'Fabricante criado.');
    }

    public function updateManufacturer(
        SaveWikiManufacturerRequest $request,
        WikiManufacturer $wikiManufacturer,
    ): JsonResponse {
        $wikiManufacturer->update($request->validated());

        return $this->success($this->presentManufacturer($wikiManufacturer), 'Fabricante salvo.');
    }

    public function destroyManufacturer(WikiManufacturer $wikiManufacturer): JsonResponse
    {
        if ($wikiManufacturer->models()->exists()) {
            throw ValidationException::withMessages([
                'manufacturer' => ['Exclua antes os modelos deste fabricante.'],
            ]);
        }

        $wikiManufacturer->delete();

        return $this->success(null, 'Fabricante excluído.');
    }

    public function storeModel(
        SaveWikiEquipmentModelRequest $request,
        WikiManufacturer $wikiManufacturer,
    ): JsonResponse {
        $model = $wikiManufacturer->models()->create($this->attributes($request));

        return $this->created($this->present($model), 'Modelo criado.');
    }

    public function updateModel(SaveWikiEquipmentModelRequest $request, WikiEquipmentModel $wikiModel): JsonResponse
    {
        $wikiModel->update($this->attributes($request));

        return $this->success($this->present($wikiModel), 'Modelo salvo.');
    }

    public function destroyModel(WikiEquipmentModel $wikiModel): JsonResponse
    {
        $wikiModel->delete();

        return $this->success(null, 'Modelo excluído.');
    }

    /** O manual é da equipe; usuários do portal do cliente não o acessam. */
    private function denyPortalUsers(Request $request): void
    {
        abort_if($request->user()?->client_id !== null, 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SaveWikiEquipmentModelRequest $request): array
    {
        return [
            'name' => $request->validated('name'),
            'content' => WikiHtmlSanitizer::clean($request->validated('content')),
            'updated_by_name' => $request->user()?->name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentManufacturer(WikiManufacturer $manufacturer): array
    {
        return [
            'id' => $manufacturer->uuid,
            'name' => $manufacturer->name,
            'port' => $manufacturer->port,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function present(WikiEquipmentModel $model): array
    {
        return [
            'id' => $model->uuid,
            'name' => $model->name,
            'manufacturer_id' => $model->manufacturer->uuid,
            'manufacturer_name' => $model->manufacturer->name,
            'content' => $model->content,
            'updated_by_name' => $model->updated_by_name,
            'updated_at' => $model->updated_at?->toIso8601String(),
        ];
    }
}
