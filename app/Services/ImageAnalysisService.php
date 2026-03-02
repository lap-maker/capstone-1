<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class ImageAnalysisService
{
    protected $mlServiceBaseUrl = 'http://ml-service:5000';
    protected $timeout = 30;

    /**
     * Analyze a single image using the ML service.
     * 
     * @param string $imagePath
     * @return array
     */
    public function analyzeImage($imagePath)
    {
        try {
            $response = Http::timeout($this->timeout)
                ->post("{$this->mlServiceBaseUrl}/api/analyze", [
                    'image_path' => $imagePath
                ]);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('ML Service error', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            return $this->errorResponse('ML Service returned error: ' . $response->status());
        } catch (Exception $e) {
            Log::error('Image analysis error: ' . $e->getMessage());
            return $this->errorResponse($e->getMessage());
        }
    }

    /**
     * Analyze multiple images in batch.
     * 
     * @param array $imagePaths
     * @return array
     */
    public function batchAnalyzeImages($imagePaths)
    {
        try {
            $response = Http::timeout($this->timeout * 2)  // Longer timeout for batch
                ->post("{$this->mlServiceBaseUrl}/api/batch-analyze", [
                    'image_paths' => $imagePaths
                ]);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('ML Service batch error', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            return $this->errorResponse('ML Service batch returned error: ' . $response->status());
        } catch (Exception $e) {
            Log::error('Batch image analysis error: ' . $e->getMessage());
            return $this->errorResponse($e->getMessage());
        }
    }

    /**
     * Check if ML service is healthy.
     * 
     * @return bool
     */
    public function isServiceHealthy()
    {
        try {
            $response = Http::timeout(5)
                ->get("{$this->mlServiceBaseUrl}/api/health");

            return $response->successful();
        } catch (Exception $e) {
            Log::warning('ML Service health check failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get ML service info.
     * 
     * @return array|null
     */
    public function getServiceInfo()
    {
        try {
            $response = Http::timeout(5)
                ->get("{$this->mlServiceBaseUrl}/api/info");

            if ($response->successful()) {
                return $response->json();
            }

            return null;
        } catch (Exception $e) {
            Log::warning('Could not get ML service info: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Process analysis result and extract key fields.
     * 
     * @param array $analysisResult
     * @return array
     */
    public function extractAnalysisData($analysisResult)
    {
        if (!$analysisResult['success'] ?? false) {
            return null;
        }

        return [
            'drying_status' => $analysisResult['drying_status'] ?? null,
            'moisture_percentage' => $analysisResult['moisture_percentage'] ?? null,
            'image_description' => $analysisResult['description'] ?? null,
            'drying_recommendation' => json_encode($analysisResult['recommendation'] ?? []),
            'confidence' => $analysisResult['confidence'] ?? 0,
            'detected_fully_dried' => $analysisResult['drying_status'] === 'fully_dried' ? 1 : 0,
            'detected_partially_dried' => $analysisResult['drying_status'] === 'partially_dried' ? 1 : 0,
            'detected_not_dried' => $analysisResult['drying_status'] === 'not_dried' ? 1 : 0,
        ];
    }

    /**
     * Process batch analysis result.
     * 
     * @param array $batchResult
     * @return array|null
     */
    public function extractBatchStatistics($batchResult)
    {
        if (!$batchResult['success'] ?? false) {
            return null;
        }

        $stats = $batchResult['statistics'] ?? [];

        return [
            'total_images_analyzed' => $stats['total_images'] ?? 0,
            'total_fully_dried' => $stats['fully_dried_count'] ?? 0,
            'total_partially_dried' => $stats['partially_dried_count'] ?? 0,
            'total_not_dried' => $stats['not_dried_count'] ?? 0,
            'overall_status' => $stats['overall_status'] ?? null,
            'average_moisture_percentage' => $stats['average_moisture_percentage'] ?? 0,
            'average_confidence' => $stats['average_confidence'] ?? 0,
        ];
    }

    /**
     * Standard error response format.
     * 
     * @param string $message
     * @return array
     */
    protected function errorResponse($message)
    {
        return [
            'success' => false,
            'error' => $message
        ];
    }
}
