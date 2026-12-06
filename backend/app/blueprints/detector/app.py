from flask import Flask, request, jsonify
from cv_module import detect_dry_seal, detect_stamp
import os

app = Flask(__name__)

@app.route('/detect', methods=['POST'])
def detect():
    """
    Endpoint to detect official authentication mark on a document.
    Expects 'file' upload or JSON with 'image_path'.
    """
    temp_dir = 'temp_uploads'
    os.makedirs(temp_dir, exist_ok=True)

    if 'file' in request.files:
        file = request.files['file']
        if file.filename == '':
            return jsonify({"error": "No selected file"}), 400
            
        temp_path = os.path.join(temp_dir, file.filename)
        file.save(temp_path)
        
        try:
            image = cv2.imread(temp_path)
            if image is None:
                return jsonify({"error": "Failed to read image"}), 400
            
            # Detect dry seals and stamps separately
            dry_seals = detect_dry_seal(image)
            stamps = detect_stamp(image)
            
            # Combine detections
            detections = dry_seals + stamps
            
            result = {
                "official_mark_detected": len(detections) > 0,
                "detections": detections,
                "details": {
                    "dry_seals": len(dry_seals),
                    "stamps": len(stamps)
                }
            }
            return jsonify(result)
        finally:
            # Clean up temp file if needed, or keep for debugging
            # os.remove(temp_path)
            pass
            
    data = request.get_json(silent=True)
    if data and 'image_path' in data:
        if not os.path.exists(data['image_path']):
            return jsonify({"error": "Image path does not exist"}), 400
        image = cv2.imread(data['image_path'])
        if image is None:
            return jsonify({"error": "Failed to read image"}), 400
            
        # Detect dry seals and stamps separately
        dry_seals = detect_dry_seal(image)
        stamps = detect_stamp(image)
        
        # Combine detections
        detections = dry_seals + stamps
        
        result = {
            "official_mark_detected": len(detections) > 0,
            "detections": detections,
            "details": {
                "dry_seals": len(dry_seals),
                "stamps": len(stamps)
            }
        }
        return jsonify(result)
        
    return jsonify({"error": "No file or image_path provided"}), 400

if __name__ == '__main__':
    host = os.getenv("SERVER_HOST", "127.0.0.1")
    port = int(os.getenv("SERVER_PORT", "5000"))
    print("Starting Flask app for Official Mark Detection...")
    print(f"Running on http://{host}:{port}")
    app.run(debug=True, host='0.0.0.0', port=port)
