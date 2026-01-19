<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nepal Passport Size Photo Validator | 35mm x 45mm Photo Tool</title>
    <meta name="description"
        content="Validate and fix your passport photo for Nepal government forms. Check if your photo meets 35mm x 45mm requirements. Free, instant, and private.">
    <meta name="keywords"
        content="Nepal passport photo, 35x45mm photo, Nepal form photo, passport photo validator, Nepal government photo">
    <link rel="canonical" href="{{ url('/nepal-pp-size-photo') }}">

    <!-- Open Graph -->
    <meta property="og:title" content="Nepal Passport Size Photo Validator">
    <meta property="og:description"
        content="Validate your passport photo for Nepal government forms instantly. Free and private.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/nepal-pp-size-photo') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-50 min-h-screen">
    <main class="container mx-auto px-4 py-8 max-w-2xl">
        <!-- Hero Section -->
        <div class="text-center mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">
                Nepal Passport Size Photo Validator
            </h1>
            <p class="text-lg text-gray-600">
                Check if your photo meets Nepal government form requirements instantly.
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

        <!-- Requirements Info -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Nepal Passport Photo Requirements</h2>
            <ul class="space-y-3 text-gray-600">
                <li class="flex items-start">
                    <span class="text-green-500 mr-2">✓</span>
                    <span><strong>Size:</strong> 35mm × 45mm (aspect ratio 7:9)</span>
                </li>
                <li class="flex items-start">
                    <span class="text-green-500 mr-2">✓</span>
                    <span><strong>File Size:</strong> Maximum 2MB</span>
                </li>
                <li class="flex items-start">
                    <span class="text-green-500 mr-2">✓</span>
                    <span><strong>Format:</strong> JPG/JPEG only</span>
                </li>
                <li class="flex items-start">
                    <span class="text-green-500 mr-2">✓</span>
                    <span><strong>Background:</strong> Plain white or light-colored</span>
                </li>
                <li class="flex items-start">
                    <span class="text-green-500 mr-2">✓</span>
                    <span><strong>Face:</strong> Centered and clearly visible</span>
                </li>
            </ul>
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
        // Basic upload handling - Frontend will be built separately
        document.getElementById('upload-area').addEventListener('click', () => {
            document.getElementById('photo-input').click();
        });

        document.getElementById('photo-input').addEventListener('change', async (e) => {
            const file = e.target.files[0];
            if (!file) return;

            const formData = new FormData();
            formData.append('photo', file);

            try {
                const response = await fetch('/api/v1/validate', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                const resultsArea = document.getElementById('results-area');
                const resultsContent = document.getElementById('results-content');

                if (result.success && result.data.valid) {
                    resultsContent.innerHTML = `
                        <div class="text-center">
                            <div class="text-green-500 text-5xl mb-4">✓</div>
                            <h3 class="text-xl font-bold text-green-700 mb-2">Valid for Nepal Forms</h3>
                            <p class="text-gray-600">Your photo meets all requirements.</p>
                        </div>
                    `;
                } else {
                    const errors = result.errors.map(e => `<li class="text-red-600">• ${e}</li>`).join('');
                    resultsContent.innerHTML = `
                        <div class="text-center">
                            <div class="text-red-500 text-5xl mb-4">✗</div>
                            <h3 class="text-xl font-bold text-red-700 mb-2">Not Valid</h3>
                            <ul class="text-left mt-4">${errors}</ul>
                            ${result.data?.can_autofix ? '<button onclick="window.location.href=\'/nepal-pp-size-photo\'" class="mt-4 bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">Auto-Fix Available</button>' : ''}
                        </div>
                    `;
                }

                resultsArea.classList.remove('hidden');
            } catch (error) {
                console.error('Validation failed:', error);
            }
        });
    </script>
</body>

</html>
