from typing import Optional

import numpy as np
import cv2

try:
    import easyocr
    _ocr_reader = easyocr.Reader(["en"], gpu=False)
except Exception:
    easyocr = None
    _ocr_reader = None


def extract_text(file_storage, tesseract_path: Optional[str] = None, lang: str = "eng"):
    if _ocr_reader is None:
        return {"text": "", "warning": "EasyOCR not available. Install easyocr to enable OCR."}
    file_bytes = file_storage.read()
    arr = np.frombuffer(file_bytes, np.uint8)
    image = cv2.imdecode(arr, cv2.IMREAD_COLOR)
    if image is None:
        return {"text": "", "warning": "Failed to decode image for OCR."}
    result = _ocr_reader.readtext(image)
    texts = []
    for item in result:
        if len(item) < 2:
            continue
        text = item[1]
        if not text or text.strip() == "":
            continue
        texts.append(text)
    return {"text": " ".join(texts)}
