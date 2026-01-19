<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nepal Form Photo Editor | Crop, Rotate, Flip</title>
    <meta name="description"
        content="Simple photo editor for Nepal government forms. Crop, rotate, flip, or convert to black and white. Free, instant, and private.">
    <meta name="keywords"
        content="photo editor Nepal, crop photo, rotate photo, form photo editor, Nepal government form">
    <link rel="canonical" href="{{ url('/form-photo-editor-nepal') }}">

    <!-- Open Graph -->
    <meta property="og:title" content="Nepal Form Photo Editor">
    <meta property="og:description"
        content="Simple photo editing for Nepal government forms. Crop, rotate, flip your photos.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/form-photo-editor-nepal') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-50 min-h-screen">
    <main class="container mx-auto px-4 py-8 max-w-2xl">
        <!-- Hero Section -->
        <div class="text-center mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">
                Nepal Form Photo Editor
            </h1>
            <p class="text-lg text-gray-600">
                Simple photo edits for your Nepal government form submissions.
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

        <!-- Edit Options (hidden until photo uploaded) -->
        <div id="edit-options" class="hidden bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Choose an Edit</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <button onclick="applyEdit('rotate', {degrees: 90})"
                    class="p-4 border rounded-lg hover:bg-gray-50 text-center">
                    <div class="text-2xl mb-2">↻</div>
                    <span class="text-sm">Rotate 90°</span>
                </button>
                <button onclick="applyEdit('rotate', {degrees: 180})"
                    class="p-4 border rounded-lg hover:bg-gray-50 text-center">
                    <div class="text-2xl mb-2">↺</div>
                    <span class="text-sm">Rotate 180°</span>
                </button>
                <button onclick="applyEdit('flip', {direction: 'horizontal'})"
                    class="p-4 border rounded-lg hover:bg-gray-50 text-center">
                    <div class="text-2xl mb-2">↔</div>
                    <span class="text-sm">Flip Horizontal</span>
                </button>
                <button onclick="applyEdit('flip', {direction: 'vertical'})"
                    class="p-4 border rounded-lg hover:bg-gray-50 text-center">
                    <div class="text-2xl mb-2">↕</div>
                    <span class="text-sm">Flip Vertical</span>
                </button>
                <button onclick="applyEdit('blackandwhite', {})"
                    class="p-4 border rounded-lg hover:bg-gray-50 text-center col-span-2">
                    <div class="text-2xl mb-2">◐</div>
                    <span class="text-sm">Black & White</span>
                </button>
            </div>
        </div>

        <!-- Results Area -->
        <div id="results-area" class="hidden bg-white rounded-lg shadow-md p-6 mb-8">
            <div id="results-content"></div>
        </div>

        <!-- Available Edits Info -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Available Edits</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-gray-600">
                <div class="flex items-start">
                    <span class="text-green-500 mr-2">✓</span>
                    <span><strong>Rotate:</strong> 90°, 180°, 270°</span>
                </div>
                <div class="flex items-start">
                    <span class="text-green-500 mr-2">✓</span>
                    <span><strong>Flip:</strong> Horizontal or vertical</span>
                </div>
                <div class="flex items-start">
                    <span class="text-green-500 mr-2">✓</span>
                    <span><strong>Crop:</strong> Custom rectangle</span>
                </div>
                <div class="flex items-start">
                    <span class="text-green-500 mr-2">✓</span>
                    <span><strong>Black & White:</strong> Grayscale conversion</span>
                </div>
            </div>
            <p class="mt-4 text-sm text-gray-500">
                This is a utility tool, not a full editor. Filters, text, and stickers are not available.
            </p>
            <p class="mt-2 text-sm text-gray-500">
                This tool works best on desktop for precise adjustments.
            </p>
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
        let currentFile = null;

        document.getElementById('upload-area').addEventListener('click', () => {
            document.getElementById('photo-input').click();
        });

        document.getElementById('photo-input').addEventListener('change', (e) => {
            currentFile = e.target.files[0];
            if (currentFile) {
                document.getElementById('edit-options').classList.remove('hidden');
                document.getElementById('results-area').classList.add('hidden');
            }
        });

        async function applyEdit(operation, params) {
            if (!currentFile) {
                alert('Please upload a photo first.');
                return;
            }

            const formData = new FormData();
            formData.append('photo', currentFile);
            formData.append('operation', operation);
            Object.keys(params).forEach(key => {
                formData.append(key, params[key]);
            });

            const resultsArea = document.getElementById('results-area');
            const resultsContent = document.getElementById('results-content');

            resultsContent.innerHTML = '<div class="text-center"><p class="text-gray-600">Processing...</p></div>';
            resultsArea.classList.remove('hidden');

            try {
                const response = await fetch('/api/v1/edit', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    resultsContent.innerHTML = `
                        <div class="text-center">
                            <div class="text-green-500 text-5xl mb-4">✓</div>
                            <h3 class="text-xl font-bold text-green-700 mb-4">Edit Applied: ${operation}</h3>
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
                            <h3 class="text-xl font-bold text-red-700 mb-2">Edit Failed</h3>
                            <ul class="text-red-600 text-left mt-4">${errors}</ul>
                        </div>
                    `;
                }
            } catch (error) {
                resultsContent.innerHTML =
                    '<div class="text-center text-red-600">An error occurred. Please try again.</div>';
            }
        }
    </script>
</body>

</html>
