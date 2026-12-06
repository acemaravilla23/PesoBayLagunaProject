from flask import Flask, render_template, request, jsonify, send_from_directory
import os
import glob
import cv2

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
TEMPLATES_DIR = os.path.join(BASE_DIR, "..", "templates")
# Updated to point to the unified detector dataset
DATASET_ROOT = os.path.join(BASE_DIR, "..", "datasets", "detector")

app = Flask(__name__, template_folder=TEMPLATES_DIR)

# Updated Classes
CLASSES = {
    0: "stamp",
    1: "dry_seal",
    2: "logo",
    3: "signature"
}

def get_images(subset):
    img_dir = os.path.join(DATASET_ROOT, "images", subset)
    # Ensure directory exists
    if not os.path.exists(img_dir):
        return []
        
    extensions = ['*.jpg', '*.jpeg', '*.png', '*.bmp']
    files = []
    for ext in extensions:
        files.extend(glob.glob(os.path.join(img_dir, ext)))
    # Return relative paths for the frontend
    return [os.path.basename(f) for f in files]

@app.route('/')
def index():
    return render_template('labeling.html')

@app.route('/api/images/<subset>')
def api_images(subset):
    images = get_images(subset)
    return jsonify(images)

@app.route('/images/<subset>/<filename>')
def serve_image(subset, filename):
    return send_from_directory(os.path.join(DATASET_ROOT, "images", subset), filename)

@app.route('/api/save', methods=['POST'])
def save_label():
    data = request.json
    subset = data.get('subset', 'train') # Default to train if not provided
    filename = data['filename']
    boxes = data.get('boxes')
    
    label_dir = os.path.join(DATASET_ROOT, "labels", subset)
    os.makedirs(label_dir, exist_ok=True)
    
    txt_filename = os.path.splitext(filename)[0] + ".txt"
    txt_path = os.path.join(label_dir, txt_filename)
    
    if boxes:
        with open(txt_path, 'w') as f:
            for box in boxes:
                # box format expected: [class_id, x_center, y_center, w, h]
                # If class_id is missing (legacy), default to 0
                if len(box) == 5:
                    cls_id, x, y, w, h = box
                else:
                    cls_id, x, y, w, h = 0, box[0], box[1], box[2], box[3]
                    
                line = f"{int(cls_id)} {x:.6f} {y:.6f} {w:.6f} {h:.6f}\n"
                f.write(line)
        return jsonify({"status": "saved", "file": txt_filename})
    else:
        # Empty file for no object
        with open(txt_path, 'w') as f:
            pass
        return jsonify({"status": "skipped", "file": txt_filename})

@app.route('/api/check_existing/<subset>/<filename>')
def check_existing(subset, filename):
    label_dir = os.path.join(DATASET_ROOT, "labels", subset)
    txt_filename = os.path.splitext(filename)[0] + ".txt"
    txt_path = os.path.join(label_dir, txt_filename)
    
    exists = os.path.exists(txt_path)
    boxes = []
    if exists:
        with open(txt_path, 'r') as f:
            for line in f:
                content = line.strip()
                if not content:
                    continue
                parts = content.split()
                if len(parts) >= 5:
                    # Parse class_id + bbox
                    cls_id = int(parts[0])
                    bbox = [float(p) for p in parts[1:5]]
                    # Return [cls_id, x, y, w, h]
                    boxes.append([cls_id] + bbox)
    
    return jsonify({"exists": exists, "boxes": boxes})

if __name__ == '__main__':
    host = os.getenv("SERVER_HOST", "127.0.0.1")
    port = int(os.getenv("SERVER_PORT", "5000"))
    print("Starting Web Labeling Tool...")
    print(f"Open http://{host}:{port} in your browser")
    app.run(debug=True, host='0.0.0.0', port=port)
