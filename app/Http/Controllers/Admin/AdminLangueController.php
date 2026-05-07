<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLangueRequest;
use App\Http\Requests\Admin\UpdateLangueRequest;
use App\Http\Resources\LangueResource;
use App\Models\Langue;

/**
 * Gestion CRUD des langues (espace admin)
 */
class AdminLangueController extends Controller
{
    /**
     * Liste toutes les langues
     */
    public function index()
    {
        $langues = Langue::orderBy('nom')->get();
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['langues' => LangueResource::collection($langues)]);
    }

    /**
     * Detail d'une langue
     */
    public function show(Langue $langue)
    {
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['langue' => new LangueResource($langue)]);
    }

    /**
     * Creer une nouvelle langue
     */
    public function store(StoreLangueRequest $request)
    {
        $langue = Langue::create($request->validated());
        return ApiResponse::send(ApiCodes::SUCCESS, 201, ['langue' => new LangueResource($langue)]);
    }

    /**
     * Modifier une langue existante
     */
    public function update(UpdateLangueRequest $request, Langue $langue)
    {
        $langue->update($request->validated());
        return ApiResponse::send(ApiCodes::SUCCESS, 200, ['langue' => new LangueResource($langue)]);
    }

    /**
     * Supprimer une langue
     */
    public function destroy(Langue $langue)
    {
        $langue->delete();
        return ApiResponse::send(ApiCodes::SUCCESS, 200);
    }
}
