<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Services\ImageAnalysisService;
use App\Models\CaptureImage;
use App\Models\CaptureSession;

class ImageAnalysisController extends Controller
{
    protected $analysisService;

    public function __construct(ImageAnalysisService $analysisService)
    {
        $this->analysisService = $analysisService;
    }

    /**
     * Analyze a single image
     * POST /api/analysis/analyze-image
     */
    public function analyzeImage(Request $request)
    {
        try {
            $validated = $request->validate([
                'image_path' => 'required|string',
                'capture_image_id' => 'nullable|integer'
            ]);

            $imagePath = $validated['image_path'];

            // Analyze using ML service
            $analysis = $this->analysisService->analyzeImage($imagePath);

            if (!$analysis['success'] ?? false) {
                return response()->json([
                    'success' => false,
                    'message' => $analysis['error'] ?? 'Analysis failed'
                ], 400);
            }

            // Extract data for storage
            $analysisData = $this->analysisService->extractAnalysisData($analysis);

            // Update capture image if ID provided
            if ($validated['capture_image_id'] ?? null) {
                CaptureImage::find($validated['capture_image_id'])->update($analysisData);
            }

            return response()->json([
                'success' => true,
                'analysis' => $analysis,
                'data' => $analysisData
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Image analysis error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Image analysis failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Analyze multiple images from a capture session
     * POST /api/analysis/batch-analyze
     */
    public function batchAnalyzeSession(Request $request)
    {
        try {
            $validated = $request->validate([
                'capture_session_id' => 'required|integer|exists:capture_sessions,id'
            ]);

            $captureSession = CaptureSession::with('dryingBatch.dryingSession')
                ->find($validated['capture_session_id']);

            if (!$captureSession) {
                return response()->json([
                    'success' => false,
                    'message' => 'Capture session not found'
                ], 404);
            }

            // Get all capture images for this session
            $captureImages = CaptureImage::where('capture_session_id', $captureSession->id)->get();

            if ($captureImages->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No images found for this capture session'
                ], 404);
            }

            // Get image paths
            $imagePaths = $captureImages->pluck('image_path')->toArray();

            // Batch analyze
            $batchResult = $this->analysisService->batchAnalyzeImages($imagePaths);

            if (!$batchResult['success'] ?? false) {
                return response()->json([
                    'success' => false,
                    'message' => $batchResult['error'] ?? 'Batch analysis failed'
                ], 400);
            }

            // Update individual capture images
            $analyses = $batchResult['analyses'] ?? [];
            foreach ($analyses as $idx => $analysis) {
                if ($analysis['success'] ?? false) {
                    $analysisData = $this->analysisService->extractAnalysisData($analysis);
                    if ($idx < count($captureImages)) {
                        $captureImages[$idx]->update($analysisData);
                    }
                }
            }

            // Extract and store batch statistics
            $statistics = $this->analysisService->extractBatchStatistics($batchResult);

            $captureSession->update([
                'total_fully_dried' => $statistics['total_fully_dried'] ?? 0,
                'total_partially_dried' => $statistics['total_partially_dried'] ?? 0,
                'total_not_dried' => $statistics['total_not_dried'] ?? 0,
                'overall_status' => $statistics['overall_status'] ?? 'not_dried'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Batch analysis completed',
                'capture_session_id' => $captureSession->id,
                'statistics' => $statistics,
                'analyses_count' => count($analyses)
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Batch analysis error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Batch analysis failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check ML service health
     * GET /api/analysis/health
     */
    public function healthCheck()
    {
        try {
            $isHealthy = $this->analysisService->isServiceHealthy();
            $info = $this->analysisService->getServiceInfo();

            return response()->json([
                'success' => true,
                'healthy' => $isHealthy,
                'service_info' => $info
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'healthy' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get analysis statistics for a drying session
     * GET /api/analysis/session/{sessionId}/statistics
     */
    public function getSessionStatistics($sessionId)
    {
        try {
            $captureSessions = CaptureSession::where('drying_batch_id', $sessionId)->get();

            if ($captureSessions->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No capture sessions found'
                ], 404);
            }

            $statistics = [];
            foreach ($captureSessions as $session) {
                $statistics[] = [
                    'capture_session_id' => $session->id,
                    'capture_round' => $session->capture_round,
                    'captured_at' => $session->captured_at,
                    'total_fully_dried' => $session->total_fully_dried,
                    'total_partially_dried' => $session->total_partially_dried,
                    'total_not_dried' => $session->total_not_dried,
                    'overall_status' => $session->overall_status,
                    'suggested_additional_hours' => $session->suggested_additional_hours
                ];
            }

            return response()->json([
                'success' => true,
                'statistics' => $statistics
            ]);
        } catch (\Exception $e) {
            Log::error('Get statistics error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to get statistics: ' . $e->getMessage()
            ], 500);
        }
    }
}
