@extends('layouts.app')

@section('title', 'Klasifikasi Varietas Pisang - Banana Classification')

@section('content')
<section class="field-hero" aria-labelledby="field-title">
    <div class="field-intro">
        <h1 id="field-title">Klasifikasi <em>Varietas Pisang</em></h1>
        <p>Kenali Ambon, Cavendish, Kepok, Mas, atau Raja dari foto. Model ResNet-50 membandingkan sampel dengan lima varietas pada dataset BananaID.</p>
        <div class="field-actions">
            <a class="field-primary" href="#workbenchSection">Uji Spesimen Sekarang <span aria-hidden="true">↓</span></a>
            <button type="button" class="field-secondary" onclick="openCatalogModal()">Lihat 5 Varietas</button>
        </div>
    </div>
    <figure class="specimen">
        <div class="specimen-photo">
            <img src="{{ asset('images/bananaid/cavendish.webp') }}" width="384" height="171" alt="Pisang Cavendish matang, tampak samping">
        </div>
        <figcaption><strong>Pisang Cavendish</strong><span>BananaID · Tampak kanan</span></figcaption>
    </figure>
</section>

<section id="workbenchSection" class="field-bench">
    <div class="work-card bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-10 space-y-6">
        <div class="work-title"><h2>Uji sampel</h2><p>Gunakan foto satu buah pisang dengan latar polos dan pencahayaan merata.</p></div>

        <!-- Pesan kesalahan unggah (validasi server atau pemeriksaan di peramban) -->
        <div id="uploadError" role="alert" class="{{ $errors->has('image') ? '' : 'hidden' }} rounded-2xl bg-rose-50 border border-rose-200 p-4 shadow-sm flex items-start gap-3 text-rose-900">
            <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <div class="text-xs sm:text-sm">
                <strong class="font-bold">Foto belum bisa diproses:</strong>
                <span id="uploadErrorText">{{ $errors->first('image') }}</span>
            </div>
        </div>

        <!-- Segmented Tab Control (macOS / iOS style) -->
        <div class="flex p-1.5 rounded-2xl bg-slate-100/80 max-w-md mx-auto text-xs font-bold">
            <button type="button" id="tabUploadBtn" onclick="switchInputMode('upload')" 
                    class="flex-1 flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-white text-slate-900 shadow-sm transition-all">
                <svg class="w-4 h-4 text-skybrand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
                <span>Unggah Foto / Galeri</span>
            </button>
            <button type="button" id="tabCameraBtn" onclick="switchInputMode('camera')" 
                    class="flex-1 flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl text-slate-500 hover:text-slate-800 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                <span>Kamera Langsung</span>
            </button>
        </div>

        <form id="classifyForm" action="{{ route('classify') }}" method="POST" enctype="multipart/form-data" onsubmit="return handleFormSubmit(event)" class="space-y-6">
            @csrf

            <!-- Hidden File Input -->
            {{-- Tanpa atribut required: input ini tersembunyi, jadi validasi bawaan peramban akan memblokir
                 pengiriman tanpa pesan yang terlihat. Pemeriksaan dilakukan oleh handleFormSubmit(). --}}
            <input type="file" id="imageInput" name="image" accept="image/jpeg,image/png,image/jpg,image/webp" class="hidden" onchange="handleFileSelect(event)">

            <!-- Mode 1: Drag & Drop Area -->
            <div id="uploadContainer">
                <aside id="uploadPhotoGuide" class="photo-guide-box" aria-label="Tips Pengambilan Gambar Pisang">
                    <div class="photo-guide-head">
                        <span class="photo-guide-icon" aria-hidden="true">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <div>
                            <h3 class="photo-guide-title">Tips Pengambilan Gambar Pisang</h3>
                            <p class="photo-guide-lead">Gunakan background polos dan pencahayaan cukup agar deteksi serta warna pisang terbaca optimal.</p>
                        </div>
                    </div>
                    <ul class="photo-guide-list">
                        <li>Background polos (putih, abu-abu, atau netral).</li>
                        <li>Cahaya cukup, tanpa bayangan gelap.</li>
                        <li>Seluruh bagian pisang masuk ke dalam gambar.</li>
                        <li>Objek jelas, tidak tertutup benda lain.</li>
                    </ul>
                </aside>

                <div id="dropzone" 
                     onclick="document.getElementById('imageInput').click()"
                     ondragover="handleDragOver(event)" 
                     ondragleave="handleDragLeave(event)" 
                     ondrop="handleDrop(event)"
                     class="relative group cursor-pointer border-2 border-dashed border-sky-200 hover:border-skybrand-500 rounded-3xl p-8 sm:p-14 text-center bg-sky-50/30 hover:bg-sky-50/70 transition-all duration-200">
                    
                    <div id="dropzonePrompt" class="space-y-4">
                        <!-- Modern Upload Icon in Electric Lime Ring -->
                        <div class="w-16 h-16 mx-auto rounded-full bg-electric-500 text-slate-950 flex items-center justify-center text-xl shadow-md group-hover:scale-110 transition-transform">
                            <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m-7 7l7-7 7 7"/>
                            </svg>
                        </div>

                        <div>
                            <p class="font-extrabold text-base sm:text-lg text-slate-900 tracking-tight">
                                Seret foto pisang ke sini
                            </p>
                            <p class="text-xs text-slate-500 mt-1">
                                JPG, PNG, atau WEBP · Maksimal 5 MB
                            </p>
                        </div>

                        <button type="button" onclick="event.stopPropagation(); imageInput.click()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white transition shadow-sm">
                            Pilih foto dari perangkat
                        </button>
                    </div>

                    <!-- Selected Image Preview -->
                    <div id="previewContainer" class="hidden relative max-w-xs mx-auto text-center">
                        <div class="preview-square-box banana-square-frame-light rounded-2xl shadow-lg border border-slate-200">
                            <img id="previewImage" src="" alt="Pratinjau Sampel" class="w-full h-full object-contain">
                        </div>
                        <button type="button" onclick="event.stopPropagation(); resetImage();" 
                                class="mt-3 inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-slate-900 hover:bg-rose-600 text-white text-xs font-semibold transition shadow-sm">
                            ✕ Ganti Foto
                        </button>
                    </div>

                </div>
            </div>

            <!-- Mode 2: Camera Stream -->
            <div id="cameraContainer" class="hidden space-y-4">
                <aside id="cameraPhotoGuide" class="photo-guide-box" aria-label="Tips Pengambilan Gambar Kamera">
                    <div class="photo-guide-head">
                        <span class="photo-guide-icon" aria-hidden="true">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <div>
                            <h3 class="photo-guide-title">Tips Pengambilan Gambar Pisang</h3>
                            <p class="photo-guide-lead">Gunakan background polos dan pencahayaan cukup agar deteksi serta warna pisang terbaca optimal.</p>
                        </div>
                    </div>
                    <ul class="photo-guide-list">
                        <li>Background polos &amp; pencahayaan cukup.</li>
                        <li>Arahkan kamera stabil ke objek pisang.</li>
                        <li>Seluruh bagian pisang masuk dalam frame.</li>
                        <li>Hindari objek lain &amp; bayangan berlebih.</li>
                    </ul>
                </aside>

                <div class="camera-square-box relative bg-slate-950 rounded-3xl overflow-hidden flex items-center justify-center border border-slate-800 shadow-inner">
                    <video id="webcam" autoplay playsinline class="w-full h-full object-contain hidden"></video>
                    <canvas id="cameraCanvas" class="hidden"></canvas>
                    
                    <div id="cameraPlaceholder" class="text-center p-6 space-y-3 text-slate-400">
                        <div class="w-14 h-14 mx-auto rounded-full bg-slate-800 text-slate-300 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                            </svg>
                        </div>
                        <p class="text-xs font-medium">Kamera belum diaktifkan</p>
                        <button type="button" onclick="startCamera()" 
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-skybrand-600 hover:bg-skybrand-700 text-white text-xs font-bold transition shadow-sm">
                            Aktifkan Kamera
                        </button>
                    </div>

                    <img id="cameraPreview" src="" alt="Hasil Foto" class="hidden w-full h-full object-contain">
                </div>

                <!-- Kontrol Zoom Kamera -->
                <div id="cameraZoomBar" class="camera-zoom-bar hidden" aria-label="Kontrol Zoom Kamera">
                    <button type="button" id="zoomOutBtn" onclick="stepCameraZoom(-0.2)" class="camera-zoom-btn" aria-label="Perkecil zoom">−</button>
                    <input type="range" id="cameraZoomSlider" class="camera-zoom-slider" min="1" max="3" step="0.1" value="1" oninput="setCameraZoom(this.value)" aria-label="Level zoom kamera">
                    <button type="button" id="zoomInBtn" onclick="stepCameraZoom(0.2)" class="camera-zoom-btn" aria-label="Perbesar zoom">+</button>
                    <span id="cameraZoomLabel" class="camera-zoom-label">1.0×</span>
                    <button type="button" id="zoomResetBtn" onclick="setCameraZoom(1)" class="camera-zoom-reset hidden">Reset</button>
                </div>

                <div id="cameraControls" class="flex flex-wrap items-center justify-center gap-3 hidden">
                    <button type="button" id="snapBtn" onclick="takeSnapshot()" 
                            class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-electric-500 hover:bg-electric-400 text-slate-950 font-bold text-xs uppercase tracking-wider shadow-sm transition">
                        📸 Ambil Foto Sampel
                    </button>
                    <button type="button" id="retakeBtn" onclick="retakePhoto()" 
                            class="hidden inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold text-xs transition">
                        ↺ Ambil Ulang
                    </button>
                </div>
            </div>

            <!-- Submit Button Strip -->
            <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="text-xs text-slate-500 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Proteksi Citra Non-Pisang (OOD) Aktif</span>
                </div>
                <button type="submit" id="submitBtn" 
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-full bg-electric-500 hover:bg-electric-400 text-slate-950 font-extrabold text-xs sm:text-sm tracking-wider uppercase shadow-md hover:shadow-lg hover:scale-105 active:scale-95 transition-all">
                    <span>Mulai Klasifikasi Sekarang</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M17 7H7M17 7V17"/>
                    </svg>
                </button>
            </div>
        </form>

    </div>

