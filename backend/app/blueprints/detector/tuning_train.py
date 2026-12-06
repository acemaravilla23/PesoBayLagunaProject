from ultralytics import YOLO
import glob
import os
import shutil
import time

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
DATA_YAML = os.path.join(BASE_DIR, "data.yaml")
MODELS_DIR = os.path.join(BASE_DIR, "models")
PROJECT_DIR = os.path.join(BASE_DIR, "runs", "detect")

IMAGE_GLOBS = ("*.jpg", "*.jpeg", "*.png", "*.bmp")


def _list_images(dir_path: str):
    files = []
    for pattern in IMAGE_GLOBS:
        files.extend(glob.glob(os.path.join(dir_path, pattern)))
    files.sort()
    return files


def _label_path_for_image(image_path: str, label_dir: str):
    base = os.path.splitext(os.path.basename(image_path))[0]
    return os.path.join(label_dir, base + ".txt")


def validate_dataset_structure():
    dataset_dir = os.path.join(BASE_DIR, "datasets", "detector")
    train_img_dir = os.path.join(dataset_dir, "images", "train")
    val_img_dir = os.path.join(dataset_dir, "images", "val")
    train_lbl_dir = os.path.join(dataset_dir, "labels", "train")
    val_lbl_dir = os.path.join(dataset_dir, "labels", "val")

    missing_dirs = [p for p in (train_img_dir, val_img_dir, train_lbl_dir, val_lbl_dir) if not os.path.exists(p)]
    if missing_dirs:
        print("Error: Required dataset directories not found:")
        for p in missing_dirs:
            print(f"- {p}")
        return False

    train_images = _list_images(train_img_dir)
    val_images = _list_images(val_img_dir)

    train_names = {os.path.basename(p) for p in train_images}
    val_names = {os.path.basename(p) for p in val_images}
    overlap = train_names.intersection(val_names)
    if overlap:
        examples = list(sorted(overlap))[:5]
        print(f"Error: Data leakage detected ({len(overlap)} overlapping filenames). Examples: {examples}")
        return False

    missing_train_labels = []
    for img in train_images:
        lbl = _label_path_for_image(img, train_lbl_dir)
        if not os.path.exists(lbl):
            missing_train_labels.append(os.path.basename(img))

    missing_val_labels = []
    for img in val_images:
        lbl = _label_path_for_image(img, val_lbl_dir)
        if not os.path.exists(lbl):
            missing_val_labels.append(os.path.basename(img))

    if missing_train_labels or missing_val_labels:
        if missing_train_labels:
            print(f"Error: {len(missing_train_labels)} train images have no label .txt file.")
            print(f"Examples: {missing_train_labels[:10]}")
        if missing_val_labels:
            print(f"Error: {len(missing_val_labels)} val images have no label .txt file.")
            print(f"Examples: {missing_val_labels[:10]}")
        return False

    print("Dataset structure valid.")
    print(f"Train images: {len(train_images)}")
    print(f"Val images: {len(val_images)}")
    return True


def pick_base_weights():
    candidates = [
        os.path.join(MODELS_DIR, "detector_best.pt"),
        os.path.join(PROJECT_DIR, "detector_v1", "weights", "best.pt"),
        os.path.join(PROJECT_DIR, "detector_v1", "weights", "last.pt"),
    ]
    for p in candidates:
        if os.path.exists(p):
            return p
    return None


def train():
    os.makedirs(MODELS_DIR, exist_ok=True)

    if not validate_dataset_structure():
        print("Aborting tuning due to dataset issues.")
        return

    base_weights = pick_base_weights()
    if base_weights is None:
        raise FileNotFoundError(
            "No base weights found. Expected one of:\n"
            f"- {os.path.join(MODELS_DIR, 'detector_best.pt')}\n"
            f"- {os.path.join(PROJECT_DIR, 'detector_v1', 'weights', 'best.pt')}\n"
            f"- {os.path.join(PROJECT_DIR, 'detector_v1', 'weights', 'last.pt')}\n"
        )

    run_name = f"detector_v1_tuned_{time.strftime('%Y%m%d_%H%M%S')}"
    print(f"Initializing model from: {base_weights}")
    model = YOLO(base_weights)

    print(f"Starting fine-tuning using {DATA_YAML}...")
    results = model.train(
        data=DATA_YAML,
        epochs=10,
        imgsz=640,
        batch=4,
        patience=5,
        lr0=5e-5,
        lrf=0.01,
        optimizer="auto",
        pretrained=True,
        project=PROJECT_DIR,
        name=run_name,
        exist_ok=False,
        freeze=10,
        plots=True,
        verbose=True,
        device="cpu",
    )

    best_model_path = os.path.join(results.save_dir, "weights", "best.pt")
    if not os.path.exists(best_model_path):
        raise FileNotFoundError(f"Could not find best.pt at {best_model_path}")

    tuned_dest = os.path.join(MODELS_DIR, "detector_best_tuned.pt")
    shutil.copy2(best_model_path, tuned_dest)
    print(f"Saved tuned model to: {tuned_dest}")


if __name__ == "__main__":
    train()
