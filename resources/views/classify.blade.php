@extends('layouts.app')

@section('title', 'Klasifikasi Varietas Pisang - Banana Classification')

@section('content')
<!-- Hero Section with Radiant Sky Background & Cloud Atmosphere -->
<div class="sky-hero-bg pt-28 sm:pt-36 pb-24 px-4 sm:px-6 lg:px-8 text-white text-center relative overflow-hidden" 
     style="background: linear-gradient(180deg, #0284c7 0%, #0ea5e9 45%, #38bdf8 75%, #f8fafc 100%);">
    
    <!-- Floating Banana Decorative Background Elements (Emoji Style with Bobbing Animation) -->
    <div class="pointer-events-none absolute inset-0 overflow-hidden z-0 select-none">
        <!-- Banana 1 - Upper Left Flank -->
        <div class="absolute top-10 left-4 sm:top-14 sm:left-10 lg:left-16 text-4xl sm:text-6xl opacity-90 drop-shadow-lg banana-float-1">
            🍌
        </div>

        <!-- Banana 2 - Upper Right Flank -->
        <div class="absolute top-10 right-4 sm:top-14 sm:right-10 lg:right-16 text-4xl sm:text-6xl opacity-90 drop-shadow-lg banana-float-2">
            🍌
        </div>

        <!-- Banana 3 - Mid-Left Flank (Above Cards) -->
        <div class="absolute top-44 left-3 sm:top-48 sm:left-8 lg:left-20 text-3xl sm:text-5xl opacity-85 drop-shadow-md banana-float-3">
            🍌
        </div>

        <!-- Banana 4 - Mid-Right Flank (Above Cards) -->
        <div class="absolute top-44 right-3 sm:top-48 sm:right-8 lg:right-20 text-3xl sm:text-5xl opacity-85 drop-shadow-md banana-float-4">
            🍌
        </div>

        <!-- Banana 5 - Outer Bottom Left (Wide Screens Only, Outside Cards) -->
        <div class="absolute bottom-12 left-4 lg:left-10 xl:left-16 text-4xl sm:text-5xl opacity-85 drop-shadow-lg hidden lg:block banana-float-5">
            🍌
        </div>

        <!-- Banana 6 - Outer Bottom Right (Wide Screens Only, Outside Cards) -->
        <div class="absolute bottom-12 right-4 lg:right-10 xl:right-16 text-4xl sm:text-5xl opacity-85 drop-shadow-lg hidden lg:block banana-float-6">
            🍌
        </div>
    </div>
    
    <div class="max-w-4xl mx-auto space-y-6 relative z-10">
        
        <!-- Hero Headline -->
        <h1 class="text-3xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-[1.15] text-white drop-shadow-sm">
            Website Klasifikasi <br class="hidden sm:inline">
            Berdasarkan <span class="text-electric-400">Jenis Pisang</span>
        </h1>

        <!-- Hero Subtitle -->
        <p class="text-sm sm:text-base lg:text-lg text-white/95 max-w-2xl mx-auto font-medium leading-relaxed drop-shadow-xs">
            Identifikasi 12 varietas pisang nusantara secara presisi menggunakan model computer vision berakurasi tinggi, dilengkapi visualisasi 4 tahapan pengolahan citra digital.
        </p>


        <!-- CTA Action Buttons -->
        <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
            <a href="#workbenchSection" 
               class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-electric-500 hover:bg-electric-400 text-slate-950 font-bold text-xs sm:text-sm shadow-lg shadow-sky-950/20 hover:scale-105 active:scale-95 transition-all uppercase tracking-wider">
                <span>Uji Spesimen Sekarang</span>
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                </svg>
            </a>
            <button type="button" onclick="openCatalogModal()" 
                    class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-white/15 hover:bg-white/25 text-white font-semibold text-xs sm:text-sm backdrop-blur-md border border-white/25 transition">
                <span>Lihat 12 Varietas</span>
                <svg class="w-4 h-4 text-electric-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>
        </div>

    </div>

    <!-- Floating 3D Showcase Cards Fan (Like Reference Image) -->
    <div class="max-w-5xl mx-auto mt-10 sm:mt-14 pt-2 relative">
        <div class="flex items-center justify-center gap-2.5 sm:gap-3.5 lg:gap-4 overflow-x-auto md:overflow-visible pb-2 px-2 no-scrollbar [&::-webkit-scrollbar]:hidden" 
             style="scrollbar-width: none; -ms-overflow-style: none;">
            
            <!-- Card 1: ResNet50 -->
            <div class="w-36 sm:w-40 lg:w-44 p-3.5 sm:p-4 rounded-2xl bg-white/20 backdrop-blur-md border border-white/30 text-left shrink-0 shadow-lg -rotate-2 hover:rotate-0 hover:scale-105 transition duration-300">
                <span class="text-[10px] uppercase font-bold tracking-wider text-sky-100 block">Arsitektur</span>
                <strong class="text-base sm:text-lg font-extrabold text-white block mt-0.5">ResNet-50</strong>
                <p class="text-[11px] text-white/80 mt-1 leading-tight">50 layer residual deep convnet.</p>
            </div>

            <!-- Card 2: 12 Cultivars -->
            <div class="w-40 sm:w-44 lg:w-48 p-3.5 sm:p-4 rounded-2xl bg-slate-900/90 text-white border border-slate-700 text-left shrink-0 shadow-2xl hover:scale-105 transition duration-300">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Dataset</span>
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                </div>
                <strong class="text-lg sm:text-xl font-black text-white block mt-0.5">12 Varietas</strong>
                <p class="text-[11px] text-slate-300 mt-1 leading-tight">Ambon, Cavendish, Kepok, Raja, dll.</p>
            </div>

            <!-- Card 3: Dual Mode Input (Gambar & Kamera Realtime) -->
            <div class="w-44 sm:w-48 lg:w-52 p-4 sm:p-5 rounded-3xl bg-electric-500 text-slate-950 text-left shrink-0 shadow-2xl scale-105 hover:scale-110 transition duration-300 border border-electric-400">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] uppercase font-extrabold tracking-wider text-slate-800">Mode Input</span>
                    <span class="px-2 py-0.5 rounded-full bg-slate-950 text-white text-[9px] font-bold">REAL-TIME</span>
                </div>
                <strong class="text-xl sm:text-2xl font-black block mt-0.5 tracking-tight leading-tight">Gambar & Kamera</strong>
                <p class="text-xs text-slate-900 font-semibold mt-1 leading-tight">Klasifikasi via unggah gambar dan kamera real-time.</p>
            </div>

            <!-- Card 4: CIE Lab -->
            <div class="w-40 sm:w-44 lg:w-48 p-3.5 sm:p-4 rounded-2xl bg-white text-slate-900 text-left shrink-0 shadow-2xl hover:scale-105 transition duration-300">
                <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Kuantisasi Warna</span>
                <strong class="text-lg sm:text-xl font-black text-skybrand-600 block mt-0.5">CIE L*a*b*</strong>
                <p class="text-[11px] text-slate-600 mt-1 leading-tight">Standar persepsi warna pigmen.</p>
            </div>

            <!-- Card 5: OpenCV Pipeline -->
            <div class="w-36 sm:w-40 lg:w-44 p-3.5 sm:p-4 rounded-2xl bg-white/20 backdrop-blur-md border border-white/30 text-left shrink-0 shadow-lg rotate-2 hover:rotate-0 hover:scale-105 transition duration-300">
                <span class="text-[10px] uppercase font-bold tracking-wider text-sky-100 block">OpenCV</span>
                <strong class="text-base sm:text-lg font-extrabold text-white block mt-0.5">4 Tahap PCD</strong>
                <p class="text-[11px] text-white/80 mt-1 leading-tight">Transformasi citra digital lengkap.</p>
            </div>

        </div>

    </div>

