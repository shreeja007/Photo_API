@extends('layouts.app')

@section('title', 'Nepal Form Photo Tool - Free Online Photo Processor')
@section('description', 'Free online tool to prepare photos for Nepal passport, citizenship, and government forms. Validate dimensions, resize under 2MB, and edit photos. Private and secure.')

@section('content')
<div class="max-w-5xl mx-auto">
    <!-- Hero Section -->
    <div class="text-center mb-12">
        <h1 class="text-4xl font-bold text-gray-900 mb-4">
            Nepal Form Photo Tool
        </h1>
        <p class="text-xl text-gray-600 max-w-2xl mx-auto">
            Free online tools to prepare your photos for Nepal passport, citizenship, and government forms.
            Fast, private, and secure.
        </p>
    </div>

    <!-- Main Upload Tool -->
    <div x-data="uploadTool()" class="mb-12">
        <!-- Upload Zone -->
        <div
            x-show="!hasResult"
            x-on:drop.prevent="handleDrop($event)"
            x-on:dragover.prevent="dragOver = true"
            x-on:dragleave.prevent="dragOver = false"
            :class="{ 'drag-over': dragOver }"
            class="upload-zone border-2 border-dashed border-gray-300 rounded-xl p-12 text-center cursor-pointer hover:border-primary hover:bg-blue-50 transition-all"
            x-on:click="$refs.fileInput.click()"
        >
            <input
                type="file"
                x-ref="fileInput"
                x-on:change="handleFileSelect($event)"
                accept="image/jpeg,image/png,image/webp,image/gif"
                class="hidden"
            >

            <svg class="w-20 h-20 mx-auto mb-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <p class="text-lg font-medium text-gray-700 mb-2">Drop your photo here or click to browse</p>
            <p class="text-sm text-gray-500">JPEG, PNG, WebP, GIF (max 20MB)</p>
        </div>

        <!-- Processing indicator -->
        <div x-show="processing" class="text-center py-12">
            <div class="animate-spin w-12 h-12 border-4 border-primary border-t-transparent rounded-full mx-auto mb-4"></div>
            <p class="text-gray-600">Analyzing your photo...</p>
        </div>

        <!-- Results -->
        <div x-show="hasResult && !processing" class="bg-white rounded-xl shadow-sm border overflow-hidden">
            <!-- Image Preview -->
            <div class="bg-gray-100 p-6 flex justify-center">
                <img :src="previewUrl" class="max-h-64 rounded shadow">
            </div>

            <!-- Validation Summary -->
            <div class="p-6 border-b">
                <div :class="isValid ? 'bg-green-50 border-green-200' : 'bg-yellow-50 border-yellow-200'" class="border rounded-lg p-4">
                    <h3 :class="isValid ? 'text-green-800' : 'text-yellow-800'" class="font-semibold text-lg mb-2" x-text="isValid ? '✓ Photo meets requirements' : '⚠ Photo needs adjustment'"></h3>
                    <ul class="text-sm space-y-1">
                        <template x-for="check in validationChecks" :key="check.label">
                            <li :class="check.pass ? 'text-green-700' : 'text-yellow-700'">
                                <span x-text="check.pass ? '✓' : '✗'"></span>
                                <span x-text="check.label"></span>: <span x-text="check.value"></span>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>

            <!-- Recommended Actions -->
            <div class="p-6">
                <h3 class="font-medium text-gray-900 mb-4">Next Steps</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <a href="{{ route('tool.nepal-pp-size') }}" class="block p-4 border rounded-lg hover:bg-blue-50 hover:border-primary transition">
                        <h4 class="font-medium text-gray-800 mb-1">Validate PP Size</h4>
                        <p class="text-sm text-gray-500">Check if photo meets Nepal passport requirements</p>
                    </a>
                    <a href="{{ route('tool.reduce-size') }}" class="block p-4 border rounded-lg hover:bg-blue-50 hover:border-primary transition">
                        <h4 class="font-medium text-gray-800 mb-1">Reduce Size</h4>
                        <p class="text-sm text-gray-500">Compress photo to under 2MB for uploads</p>
                    </a>
                    <a href="{{ route('tool.photo-editor') }}" class="block p-4 border rounded-lg hover:bg-blue-50 hover:border-primary transition">
                        <h4 class="font-medium text-gray-800 mb-1">Edit Photo</h4>
                        <p class="text-sm text-gray-500">Crop, rotate, flip, or convert to B&W</p>
                    </a>
                </div>
            </div>

            <!-- Reset -->
            <div class="p-6 bg-gray-50 text-center">
                <button x-on:click="reset()" class="text-gray-600 hover:text-gray-900">
                    ← Upload a different photo
                </button>
            </div>
        </div>

        <!-- Error -->
        <div x-show="error" class="bg-red-50 border border-red-200 rounded-xl p-6 text-center">
            <p class="text-red-700" x-text="error"></p>
            <button x-on:click="reset()" class="mt-4 text-red-600 hover:text-red-800 underline">
                Try again
            </button>
        </div>
    </div>

    <!-- Feature Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
        <div class="bg-white rounded-xl shadow-sm border p-6 text-center">
            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h3 class="font-semibold text-gray-900 mb-2">Official Requirements</h3>
            <p class="text-sm text-gray-600">Validates photos against official Nepal government specifications (35mm × 45mm, 7:9 ratio)</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border p-6 text-center">
            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>
            <h3 class="font-semibold text-gray-900 mb-2">Privacy First</h3>
            <p class="text-sm text-gray-600">Photos are automatically deleted within seconds. No accounts, no history, no tracking.</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border p-6 text-center">
            <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
            </div>
            <h3 class="font-semibold text-gray-900 mb-2">Fast & Free</h3>
            <p class="text-sm text-gray-600">Process photos instantly in your browser. No sign-up required, completely free to use.</p>
        </div>
    </div>

    <!-- Tool Links -->
    <div class="text-center">
        <h2 class="text-2xl font-bold text-gray-900 mb-6">Available Tools</h2>
        <div class="flex flex-wrap justify-center gap-4">
            <a href="{{ route('tool.nepal-pp-size') }}" class="inline-flex items-center px-6 py-3 bg-primary text-white rounded-lg font-medium hover:bg-blue-700 transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                PP Size Validator
            </a>
            <a href="{{ route('tool.reduce-size') }}" class="inline-flex items-center px-6 py-3 bg-white text-gray-800 border rounded-lg font-medium hover:bg-gray-50 transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                </svg>
                Reduce Size
            </a>
            <a href="{{ route('tool.photo-editor') }}" class="inline-flex items-center px-6 py-3 bg-white text-gray-800 border rounded-lg font-medium hover:bg-gray-50 transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Photo Editor
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function uploadTool() {
    return {
        dragOver: false,
        processing: false,
        hasResult: false,
        error: null,
        previewUrl: null,
        isValid: false,
        validationChecks: [],

        handleDrop(event) {
            this.dragOver = false;
            const file = event.dataTransfer.files[0];
            if (file) this.processFile(file);
        },

        handleFileSelect(event) {
            const file = event.target.files[0];
            if (file) this.processFile(file);
        },

        async processFile(file) {
            const check = checkFileSize(file);
            if (!check.valid) {
                this.error = check.error;
                return;
            }

            this.processing = true;
            this.error = null;
            this.previewUrl = URL.createObjectURL(file);

            try {
                const response = await uploadFile('/validate', file);
                
                this.validationChecks = [
                    {
                        label: 'Dimensions',
                        value: `${response.data.width} × ${response.data.height} px`,
                        pass: response.data.aspect_ratio_valid
                    },
                    {
                        label: 'Aspect Ratio',
                        value: response.data.aspect_ratio_formatted || 'N/A',
                        pass: response.data.aspect_ratio_valid
                    },
                    {
                        label: 'File Size',
                        value: response.meta?.file_size_formatted || formatBytes(file.size),
                        pass: file.size <= 2 * 1024 * 1024
                    },
                    {
                        label: 'Format',
                        value: response.data.format?.toUpperCase() || 'Unknown',
                        pass: true
                    }
                ];

                this.isValid = response.data.aspect_ratio_valid && file.size <= 2 * 1024 * 1024;
                this.hasResult = true;

                // Clean up the file on server if token provided
                if (response.data.token) {
                    deleteFile(response.data.token).catch(() => {});
                }
            } catch (err) {
                this.error = err.errors?.[0] || 'Failed to process image';
            } finally {
                this.processing = false;
            }
        },

        reset() {
            this.hasResult = false;
            this.error = null;
            this.previewUrl = null;
            this.validationChecks = [];
            this.isValid = false;
        }
    };
}
</script>
@endpush