</section>
@endsection

@push('scripts')
<script>
    let currentMode = 'upload';
    let videoStream = null;
    const imageInput = document.getElementById('imageInput');
    const previewContainer = document.getElementById('previewContainer');
    const previewImage = document.getElementById('previewImage');
    const dropzonePrompt = document.getElementById('dropzonePrompt');

    // Sama dengan aturan validasi di BananaController (mimes:jpeg,png,jpg,webp | max:5120 KB)
    const TIPE_DIIZINKAN = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    const UKURAN_MAKS = 5120 * 1024;

    function periksaBerkas(file) {
        if (!TIPE_DIIZINKAN.includes(file.type)) {
            return 'Format foto harus JPG, PNG, atau WEBP.';
        }
        if (file.size > UKURAN_MAKS) {
            const mb = (file.size / 1024 / 1024).toFixed(1).replace('.', ',');
            return `Ukuran foto ${mb} MB melebihi batas 5 MB. Perkecil foto atau ambil ulang dengan resolusi lebih rendah.`;
        }
        return null;
    }

    function showUploadError(pesan) {
        document.getElementById('uploadErrorText').textContent = pesan;
        const box = document.getElementById('uploadError');
        box.classList.remove('hidden');
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function hideUploadError() {
        document.getElementById('uploadError').classList.add('hidden');
    }

    @if ($errors->has('image'))
        // Setelah ditolak server, halaman dimuat ulang dari atas: tampilkan kartu unggah beserta pesannya
        document.getElementById('uploadError').scrollIntoView({ block: 'center' });
    @endif

    function switchInputMode(mode) {
        currentMode = mode;
        const uploadBtn = document.getElementById('tabUploadBtn');
        const cameraBtn = document.getElementById('tabCameraBtn');
        const uploadContainer = document.getElementById('uploadContainer');
        const cameraContainer = document.getElementById('cameraContainer');

        if (mode === 'upload') {
            stopCamera();
            uploadBtn.className = "flex-1 flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-white text-slate-900 shadow-sm transition-all";
            cameraBtn.className = "flex-1 flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl text-slate-500 hover:text-slate-800 transition-all";
            uploadContainer.classList.remove('hidden');
            cameraContainer.classList.add('hidden');
        } else {
            uploadBtn.className = "flex-1 flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl text-slate-500 hover:text-slate-800 transition-all";
            cameraBtn.className = "flex-1 flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-white text-slate-900 shadow-sm transition-all";
            uploadContainer.classList.add('hidden');
            cameraContainer.classList.remove('hidden');
            startCamera();
        }
    }

    function handleFileSelect(event) {
        const file = event.target.files[0];
        if (!file) {
            return;
        }
        const pesan = periksaBerkas(file);
        if (pesan) {
            resetImage();
            showUploadError(pesan);
            return;
        }
        hideUploadError();
        displayPreview(file);
    }

    function displayPreview(file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImage.src = e.target.result;
            previewContainer.classList.remove('hidden');
            dropzonePrompt.classList.add('hidden');
        }
        reader.readAsDataURL(file);
    }

    function resetImage() {
        imageInput.value = '';
        previewImage.src = '';
        previewContainer.classList.add('hidden');
        dropzonePrompt.classList.remove('hidden');
    }

    function handleDragOver(e) {
        e.preventDefault();
        e.stopPropagation();
        document.getElementById('dropzone').classList.add('border-skybrand-500', 'bg-sky-50/70');
    }

    function handleDragLeave(e) {
        e.preventDefault();
        e.stopPropagation();
        document.getElementById('dropzone').classList.remove('border-skybrand-500', 'bg-sky-50/70');
    }

    function handleDrop(e) {
        e.preventDefault();
        e.stopPropagation();
        document.getElementById('dropzone').classList.remove('border-skybrand-500', 'bg-sky-50/70');
        
        if (e.dataTransfer.files && e.dataTransfer.files[0]) {
            const file = e.dataTransfer.files[0];
            const pesan = periksaBerkas(file);
            if (pesan) {
                resetImage();
                showUploadError(pesan);
                return;
            }
            hideUploadError();
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            imageInput.files = dataTransfer.files;
            displayPreview(file);
        }
    }

    // Camera Sensor & Zoom Functions
    let cameraZoom = 1;
    let cameraZoomMin = 1;
    let cameraZoomMax = 3;
    let hardwareZoomSupported = false;

    function updateZoomUI() {
        const slider = document.getElementById('cameraZoomSlider');
        const label = document.getElementById('cameraZoomLabel');
        const resetBtn = document.getElementById('zoomResetBtn');
        if (slider) {
            slider.min = cameraZoomMin;
            slider.max = cameraZoomMax;
            slider.value = cameraZoom;
        }
        if (label) {
            label.textContent = `${cameraZoom.toFixed(1)}×`;
        }
        if (resetBtn) {
            resetBtn.classList.toggle('hidden', cameraZoom <= cameraZoomMin + 0.01);
        }
    }

    async function setCameraZoom(value) {
        const parsed = parseFloat(value);
        if (Number.isNaN(parsed)) return;
        cameraZoom = Math.min(cameraZoomMax, Math.max(cameraZoomMin, Math.round(parsed * 10) / 10));

        const video = document.getElementById('webcam');
        const track = videoStream ? videoStream.getVideoTracks()[0] : null;

        if (hardwareZoomSupported && track) {
            try {
                await track.applyConstraints({ advanced: [{ zoom: cameraZoom }] });
                if (video) video.style.transform = '';
            } catch (_) {
                hardwareZoomSupported = false;
                if (video) video.style.transform = `scale(${cameraZoom})`;
            }
        } else if (video) {
            video.style.transform = cameraZoom > 1 ? `scale(${cameraZoom})` : '';
        }

        updateZoomUI();
    }

    function stepCameraZoom(delta) {
        setCameraZoom(cameraZoom + delta);
    }

    async function startCamera() {
        try {
            stopCamera();
            const video = document.getElementById('webcam');
            const placeholder = document.getElementById('cameraPlaceholder');
            const controls = document.getElementById('cameraControls');
            const zoomBar = document.getElementById('cameraZoomBar');
            const preview = document.getElementById('cameraPreview');

            videoStream = await navigator.mediaDevices.getUserMedia({ 
                video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 720 } } 
            });

            const track = videoStream.getVideoTracks()[0];
            const caps = track && typeof track.getCapabilities === 'function' ? track.getCapabilities() : null;
            if (caps && caps.zoom) {
                hardwareZoomSupported = true;
                cameraZoomMin = Math.max(1, Number(caps.zoom.min) || 1);
                cameraZoomMax = Math.min(5, Number(caps.zoom.max) || 3);
            } else {
                hardwareZoomSupported = false;
                cameraZoomMin = 1;
                cameraZoomMax = 3;
            }
            cameraZoom = cameraZoomMin;

            video.srcObject = videoStream;
            video.style.transform = '';
            video.classList.remove('hidden');
            placeholder.classList.add('hidden');
            preview.classList.add('hidden');
            controls.classList.remove('hidden');
            if (zoomBar) zoomBar.classList.remove('hidden');
            document.getElementById('snapBtn').classList.remove('hidden');
            document.getElementById('retakeBtn').classList.add('hidden');
            updateZoomUI();
        } catch (err) {
            alert('Akses sensor kamera tidak diizinkan: ' + err.message);
        }
    }

    function takeSnapshot() {
        const video = document.getElementById('webcam');
        const canvas = document.getElementById('cameraCanvas');
        const preview = document.getElementById('cameraPreview');
        const snapBtn = document.getElementById('snapBtn');
        const retakeBtn = document.getElementById('retakeBtn');
        const zoomBar = document.getElementById('cameraZoomBar');

        const vw = video.videoWidth || 640;
        const vh = video.videoHeight || 480;
        canvas.width = vw;
        canvas.height = vh;
        const context = canvas.getContext('2d');

        if (!hardwareZoomSupported && cameraZoom > 1) {
            const sw = vw / cameraZoom;
            const sh = vh / cameraZoom;
            const sx = (vw - sw) / 2;
            const sy = (vh - sh) / 2;
            context.drawImage(video, sx, sy, sw, sh, 0, 0, vw, vh);
        } else {
            context.drawImage(video, 0, 0, vw, vh);
        }

        canvas.toBlob(function(blob) {
            const file = new File([blob], 'spesimen-kamera.jpg', { type: 'image/jpeg' });
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            imageInput.files = dataTransfer.files;

            preview.src = URL.createObjectURL(blob);
            preview.classList.remove('hidden');
            video.classList.add('hidden');
            snapBtn.classList.add('hidden');
            retakeBtn.classList.remove('hidden');
            if (zoomBar) zoomBar.classList.add('hidden');

            stopCamera();
        }, 'image/jpeg', 0.95);
    }

    function retakePhoto() {
        startCamera();
    }

    function stopCamera() {
        const video = document.getElementById('webcam');
        const zoomBar = document.getElementById('cameraZoomBar');
        if (video) {
            video.style.transform = '';
        }
        if (zoomBar) {
            zoomBar.classList.add('hidden');
        }
        cameraZoom = 1;
        if (videoStream) {
            videoStream.getTracks().forEach(track => track.stop());
            videoStream = null;
        }
    }

    function handleFormSubmit(event) {
        if (!imageInput.files || imageInput.files.length === 0) {
            showUploadError('Pilih foto pisang atau ambil foto dengan kamera terlebih dahulu.');
            return false;
        }
        const pesan = periksaBerkas(imageInput.files[0]);
        if (pesan) {
            showUploadError(pesan);
            return false;
        }
        hideUploadError();

        const overlay = document.getElementById('loadingOverlay');
        const statusText = document.getElementById('loadingStatusText');
        const progressBar = document.getElementById('loadingProgressBar');
        const submitBtn = document.getElementById('submitBtn');

        if (overlay) {
            overlay.classList.remove('hidden');
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-70', 'cursor-not-allowed');
        }

        const stages = [
            { text: "Tahap 1: Praperlakuan Citra (Letterbox 224×224)...", width: "25%" },
            { text: "Tahap 2: Ekstraksi Spektrum CIE L*a*b*...", width: "50%" },
            { text: "Tahap 3: Segmentasi Masking Biner & Kontur...", width: "75%" },
            { text: "Tahap 4: Inferensi ResNet-50 5 Varietas...", width: "95%" }
        ];

        let idx = 0;
        setInterval(() => {
            idx++;
            if (idx < stages.length) {
                if (statusText) statusText.textContent = stages[idx].text;
                if (progressBar) progressBar.style.width = stages[idx].width;
            }
        }, 1100);

        return true;
    }
</script>
@endpush
