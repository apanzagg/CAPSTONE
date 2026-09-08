<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klasifikasi Pisang Real-Time</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6 min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full bg-white p-6 rounded-xl shadow-lg">
        <div class="flex items-center justify-between mb-4 border-b pb-3">
            <div class="flex items-center space-x-2">
                <span class="text-2xl">🍌</span>
                <h1 class="text-xl font-bold text-gray-800">Sistem Klasifikasi Pisang</h1>
            </div>
            <a href="{{ route('history') }}" class="text-xs font-semibold text-green-700 bg-green-50 px-2.5 py-1.5 rounded-lg border border-green-200 hover:bg-green-100 transition">
                📋 Riwayat
            </a>
        </div>
        
        @if(session('error'))
            <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-4 text-sm">{{ session('error') }}</div>
        @endif

        <form action="{{ route('classify') }}" method="POST" enctype="multipart/form-data">
            @csrf
            
            <!-- Video Preview Kamera -->
            <div class="mb-4 text-center">
                <video id="webcam" autoplay playsinline class="w-full h-48 bg-black rounded-lg hidden object-cover"></video>
                <canvas id="canvas" class="hidden"></canvas>
                <img id="preview" class="w-full h-48 object-cover rounded-lg border border-dashed border-gray-300 flex items-center justify-center text-gray-400" alt="Pratinjau Gambar">
            </div>

            <!-- Tombol Kontrol Kamera -->
            <div class="flex gap-2 mb-4">
                <button type="button" onclick="startCamera()" class="flex-1 bg-blue-500 text-white py-2 rounded-lg text-sm hover:bg-blue-600 transition font-medium">Buka Kamera</button>
                <button type="button" onclick="takeSnapshot()" id="snap-btn" class="flex-1 bg-amber-500 text-white py-2 rounded-lg text-sm hover:bg-amber-600 transition font-medium hidden">Ambil Foto</button>
            </div>

            <!-- Input File Berkas -->
            <div class="mb-4">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Atau Unggah Berkas Gambar:</label>
                <input type="file" id="imageInput" name="image" accept="image/*" required onchange="previewFile()" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-green-50 file:text-green-700 hover:file:bg-green-100 cursor-pointer">
            </div>

            <button type="submit" class="w-full bg-green-600 text-white py-2.5 rounded-lg font-semibold hover:bg-green-700 transition shadow-md">
                Analisis Sampel
            </button>
        </form>
    </div>

    <script>
        let video = document.getElementById('webcam');
        let canvas = document.getElementById('canvas');
        let preview = document.getElementById('preview');
        let snapBtn = document.getElementById('snap-btn');
        let imageInput = document.getElementById('imageInput');

        async function startCamera() {
            try {
                let stream = await navigator.mediaDevices.getUserMedia({ video: true });
                video.srcObject = stream;
                video.classList.remove('hidden');
                preview.classList.add('hidden');
                snapBtn.classList.remove('hidden');
            } catch (err) {
                alert("Gagal mengakses kamera: " + err.message);
            }
        }

        function takeSnapshot() {
            let context = canvas.getContext('2d');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            
            canvas.toBlob(function(blob) {
                let file = new File([blob], "webcam-capture.jpg", { type: "image/jpeg" });
                let container = new DataTransfer();
                container.items.add(file);
                imageInput.files = container.files;

                preview.src = URL.createObjectURL(blob);
                preview.classList.remove('hidden');
                video.classList.add('hidden');
                snapBtn.classList.add('hidden');
                
                // Matikan aliran kamera
                if (video.srcObject) {
                    video.srcObject.getTracks().forEach(track => track.stop());
                }
            }, 'image/jpeg');
        }

        function previewFile() {
            let file = imageInput.files[0];
            if (file) {
                preview.src = URL.createObjectURL(file);
                preview.classList.remove('hidden');
                video.classList.add('hidden');
            }
        }
    </script>
</body>
</html>
