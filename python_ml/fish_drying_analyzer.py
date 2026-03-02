import cv2
import numpy as np
from PIL import Image
from sklearn.cluster import KMeans
from scipy import stats
import json
import os
from pathlib import Path


class FishDryingAnalyzer:
    """
    Machine Learning module for analyzing fish drying status from images.
    Uses image processing techniques to detect moisture levels and drying progress.
    """
    
    def __init__(self):
        self.color_ranges = {
            'wet': {'hue': (85, 130), 'saturation': (50, 255), 'value': (0, 150)},
            'partial': {'hue': (50, 120), 'saturation': (30, 200), 'value': (80, 200)},
            'dry': {'hue': (0, 50), 'saturation': (0, 100), 'value': (100, 255)}
        }
    
    def analyze_image(self, image_path):
        """
        Main analysis function that processes an image and returns drying status.
        
        Args:
            image_path (str): Path to the image file
            
        Returns:
            dict: Analysis results including drying status and recommendations
        """
        # Load and validate image
        image = cv2.imread(image_path)
        if image is None:
            return self.error_response(f"Could not load image: {image_path}")
        
        # Resize for processing consistency
        processed_image = cv2.resize(image, (640, 480))
        
        # Extract features
        color_analysis = self.analyze_colors(processed_image)
        texture_analysis = self.analyze_texture(processed_image)
        moisture_estimate = self.estimate_moisture(color_analysis, texture_analysis)
        
        # Classify drying status
        drying_status = self.classify_drying_status(moisture_estimate)
        
        # Generate recommendation
        recommendation = self.generate_recommendation(drying_status, moisture_estimate)
        
        # Generate description
        description = self.generate_description(drying_status, color_analysis, texture_analysis)
        
        return {
            'success': True,
            'image_path': image_path,
            'drying_status': drying_status,
            'moisture_percentage': round(moisture_estimate, 2),
            'color_analysis': color_analysis,
            'texture_analysis': texture_analysis,
            'description': description,
            'recommendation': recommendation,
            'confidence': self.calculate_confidence(color_analysis, texture_analysis)
        }
    
    def analyze_colors(self, image):
        """
        Analyze color distribution in the image using HSV color space.
        Returns color composition percentages.
        """
        hsv = cv2.cvtColor(image, cv2.COLOR_BGR2HSV)
        
        # Count pixels matching each drying state
        color_composition = {}
        
        for state, ranges in self.color_ranges.items():
            lower = np.array([ranges['hue'][0], ranges['saturation'][0], ranges['value'][0]])
            upper = np.array([ranges['hue'][1], ranges['saturation'][1], ranges['value'][1]])
            
            mask = cv2.inRange(hsv, lower, upper)
            pixels = np.count_nonzero(mask)
            percentage = (pixels / mask.size) * 100
            color_composition[state] = round(percentage, 2)
        
        return color_composition
    
    def analyze_texture(self, image):
        """
        Analyze texture features using edge detection and variance.
        Wet fish typically have smoother surfaces; dry fish have textured surfaces.
        """
        gray = cv2.cvtColor(image, cv2.COLOR_BGR2GRAY)
        
        # Edge detection
        edges = cv2.Canny(gray, 50, 150)
        edge_density = (np.count_nonzero(edges) / edges.size) * 100
        
        # Texture variance (Laplacian)
        laplacian = cv2.Laplacian(gray, cv2.CV_64F)
        texture_variance = float(np.var(laplacian))
        
        # Sharpness estimate
        sharpness = float(np.var(cv2.Laplacian(gray, cv2.CV_64F)))
        
        return {
            'edge_density': round(edge_density, 2),
            'texture_variance': round(texture_variance, 2),
            'sharpness': round(sharpness, 2),
            'surface_roughness': 'high' if sharpness > 100 else 'medium' if sharpness > 30 else 'low'
        }
    
    def estimate_moisture(self, color_analysis, texture_analysis):
        """
        Estimate moisture percentage based on color and texture analysis.
        
        Moisture is inversely correlated with:
        - Increased dryness color
        - Higher texture variance (rougher surface)
        """
        # Color-based moisture (wet has high saturation and lower value)
        wet_percentage = color_analysis.get('wet', 0)
        dry_percentage = color_analysis.get('dry', 0)
        
        # Texture-based moisture (higher variance = drier)
        texture_variance = texture_analysis.get('texture_variance', 0)
        texture_score = min(texture_variance / 1000 * 100, 100)  # Normalize to 0-100
        
        # Combined estimate (weighted average)
        # Color: 50%, Texture: 50%
        moisture = (wet_percentage * 0.5) + ((100 - dry_percentage) * 0.3) + ((100 - texture_score) * 0.2)
        
        return max(0, min(100, moisture))  # Clamp to 0-100
    
    def classify_drying_status(self, moisture_percentage):
        """
        Classify drying status based on estimated moisture level.
        """
        if moisture_percentage > 60:
            return 'not_dried'
        elif moisture_percentage > 30:
            return 'partially_dried'
        else:
            return 'fully_dried'
    
    def generate_recommendation(self, drying_status, moisture_percentage):
        """
        Generate actionable drying recommendations.
        """
        recommendations = {
            'not_dried': {
                'action': 'Continue drying',
                'suggested_minutes': int(180 - (moisture_percentage * 2)),  # 3 hours base
                'reason': 'Fish still contains significant moisture',
                'priority': 'HIGH'
            },
            'partially_dried': {
                'action': 'Continue drying for additional time',
                'suggested_minutes': int(90 - (moisture_percentage / 2)),  # 1.5 hours base
                'reason': 'Fish is partially dried, needs more time',
                'priority': 'MEDIUM'
            },
            'fully_dried': {
                'action': 'Ready for removal',
                'suggested_minutes': 0,
                'reason': 'Fish is fully dried and ready for harvesting',
                'priority': 'LOW'
            }
        }
        
        return recommendations.get(drying_status, recommendations['partially_dried'])
    
    def generate_description(self, drying_status, color_analysis, texture_analysis):
        """
        Generate human-readable description of the drying progress.
        """
        status_desc = {
            'not_dried': 'Fish is wet or in early drying stage',
            'partially_dried': 'Fish is partially dried, needs more time',
            'fully_dried': 'Fish is fully dried, ready for harvesting'
        }
        
        roughness = texture_analysis.get('surface_roughness', 'unknown')
        
        description = f"{status_desc.get(drying_status, 'Unknown status')}. "
        description += f"Surface texture is {roughness}. "
        
        # Add color composition info
        dominant_color = max(color_analysis.items(), key=lambda x: x[1])[0]
        description += f"Color analysis shows primarily {dominant_color} state."
        
        return description
    
    def calculate_confidence(self, color_analysis, texture_analysis):
        """
        Calculate confidence score based on feature consistency.
        Higher values indicate more reliable predictions.
        """
        # High confidence if one color state dominates
        color_values = list(color_analysis.values())
        color_dominance = max(color_values) / sum(color_values) if sum(color_values) > 0 else 0.5
        
        # High confidence if texture variance is distinct
        texture_variance = texture_analysis.get('texture_variance', 50)
        texture_confidence = min(texture_variance / 500, 1.0)  # Normalize to 0-1
        
        # Average confidence
        confidence = (color_dominance * 0.6) + (texture_confidence * 0.4)
        return round(min(confidence, 1.0), 2)
    
    def error_response(self, message):
        """Generate error response."""
        return {
            'success': False,
            'error': message,
            'drying_status': None,
            'moisture_percentage': None,
            'confidence': 0
        }
    
    def batch_analyze(self, image_paths):
        """
        Analyze multiple images in batch.
        
        Args:
            image_paths (list): List of image file paths
            
        Returns:
            list: List of analysis results
        """
        results = []
        for path in image_paths:
            result = self.analyze_image(path)
            results.append(result)
        
        return results
    
    def generate_batch_statistics(self, image_analyses):
        """
        Generate statistics across multiple image analyses (e.g., for a capture session).
        """
        if not image_analyses:
            return None
        
        fully_dried_count = sum(1 for a in image_analyses if a.get('drying_status') == 'fully_dried')
        partially_dried_count = sum(1 for a in image_analyses if a.get('drying_status') == 'partially_dried')
        not_dried_count = sum(1 for a in image_analyses if a.get('drying_status') == 'not_dried')
        
        avg_moisture = np.mean([a.get('moisture_percentage', 50) for a in image_analyses])
        avg_confidence = np.mean([a.get('confidence', 0) for a in image_analyses])
        
        total = len(image_analyses)
        
        return {
            'total_images': total,
            'fully_dried_count': fully_dried_count,
            'partially_dried_count': partially_dried_count,
            'not_dried_count': not_dried_count,
            'fully_dried_percentage': round((fully_dried_count / total) * 100, 2),
            'partially_dried_percentage': round((partially_dried_count / total) * 100, 2),
            'not_dried_percentage': round((not_dried_count / total) * 100, 2),
            'average_moisture_percentage': round(avg_moisture, 2),
            'average_confidence': round(avg_confidence, 2),
            'overall_status': self.determine_overall_status(fully_dried_count, partially_dried_count, not_dried_count, total)
        }
    
    def determine_overall_status(self, fully, partially, not_dried, total):
        """Determine overall drying status for a batch."""
        fully_pct = (fully / total) * 100 if total > 0 else 0
        partially_pct = (partially / total) * 100 if total > 0 else 0
        
        if fully_pct >= 80:
            return 'fully_dried'
        elif fully_pct >= 50 or (fully_pct + partially_pct) >= 80:
            return 'partially_dried'
        else:
            return 'not_dried'


if __name__ == "__main__":
    # Example usage
    analyzer = FishDryingAnalyzer()
    print("Fish Drying Analyzer initialized successfully!")
