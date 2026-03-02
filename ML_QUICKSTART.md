# Machine Learning Integration - Quick Start Guide

## Overview

Your Fish Dryer application now includes an integrated Machine Learning and Image Processing system. This guide will help you get started with analyzing fish drying images.

## Setup

### Step 1: Start the ML Service

The ML service runs automatically with Docker:

```bash
docker compose up -d
```

Verify it's running:

```bash
curl http://localhost:5000/api/health
```

You should see:
```json
{"status": "healthy", "service": "Fish Drying Analyzer ML API"}
```

### Step 2: Test the Service (Optional)

```bash
# Health check
curl http://localhost:5000/api/health

# Get service info
curl http://localhost:5000/api/info
```

## Using the ML System

### Method 1: Direct API Calls

From your frontend, make API requests to Laravel endpoints:

```javascript
// Analyze a single image
fetch('/api/analysis/analyze-image', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
    },
    body: JSON.stringify({
        image_path: '/storage/captures/fish_image_001.jpg',
        capture_image_id: 5
    })
})
.then(response => response.json())
.then(data => console.log(data));
```

### Method 2: Batch Analysis

Analyze all images from a capture session:

```javascript
fetch('/api/analysis/batch-analyze', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
    },
    body: JSON.stringify({
        capture_session_id: 10
    })
})
.then(response => response.json())
.then(data => console.log(data));
```

### Method 3: PHP Service

In your Laravel controllers:

```php
use App\Services\ImageAnalysisService;

class MyController extends Controller
{
    public function analyzeImages(ImageAnalysisService $service)
    {
        // Single image
        $result = $service->analyzeImage('/storage/captures/image.jpg');
        
        // Extract data for database storage
        $data = $service->extractAnalysisData($result);
        
        // Update model
        $image->update($data);
    }
}
```

## What the ML System Does

### Image Analysis Features

1. **Color Analysis (HSV)**
   - Analyzes color composition
   - Determines wet, partial, or dry states
   - Returns percentage breakdown

2. **Texture Analysis**
   - Detects surface roughness
   - Calculates edge density
   - Measures sharpness/variance

3. **Moisture Estimation**
   - Combines color + texture data
   - Estimates moisture percentage (0-100%)

4. **Status Classification**
   - **Fully Dried**: 0-30% moisture
   - **Partially Dried**: 30-60% moisture
   - **Not Dried**: 60-100% moisture

5. **Recommendations**
   - Suggests additional drying time
   - Priority levels (HIGH, MEDIUM, LOW)

## Database Fields Updated

When images are analyzed, these fields are automatically populated in the `capture_images` table:

- `detected_fully_dried` - Binary flag (1 = fully dried)
- `detected_partially_dried` - Binary flag
- `detected_not_dried` - Binary flag
- `image_description` - AI-generated description
- `drying_recommendation` - JSON with action and timing

And in the `capture_sessions` table:

- `total_fully_dried` - Count of fully dried images
- `total_partially_dried` - Count of partially dried images
- `total_not_dried` - Count of not dried images
- `overall_status` - Overall status of the batch

## API Endpoints

### Health Check
```
GET /api/analysis/health
```

### Analyze Single Image
```
POST /api/analysis/analyze-image
Body: {
    "image_path": "/path/to/image.jpg",
    "capture_image_id": 5  // optional
}
```

### Batch Analyze Session
```
POST /api/analysis/batch-analyze
Body: {
    "capture_session_id": 10
}
```

### Get Statistics
```
GET /api/analysis/session/{sessionId}/statistics
```

## Response Format

Single image analysis returns:
```json
{
    "success": true,
    "analysis": {
        "drying_status": "partially_dried",
        "moisture_percentage": 45.5,
        "color_analysis": {...},
        "texture_analysis": {...},
        "description": "Fish is partially dried, surface texture is medium...",
        "recommendation": {
            "action": "Continue drying for additional time",
            "suggested_minutes": 75,
            "priority": "MEDIUM"
        },
        "confidence": 0.87
    },
    "data": {
        "detected_fully_dried": 0,
        "detected_partially_dried": 1,
        "detected_not_dried": 0,
        ...
    }
}
```

## Integration with UI

### Display Analysis Results

```html
<!-- In a Blade template -->
@if($captureImage->detected_fully_dried)
    <span class="badge badge-success">Fully Dried</span>
@elseif($captureImage->detected_partially_dried)
    <span class="badge badge-warning">Partially Dried</span>
@else
    <span class="badge badge-danger">Not Dried</span>
@endif

<p>{{ $captureImage->image_description }}</p>

@php
    $recommendation = json_decode($captureImage->drying_recommendation, true);
@endphp

@if($recommendation)
    <div class="alert alert-info">
        <strong>Recommendation:</strong> {{ $recommendation['action'] }}
        <br>
        <small>Suggested time: {{ $recommendation['suggested_minutes'] }} minutes</small>
    </div>
@endif
```

## Troubleshooting

### ML Service not responding
```bash
# Check if service is running
docker compose ps ml-service

# View logs
docker compose logs ml-service

# Restart service
docker compose restart ml-service
```

### Image not found
- Ensure absolute paths are used
- Check that image files exist in storage
- Verify Laravel storage configuration

### Slow analysis
- Large images take longer to process
- Consider resizing images before storage
- Batch processing is more efficient

## Performance Tips

1. **Image Optimization**: Resize images to ~640x480 before analysis
2. **Batch Processing**: Analyze multiple images together
3. **Caching**: Cache analysis results for unchanged images
4. **Async Jobs**: Use Laravel queues for background processing

## Next Steps

1. Test with sample images
2. Integrate into your image upload workflow
3. Display analysis results in UI
4. Use recommendations to update drying duration
5. Monitor accuracy and adjust if needed

## Support

For documentation, see `python_ml/README.md`

For API specifications, visit the Flask API at `http://localhost:5000/api/info`
