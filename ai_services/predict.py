import sys
import json
import os
import cv2
import numpy as np
import torch
import torch.nn as nn
from torchvision import transforms, models
from PIL import Image

# Optimasi PyTorch CPU Multi-threading agar inferensi berjalan sangat cepat
try:
    cpu_threads = max(2, os.cpu_count() or 4)
    torch.set_num_threads(cpu_threads)
except Exception:
    pass

def check_is_banana(img_bgr, conf_cult, prob_cult_tensor, L, a, b, max_logit=0.0):
    """
    UNIVERSAL OOD (Out-of-Distribution) BANANA VALIDATOR:
    Mendeteksi secara universal apakah citra yang diunggah BENAR-BENAR BUAH PISANG
    atau OBJEK LAIN (Buah lain, Hewan, Manusia, Kendaraan, Benda Mati, Ruangan).
    
    Kriteria Evaluasi:
    1. Chromaticity & Gamut (CIE L*a*b* Pigmen Pisang & HSV Strict Mask)
    2. Specific Non-Banana Fruit Inhibitors (Jeruk, Apel Merah, Semangka, Tomat, Stroberi, dll.)
    3. Neural Feature Activation (LogSumExp Energy Score, Max Logit, Probability Margin)
    4. Object Geometry & Elongation / Circularity
    """
    if img_bgr is None:
        return False, "Citra tidak valid atau tidak dapat dibaca.", {}

    h, w = img_bgr.shape[:2]
    total_pixels = h * w

    # 1. CIE L*a*b* Metrics
    chroma = round(float(np.sqrt(a**2 + b**2)), 2)
    hue_angle = round(float(np.degrees(np.arctan2(b, a)) % 360), 2) if (a != 0 or b != 0) else 0.0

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
        "hue_angle": hue_angle,
        "max_logit": round(float(max_logit), 2),
        "circularity": round(circularity, 3),
        "aspect_ratio": round(aspect_ratio, 3),
        "conf_diff": round(conf_diff, 3)
    }

    # === ATURAN FILTERING NON-BANANA OOD UNIVERSAL ===

    # 1. Warna Buatan / Non-Alami (Pakaian, Mobil, Ruangan, Biru, Ungu):
    if blue_pct > 10.0:
        return False, "Objek terdeteksi memiliki warna buatan/non-alami (biru/ungu) yang bukan karakteristik buah pisang.", metrics

    # 2. Buah Merah (Apel merah, Tomat, Stroberi, Cabai, Benda merah):
    if red_pct > 12.0 or (a > 8.0 and b < 25.0):
        return False, "Objek didominasi pigmen merah (antosianin/likopen) khas buah apel/tomat/stroberi, bukan buah pisang.", metrics

    # 3. Buah Oranye (Jeruk, Mandarin, Pepaya Oranye, Wortel):
    if orange_pct > 15.0 and orange_pct > (yellow_pct * 1.5) and yellow_pct < 15.0:
        return False, "Objek terdeteksi memiliki pigmen oranye khas buah jeruk/sitrus (bukan spektrum warna buah pisang).", metrics

    # 4. Citra Kusam / Manusia / Wajah / Pakaian Gelap / Tekstur Kayu / Meja (Chroma Rendah):
    if (b < 6.0 and a > -2.0) or chroma < 11.0:
        return False, "Kromatisitas warna CIE L*a*b* tidak mengandung pigmen alami khas buah pisang.", metrics

    # 5. Morfologi Bundar Sempurna (Bola, Koin, Jeruk bulat, Semangka bulat, Apel bulat):
    if circularity > 0.82 and aspect_ratio < 1.22 and conf_cult < 0.70:
        return False, "Morfologi objek berbentuk bundar/melingkar simetris (Circularity > 0.82) dan tidak memiliki kelengkungan memanjang pisang.", metrics

    # 6. Tidak Mengandung Warna Kuning/Hijau Pisang Minimal (< 12%):
    if banana_color_pct < 12.0:
        return False, "Spektrum warna kuning/hijau khas pisang tidak mencukupi (<12%).", metrics

    # 7. ResNet50 Neural Activation Check (Max Logit & Confidence Filter):
    if max_logit < 1.50 and conf_cult < 0.55:
        return False, "Fitur bentuk dan tekstur visual citra tidak cocok dengan dataset 12 varietas pisang.", metrics

    return True, "Valid", metrics

