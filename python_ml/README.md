# Fish Drying ML Analysis Module

This module provides machine learning and image processing capabilities for analyzing fish drying status from images.

## Features

- **Image-based Drying Detection**: Detects whether fish is fully dried, partially dried, or not dried
- **Color Analysis**: Uses HSV color space analysis to determine moisture levels
- **Texture Analysis**: Analyzes surface texture and roughness to estimate drying progress
- **Batch Processing**: Analyze multiple images in a single batch request
- **Statistics Generation**: Aggregate statistics across multiple images
- **REST API**: Flask-based API for easy integration

## Installation

### Local Development (without Docker)

```bash
cd python_ml

# Create virtual environment
python -m venv venv

# Activate virtual environment
# On Windows:
venv\Scripts\activate
# On macOS/Linux:
source venv/bin/activate

# Install dependencies
pip install -r requirements.txt
pip install flask flask-cors

# Run the API server
python api.py
```

The API will be available at `http://localhost:5000`

### Docker

The ML service is included in the `docker-compose.yml` and will run automatically with:

```bash
docker compose up -d
```

## API Endpoints

### 1. Health Check
```
GET /api/health

Response:
{
    "status": "healthy",
    "service": "Fish Drying Analyzer ML API"
}
```

### 2. Service Info
```
GET /api/info

Response:
{
    "service": "Fish Drying Analyzer",
    "version": "1.0.0",
    "endpoints": [...]
}
```

### 3. Analyze Single Image
```
POST /api/analyze

Request:
{
    "image_path": "/path/to/image.jpg"
}

Response:
{
    "success": true,
    "image_path": "/path/to/image.jpg",
    "drying_status": "partially_dried",
    "moisture_percentage": 45.5,
    "color_analysis": {
        "wet": 20.5,
        "partial": 50.2,
        "dry": 29.3
    },
    "texture_analysis": {
        "edge_density": 15.3,
        "texture_variance": 125.4,
        "sharpness": 45.2,
        "surface_roughness": "medium"
    },
    "description": "Fish is partially dried...",
    "recommendation": {
        "action": "Continue drying for additional time",
        "suggested_minutes": 75,
        "reason": "Fish is partially dried, needs more time",
        "priority": "MEDIUM"
    },
    "confidence": 0.87
}
```

### 4. Batch Analyze Images
```
POST /api/batch-analyze

Request:
{
    "image_paths": [
        "/path/to/image1.jpg",
        "/path/to/image2.jpg",
        "/path/to/image3.jpg"
    ]
}

Response:
{
    "success": true,
    "analyses": [...],
    "statistics": {
        "total_images": 3,
        "fully_dried_count": 1,
        "partially_dried_count": 2,
        "not_dried_count": 0,
        "fully_dried_percentage": 33.33,
        "partially_dried_percentage": 66.67,
        "not_dried_percentage": 0,
        "average_moisture_percentage": 38.5,
        "average_confidence": 0.89,
        "overall_status": "partially_dried"
    }
}
```

## Usage with Laravel

The Laravel application includes an `ImageAnalysisService` for easy integration:

```php
use App\Services\ImageAnalysisService;

$analysisService = new ImageAnalysisService();

// Analyze single image
$result = $analysisService->analyzeImage('/path/to/image.jpg');

// Batch analyze
$results = $analysisService->batchAnalyzeImages([
    '/path/to/image1.jpg',
    '/path/to/image2.jpg'
]);

// Extract data for storage
$data = $analysisService->extractAnalysisData($result);

// Check service health
$isHealthy = $analysisService->isServiceHealthy();
```

## API Routes (Laravel)

```
POST   /api/analysis/analyze-image
POST   /api/analysis/batch-analyze
GET    /api/analysis/health
GET    /api/analysis/session/{sessionId}/statistics
```

## Algorithm Details

### Color Analysis
- Analyzes the image in HSV color space
- Defines color ranges for three states:
  - **Wet**: High saturation, lower value (greener/bluer)
  - **Partial**: Medium saturation and value
  - **Dry**: Low saturation, higher value (brownish/greyish)
- Returns percentage composition for each state

### Texture Analysis
- **Edge Density**: Canny edge detection to find surface features
- **Texture Variance**: Laplacian variance indicates surface roughness
- **Sharpness**: Higher variance indicates a drier, rougher surface

### Moisture Estimation
- Combines color and texture analysis using weighted average
- Color contributes 50% to the moisture estimate
- Texture contributes 50% to the moisture estimate
- Results in a 0-100 moisture percentage

### Drying Status Classification
- **Fully Dried**: Moisture < 30%
- **Partially Dried**: 30% < Moisture < 60%
- **Not Dried**: Moisture > 60%

### Recommendations
Based on drying status, the system suggests:
- Additional drying time in minutes
- Action to take
- Priority level

## Configuration

The ML service runs on port 5000 by default. Configure the base URL in `app/Services/ImageAnalysisService.php`:

```php
protected $mlServiceBaseUrl = 'http://localhost:5000';
protected $timeout = 30;  // seconds
```

For Docker, the service is accessible at `http://ml-service:5000` from other containers.

## Troubleshooting

### Service not responding
- Check if the ML service container is running: `docker compose ps`
- View logs: `docker compose logs ml-service`
- Verify the image paths are correct and accessible

### Image not found
- Ensure the image path is absolute
- Check file permissions on the image files
- Verify the image format is supported (JPG, PNG, etc.)

### Memory issues
- If batch processing large images, reduce batch size
- Resize images before processing for better performance

## Dependencies

- **opencv-python**: Image processing
- **numpy**: Numerical operations
- **scikit-image**: Advanced image processing
- **scikit-learn**: Machine learning (KMeans, statistics)
- **scipy**: Scientific computing
- **Pillow**: Image manipulation
- **flask**: Web framework
- **flask-cors**: CORS support

## Future Enhancements

- Deep learning models for improved accuracy
- GPU acceleration support
- Training on actual fish drying datasets
- Real-time streaming analysis
- Web UI for manual review
- Model versioning and comparison
