<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Nepal Form Photo Tool')</title>
    <meta name="description" content="@yield('description', 'Process your photos for Nepal government forms, exams, and job applications. Validate passport photo size, reduce file size, and make simple edits.')">

    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#1e40af',
                        secondary: '#3b82f6',
                    }
                }
            }
        }
    </script>

    <style>
        [x-cloak] { display: none !important; }

        .drag-over {
            border-color: #3b82f6 !important;
            background-color: #eff6ff !important;
        }

        .upload-zone {
            transition: all 0.2s ease;
        }

        .countdown-warning {
            animation: pulse 1s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
    </style>

    @stack('styles')
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-5xl mx-auto px-4 py-3">
            <div class="flex items-center justify-between">
                <a href="{{ route('home') }}" class="text-xl font-bold text-primary">
                    Nepal Photo Tool
                </a>
                <div class="hidden md:flex space-x-6 text-sm">
                    <a href="{{ route('tool.nepal-pp-size') }}" class="text-gray-600 hover:text-primary">
                        PP Size Validator
                    </a>
                    <a href="{{ route('tool.reduce-size') }}" class="text-gray-600 hover:text-primary">
                        Reduce Size
                    </a>
                    <a href="{{ route('tool.photo-editor') }}" class="text-gray-600 hover:text-primary">
                        Photo Editor
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="max-w-5xl mx-auto px-4 py-8">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t mt-auto">
        <div class="max-w-5xl mx-auto px-4 py-6">
            <div class="text-center text-sm text-gray-500">
                <p class="mb-2">
                    Your photo is processed instantly and deleted automatically.
                    You can also delete it yourself at any time.
                </p>
                <p class="text-xs">
                    This tool follows commonly used Nepal form photo requirements.
                    Always verify specific form instructions before submission.
                </p>
            </div>
        </div>
    </footer>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Common JavaScript -->
    <script>
        // API base URL
        const API_BASE = '/api/v1';

        // Format bytes to human readable
        function formatBytes(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(2) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        }

        // Format seconds to MM:SS
        function formatTime(seconds) {
            const mins = Math.floor(seconds / 60);
            const secs = seconds % 60;
            return `${mins}:${secs.toString().padStart(2, '0')}`;
        }

        // Check file size on client side
        function checkFileSize(file, maxBytes = 20 * 1024 * 1024) {
            if (file.size > maxBytes) {
                return {
                    valid: false,
                    error: `File too large (${formatBytes(file.size)}). Maximum: ${formatBytes(maxBytes)}`
                };
            }
            return { valid: true };
        }

        // Make API request
        async function apiRequest(endpoint, options = {}) {
            const url = `${API_BASE}${endpoint}`;
            const response = await fetch(url, {
                ...options,
                headers: {
                    'Accept': 'application/json',
                    ...options.headers,
                }
            });

            const data = await response.json();

            if (!response.ok) {
                throw { status: response.status, ...data };
            }

            return data;
        }

        // Upload file to endpoint
        async function uploadFile(endpoint, file, extraData = {}) {
            const formData = new FormData();
            formData.append('photo', file);

            for (const [key, value] of Object.entries(extraData)) {
                formData.append(key, value);
            }

            return apiRequest(endpoint, {
                method: 'POST',
                body: formData,
            });
        }

        // Poll status endpoint
        async function pollStatus(token, onUpdate, intervalMs = 1000) {
            const poll = async () => {
                try {
                    const data = await apiRequest(`/status/${token}`);
                    onUpdate(data);

                    if (data.data?.remaining_seconds > 0) {
                        setTimeout(poll, intervalMs);
                    }
                } catch (error) {
                    if (error.status === 404) {
                        onUpdate({ expired: true });
                    }
                }
            };

            poll();
        }

        // Delete file
        async function deleteFile(token) {
            return apiRequest(`/file/${token}`, { method: 'DELETE' });
        }
    </script>

    @stack('scripts')
</body>
</html>
