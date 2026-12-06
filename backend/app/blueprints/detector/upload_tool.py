import os
import cv2
import numpy as np
from flask import Flask, request, render_template, redirect, url_for, flash
from werkzeug.utils import secure_filename
from cv_module.preprocessing import apply_preprocessing
import time

app = Flask(__name__)
app.secret_key = 'supersecretkey'

# Configuration
UPLOAD_FOLDER = 'temp_uploads'
DATASET_DIR = 'datasets/images'
ALLOWED_EXTENSIONS = {'png', 'jpg', 'jpeg'}

os.makedirs(UPLOAD_FOLDER, exist_ok=True)
os.makedirs(os.path.join(DATASET_DIR, 'train'), exist_ok=True)

def allowed_file(filename):
    return '.' in filename and filename.rsplit('.', 1)[1].lower() in ALLOWED_EXTENSIONS

@app.route('/', methods=['GET', 'POST'])
def upload_file():
    if request.method == 'POST':
        if 'files[]' not in request.files:
            flash('No file part')
            return redirect(request.url)
        
        files = request.files.getlist('files[]')
        
        saved_count = 0
        
        # Determine the starting index based on existing files in 'train'
        # We assume 'train' is kept in sync count-wise by this tool
        train_dir = os.path.join(DATASET_DIR, 'train')
        existing_files = os.listdir(train_dir)
        
        max_idx = 0
        for f in existing_files:
            if f.lower().endswith(tuple(ALLOWED_EXTENSIONS)):
                try:
                    # Extract number from filename "1.jpg" -> 1
                    idx = int(os.path.splitext(f)[0])
                    if idx > max_idx:
                        max_idx = idx
                except ValueError:
                    continue # Skip files that don't match the pattern
        
        current_idx = max_idx + 1
        
        for file in files:
            if file and allowed_file(file.filename):
                # Determine extension
                ext = os.path.splitext(file.filename)[1].lower()
                
                # Generate sequential filename
                new_filename = f"{current_idx}{ext}"
                
                # Convert to numpy array for cv2
                file_bytes = np.frombuffer(file.read(), np.uint8)
                img = cv2.imdecode(file_bytes, cv2.IMREAD_COLOR)
                
                if img is None:
                    continue
                
                # Apply Preprocessing (Grayscale + CLAHE)
                processed_img = apply_preprocessing(img)
                
                # Save to BOTH train and val folders
                train_path = os.path.join(DATASET_DIR, 'train', new_filename)
                
                cv2.imwrite(train_path, processed_img)
                
                saved_count += 1
                current_idx += 1
        
        flash(f'Successfully processed and saved {saved_count} images to train folder (Starting from {max_idx + 1}{ext}).')
        return redirect(url_for('upload_file'))

    return render_template('upload.html')

if __name__ == '__main__':
    print("Starting Upload Tool on http://192.168.67.176:5001")
    app.run(debug=True, host='0.0.0.0', port=5001)
