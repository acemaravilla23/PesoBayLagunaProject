from ultralytics import YOLO
import os
import cv2
import glob

# ==========================================
# TESTING CONFIGURATION
# ==========================================

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
MODEL_PATH = os.path.join(BASE_DIR, "models", "detector_best_tuned.pt")
TEST_IMAGES_DIR = os.path.join(BASE_DIR, "test_datasets")
OUTPUT_DIR = os.path.join(BASE_DIR, "inference_results")

# Class names (Must match training config)
CLASS_NAMES = {
    0: "stamp",
    1: "dry_seal",
    2: "logo",
    3: "signature"
}

CLASS_COLORS = {
    0: (0, 0, 255),    # Stamp: Red
    1: (0, 255, 0),    # Dry Seal: Green
    2: (255, 0, 0),    # Logo: Blue
    3: (0, 255, 255)   # Signature: Yellow
}

def run_test():
    # 1. Check if model exists
    if not os.path.exists(MODEL_PATH):
        print(f"❌ Model not found at: {MODEL_PATH}")
        print("Please run train.py first or ensure the model file exists.")
        return

    # 2. Check test images
    if not os.path.exists(TEST_IMAGES_DIR):
        print(f"❌ Test images directory not found at: {TEST_IMAGES_DIR}")
        return

    # 3. Create output directory
    os.makedirs(OUTPUT_DIR, exist_ok=True)
    
    print(f"Loading model from {MODEL_PATH}...")
    model = YOLO(MODEL_PATH)

    # 4. Get all images
    image_extensions = ['*.jpg', '*.jpeg', '*.png', '*.bmp']
    image_files = []
    for ext in image_extensions:
        image_files.extend(glob.glob(os.path.join(TEST_IMAGES_DIR, ext)))
        
    if not image_files:
        print(f"⚠️ No images found in {TEST_IMAGES_DIR}")
        return

    print(f"Found {len(image_files)} images. Starting inference...")

    # 5. Run Inference
    for img_path in image_files:
        filename = os.path.basename(img_path)
        print(f"Processing: {filename}")
        
        # Run prediction
        results = model.predict(img_path, conf=0.25, iou=0.45)
        
        # Load image for drawing
        img = cv2.imread(img_path)
        
        # Draw bounding boxes
        result = results[0]
        for box in result.boxes:
            x1, y1, x2, y2 = map(int, box.xyxy[0])
            conf = float(box.conf[0])
            cls_id = int(box.cls[0])
            label_name = CLASS_NAMES.get(cls_id, f"Class {cls_id}")
            color = CLASS_COLORS.get(cls_id, (255, 255, 255))
            
            # Draw Rectangle
            cv2.rectangle(img, (x1, y1), (x2, y2), color, 2)
            
            # Draw Label Background
            label_text = f"{label_name} {conf:.2f}"
            (w, h), _ = cv2.getTextSize(label_text, cv2.FONT_HERSHEY_SIMPLEX, 0.6, 1)
            cv2.rectangle(img, (x1, y1 - 25), (x1 + w, y1), color, -1)
            
            # Draw Text
            text_color = (0, 0, 0) if cls_id == 3 else (255, 255, 255) # Black text for yellow bg
            cv2.putText(img, label_text, (x1, y1 - 5), cv2.FONT_HERSHEY_SIMPLEX, 0.6, text_color, 1)

        # Save result
        output_path = os.path.join(OUTPUT_DIR, f"pred_{filename}")
        cv2.imwrite(output_path, img)
        print(f"Saved result to: {output_path}")

    print(f"\n✅ Testing complete! Check results in: {OUTPUT_DIR}")

if __name__ == "__main__":
    run_test()
