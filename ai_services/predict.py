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
    # Transformasi Melihat Keseluruhan Objek Pisang (Full Context)
    transform = transforms.Compose([
        transforms.Resize((224, 224)),
        transforms.ToTensor(),
        transforms.Normalize(mean=[0.485, 0.456, 0.406], std=[0.229, 0.224, 0.225])
    ])

    # 2. Dual-Model Inference (ResNet50 / MobileNetV2 Universal Loader)
    if (os.path.exists(cultivar_model_path) and os.path.exists(cultivar_classes_path) and
        os.path.exists(ripeness_model_path) and os.path.exists(ripeness_classes_path)):
        try:
            with open(cultivar_classes_path, 'r') as f:
                cultivar_classes = json.load(f)
            with open(ripeness_classes_path, 'r') as f:
                ripeness_classes = json.load(f)

            pil_img = Image.open(image_path).convert('RGB')
            input_tensor = transform(pil_img).unsqueeze(0).to(device)

            def load_dynamic_model(chk, num_classes):
                state = chk['model_state'] if isinstance(chk, dict) and 'model_state' in chk else chk
                # Deteksi arsitektur dari bobot fc / classifier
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

            # 2. Multi-Scale Test-Time Augmentation (TTA) untuk Akurasi Maksimal Model 3
            # Menguji gambar dari beberapa sudut & skala agar kebal terhadap background meja/telenan
            tta_transforms = [
                # 1. Full Image Resize
                transforms.Compose([
                    transforms.Resize((224, 224)),
                    transforms.ToTensor(),
                    transforms.Normalize([0.485, 0.456, 0.406], [0.229, 0.224, 0.225])
                ]),
                # 2. Horizontal Flip
                transforms.Compose([
                    transforms.Resize((224, 224)),
                    transforms.RandomHorizontalFlip(p=1.0),
                    transforms.ToTensor(),
                    transforms.Normalize([0.485, 0.456, 0.406], [0.229, 0.224, 0.225])
                ]),
                # 3. Focus Center Crop
                transforms.Compose([
                    transforms.Resize((256, 256)),
                    transforms.CenterCrop(224),
                    transforms.ToTensor(),
                    transforms.Normalize([0.485, 0.456, 0.406], [0.229, 0.224, 0.225])
                ])
            ]

            tta_tensors = torch.stack([t(pil_img) for t in tta_transforms]).to(device)

            # --- Model 1: Varietas (TTA Ensemble) ---
            chk_cult = torch.load(cultivar_model_path, map_location=device)
            m_cultivar = load_dynamic_model(chk_cult, len(cultivar_classes))

            with torch.inference_mode():
                out_cult_batch = m_cultivar(tta_tensors)
                # Temperature Scaling = 1.15 untuk meratakan noise
                prob_cult_batch = torch.softmax(out_cult_batch / 1.15, dim=1)
                # Rata-rata probabilitas dari seluruh TTA
                prob_cult = torch.mean(prob_cult_batch, dim=0)
                
                # Top-3 Prediksi Varietas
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

            # --- Model 2: Kematangan (TTA Ensemble) ---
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
