import cv2
import numpy as np
import os
from ultralytics import YOLO

# Global model instance
_model = None

def get_model():
    global _model
    if _model is None:
        # Path to model
        # cv_module/detector.py -> cv_module -> detector -> models
        current_dir = os.path.dirname(os.path.abspath(__file__))
        base_dir = os.path.dirname(current_dir) # detector blueprint dir
        models_dir = os.path.join(base_dir, "models")
        model_candidates = [
            os.path.join(models_dir, "detector_best_tuned.pt"),
            os.path.join(models_dir, "detector_best.pt"),
        ]
        model_path = next((p for p in model_candidates if os.path.exists(p)), None)

        if model_path:
            try:
                _model = YOLO(model_path)
            except Exception as e:
                print(f"Error loading YOLO model: {e}")
        else:
            print(f"Model not found. Checked: {model_candidates}")
            
    return _model

def get_dry_seal_model():
    return get_model()

def get_stamp_model():
    return get_model()


def detect_dry_seal(image):
    """
    Detects dry seals (Class 1) using the YOLO model.
    Ignores other classes.
    """
    detections = []
    model = get_dry_seal_model()
    
    if model:
        # Predict with same parameters as test.py
        results = model.predict(image, conf=0.25, iou=0.45, augment=True, verbose=False)
        if results:
            h, w = image.shape[:2]
            for box in results[0].boxes:
                cls_id = int(box.cls[0])
                # Only Class 1 is dry_seal
                if cls_id == 1: 
                    x1, y1, x2, y2 = map(int, box.xyxy[0])
                    
                    # Location Filter: Only allow detections in the bottom 2/3 of the image
                    # This filters out logos/headers detected as seals
                    y_center = (y1 + y2) / 2
                    if y_center < h * 0.33: 
                        continue
                        
                    conf = float(box.conf[0])
                    label = "dry_seal" # Explicit label
                    detections.append({
                        'bbox': [x1, y1, x2, y2],
                        'confidence': conf,
                        'type': label
                    })
                    
    # Count Filter: Sort by confidence and keep only the top 1
    if detections:
        detections.sort(key=lambda x: x['confidence'], reverse=True)
        detections = detections[:1]
        
    return detections

def detect_stamp(image):
    """
    Detects stamps (Class 0) using the YOLO model.
    Ignores other classes.
    """
    detections = []
    model = get_stamp_model()
    
    if model:
        # Predict with same parameters as test.py
        results = model.predict(image, conf=0.25, iou=0.45, augment=True, verbose=False)
        if results:
            h, w = image.shape[:2]
            for box in results[0].boxes:
                cls_id = int(box.cls[0])
                # Only Class 0 is stamp
                if cls_id == 0:
                    x1, y1, x2, y2 = map(int, box.xyxy[0])
                    
                    # Location Filter: Only allow detections in the bottom 2/3 of the image
                    y_center = (y1 + y2) / 2
                    if y_center < h * 0.33: 
                        continue

                    conf = float(box.conf[0])
                    label = "stamp" # Explicit label
                    detections.append({
                        'bbox': [x1, y1, x2, y2],
                        'confidence': conf,
                        'type': label
                    })

    # Count Filter: Sort by confidence and keep only the top 1
    if detections:
        detections.sort(key=lambda x: x['confidence'], reverse=True)
        detections = detections[:1]

    return detections