def analyze_banana_image(image_path):
    if not os.path.exists(image_path):
        return {"error": f"File gambar tidak ditemukan: {image_path}"}

    current_dir = os.path.dirname(os.path.abspath(__file__))
    
    # Path Model ResNet50 Varietas & Kematangan
    cultivar_model_path = os.path.join(current_dir, 'model_varietas.pth')
    cultivar_classes_path = os.path.join(current_dir, 'classes_varietas.json')
    ripeness_model_path = os.path.join(current_dir, 'model_kematangan.pth')
    ripeness_classes_path = os.path.join(current_dir, 'classes_kematangan.json')

    # 1. Ekstraksi Metrik Warna CIE L*a*b* menggunakan OpenCV
    L, a, b = 0.0, 0.0, 0.0
    img_bgr = None
    try:
        img_bgr = cv2.imread(image_path)
        if img_bgr is not None:
            img_resized = cv2.resize(img_bgr, (300, 300))
            lab_img = cv2.cvtColor(img_resized, cv2.COLOR_BGR2LAB)
            mean_l, mean_a, mean_b = cv2.mean(lab_img)[:3]
            L = round((mean_l / 255.0) * 100, 2)
            a = round(mean_a - 128, 2)
            b = round(mean_b - 128, 2)
    except Exception:
        pass

    device = torch.device("cpu")

    # 2. Dual-Model Inference (ResNet50 / MobileNetV2 Universal Loader)
    if (os.path.exists(cultivar_model_path) and os.path.exists(cultivar_classes_path) and
        os.path.exists(ripeness_model_path) and os.path.exists(ripeness_classes_path)):
        try:
            with open(cultivar_classes_path, 'r') as f:
                cultivar_classes = json.load(f)
            with open(ripeness_classes_path, 'r') as f:
                ripeness_classes = json.load(f)

            pil_img = Image.open(image_path).convert('RGB')

            def load_dynamic_model(chk, num_classes):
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

            # Multi-Scale Test-Time Augmentation (TTA)
            tta_transforms = [
                transforms.Compose([
                    transforms.Resize((224, 224)),
                    transforms.ToTensor(),
                    transforms.Normalize([0.485, 0.456, 0.406], [0.229, 0.224, 0.225])
                ]),
                transforms.Compose([
                    transforms.Resize((224, 224)),
                    transforms.RandomHorizontalFlip(p=1.0),
                    transforms.ToTensor(),
                    transforms.Normalize([0.485, 0.456, 0.406], [0.229, 0.224, 0.225])
                ]),
                transforms.Compose([
                    transforms.Resize((256, 256)),
                    transforms.CenterCrop(224),
                    transforms.ToTensor(),
                    transforms.Normalize([0.485, 0.456, 0.406], [0.229, 0.224, 0.225])
                ])
            ]

            tta_tensors = torch.stack([t(pil_img) for t in tta_transforms]).to(device)

            # --- Model 1: Varietas ---
            chk_cult = torch.load(cultivar_model_path, map_location=device)
            m_cultivar = load_dynamic_model(chk_cult, len(cultivar_classes))

            with torch.inference_mode():
                out_cult_batch = m_cultivar(tta_tensors)
                max_logit = torch.max(out_cult_batch).item()
                prob_cult_batch = torch.softmax(out_cult_batch / 1.15, dim=1)
                prob_cult = torch.mean(prob_cult_batch, dim=0)
                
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
            is_banana, reject_reason, ood_metrics = check_is_banana(img_bgr, conf_cult, prob_cult, L, a, b, max_logit)

            if not is_banana:
                return {
                    "status": "non_banana",
                    "is_banana": False,
                    "cultivar_name": "Bukan Buah Pisang",
                    "ripeness_stage": 0,
                    "ripeness_name": "Tidak Teridentifikasi",
                    "confidence_score": 0.0,
                    "cultivar_confidence": 0.0,
                    "ripeness_confidence": 0.0,
                    "top3_cultivars": [],
                    "cie_lab": {"L": L, "a": a, "b": b},
                    "rejection_reason": reject_reason,
                    "ood_metrics": ood_metrics,
                    "recommendation": "Citra yang diunggah terdeteksi BUKAN BUAH PISANG. Objek memiliki karakteristik warna, bentuk kontur, atau distribusi fitur yang tidak cocok dengan dataset referensi kultivar pisang."
                }

            # --- Model 2: Kematangan (Hanya dijalankan jika terbukti buah pisang) ---
            chk_rip = torch.load(ripeness_model_path, map_location=device)
            m_ripeness = load_dynamic_model(chk_rip, len(ripeness_classes))

            with torch.inference_mode():
                out_rip_batch = m_ripeness(tta_tensors)
                prob_rip_batch = torch.softmax(out_rip_batch, dim=1)
                prob_rip = torch.mean(prob_rip_batch, dim=0)
                top_prob_rip, top_idx_rip = torch.max(prob_rip, dim=0)
                pred_ripeness = ripeness_classes[top_idx_rip.item()]
                conf_rip = round(top_prob_rip.item(), 4)

            overall_confidence = round((conf_cult + conf_rip) / 2.0, 4)

            # Mapping kematangan ke stage numerik & deskripsi logistik
            rip_lower = pred_ripeness.lower()
            if "mentah" in rip_lower and "setengah" not in rip_lower:
                stage = 1
                recommendation = "Fase Matang Hijau (Mature-Green): Tahan simpan 2-3 minggu pada suhu 13°C-15°C. Sangat ideal untuk logistik pengiriman jarak jauh/ekspor."
            elif "setengah" in rip_lower:
                stage = 3
                recommendation = "Fase Transisi Pematangan: Siap didistribusikan ke pasar lokal atau agen grosir. Daya simpan 5-7 hari pada suhu ruang."
            elif "terlalu" in rip_lower or "kelewat" in rip_lower:
                stage = 7
                recommendation = "Fase Senesens (Terlalu Matang): Kandungan gula puncak, tekstur lembut. Disarankan segera dikonsumsi langsung atau diolah jadi olahan pangan (kue/keripik)."
            else:
                stage = 5
                recommendation = "Kematangan Konsumsi Optimal: Aroma harum, tekstur dan kemanisan prima. Siap dipajang di etalase ritel atau dikonsumsi dalam 1-3 hari."

            return {
                "status": "success",
                "is_banana": True,
                "cultivar_name": top_pred_cult,
                "ripeness_stage": stage,
                "ripeness_name": pred_ripeness,
                "confidence_score": overall_confidence,
                "cultivar_confidence": conf_cult,
                "ripeness_confidence": conf_rip,
                "top3_cultivars": top3_cultivars,
                "cie_lab": {"L": L, "a": a, "b": b},
                "recommendation": recommendation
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
