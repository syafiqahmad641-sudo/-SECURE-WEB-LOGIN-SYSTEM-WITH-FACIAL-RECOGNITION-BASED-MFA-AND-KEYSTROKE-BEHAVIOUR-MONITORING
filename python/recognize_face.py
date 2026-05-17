"""
recognize_face.py  <expected_id>  <image_path>

Reads a JPEG/PNG file captured by the browser, runs LBPH face recognition,
and prints RESULT=OK or RESULT=FAIL to stdout.
"""

import cv2
import sys
import os

BASE_DIR     = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
trainer_path = os.path.join(BASE_DIR, "trainer", "trainer.yml")
cascade_path = os.path.join(BASE_DIR, "cascade", "haarcascade_frontalface_default.xml")

# ── argument check ────────────────────────────────────────────────────────────
if len(sys.argv) < 3:
    print("RESULT=FAIL")
    sys.exit(1)

try:
    expected_id = int(sys.argv[1])
    image_path  = sys.argv[2]
except (ValueError, IndexError):
    print("RESULT=FAIL")
    sys.exit(1)

# ── file checks ───────────────────────────────────────────────────────────────
if not os.path.exists(trainer_path):
    print("ERROR: trainer.yml not found")
    print("RESULT=FAIL")
    sys.exit(1)

if not os.path.exists(cascade_path):
    print("ERROR: haarcascade xml not found")
    print("RESULT=FAIL")
    sys.exit(1)

if not os.path.exists(image_path):
    print("ERROR: image file not found:", image_path)
    print("RESULT=FAIL")
    sys.exit(1)

# ── load model ────────────────────────────────────────────────────────────────
recognizer = cv2.face.LBPHFaceRecognizer_create()
recognizer.read(trainer_path)

faceCascade = cv2.CascadeClassifier(cascade_path)

# ── read image ────────────────────────────────────────────────────────────────
img = cv2.imread(image_path)
if img is None:
    print("ERROR: could not decode image")
    print("RESULT=FAIL")
    sys.exit(1)

gray  = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
faces = faceCascade.detectMultiScale(
    gray,
    scaleFactor=1.05,
    minNeighbors=5,
    minSize=(100, 100)
)

if len(faces) == 0:
    print("ERROR: no face detected in frame")
    print("RESULT=FAIL")
    sys.exit(0)

# =========================
# BLOCK MULTIPLE FACES
# =========================

if len(faces) > 1:
    print("ERROR: multiple faces detected")
    print("RESULT=FAIL")
    sys.exit(0)

# ── recognition ───────────────────────────────────────────────────────────────
ACCEPT_THRESHOLD = 55   # lower = stricter. LBPH: 0 is perfect, >100 is bad match

best_id         = None
best_confidence = 999.0

for (x, y, w, h) in faces:
    face_img = gray[y:y+h, x:x+w]
    face_img = cv2.resize(face_img, (200, 200))

    detected_id, confidence = recognizer.predict(face_img)

    print(f"Detected ID: {detected_id}  Confidence: {round(confidence, 2)}")

    if confidence < best_confidence:
        best_confidence = confidence
        best_id         = detected_id

print(f"Best match — ID: {best_id}  Confidence: {round(best_confidence, 2)}  Threshold: {ACCEPT_THRESHOLD}")

if best_id is not None and int(best_id) == int(expected_id) and best_confidence < ACCEPT_THRESHOLD:
    print("RESULT=OK")
else:
    print("RESULT=FAIL")
