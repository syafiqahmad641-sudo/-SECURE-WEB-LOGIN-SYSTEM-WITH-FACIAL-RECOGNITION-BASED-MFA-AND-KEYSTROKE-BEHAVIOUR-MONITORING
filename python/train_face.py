import cv2
import os
import numpy as np

# Resolve paths relative to this script — works on any OS / install location
BASE_DIR     = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
dataset_path = os.path.join(BASE_DIR, "dataset")
cascade_path = os.path.join(BASE_DIR, "cascade", "haarcascade_frontalface_default.xml")
trainer_path = os.path.join(BASE_DIR, "trainer", "trainer.yml")

face_detector = cv2.CascadeClassifier(cascade_path)

if face_detector.empty():
    print("ERROR: Cascade classifier not loaded from", cascade_path)
    exit(1)

faces = []
ids   = []

for user_id in os.listdir(dataset_path):

    user_folder = os.path.join(dataset_path, user_id)

    if not os.path.isdir(user_folder):
        continue

    for file in os.listdir(user_folder):

        img_path = os.path.join(user_folder, file)
        img      = cv2.imread(img_path)

        if img is None:
            continue

        gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)

        detected = face_detector.detectMultiScale(
            gray,
            scaleFactor=1.2,
            minNeighbors=6,
            minSize=(100, 100)
        )

        for (x, y, w, h) in detected:
            face = gray[y:y+h, x:x+w]
            face = cv2.resize(face, (200, 200))
            faces.append(face)
            ids.append(int(user_id))


if len(faces) == 0:
    print("ERROR: No faces found in dataset")
    exit(1)

recognizer = cv2.face.LBPHFaceRecognizer_create(
    radius=1,
    neighbors=8,
    grid_x=8,
    grid_y=8
)

recognizer.train(faces, np.array(ids))

# Ensure trainer directory exists
os.makedirs(os.path.dirname(trainer_path), exist_ok=True)

recognizer.save(trainer_path)

print("Training complete. Faces trained:", len(faces))
