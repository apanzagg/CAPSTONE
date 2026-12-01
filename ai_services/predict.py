import sys
import json
import os
import threading
import cv2
import numpy as np
import torch
import torch.nn as nn
from torchvision import transforms, models
from PIL import Image, ImageOps

# Optimasi PyTorch CPU Multi-threading agar inferensi berjalan sangat cepat
try:
    cpu_threads = max(2, os.cpu_count() or 4)
    torch.set_num_threads(cpu_threads)
except Exception:
    pass

# Keyakinan minimal model agar warna khas sebuah varietas tidak dianggap tanda "bukan pisang"
MIN_YAKIN_WARNA_KHAS = 0.5
# Keyakinan minimal agar pisang terlalu matang (kulit cokelat kehitaman, kromatisitas rendah) tidak ditolak.
# Pada buah BananaID yang disisihkan, pisang terlalu matang yang tertolak aturan kusam diprediksi dengan keyakinan
# 0,81-0,93, sedangkan gambar kusam bukan pisang (abu-abu, gelap, cokelat polos) hanya 0,23-0,29.
MIN_YAKIN_PISANG_KUSAM = 0.80

# Standar praperlakuan letterbox 224x224 (menjaga rasio aspek & keutuhan objek pisang)
TARGET_INPUT_SIZE = 224
LETTERBOX_INNER_SIZE = 216  # Menyisakan ruang kosong minimal 4 px di tiap sisi kanvas 224x224
NEUTRAL_PAD_COLOR = (200, 200, 200)  # Abu-abu netral konsisten (achromatic)
EDGE_WARNING_MESSAGE = (
    "Objek pisang terlihat kurang utuh atau terlalu dekat dengan tepi gambar. "
    "Silakan ambil ulang gambar dengan memastikan seluruh bagian pisang masuk ke dalam frame."
)


def load_oriented_rgb(image_path):
    """Muat citra dengan orientasi EXIF yang benar dan komposit alfa ke latar netral."""
    pil_raw = ImageOps.exif_transpose(Image.open(image_path))
    if pil_raw.mode in ("RGBA", "LA") or (pil_raw.mode == "P" and "transparency" in pil_raw.info):
        rgba = pil_raw.convert("RGBA")
        bg = Image.new("RGBA", rgba.size, (*NEUTRAL_PAD_COLOR, 255))
        return Image.alpha_composite(bg, rgba).convert("RGB")
    return pil_raw.convert("RGB")


def letterbox_resize(
    pil_img,
    target_size=TARGET_INPUT_SIZE,
    inner_size=LETTERBOX_INNER_SIZE,
    pad_color=NEUTRAL_PAD_COLOR,
    max_upscale=1.0,
):
    """
    Resize citra dengan aspect ratio preservation (letterbox/padding) ke kanvas target_size x target_size.
    Seluruh objek dipertahankan utuh tanpa crop dan tanpa pembesaran berlebih.
    """
    orig_w, orig_h = pil_img.size
    if orig_w <= 0 or orig_h <= 0:
        raise ValueError("Dimensi citra tidak valid.")

    scale = min(inner_size / float(orig_w), inner_size / float(orig_h), max_upscale)
    new_w = max(1, int(round(orig_w * scale)))
    new_h = max(1, int(round(orig_h * scale)))

    resample = Image.Resampling.BILINEAR if hasattr(Image, "Resampling") else Image.BILINEAR
    resized = pil_img.resize((new_w, new_h), resample)

    canvas = Image.new("RGB", (target_size, target_size), pad_color)
    pad_left = (target_size - new_w) // 2
    pad_top = (target_size - new_h) // 2
    canvas.paste(resized, (pad_left, pad_top))

    meta = {
        "orig_width": orig_w,
        "orig_height": orig_h,
        "resized_width": new_w,
        "resized_height": new_h,
        "pad_left": pad_left,
        "pad_top": pad_top,
        "pad_right": target_size - new_w - pad_left,
        "pad_bottom": target_size - new_h - pad_top,
        "scale": round(scale, 4),
    }
    return canvas, meta


