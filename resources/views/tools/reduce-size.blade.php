<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reduce Photo Size to Under 2MB | Nepal Form Photo Tool</title>
    <meta name="description"
        content="Reduce your photo file size to under 2MB for Nepal government forms. Free, instant compression with before/after comparison.">
    <meta name="keywords"
        content="reduce photo size, compress photo 2MB, Nepal form photo, image compressor, reduce image size">
    <link rel="canonical" href="{{ url('/reduce-photo-size-2mb') }}">

    <!-- Open Graph -->
    <meta property="og:title" content="Reduce Photo Size to Under 2MB">
    <meta property="og:description"
        content="Compress your photo to meet Nepal government form size limits. Free and private.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/reduce-photo-size-2mb') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-50 min-h-screen">
    <main class="container mx-auto px-4 py-8 max-w-2xl">
        <!-- Hero Section -->
        <div class="text-center mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">
                Reduce Photo Size to Under 2MB
            </h1>
            <p class="text-lg text-gray-600">
                Compress your photo to meet Nepal government form file size limits.
            </p>
        </div>

        <!-- Upload Box -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <div id="upload-area"
                class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center cursor-pointer hover:border-blue-500 transition-colors">
                <div class="mb-4">
                    <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none"
                        viewBox="0 0 48 48">
                        <path
                            d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
                <p class="text-gray-600 mb-2">
                    <span class="font-semibold text-blue-600">Click to upload</span> or drag and drop
                </p>
                <p class="text-sm text-gray-500">JPG/JPEG only, max 10MB</p>
                <input type="file" id="photo-input" accept="image/jpeg,image/jpg" class="hidden">
            </div>

            <!-- Privacy Notice -->
            <p class="mt-4 text-xs text-gray-500 text-center">
                🔒 Your photo is processed instantly and deleted within 30 seconds. Nothing is stored.
            </p>
        </div>

        <!-- Results Area (hidden by default) -->
        <div id="results-area" class="hidden bg-white rounded-lg shadow-md p-6 mb-8">
            <div id="results-content"></div>
        </div>

        <!-- Info Section -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-xl font-bold text-gray-900 mb-4">How It Works</h2>
            <div class="space-y-4 text-gray-600">
                <div class="flex items-start">
                    <span
                        class="bg-blue-100 text-blue-800 rounded-full w-6 h-6 flex items-center justify-center mr-3 flex-shrink-0">1</span>
                    <span>Upload your photo (up to 10MB)</span>
                </div>
                <div class="flex items-start">
                    <span
                        class="bg-blue-100 text-blue-800 rounded-full w-6 h-6 flex items-center justify-center mr-3 flex-shrink-0">2</span>
                    <span>We automatically reduce quality until under 2MB</span>
                </div>
                <div class="flex items-start">
                    <span
                        class="bg-blue-100 text-blue-800 rounded-full w-6 h-6 flex items-center justify-center mr-3 flex-shrink-0">3</span>
                    <span>Download your compressed photo instantly</span>
                </div>
            </div>
        </div>

        <!-- Disclaimer -->
        <div class="text-center text-sm text-gray-500">
            <p>
                This tool follows commonly used Nepal form photo requirements.<br>
                Always verify specific form instructions before submission.
            </p>
        </div>
    </main>

    <script>
        document.getElementById('upload-area').addEventListener('click', () => {
            document.getElementById('photo-input').click();
        });

        document.getElementById('photo-input').addEventListener('change', async (e) => {
            const file = e.target.files[0];
            if (!file) return;

            const formData = new FormData();
            formData.append('photo', file);

            const resultsArea = document.getElementById('results-area');
            const resultsContent = document.getElementById('results-content');

            resultsContent.innerHTML =
                '<div class="text-center"><p class="text-gray-600">Processing...</p></div>';
            resultsArea.classList.remove('hidden');

            try {
                const response = await fetch('/api/v1/reduce', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    resultsContent.innerHTML = `
                        <div class="text-center">
                            <div class="text-green-500 text-5xl mb-4">✓</div>
                            <h3 class="text-xl font-bold text-green-700 mb-4">Photo Compressed Successfully</h3>
                            <div class="grid grid-cols-2 gap-4 mb-4 text-left">
                                <div class="bg-gray-100 p-3 rounded">
                                    <p class="text-sm text-gray-500">Original Size</p>
                                    <p class="font-bold">${result.meta.original_size_formatted}</p>
                                </div>
                                <div class="bg-green-100 p-3 rounded">
                                    <p class="text-sm text-gray-500">Final Size</p>
                                    <p class="font-bold text-green-700">${result.meta.final_size_formatted}</p>
                                </div>
                            </div>
                            ${result.meta.reduction_percentage ? `<p class="text-gray-600 mb-4">Reduced by ${result.meta.reduction_percentage}%</p>` : ''}
                            <a href="${result.meta.download_url}" download class="inline-block bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 font-semibold">
                                Download Photo
                            </a>
                            <p class="text-xs text-gray-500 mt-4">Link expires in 30 seconds</p>
                        </div>
                    `;
                } else {
                    const errors = result.errors.map(e => `<li>• ${e}</li>`).join('');
                    resultsContent.innerHTML = `
                        <div class="text-center">
                            <div class="text-red-500 text-5xl mb-4">✗</div>
                            <h3 class="text-xl font-bold text-red-700 mb-2">Compression Failed</h3>
                            <ul class="text-red-600 text-left mt-4">${errors}</ul>
                        </div>
                    `;
                }
            } catch (error) {
                resultsContent.innerHTML =
                    '<div class="text-center text-red-600">An error occurred. Please try again.</div>';
            }
        });
    </script>
</body>

</html>