</div>

<!-- Main Classification Workbench Section -->
<div id="workbenchSection" class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-20 pb-20">
    
    <!-- Floating White Classifier Card -->
    <div class="bg-white rounded-3xl shadow-xl shadow-sky-950/5 border border-slate-200/80 p-6 sm:p-10 space-y-6">
        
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
            <input type="file" id="imageInput" name="image" accept="image/jpeg,image/png,image/jpg,image/webp" required class="hidden" onchange="handleFileSelect(event)">

            <!-- Mode 1: Drag & Drop Area -->
            <div id="uploadContainer">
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
                                Pilih foto buah pisang atau seret (*drag & drop*) ke sini
                            </p>
                            <p class="text-xs text-slate-500 mt-1">
                                Mendukung format JPG, PNG, WEBP (Maksimal 5MB)
                            </p>
                        </div>

                        <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white transition shadow-sm">
                            <span>Pilih Berkas dari Perangkat</span>
                        </span>
                    </div>

                    <!-- Selected Image Preview -->
                    <div id="previewContainer" class="hidden relative max-w-sm mx-auto">
                        <img id="previewImage" src="" alt="Pratinjau Sampel" class="rounded-2xl max-h-72 mx-auto object-cover shadow-lg border border-slate-200">
                        <button type="button" onclick="event.stopPropagation(); resetImage();" 
                                class="mt-3 inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-slate-900 hover:bg-rose-600 text-white text-xs font-semibold transition shadow-sm">
                            ✕ Ganti Foto
                        </button>
                    </div>

                </div>
            </div>

            <!-- Mode 2: Camera Stream -->
            <div id="cameraContainer" class="hidden space-y-4">
                <div class="relative bg-slate-950 rounded-3xl overflow-hidden aspect-video max-h-80 mx-auto flex items-center justify-center border border-slate-800 shadow-inner">
                    <video id="webcam" autoplay playsinline class="w-full h-full object-cover hidden"></video>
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

                    <img id="cameraPreview" src="" alt="Hasil Foto" class="hidden w-full h-full object-cover">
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

