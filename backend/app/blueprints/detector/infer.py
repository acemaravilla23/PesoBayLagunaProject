import cv2
import sys
import os
from cv_module import detect_dry_seal, detect_stamp
from cv_module.preprocessing import apply_preprocessing

def test_image(image_path):
    if not os.path.exists(image_path):
        print(f"Error: File not found at {image_path}")
        return

    print(f"Processing: {image_path}")
    
    # 1. Run Detection
    # Load image first
    img = cv2.imread(image_path)
    if img is None:
        print("Failed to read image.")
        return

    # Detect separately
    dry_seals = detect_dry_seal(img)
    stamps = detect_stamp(img)
    detections = dry_seals + stamps

    result = {
        "official_mark_detected": len(detections) > 0,
        "detections": detections
    }
    
    print("\n--- Detection Result ---")
    print(f"Official Mark Detected: {result['official_mark_detected']}")
    
    if result['official_mark_detected']:
        # Load images for visualization
        # img is already loaded
        
        # Generate Enhanced Image for visualization
        # We need to convert it to BGR so we can draw colored boxes on it
        enhanced_gray = apply_preprocessing(img) 
        # apply_preprocessing now returns BGR, so we can use it directly
        img_enhanced = enhanced_gray.copy()
        
        detections = result.get('detections', [])
        if not detections:
            detections = [result]
            
        print(f"Found {len(detections)} candidate(s).")

        for i, det in enumerate(detections):
            x1, y1, x2, y2 = det['bbox']
            m_type = det.get('type', 'unknown')
            conf = det['confidence']
            
            print(f"  {i+1}. {m_type} ({conf}) - {det.get('verification', 'No verify info')}")
            
            # Color selection (BGR)
            if m_type == 'dry_seal':
                color = (255, 0, 0) # Blue
            elif m_type == 'stamp':
                color = (0, 0, 255) # Red
            else:
                color = (0, 255, 0) # Green default

            # Draw rectangle on ORIGINAL
            cv2.rectangle(img, (x1, y1), (x2, y2), color, 2)
            label = f"{m_type}: {conf}"
            cv2.putText(img, label, (x1, y1 - 10), cv2.FONT_HERSHEY_SIMPLEX, 0.5, color, 2)
            
            # Draw rectangle on ENHANCED
            cv2.rectangle(img_enhanced, (x1, y1), (x2, y2), color, 2)
            cv2.putText(img_enhanced, label, (x1, y1 - 10), cv2.FONT_HERSHEY_SIMPLEX, 0.5, color, 2)
        
        # Save Original Result
        output_path = "inference_result.jpg"
        cv2.imwrite(output_path, img)
        print(f"Result image saved to: {os.path.abspath(output_path)}")
        
        # Save Enhanced Result
        enhanced_path = "inference_enhanced.jpg"
        cv2.imwrite(enhanced_path, img_enhanced)
        print(f"Enhanced view saved to: {os.path.abspath(enhanced_path)} (Check this to see dry seal texture!)")
    else:
        print("No official mark detected.")

if __name__ == "__main__":
    if len(sys.argv) > 1:
        img_path = sys.argv[1]
    else:
        # Default to the path user mentioned
        img_path = r"c:\Users\johna\OneDrive\Documents\detector\test6.jpg"
        
    test_image(img_path)
