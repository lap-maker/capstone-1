<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFishBatchRequest;
use App\Http\Requests\UpdateFishBatchRequest;
use App\Http\Resources\FishBatchResource;
use App\Models\FishBatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class FishBatchController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): AnonymousResourceCollection
    {
        $batches = FishBatch::query()
            ->latest()
            ->get();

        return FishBatchResource::collection($batches);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreFishBatchRequest $request): JsonResponse
    {
        $batch = FishBatch::create($request->validated());

        return (new FishBatchResource($batch))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(FishBatch $batch): FishBatchResource
    {
        return new FishBatchResource($batch);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateFishBatchRequest $request, FishBatch $batch): FishBatchResource
    {
        $batch->update($request->validated());

        return new FishBatchResource($batch);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(FishBatch $batch): Response
    {
        $batch->delete();

        return response()->noContent();
    }
}
