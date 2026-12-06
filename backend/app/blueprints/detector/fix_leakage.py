import os
import shutil
import hashlib
import glob

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
DATASET_DIR = os.path.join(BASE_DIR, "datasets", "detector")

IMG_TRAIN = os.path.join(DATASET_DIR, "images", "train")
IMG_VAL = os.path.join(DATASET_DIR, "images", "val")
LBL_TRAIN = os.path.join(DATASET_DIR, "labels", "train")
LBL_VAL = os.path.join(DATASET_DIR, "labels", "val")

BACKUP_DIR = os.path.join(BASE_DIR, "leakage_backup")

def get_file_hash(filepath):
    """Calculate MD5 hash of a file."""
    hasher = hashlib.md5()
    with open(filepath, 'rb') as f:
        buf = f.read()
        hasher.update(buf)
    return hasher.hexdigest()

def fix_leakage():
    if not os.path.exists(IMG_TRAIN) or not os.path.exists(IMG_VAL):
        print("Dataset directories not found.")
        return

    print("Scanning for data leakage...")
    
    train_files = {f: os.path.join(IMG_TRAIN, f) for f in os.listdir(IMG_TRAIN) if os.path.isfile(os.path.join(IMG_TRAIN, f))}
    val_files = {f: os.path.join(IMG_VAL, f) for f in os.listdir(IMG_VAL) if os.path.isfile(os.path.join(IMG_VAL, f))}
    
    # Find intersection based on filenames
    common_filenames = set(train_files.keys()).intersection(set(val_files.keys()))
    
    if not common_filenames:
        print("No filename conflicts found. Dataset is clean.")
        return

    print(f"Found {len(common_filenames)} conflicting filenames.")
    os.makedirs(BACKUP_DIR, exist_ok=True)
    
    for fname in common_filenames:
        train_img_path = train_files[fname]
        val_img_path = val_files[fname]
        
        # Check if they are identical content-wise
        train_hash = get_file_hash(train_img_path)
        val_hash = get_file_hash(val_img_path)
        
        base_name = os.path.splitext(fname)[0]
        ext = os.path.splitext(fname)[1]
        
        # Corresponding label paths
        train_lbl_path = os.path.join(LBL_TRAIN, base_name + ".txt")
        
        if train_hash == val_hash:
            print(f"[DUPLICATE] {fname} is identical in train and val. Removing from TRAIN...")
            
            # Backup before delete
            shutil.move(train_img_path, os.path.join(BACKUP_DIR, f"train_{fname}"))
            if os.path.exists(train_lbl_path):
                shutil.move(train_lbl_path, os.path.join(BACKUP_DIR, f"train_{base_name}.txt"))
                
        else:
            print(f"[CONFLICT] {fname} has same name but DIFFERENT content. Renaming in TRAIN...")
            
            new_fname = f"{base_name}_train_v2{ext}"
            new_img_path = os.path.join(IMG_TRAIN, new_fname)
            new_lbl_path = os.path.join(LBL_TRAIN, f"{base_name}_train_v2.txt")
            
            os.rename(train_img_path, new_img_path)
            if os.path.exists(train_lbl_path):
                os.rename(train_lbl_path, new_lbl_path)
                
    print("Leakage fix complete. Duplicates moved to 'leakage_backup' folder.")

if __name__ == "__main__":
    fix_leakage()
