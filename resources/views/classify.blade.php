@extends('layouts.app')

@section('title', 'Klasifikasi Mutu & Varietas Pisang - BanaScan AI')

@section('content')
<div class="max-w-4xl mx-auto space-y-8">

    <!-- Hero Header -->
    <div class="text-center space-y-3">
        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-100/90 text-emerald-800 border border-emerald-200/80 shadow-xs">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            PCD & AI Deep Learning Aktif • 12 Kultivar Komersial & Skala 7 Tahap Von Loesecke
        </div>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
            Analisis Mutu & Varietas Pisang <span class="bg-gradient-to-r from-emerald-600 to-banana-500 bg-clip-text text-transparent">Secara Real-Time</span>
        </h1>
        <p class="text-sm sm:text-base text-slate-600 max-w-2xl mx-auto">
            Unggah foto sampel buah pisang atau gunakan kamera perangkat Anda untuk mengidentifikasi kultivar, tingkat kematangan, parameter warna <strong>CIE L*a*b*</strong>, dan rekomendasi logistik pascapanen.
        </p>
    </div>

    <!-- Main Classification Card -->
    <div class="bg-white rounded-3xl shadow-xl shadow-slate-200/60 border border-slate-100 overflow-hidden transition-all">
        
        <!-- Tab Selector: File Upload vs Camera -->
        <div class="flex border-b border-slate-100 bg-slate-50/70 p-2 gap-2">
            <button type="button" id="tabUploadBtn" onclick="switchInputMode('upload')" 
                    class="flex-1 flex items-center justify-center gap-2.5 py-3 px-4 rounded-2xl text-xs sm:text-sm font-bold transition-all bg-white text-emerald-800 shadow-xs border border-slate-200/60">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
                <span>Unggah Foto / Galeri</span>
            </button>
            <button type="button" id="tabCameraBtn" onclick="switchInputMode('camera')" 
                    class="flex-1 flex items-center justify-center gap-2.5 py-3 px-4 rounded-2xl text-xs sm:text-sm font-bold text-slate-600 hover:text-slate-900 transition-all">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                <span>Gunakan Kamera Langsung</span>
            </button>
        </div>

        <form id="classifyForm" action="{{ route('classify') }}" method="POST" enctype="multipart/form-data" onsubmit="showLoading()" class="p-6 sm:p-8">
            @csrf

            <!-- Hidden File Input that holds the actual image payload -->
            <input type="file" id="imageInput" name="image" accept="image/jpeg,image/png,image/jpg,image/webp" required class="hidden" onchange="handleFileSelect(event)">

            <!-- Mode 1: Drag & Drop File Upload Container -->
            <div id="uploadContainer" class="space-y-4">
                <div id="dropzone" 
                     onclick="document.getElementById('imageInput').click()"
                     ondragover="handleDragOver(event)" 
                     ondragleave="handleDragLeave(event)" 
                     ondrop="handleDrop(event)"
                     class="relative group cursor-pointer border-2 border-dashed border-slate-300 hover:border-emerald-500 rounded-3xl p-8 sm:p-12 text-center bg-slate-50/50 hover:bg-emerald-50/30 transition-all">
                    
                    <!-- Placeholder State (Before image chosen) -->
                    <div id="dropzonePrompt" class="space-y-3">
                        <div class="w-16 h-16 mx-auto rounded-3xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-2xl group-hover:scale-110 transition-transform shadow-sm">
                            📤
                        </div>
                        <div>
                            <p class="text-sm sm:text-base font-bold text-slate-800">
                                Klik untuk memilih foto atau seret (*drag & drop*) ke sini
                            </p>
                            <p class="text-xs text-slate-500 mt-1">
                                Mendukung format JPEG, PNG, JPG, WEBP (Maks. 5MB)
                            </p>
                        </div>
                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 bg-emerald-100/70 px-3 py-1 rounded-full">
                            Pilih dari Perangkat
                        </span>
                    </div>

                    <!-- Selected Image Preview Container -->
                    <div id="previewContainer" class="hidden relative">
                        <img id="previewImage" src="" alt="Pratinjau Sampel" class="max-h-72 mx-auto rounded-2xl object-cover shadow-md border border-slate-200">
                        <button type="button" onclick="event.stopPropagation(); resetImage();" 
                                class="absolute top-2 right-2 bg-slate-900/80 hover:bg-red-600 text-white p-2 rounded-xl text-xs font-semibold backdrop-blur-xs transition shadow-md">
                            ✕ Ganti Foto
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mode 2: Camera Stream Container -->
            <div id="cameraContainer" class="hidden space-y-4">
                <div class="relative bg-slate-900 rounded-3xl overflow-hidden aspect-video max-h-80 mx-auto flex items-center justify-center border border-slate-800 shadow-inner">
                    <video id="webcam" autoplay playsinline class="w-full h-full object-cover hidden"></video>
                    <canvas id="cameraCanvas" class="hidden"></canvas>
                    
                    <!-- Camera Idle State -->
                    <div id="cameraPlaceholder" class="text-center p-6 space-y-3 text-slate-400">
                        <div class="w-16 h-16 mx-auto rounded-3xl bg-slate-800 text-slate-300 flex items-center justify-center text-2xl">
                            📷
                        </div>
                        <p class="text-sm font-semibold">Kamera belum aktif</p>
                        <button type="button" onclick="startCamera()" 
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-md">
                            Aktifkan Kamera
                        </button>
                    </div>

                    <!-- Snapshot Result Preview (When taken) -->
                    <img id="cameraPreview" src="" alt="Hasil Foto Kamera" class="hidden w-full h-full object-cover">
                </div>

                <!-- Camera Controls Buttons -->
                <div id="cameraControls" class="flex flex-wrap items-center justify-center gap-3 hidden">
                    <button type="button" id="snapBtn" onclick="takeSnapshot()" 
                            class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-banana-500 hover:from-amber-600 hover:to-banana-600 text-slate-900 font-bold text-sm shadow-md transition">
                        📸 Ambil Foto Sampel
                    </button>
                    <button type="button" id="retakeBtn" onclick="retakePhoto()" 
                            class="hidden inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold text-xs transition">
                        🔄 Ambil Ulang
                    </button>
                </div>
            </div>

            <!-- Submit Button Section -->
            <div class="mt-6 pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="text-xs text-slate-500 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Pastikan foto pisang terlihat jelas & fokus</span>
                </div>
                <button type="submit" id="submitBtn" 
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-8 py-3.5 rounded-2xl bg-gradient-to-r from-emerald-600 via-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-extrabold text-sm shadow-lg shadow-emerald-600/30 hover:shadow-emerald-600/40 hover:scale-[1.02] active:scale-[0.98] transition-all">
                    <span>Mulai Klasifikasi Sampel</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                    </svg>
                </button>
            </div>
        </form>
    </div>

    <!-- Feature Grid Info Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-4">
        <div class="bg-white/80 backdrop-blur-xs p-5 rounded-3xl border border-slate-200/80 shadow-xs space-y-2">
            <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-lg font-bold">
                🔬
            </div>
            <h3 class="font-bold text-slate-800 text-sm">Ruang Warna CIE L*a*b*</h3>
            <p class="text-xs text-slate-500 leading-relaxed">
                Mengekstraksi kuantisasi warna kecerahan (L*), indeks kehijauan (a*), dan kekuningan (b*) secara presisi.
            </p>
        </div>

        <div class="bg-white/80 backdrop-blur-xs p-5 rounded-3xl border border-slate-200/80 shadow-xs space-y-2">
            <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg font-bold">
                🍌
            </div>
            <h3 class="font-bold text-slate-800 text-sm">12 Varietas Pisang Lokal</h3>
            <p class="text-xs text-slate-500 leading-relaxed">
                Dilatih mengenali Ambon, Barangan, Cavendish, Kepok, Raja, Susu, Tanduk, Uli, dan varietas unggul lainnya.
            </p>
        </div>

        <div class="bg-white/80 backdrop-blur-xs p-5 rounded-3xl border border-slate-200/80 shadow-xs space-y-2">
            <div class="w-10 h-10 rounded-2xl bg-teal-100 text-teal-700 flex items-center justify-center text-lg font-bold">
                📦
            </div>
            <h3 class="font-bold text-slate-800 text-sm">Rekomendasi Pascapanen</h3>
            <p class="text-xs text-slate-500 leading-relaxed">
                Memberikan estimasi daya simpan optimal dan panduan suhu logistik sesuai fase kematangan buah.
            </p>
        </div>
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
            uploadBtn.className = "flex-1 flex items-center justify-center gap-2.5 py-3 px-4 rounded-2xl text-xs sm:text-sm font-bold transition-all bg-white text-emerald-800 shadow-xs border border-slate-200/60";
            cameraBtn.className = "flex-1 flex items-center justify-center gap-2.5 py-3 px-4 rounded-2xl text-xs sm:text-sm font-bold text-slate-600 hover:text-slate-900 transition-all";
            uploadContainer.classList.remove('hidden');
            cameraContainer.classList.add('hidden');
        } else {
            uploadBtn.className = "flex-1 flex items-center justify-center gap-2.5 py-3 px-4 rounded-2xl text-xs sm:text-sm font-bold text-slate-600 hover:text-slate-900 transition-all";
            cameraBtn.className = "flex-1 flex items-center justify-center gap-2.5 py-3 px-4 rounded-2xl text-xs sm:text-sm font-bold transition-all bg-white text-emerald-800 shadow-xs border border-slate-200/60";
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
        document.getElementById('dropzone').classList.add('border-emerald-500', 'bg-emerald-50/50');
    }

    function handleDragLeave(e) {
        e.preventDefault();
        e.stopPropagation();
        document.getElementById('dropzone').classList.remove('border-emerald-500', 'bg-emerald-50/50');
    }

    function handleDrop(e) {
        e.preventDefault();
        e.stopPropagation();
        document.getElementById('dropzone').classList.remove('border-emerald-500', 'bg-emerald-50/50');
        
        if (e.dataTransfer.files && e.dataTransfer.files[0]) {
            const file = e.dataTransfer.files[0];
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            imageInput.files = dataTransfer.files;
            displayPreview(file);
        }
    }

    // Camera Functions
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
            alert('Tidak dapat mengakses kamera: ' + err.message);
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
            const file = new File([blob], 'kamera-sampel.jpg', { type: 'image/jpeg' });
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
</script>
@endpush