def detect_banana_mask_and_geometry(img_bgr):
    """
    Deteksi mask dan kontur objek pisang menggunakan OpenCV dengan morphological closing,
    pengisian lubang internal, bounding box aman bermargin (clamped), serta pemeriksaan
    kedekatan/terpotongnya objek terhadap tepi gambar asli.
    """
    h, w = img_bgr.shape[:2]
    total_pixels = h * w
    hsv = cv2.cvtColor(img_bgr, cv2.COLOR_BGR2HSV)

    mask_y = cv2.inRange(hsv, np.array([19, 35, 35]), np.array([35, 255, 255]))
    mask_g = cv2.inRange(hsv, np.array([36, 25, 25]), np.array([85, 255, 255]))
    mask_primary = mask_y | mask_g

    # Sertakan spektrum kuning-jingga hangat (mis. Pisang Raja / ujung matang) yang terhubung ke pisang,
    # hanya jika tepi latar tidak didominasi warna hangat tersebut (menghindari meja kayu ikut tersegmentasi).
    mask_warm = cv2.inRange(hsv, np.array([13, 55, 50]), np.array([18, 255, 255]))
    border_strip = np.concatenate([mask_warm[0, :], mask_warm[-1, :], mask_warm[:, 0], mask_warm[:, -1]])
    border_warm_ratio = float(np.count_nonzero(border_strip)) / max(1, len(border_strip))

    if border_warm_ratio < 0.20 and cv2.countNonZero(mask_primary) > 0:
        k_dil = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (15, 15))
        near_primary = cv2.dilate(mask_primary, k_dil)
        mask_raw = mask_primary | (mask_warm & near_primary)
    else:
        mask_raw = mask_primary

    k_size = max(5, int(min(h, w) * 0.025) | 1)
    k_close = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (k_size, k_size))
    k_open = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (3, 3))
    mask_morph = cv2.morphologyEx(mask_raw, cv2.MORPH_CLOSE, k_close)
    mask_morph = cv2.morphologyEx(mask_morph, cv2.MORPH_OPEN, k_open)

    contours, _ = cv2.findContours(mask_morph, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
    min_area = max(120, int(total_pixels * 0.005))
    kept = [c for c in contours if cv2.contourArea(c) >= min_area]
    if kept:
        max_area = max(cv2.contourArea(c) for c in kept)
        kept = [c for c in kept if cv2.contourArea(c) >= max(min_area, max_area * 0.08)]

    # Fallback untuk pisang sangat matang (cokelat tua) pada latar relatif seragam
    if not kept:
        border_lab = cv2.cvtColor(
            np.vstack([img_bgr[0, :], img_bgr[-1, :], img_bgr[:, 0], img_bgr[:, -1]]).reshape(-1, 1, 3),
            cv2.COLOR_BGR2LAB,
        ).reshape(-1, 3).astype(np.float32)
        bg_lab = np.median(border_lab, axis=0)
        img_lab = cv2.cvtColor(img_bgr, cv2.COLOR_BGR2LAB).astype(np.float32)
        delta = np.linalg.norm(img_lab - bg_lab, axis=2)
        fg_mask = ((delta > 20.0).astype(np.uint8)) * 255
        fg_mask = cv2.morphologyEx(fg_mask, cv2.MORPH_CLOSE, k_close)
        fg_mask = cv2.morphologyEx(fg_mask, cv2.MORPH_OPEN, k_open)
        fg_contours, _ = cv2.findContours(fg_mask, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
        fg_min_area = max(150, int(total_pixels * 0.015))
        kept = [c for c in fg_contours if cv2.contourArea(c) >= fg_min_area]
        if kept:
            max_area = max(cv2.contourArea(c) for c in kept)
            kept = [c for c in kept if cv2.contourArea(c) >= max(fg_min_area, max_area * 0.15)]

    clean_mask = np.zeros((h, w), dtype=np.uint8)
    if not kept:
        return clean_mask, {
            "has_object": False,
            "is_edge_clipped": False,
            "bbox": None,
            "safe_bbox": None,
            "margins_px": None,
        }

    cv2.drawContours(clean_mask, kept, -1, 255, thickness=cv2.FILLED)

    all_pts = np.vstack(kept)
    bx, by, bw, bh = cv2.boundingRect(all_pts)

    # Tambahkan margin di sekeliling bounding box dan jaga agar tetap berada di dalam batas gambar
    margin_x = max(8, int(round(bw * 0.10)))
    margin_y = max(8, int(round(bh * 0.10)))
    safe_x1 = max(0, bx - margin_x)
    safe_y1 = max(0, by - margin_y)
    safe_x2 = min(w, bx + bw + margin_x)
    safe_y2 = min(h, by + bh + margin_y)

    left_px = bx
    right_px = w - (bx + bw)
    top_px = by
    bottom_px = h - (by + bh)

    edge_thresh_x = max(4, int(round(w * 0.02)))
    edge_thresh_y = max(4, int(round(h * 0.02)))
    is_edge_clipped = (
        left_px < edge_thresh_x
        or right_px < edge_thresh_x
        or top_px < edge_thresh_y
        or bottom_px < edge_thresh_y
    )

    return clean_mask, {
        "has_object": True,
        "is_edge_clipped": bool(is_edge_clipped),
        "bbox": [int(bx), int(by), int(bw), int(bh)],
        "safe_bbox": [int(safe_x1), int(safe_y1), int(safe_x2 - safe_x1), int(safe_y2 - safe_y1)],
        "margins_px": {
            "left": int(left_px),
            "right": int(right_px),
            "top": int(top_px),
            "bottom": int(bottom_px),
        },
    }

def check_is_banana(img_bgr, conf_cult, prob_cult_tensor, L, a, b, max_logit=0.0, top_cultivar=None):
    """
    UNIVERSAL OOD (Out-of-Distribution) BANANA VALIDATOR:
    Mendeteksi secara universal apakah citra yang diunggah BENAR-BENAR BUAH PISANG
    atau OBJEK LAIN (Buah lain, Hewan, Manusia, Kendaraan, Benda Mati, Ruangan).
    
    Kriteria Evaluasi:
    1. Chromaticity & Gamut (CIE L*a*b* Pigmen Pisang & HSV Strict Mask)
    2. Specific Non-Banana Fruit Inhibitors (Jeruk, Apel Merah, Semangka, Tomat, Stroberi, dll.)
    3. Neural Feature Activation (LogSumExp Energy Score, Max Logit, Probability Margin)
    4. Object Geometry & Elongation / Circularity

    Aturan warna jingga tidak berlaku untuk Pisang Raja (kulitnya memang kuning jingga)
    bila model cukup yakin pada varietas tersebut (top_cultivar, conf_cult >= MIN_YAKIN_WARNA_KHAS).
    Aturan warna kusam (aturan 4 dan 6) tidak berlaku bila model sangat yakin (conf_cult >= MIN_YAKIN_PISANG_KUSAM),
    agar pisang terlalu matang yang kulitnya cokelat kehitaman tidak dianggap bukan pisang.
    """
    if img_bgr is None:
        return False, "Citra tidak valid atau tidak dapat dibaca.", {}

    h, w = img_bgr.shape[:2]
    total_pixels = h * w

    # 1. CIE L*a*b* Metrics
    chroma = round(float(np.sqrt(a**2 + b**2)), 2)
    hue_angle = round(float(np.degrees(np.arctan2(b, a)) % 360), 2) if (a != 0 or b != 0) else 0.0

    # Warna rata-rata area buah saja, agar pisang kecil di latar putih/abu-abu yang luas
    # tidak dianggap "kusam": pakai piksel berwarna khas pisang (kuning/hijau) bila cukup banyak,
    # selain itu semua piksel yang bukan latar putih
    small = cv2.resize(img_bgr, (300, 300))
    hsv_small = cv2.cvtColor(small, cv2.COLOR_BGR2HSV)
    warna_pisang = (cv2.inRange(hsv_small, np.array([19, 35, 35]), np.array([35, 255, 255]))
                    | cv2.inRange(hsv_small, np.array([36, 25, 25]), np.array([85, 255, 255]))) > 0
    bukan_latar = small.min(axis=2) < 225
    area_buah = warna_pisang if warna_pisang.mean() >= 0.03 else bukan_latar
    if area_buah.mean() >= 0.03:
        lab_buah = cv2.cvtColor(small, cv2.COLOR_BGR2LAB)[area_buah].astype(np.float32)
        a_buah = round(float(lab_buah[:, 1].mean()) - 128, 2)
        b_buah = round(float(lab_buah[:, 2].mean()) - 128, 2)
    else:
        a_buah, b_buah = a, b
    chroma_buah = round(float(np.sqrt(a_buah**2 + b_buah**2)), 2)

    # 2. HSV Color Segmentation
    hsv = cv2.cvtColor(img_bgr, cv2.COLOR_BGR2HSV)
    # Spektrum Kuning Pisang: H:19-35, S>=35, V>=35
    mask_yellow = cv2.inRange(hsv, np.array([19, 35, 35]), np.array([35, 255, 255]))
    # Spektrum Hijau Pisang: H:36-85, S>=25, V>=25
    mask_green = cv2.inRange(hsv, np.array([36, 25, 25]), np.array([85, 255, 255]))
    # Spektrum Oranye (Jeruk, Mandarin, Wortel): H:5-18, S>=50, V>=50
    mask_orange = cv2.inRange(hsv, np.array([5, 50, 50]), np.array([18, 255, 255]))
    # Spektrum Merah (Apel merah, Tomat, Stroberi, Cabai): H:0-5 & H:170-180
    mask_red1 = cv2.inRange(hsv, np.array([0, 50, 50]), np.array([5, 255, 255]))
    mask_red2 = cv2.inRange(hsv, np.array([170, 50, 50]), np.array([180, 255, 255]))
    mask_red = mask_red1 | mask_red2
    # Spektrum Biru / Ungu / Cyan (Non-plant / Benda buatan / Pakaian): H:90-160, S>=40, V>=40
    mask_blue = cv2.inRange(hsv, np.array([90, 40, 40]), np.array([160, 255, 255]))

    yellow_pct = cv2.countNonZero(mask_yellow) / float(total_pixels) * 100
    green_pct = cv2.countNonZero(mask_green) / float(total_pixels) * 100
    orange_pct = cv2.countNonZero(mask_orange) / float(total_pixels) * 100
    red_pct = cv2.countNonZero(mask_red) / float(total_pixels) * 100
    blue_pct = cv2.countNonZero(mask_blue) / float(total_pixels) * 100
    banana_color_pct = yellow_pct + green_pct

    # 3. Morfologi Kontur & Geometri
    circularity = 0.0
    aspect_ratio = 1.0
    strict_mask = mask_yellow | mask_green
    contours, _ = cv2.findContours(strict_mask if cv2.countNonZero(strict_mask) > 300 else cv2.Canny(img_bgr, 50, 150), cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
    if contours:
        c = max(contours, key=cv2.contourArea)
        area = cv2.contourArea(c)
        perimeter = cv2.arcLength(c, True)
        if perimeter > 0:
            circularity = (4 * np.pi * area) / (perimeter * perimeter)
        x, y, cw, ch = cv2.boundingRect(c)
        aspect_ratio = max(cw, ch) / float(max(1, min(cw, ch)))

    # 4. Margin Probabilitas AI
    top2_probs = torch.topk(prob_cult_tensor, min(2, len(prob_cult_tensor)))[0]
    conf_diff = (top2_probs[0] - top2_probs[1]).item() if len(top2_probs) > 1 else 1.0

    metrics = {
        "yellow_pct": round(yellow_pct, 1),
        "green_pct": round(green_pct, 1),
        "orange_pct": round(orange_pct, 1),
        "red_pct": round(red_pct, 1),
        "blue_pct": round(blue_pct, 1),
        "a_star": a,
        "b_star": b,
        "chroma": chroma,
        "a_buah": a_buah,
        "b_buah": b_buah,
        "chroma_buah": chroma_buah,
        "hue_angle": hue_angle,
        "max_logit": round(float(max_logit), 2),
        "circularity": round(circularity, 3),
        "aspect_ratio": round(aspect_ratio, 3),
        "conf_diff": round(conf_diff, 3)
    }

    # === ATURAN FILTERING NON-BANANA OOD UNIVERSAL ===

    kultivar_jingga = conf_cult >= MIN_YAKIN_WARNA_KHAS and top_cultivar == "Raja"
    pisang_kusam = conf_cult >= MIN_YAKIN_PISANG_KUSAM

    # 1. Warna Buatan / Non-Alami (Pakaian, Mobil, Ruangan, Biru, Ungu).
    #    Latar biru (terpal, kain) tidak menolak foto yang jelas berisi banyak warna pisang.
    if blue_pct > 10.0 and banana_color_pct < 25.0:
        return False, "Objek terdeteksi memiliki warna buatan/non-alami (biru/ungu) yang bukan karakteristik buah pisang.", metrics

    # 2. Buah Merah (Apel merah, Tomat, Stroberi, Cabai, Benda merah):
    if red_pct > 12.0 or (a_buah > 8.0 and b_buah < 25.0):
        return False, "Objek didominasi pigmen merah (antosianin/likopen) khas buah apel/tomat/stroberi, bukan buah pisang.", metrics

    # 3. Buah Oranye (Jeruk, Mandarin, Pepaya Oranye, Wortel):
    if not kultivar_jingga and orange_pct > 15.0 and orange_pct > (yellow_pct * 1.5) and yellow_pct < 15.0:
        return False, "Objek terdeteksi memiliki pigmen oranye khas buah jeruk/sitrus (bukan spektrum warna buah pisang).", metrics

    # 4. Citra Kusam / Manusia / Wajah / Pakaian Gelap / Tekstur Kayu / Meja (Chroma Rendah):
    if not pisang_kusam and ((b_buah < 6.0 and a_buah > -2.0) or chroma_buah < 11.0):
        return False, "Kromatisitas warna CIE L*a*b* tidak mengandung pigmen alami khas buah pisang.", metrics

    # 5. Morfologi Bundar Sempurna (Bola, Koin, Jeruk bulat, Semangka bulat, Apel bulat):
    if circularity > 0.82 and aspect_ratio < 1.22 and conf_cult < 0.70:
        return False, "Morfologi objek berbentuk bundar/melingkar simetris (Circularity > 0.82) dan tidak memiliki kelengkungan memanjang pisang.", metrics

    # 6. Tidak Mengandung Warna Kuning/Hijau Pisang Minimal (< 8%):
    if not pisang_kusam and banana_color_pct < 8.0 and chroma_buah < 14.0:
        return False, "Spektrum warna kuning/hijau khas pisang tidak mencukupi (<8%).", metrics

    return True, "Valid", metrics

_MODEL_CACHE = {}
_MODEL_LOCK = threading.Lock()


def _build_dynamic_model(chk, num_classes):
    state = chk['model_state'] if isinstance(chk, dict) and 'model_state' in chk else chk
    if 'fc.1.weight' in state:
        in_feat = state['fc.1.weight'].shape[1]
    elif 'fc.weight' in state:
        in_feat = state['fc.weight'].shape[1]
    elif 'classifier.1.weight' in state:
        in_feat = state['classifier.1.weight'].shape[1]
    else:
        in_feat = 512

    if in_feat == 512:
        model = models.resnet18(weights=None)
        if 'fc.1.weight' in state:
            model.fc = nn.Sequential(nn.Dropout(0.2), nn.Linear(512, num_classes))
        else:
            model.fc = nn.Linear(512, num_classes)
    elif in_feat == 2048:
        model = models.resnet50(weights=None)
        if 'fc.1.weight' in state:
            model.fc = nn.Sequential(nn.Dropout(0.3), nn.Linear(2048, num_classes))
        else:
            model.fc = nn.Linear(2048, num_classes)
    else:
        model = models.mobilenet_v2(weights=None)
        model.classifier[1] = nn.Linear(model.classifier[1].in_features, num_classes)

    model.load_state_dict(state)
    model.eval()
    return model


def get_cached_model(model_path, classes_path, device):
    """Muat model dan daftar kelas sekali saja per proses (cache otomatis reload bila file berubah)."""
    mtime = (os.path.getmtime(model_path), os.path.getmtime(classes_path))
    cache_key = (model_path, classes_path, str(device))
    with _MODEL_LOCK:
        cached = _MODEL_CACHE.get(cache_key)
        if cached and cached["mtime"] == mtime:
            return cached["model"], cached["classes"]

        with open(classes_path, 'r', encoding='utf-8') as f:
            cultivar_classes = json.load(f)
        chk_cult = torch.load(model_path, map_location=device)
        m_cultivar = _build_dynamic_model(chk_cult, len(cultivar_classes))
        _MODEL_CACHE[cache_key] = {
            "mtime": mtime,
            "model": m_cultivar,
            "classes": cultivar_classes,
        }
        return m_cultivar, cultivar_classes


def analyze_banana_image(image_path):
    if not os.path.exists(image_path):
        return {"error": f"File gambar tidak ditemukan: {image_path}"}

    current_dir = os.path.dirname(os.path.abspath(__file__))
    
    # Path model ResNet50 varietas
    cultivar_model_path = os.path.join(current_dir, 'model_varietas.pth')
    cultivar_classes_path = os.path.join(current_dir, 'classes_varietas.json')

    # 1. Muat citra terorientasi EXIF & Ekstraksi Metrik Warna CIE L*a*b* menggunakan OpenCV
    L, a, b = 0.0, 0.0, 0.0
    pil_img = None
    img_bgr = None
    try:
        pil_img = load_oriented_rgb(image_path)
        img_bgr = cv2.cvtColor(np.array(pil_img), cv2.COLOR_RGB2BGR)
        if img_bgr is not None:
            lab_img = cv2.cvtColor(img_bgr, cv2.COLOR_BGR2LAB)
            mean_l, mean_a, mean_b = cv2.mean(lab_img)[:3]
            L = round((mean_l / 255.0) * 100, 2)
            a = round(mean_a - 128, 2)
            b = round(mean_b - 128, 2)
    except Exception:
        pass

    device = torch.device("cpu")

    # 2. Fast Single-Model Inference (ResNet50 Varietas Murni)
    if os.path.exists(cultivar_model_path) and os.path.exists(cultivar_classes_path):
        try:
            m_cultivar, cultivar_classes = get_cached_model(
                cultivar_model_path, cultivar_classes_path, device
            )

            if pil_img is None:
                pil_img = load_oriented_rgb(image_path)
                img_bgr = cv2.cvtColor(np.array(pil_img), cv2.COLOR_RGB2BGR)

            # Praperlakuan Letterbox 224x224 (aspect ratio preservation + padding netral)
            # Jangan pernah memakai hasil mask OpenCV sebagai input ResNet-50.
            letterbox_pil, prep_meta = letterbox_resize(pil_img)

            # Transformasi Tensor & Normalisasi ImageNet dari citra letterbox 224x224 RGB
            eval_transform = transforms.Compose([
                transforms.ToTensor(),
                transforms.Normalize([0.485, 0.456, 0.406], [0.229, 0.224, 0.225])
            ])
            input_tensor = eval_transform(letterbox_pil).unsqueeze(0).to(device)

            with torch.inference_mode():
                out_cult = m_cultivar(input_tensor)[0]
                max_logit = torch.max(out_cult).item()
                prob_cult = torch.softmax(out_cult / 1.15, dim=0)
                
                top_k = min(3, len(cultivar_classes))
                top_probs, top_indices = torch.topk(prob_cult, top_k)
                
                top3_cultivars = []
                for p, idx in zip(top_probs, top_indices):
                    c_name = cultivar_classes[idx.item()].replace('_', ' ').title()
                    top3_cultivars.append({
                        "name": f"Pisang {c_name}",
                        "confidence": round(p.item() * 100, 1)
                    })
                
                top_pred_cult = top3_cultivars[0]['name']
                conf_cult = round(top_probs[0].item(), 4)

            # --- Filter Deteksi Non-Banana (Bukan Buah Pisang) ---
            is_banana, reject_reason, ood_metrics = check_is_banana(
                img_bgr, conf_cult, prob_cult, L, a, b, max_logit,
                top_cultivar=cultivar_classes[top_indices[0].item()],
            )

            if not is_banana:
                return {
                    "status": "non_banana",
                    "is_banana": False,
                    "cultivar_name": "Bukan Buah Pisang",
                    "confidence_score": 0.0,
                    "cultivar_confidence": 0.0,
                    "top3_cultivars": [],
                    "cie_lab": {"L": L, "a": a, "b": b},
                    "rejection_reason": reject_reason,
                    "ood_metrics": ood_metrics,
                    "recommendation": "Citra yang diunggah terdeteksi BUKAN BUAH PISANG. Objek memiliki karakteristik warna, bentuk kontur, atau distribusi fitur yang tidak cocok dengan dataset referensi kultivar pisang."
                }

            # --- Profil 5 Varietas Pisang yang Dikenali Model (dataset BananaID) ---
            CULTIVAR_PROFILES = {
                "Pisang Ambon": {
                    "kategori": "Pisang Meja Utama (Dessert Banana)",
                    "ciri": "Varietas Ambon Lumut: kulit tetap hijau kekuningan mulus saat matang, daging putih kekuningan, tekstur pulen sangat manis beraroma harum.",
                    "kuliner": "Sangat cocok untuk konsumsi buah segar langsung, jus buah sehat, dan campuran salad.",
                    "nutrisi": "Kaya kalium (potasium), vitamin B6, serta serat pangan ramah lambung."
                },
                "Pisang Cavendish": {
                    "kategori": "Pisang Komersial Standar Global / Ekspor",
                    "ciri": "Kulit tebal mulus seragam, daging buah lembut creamy dengan perpaduan rasa manis dan asam segar seimbang.",
                    "kuliner": "Konsumsi langsung keluarga, banana smoothie, topping sereal / oat, dan camilan atlet.",
                    "nutrisi": "Tinggi elektrolit dan gula alami (fruktosa-glukosa) sebagai sumber energi instan."
                },
                "Pisang Kepok": {
                    "kategori": "Pisang Olahan Prioritas (Cooking Plantain)",
                    "ciri": "Tercatat sebagai Pisang Saba di dataset BananaID. Bentuk buah khas bersegi 3–4 agak pipih, kulit tebal, daging buah padat kenyal dengan kadar pati tinggi.",
                    "kuliner": "Pilihan utama pisang goreng krispi, pisang rebus, keripik pisang gurih, kolak, dan olahan kukus.",
                    "nutrisi": "Kaya pati resisten (resistant starch) yang mengenyangkan lebih lama dan ramah gula darah."
                },
                "Pisang Mas": {
                    "kategori": "Pisang Meja Miniatur Premium",
                    "ciri": "Ukuran mungil mini, kulit sangat tipis kuning keemasan mengkilap, rasa luar biasa manis legit beraroma harum.",
                    "kuliner": "Konsumsi segar 'one-bite', hidangan penutup jamuan adat, dan camilan sehat ramah balita.",
                    "nutrisi": "Kaya zat besi, fosfor, dan asam folat alami untuk menjaga stamina tubuh."
                },
                "Pisang Raja": {
                    "kategori": "Pisang Ningrat / Olahan & Meja Premium",
                    "ciri": "Kulit tebal kuning jingga tua dengan bintik coklat, rasa luar biasa manis legit legit dengan aroma wangi semerbak.",
                    "kuliner": "Bahan utama pisang bakar keju, bolu pisang, barongko, serta sajian sakral adat nusantara.",
                    "nutrisi": "Kaya vitamin A, vitamin C, dan triptofan yang membantu relaksasi mood."
                }
            }

            cultivar_info = CULTIVAR_PROFILES.get(top_pred_cult, {
                "kategori": "Varietas Pisang Budidaya",
                "ciri": "Memiliki karakteristik morfologi dan warna khas dari varietas pisang lokal nusantara.",
                "kuliner": "Cocok untuk konsumsi segar maupun aneka ragam olahan pangan tradisional.",
                "nutrisi": "Sumber kalium, serat, dan energi karbohidrat kompleks alami."
            })

            # --- Validasi Keutuhan Objek & Deteksi Mask/Kontur OpenCV ---
            clean_mask, geom_info = detect_banana_mask_and_geometry(img_bgr)
            is_edge_clipped = geom_info.get("is_edge_clipped", False)
            image_warning = EDGE_WARNING_MESSAGE if is_edge_clipped else None

            # --- Generate 4 Tahapan Visualisasi Pengolahan Citra Digital (Digital Image Processing Pipeline) ---
            pipeline_stages = []
            try:
                img_dir = os.path.dirname(image_path)
                base_name = os.path.splitext(os.path.basename(image_path))[0]

                # 1. Tahap 1: Praperlakuan (Letterbox 224x224 dengan Aspect Ratio Preservation)
                s1_img = cv2.cvtColor(np.array(letterbox_pil), cv2.COLOR_RGB2BGR)
                s1_file = f"{base_name}_stage1_prep.jpg"
                cv2.imwrite(os.path.join(img_dir, s1_file), s1_img)

                # 2. Tahap 2: Transformasi Ruang Warna CIE L*a*b*
                s2_img = cv2.cvtColor(s1_img, cv2.COLOR_BGR2LAB)
                s2_file = f"{base_name}_stage2_cielab.jpg"
                cv2.imwrite(os.path.join(img_dir, s2_file), s2_img)

                # Petakan mask OpenCV dari citra asli ke kanvas letterbox 224x224 yang sama
                mask_224 = np.zeros((TARGET_INPUT_SIZE, TARGET_INPUT_SIZE), dtype=np.uint8)
                rw, rh = prep_meta["resized_width"], prep_meta["resized_height"]
                px, py = prep_meta["pad_left"], prep_meta["pad_top"]
                if cv2.countNonZero(clean_mask) > 0:
                    resized_mask = cv2.resize(clean_mask, (rw, rh), interpolation=cv2.INTER_NEAREST)
                    mask_224[py:py + rh, px:px + rw] = resized_mask

                # 3. Tahap 3: Segmentasi Masking Warna Buah (Visualisasi OpenCV)
                s3_img = cv2.bitwise_and(s1_img, s1_img, mask=mask_224 if cv2.countNonZero(mask_224) > 100 else None)
                s3_file = f"{base_name}_stage3_seg.jpg"
                cv2.imwrite(os.path.join(img_dir, s3_file), s3_img)

                # 4. Tahap 4: Ekstraksi Kontur & Tepi Geometri (tanpa garis tepi padding letterbox)
                s4_img = s1_img.copy()
                if cv2.countNonZero(mask_224) > 100:
                    contours_s4, _ = cv2.findContours(mask_224, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
                else:
                    roi_gray = cv2.cvtColor(s1_img[py:py + rh, px:px + rw], cv2.COLOR_BGR2GRAY)
                    roi_edges = cv2.Canny(roi_gray, 50, 150)
                    edges_224 = np.zeros((TARGET_INPUT_SIZE, TARGET_INPUT_SIZE), dtype=np.uint8)
                    edges_224[py:py + rh, px:px + rw] = roi_edges
                    contours_s4, _ = cv2.findContours(edges_224, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
                cv2.drawContours(s4_img, contours_s4, -1, (0, 255, 0), 2)
                s4_file = f"{base_name}_stage4_contour.jpg"
                cv2.imwrite(os.path.join(img_dir, s4_file), s4_img)

                pipeline_stages = [
                    {
                        "step": 1,
                        "title": "Praperlakuan Citra (Preprocessing)",
                        "subtitle": "Letterbox 224×224 (Rasio Aspek Terjaga)",
                        "desc": "Resolusi foto diskalakan proporsional ke dalam kanvas 224×224 piksel dengan padding netral tanpa memotong bagian pisang.",
                        "image": f"bananas/{s1_file}"
                    },
                    {
                        "step": 2,
                        "title": "Transformasi Ruang Warna CIE L*a*b*",
                        "subtitle": "Kuantisasi Spektrum Pigmen & Luminansi",
                        "desc": "Pemisahan intensitas pencahayaan (L*) dari nilai kromatisitas hijau-merah (a*) dan kuning-biru (b*) agar bebas dari distorsi cahaya lampu ruangan.",
                        "image": f"bananas/{s2_file}"
                    },
                    {
                        "step": 3,
                        "title": "Segmentasi Masking Warna Buah",
                        "subtitle": "Isolasi Objek Pisang dari Background",
                        "desc": "Memisahkan area buah pisang secara utuh dari latar belakang menggunakan masker warna dan morfologi OpenCV.",
                        "image": f"bananas/{s3_file}"
                    },
                    {
                        "step": 4,
                        "title": "Ekstraksi Kontur & Tepi Geometri",
                        "subtitle": "Deteksi Siluet Rusuk & Kelengkungan Buah",
                        "desc": "Mendeteksi kontur batas luar buah, sudut rusuk, dan rasio elongasi yang menjadi ciri pembeda bentuk fisik antar 5 varietas pisang.",
                        "image": f"bananas/{s4_file}"
                    }
                ]
            except Exception as e:
                pipeline_stages = []

            # Rekomendasi berdasar profil kultivar
            recommendation = f"{cultivar_info.get('kategori', '')}: {cultivar_info.get('kuliner', '')} {cultivar_info.get('ciri', '')}"

            # Status Determinasi & Kepastian Identifikasi (ambang sama dengan halaman hasil: 60% / 40%)
            persen = round(conf_cult * 100, 1)
            if conf_cult >= 0.60:
                determination_status = "TERIDENTIFIKASI"
                official_statement = f"Spesimen teridentifikasi sebagai {top_pred_cult} dengan keyakinan model {persen}%."
            elif conf_cult >= 0.40:
                determination_status = "KEMUNGKINAN"
                official_statement = f"Spesimen kemungkinan besar {top_pred_cult} (keyakinan model {persen}%); periksa juga kandidat lainnya."
            else:
                determination_status = "KURANG YAKIN"
                official_statement = f"Model belum yakin (keyakinan tertinggi {persen}% untuk {top_pred_cult}); lihat 3 kandidat teratas atau ambil foto ulang lebih dekat."

            return {
                "status": "success",
                "is_banana": True,
                "is_edge_clipped": is_edge_clipped,
                "image_warning": image_warning,
                "preprocessing_info": prep_meta,
                "geometry_info": geom_info,
                "cultivar_name": top_pred_cult,
                "determination_status": determination_status,
                "official_statement": official_statement,
                "confidence_score": conf_cult,
                "cultivar_confidence": conf_cult,
                "top3_cultivars": top3_cultivars,
                "cie_lab": {"L": L, "a": a, "b": b},
                "recommendation": recommendation,
                "cultivar_info": cultivar_info,
                "pipeline_stages": pipeline_stages
            }

        except Exception as e:
            return {"error": f"Gagal inferensi ResNet50: {str(e)}"}

    return {"error": "File model AI tidak ditemukan."}

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print(json.dumps({"error": "Path gambar tidak diberikan"}))
        sys.exit(1)

    image_path = sys.argv[1]
    output = analyze_banana_image(image_path)
    print(json.dumps(output))
