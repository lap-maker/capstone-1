from flask import Flask, request, jsonify
from werkzeug.utils import secure_filename
from flask_cors import CORS
import os
import json
from pathlib import Path
from fish_drying_analyzer import FishDryingAnalyzer

app = Flask(__name__)
CORS(app)

# Initialize analyzer
analyzer = FishDryingAnalyzer()

@app.route('/api/analyze', methods=['POST'])
def analyze_image():
    """
    Analyze a single image for drying status.
    
    Request format:
    {
        "image_path": "/path/to/image.jpg"
    }
    """
    try:
        data = request.get_json()
        image_path = data.get('image_path')
        
        if not image_path:
            return jsonify({'success': False, 'error': 'image_path is required'}), 400
        
        if not os.path.exists(image_path):
            return jsonify({'success': False, 'error': f'Image file not found: {image_path}'}), 404
        
        result = analyzer.analyze_image(image_path)
        return jsonify(result), 200
    
    except Exception as e:
        return jsonify({'success': False, 'error': str(e)}), 500


@app.route('/api/batch-analyze', methods=['POST'])
def batch_analyze():
    """
    Analyze multiple images and return batch statistics.
    
    Request format:
    {
        "image_paths": ["/path/to/image1.jpg", "/path/to/image2.jpg", ...]
    }
    """
    try:
        data = request.get_json()
        image_paths = data.get('image_paths', [])
        
        if not image_paths:
            return jsonify({'success': False, 'error': 'image_paths list is required'}), 400
        
        # Validate all paths exist
        for path in image_paths:
            if not os.path.exists(path):
                return jsonify({'success': False, 'error': f'Image file not found: {path}'}), 404
        
        # Analyze all images
        analyses = analyzer.batch_analyze(image_paths)
        
        # Generate statistics
        stats = analyzer.generate_batch_statistics(analyses)
        
        return jsonify({
            'success': True,
            'analyses': analyses,
            'statistics': stats
        }), 200
    
    except Exception as e:
        return jsonify({'success': False, 'error': str(e)}), 500


@app.route('/api/health', methods=['GET'])
def health_check():
    """Health check endpoint."""
    return jsonify({'status': 'healthy', 'service': 'Fish Drying Analyzer ML API'}), 200


@app.route('/api/info', methods=['GET'])
def info():
    """Get information about the ML service."""
    return jsonify({
        'service': 'Fish Drying Analyzer',
        'version': '1.0.0',
        'endpoints': [
            '/api/health',
            '/api/info',
            '/api/analyze',
            '/api/batch-analyze'
        ],
        'description': 'Machine Learning service for analyzing fish drying status from images'
    }), 200



# New endpoint: upload and analyze image
@app.route('/api/upload-analyze', methods=['POST'])
def upload_and_analyze():
    """
    Upload an image file and analyze drying status.
    Accepts multipart/form-data with 'image' field.
    """
    try:
        if 'image' not in request.files:
            return jsonify({'success': False, 'error': 'No image file uploaded'}), 400
        file = request.files['image']
        if file.filename == '':
            return jsonify({'success': False, 'error': 'No selected file'}), 400
        filename = secure_filename(file.filename)
        temp_dir = '/tmp'
        Path(temp_dir).mkdir(parents=True, exist_ok=True)
        temp_path = os.path.join(temp_dir, filename)
        file.save(temp_path)
        # Run analysis
        result = analyzer.analyze_image(temp_path)
        # Optionally delete temp file
        try:
            os.remove(temp_path)
        except Exception:
            pass
        return jsonify(result), 200
    except Exception as e:
        return jsonify({'success': False, 'error': str(e)}), 500

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000, debug=True)