</div>
@endsection

@push('scripts')
<script>
    let currentMode = 'upload';
    let videoStream = null;
    const imageInput = document.getElementById('imageInput');
    const previewContainer = document.getElementById('previewContainer');
    const previewImage = document.getElementById('previewImage');
    const dropzonePrompt = document.getElementById('dropzonePrompt');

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
        if (file) {
            displayPreview(file);
        }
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
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            imageInput.files = dataTransfer.files;
            displayPreview(file);
        }
    }

    // Camera Sensor Functions
    async function startCamera() {
        try {
            const video = document.getElementById('webcam');
            const placeholder = document.getElementById('cameraPlaceholder');
            const controls = document.getElementById('cameraControls');
            const preview = document.getElementById('cameraPreview');

            videoStream = await navigator.mediaDevices.getUserMedia({ 
                video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 720 } } 
            });
            video.srcObject = videoStream;
            video.classList.remove('hidden');
            placeholder.classList.add('hidden');
            preview.classList.add('hidden');
            controls.classList.remove('hidden');
            document.getElementById('snapBtn').classList.remove('hidden');
            document.getElementById('retakeBtn').classList.add('hidden');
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

        canvas.width = video.videoWidth || 640;
        canvas.height = video.videoHeight || 480;
        const context = canvas.getContext('2d');
        context.drawImage(video, 0, 0, canvas.width, canvas.height);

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

            stopCamera();
        }, 'image/jpeg', 0.95);
    }

    function retakePhoto() {
        startCamera();
    }

    function stopCamera() {
        if (videoStream) {
            videoStream.getTracks().forEach(track => track.stop());
            videoStream = null;
        }
    }

    function handleFormSubmit(event) {
        if (!imageInput.files || imageInput.files.length === 0) {
            alert('Pilih foto sampel atau gunakan kamera terlebih dahulu.');
            return false;
        }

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
            { text: "Tahap 1: Praperlakuan Citra (Resize 224×224)...", width: "25%" },
            { text: "Tahap 2: Ekstraksi Spektrum CIE L*a*b*...", width: "50%" },
            { text: "Tahap 3: Segmentasi Masking Biner & Kontur...", width: "75%" },
            { text: "Tahap 4: Inferensi ResNet-50 12 Varietas...", width: "95%" }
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
