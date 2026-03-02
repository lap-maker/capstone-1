from flask import Flask, request, jsonify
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


if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000, debug=True)
