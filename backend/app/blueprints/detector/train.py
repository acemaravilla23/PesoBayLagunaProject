from ultralytics import YOLO
import os
import sys
import glob
import shutil

# ==========================================
# TRAINING CONFIGURATION
# ==========================================

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
DATA_YAML = os.path.join(BASE_DIR, "data.yaml")
MODELS_DIR = os.path.join(BASE_DIR, "models")
PROJECT_DIR = os.path.join(BASE_DIR, "runs", "detect")
RUN_NAME = "detector_v1"

def validate_dataset_structure():
    """
    Checks if the dataset structure matches the requirement.
    """
    train_img_dir = os.path.join(BASE_DIR, "datasets", "detector", "images", "train")
    val_img_dir = os.path.join(BASE_DIR, "datasets", "detector", "images", "val")
    
    if not os.path.exists(train_img_dir) or not os.path.exists(val_img_dir):
        print(f"Error: Dataset directories not found.")
        print(f"Checked: {train_img_dir}")
        print(f"Checked: {val_img_dir}")
        return False
        
    # Check for data leakage (overlapping filenames)
    train_files = set(os.path.basename(f) for f in glob.glob(os.path.join(train_img_dir, "*.*")))
    val_files = set(os.path.basename(f) for f in glob.glob(os.path.join(val_img_dir, "*.*")))
    
    intersection = train_files.intersection(val_files)
    if intersection:
        print(f"CRITICAL WARNING: Data leakage detected! {len(intersection)} files found in both train and val.")
        print(f"Examples: {list(intersection)[:5]}")
        return False
        
    print(f"Dataset structure valid.")
    print(f"Train images: {len(train_files)}")
    print(f"Val images: {len(val_files)}")
    return True

def train():
    # 0. Ensure models directory exists
    os.makedirs(MODELS_DIR, exist_ok=True)

    # 1. Validate Dataset
    if not validate_dataset_structure():
        print("Aborting training due to dataset issues.")
        return

    # 2. Initialize Model
    # Using yolov8s.pt as it offers a good balance between speed and accuracy for document features
    model_path = "yolov8s.pt"
    print(f"Initializing model: {model_path}")
    model = YOLO(model_path)

    # 3. Train
    print(f"Starting training using {DATA_YAML}...")
    try:
        results = model.train(
            data=DATA_YAML,
            epochs=100,           # ample epochs, early stopping will handle overtraining
            imgsz=640,            # standard size
            batch=16,             # adjust based on GPU memory
            patience=15,          # stop if no improvement for 15 epochs
            save=True,
            project=PROJECT_DIR,
            name=RUN_NAME,
            exist_ok=True,
            pretrained=True,
            optimizer='auto',
            verbose=True,
            plots=True,           # save training plots
            device='cpu'          # Force CPU if GPU not available, remove if GPU exists
        )
        
        print("Training completed successfully.")
        
        # 4. Save/Copy Best Model
        best_model_path = os.path.join(results.save_dir, "weights", "best.pt")
        final_model_dest = os.path.join(MODELS_DIR, "detector_best.pt")
        
        if os.path.exists(best_model_path):
            shutil.copy2(best_model_path, final_model_dest)
            print(f"✅ Best model copied to: {final_model_dest}")
        else:
            print(f"⚠️ Could not find best.pt at {best_model_path}")

    except Exception as e:
        print(f"❌ An error occurred during training: {e}")

if __name__ == "__main__":
    train()
