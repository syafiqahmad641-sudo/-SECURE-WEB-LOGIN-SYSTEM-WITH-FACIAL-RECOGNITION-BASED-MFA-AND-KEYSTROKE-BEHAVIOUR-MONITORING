import cv2
import sys
import os

# =========================
# INPUT
# =========================

user_folder = sys.argv[1]
captured_image = sys.argv[2]

THRESHOLD = 20  # adjust if needed

# =========================
# VALIDATION
# =========================

if not os.path.exists(user_folder):
    print("NO_MATCH")
    exit()

captured = cv2.imread(captured_image, 0)

if captured is None:
    print("NO_MATCH")
    exit()

# normalize + resize
captured = cv2.resize(captured, (200, 200))
captured = cv2.equalizeHist(captured)

best_score = float("inf")

# =========================
# COMPARE WITH DATASET
# =========================

for file in os.listdir(user_folder):

    if not file.lower().endswith(('.png', '.jpg', '.jpeg')):
        continue

    path = os.path.join(user_folder, file)

    ref = cv2.imread(path, 0)

    if ref is None:
        continue

    ref = cv2.resize(ref, (200, 200))
    ref = cv2.equalizeHist(ref)

    diff = cv2.absdiff(ref, captured)
    score = diff.mean()

    if score < best_score:
        best_score = score

# =========================
# RESULT
# =========================

# print for debugging (optional)
# print("Score:", best_score)

if best_score < THRESHOLD:
    print("MATCH")
else:
    print("NO_MATCH")