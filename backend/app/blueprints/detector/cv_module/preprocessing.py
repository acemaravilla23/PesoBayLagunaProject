import cv2
import numpy as np

def apply_preprocessing(image: np.ndarray) -> np.ndarray:
    """
    Apply mandatory image enhancement pipeline for low-contrast official marks.
    
    Steps:
    1. Grayscale conversion
    2. CLAHE contrast enhancement
    """
    # 1. Grayscale conversion
    if len(image.shape) == 3:
        gray = cv2.cvtColor(image, cv2.COLOR_BGR2GRAY)
    else:
        gray = image.copy()

    # 2. CLAHE contrast enhancement
    # Clip limit 3.0 provides strong texture contrast for embossed seals
    clahe = cv2.createCLAHE(clipLimit=3.0, tileGridSize=(8, 8))
    enhanced = clahe.apply(gray)

    # Convert back to BGR for YOLO compatibility (YOLO expects 3 channels)
    final_image = cv2.cvtColor(enhanced, cv2.COLOR_GRAY2BGR)
    
    return final_image
