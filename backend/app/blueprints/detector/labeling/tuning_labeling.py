from flask import Flask, render_template, request, jsonify, send_from_directory
import glob
import os

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
TEMPLATES_DIR = os.path.join(BASE_DIR, "..", "templates")
DATASET_ROOT = os.path.join(BASE_DIR, "..", "datasets", "detector")

app = Flask(__name__, template_folder=TEMPLATES_DIR)

VALID_SUBSETS = {"train", "val"}
IMAGE_GLOBS = ("*.jpg", "*.jpeg", "*.png", "*.bmp")


def _subset_paths(subset: str):
    img_dir = os.path.join(DATASET_ROOT, "images", subset)
    label_dir = os.path.join(DATASET_ROOT, "labels", subset)
    return img_dir, label_dir


def _list_unlabeled_images(subset: str):
    if subset not in VALID_SUBSETS:
        return []

    img_dir, label_dir = _subset_paths(subset)
    if not os.path.exists(img_dir):
        return []

    files = []
    for pattern in IMAGE_GLOBS:
        files.extend(glob.glob(os.path.join(img_dir, pattern)))

    unlabeled = []
    for path in files:
        filename = os.path.basename(path)
        label_name = os.path.splitext(filename)[0] + ".txt"
        label_path = os.path.join(label_dir, label_name)
        if not os.path.exists(label_path):
            unlabeled.append(filename)

    unlabeled.sort()
    return unlabeled


@app.route("/")
def index():
    return render_template("labeling.html")


@app.route("/api/images/<subset>")
def api_images(subset):
    images = _list_unlabeled_images(subset)
    return jsonify(images)


@app.route("/images/<subset>/<filename>")
def serve_image(subset, filename):
    if subset not in VALID_SUBSETS:
        return jsonify({"error": "Invalid subset"}), 400
    img_dir, _ = _subset_paths(subset)
    return send_from_directory(img_dir, filename)


@app.route("/api/save", methods=["POST"])
def save_label():
    data = request.json or {}
    subset = data.get("subset", "train")
    filename = data.get("filename")
    boxes = data.get("boxes")

    if subset not in VALID_SUBSETS:
        return jsonify({"error": "Invalid subset"}), 400
    if not filename:
        return jsonify({"error": "Missing filename"}), 400

    _, label_dir = _subset_paths(subset)
    os.makedirs(label_dir, exist_ok=True)

    txt_filename = os.path.splitext(filename)[0] + ".txt"
    txt_path = os.path.join(label_dir, txt_filename)

    if boxes:
        with open(txt_path, "w", encoding="utf-8") as f:
            for box in boxes:
                if len(box) == 5:
                    cls_id, x, y, w, h = box
                else:
                    cls_id, x, y, w, h = 0, box[0], box[1], box[2], box[3]
                line = f"{int(cls_id)} {x:.6f} {y:.6f} {w:.6f} {h:.6f}\n"
                f.write(line)
        return jsonify({"status": "saved", "file": txt_filename})

    with open(txt_path, "w", encoding="utf-8") as f:
        pass
    return jsonify({"status": "skipped", "file": txt_filename})


@app.route("/api/check_existing/<subset>/<filename>")
def check_existing(subset, filename):
    if subset not in VALID_SUBSETS:
        return jsonify({"error": "Invalid subset"}), 400

    _, label_dir = _subset_paths(subset)
    txt_filename = os.path.splitext(filename)[0] + ".txt"
    txt_path = os.path.join(label_dir, txt_filename)

    exists = os.path.exists(txt_path)
    boxes = []
    if exists:
        with open(txt_path, "r", encoding="utf-8") as f:
            for line in f:
                content = line.strip()
                if not content:
                    continue
                parts = content.split()
                if len(parts) >= 5:
                    cls_id = int(parts[0])
                    bbox = [float(p) for p in parts[1:5]]
                    boxes.append([cls_id] + bbox)

    return jsonify({"exists": exists, "boxes": boxes})


if __name__ == "__main__":
    host = os.getenv("SERVER_HOST", "127.0.0.1")
    port = int(os.getenv("SERVER_PORT", "5000"))
    print("Starting Tuning Labeling Tool...")
    print(f"Open http://{host}:{port} in your browser")
    app.run(debug=True, host="0.0.0.0", port=port)
