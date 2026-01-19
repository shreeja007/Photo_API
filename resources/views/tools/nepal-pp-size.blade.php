@extends('layouts.app')

@section('title', 'Nepal Passport Size Photo Validator - 35mm × 45mm')
@section('description', 'Validate your photo against Nepal passport requirements. Check 35mm × 45mm dimensions, aspect ratio 7:9, and file size under 2MB.')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="text-center mb-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-4">
            Nepal Passport Size Photo Validator
        </h1>
        <p class="text-gray-600">
            Check if your photo meets Nepal passport photo requirements:
            <strong>35mm × 45mm</strong> (aspect ratio 7:9), file size <strong>under 2MB</strong>.
        </p>
    </div>

    <!-- Requirements Box -->
    <div class="bg-blue-50 border border-blue-200 rounded-xl p-6 mb-8">
        <h2 class="font-semibold text-blue-900 mb-3">Nepal Passport Photo Requirements</h2>
        <ul class="text-sm text-blue-800 space-y-1">
            <li>✓ Size: 35mm × 45mm (aspect ratio 7:9)</li>
            <li>✓ File size: Under 2MB</li>
            <li>✓ Background: Plain white or light-colored</li>
            <li>✓ Face position: Centered, clearly visible</li>
            <li>✓ Formats: JPG, PNG, WebP</li>
        </ul>
        <p class="text-xs text-blue-600 mt-3">
            Note: This tool validates dimensions and file size only. Background color and face position are not automatically verified.
        </p>
    </div>

    <!-- Validator Tool -->
    <div x-data="ppValidator()">
        <!-- Upload Zone -->
        <div
            x-show="!result && !processing"
            x-on:drop.prevent="handleDrop($event)"
            x-on:dragover.prevent="dragOver = true"
            x-on:dragleave.prevent="dragOver = false"
            :class="{ 'drag-over': dragOver }"
            class="upload-zone border-2 border-dashed border-gray-300 rounded-xl p-12 text-center cursor-pointer hover:border-primary hover:bg-blue-50"
            x-on:click="$refs.fileInput.click()"
        >
            <input
                type="file"
                x-ref="fileInput"
                x-on:change="handleFileSelect($event)"
                accept="image/jpeg,image/png,image/webp"
                class="hidden"
            >

            <svg class="w-16 h-16 mx-auto mb-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <p class="text-lg font-medium text-gray-700 mb-2">Drop your passport photo here</p>
            <p class="text-sm text-gray-500">or click to browse</p>
        </div>

        <!-- Processing -->
        <div x-show="processing" class="bg-white rounded-xl shadow-sm border p-12 text-center">
            <div class="animate-spin w-12 h-12 border-4 border-primary border-t-transparent rounded-full mx-auto mb-4"></div>
            <p class="text-gray-600">Validating your photo...</p>
        </div>

        <!-- Error -->
        <div x-show="error" class="bg-red-50 border border-red-200 rounded-xl p-6">
            <p class="text-red-700" x-text="error"></p>
            <button x-on:click="reset()" class="mt-4 text-sm text-red-600 hover:underline">Try again</button>
        </div>

        <!-- Result -->
        <div x-show="result" class="bg-white rounded-xl shadow-sm border overflow-hidden">
            <!-- Header -->
            <div class="p-6 border-b" :class="result?.data?.valid ? 'bg-green-50' : 'bg-red-50'">
                <div class="flex items-center">
                    <template x-if="result?.data?.valid">
                        <div class="flex items-center text-green-700">
                            <svg class="w-10 h-10 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div>
                                <h3 class="text-xl font-bold">Valid for Nepal Forms</h3>
                                <p class="text-sm opacity-75">Your photo meets the requirements</p>
                            </div>
                        </div>
                    </template>
                    <template x-if="!result?.data?.valid">
                        <div class="flex items-center text-red-700">
                            <svg class="w-10 h-10 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div>
                                <h3 class="text-xl font-bold">Not Valid</h3>
                                <p class="text-sm opacity-75">Photo needs adjustments</p>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Details -->
            <div class="p-6">
                <!-- Errors -->
                <template x-if="result?.errors?.length > 0">
                    <div class="mb-6">
                        <h4 class="font-medium text-red-800 mb-2">Issues Found:</h4>
                        <ul class="text-red-700 text-sm space-y-1">
                            <template x-for="err in result.errors" :key="err">
                                <li class="flex items-start">
                                    <span class="mr-2">✗</span>
                                    <span x-text="err"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>

                <!-- Warnings -->
                <template x-if="result?.meta?.warnings?.length > 0">
                    <div class="mb-6">
                        <h4 class="font-medium text-yellow-700 mb-2">Warnings:</h4>
                        <ul class="text-yellow-700 text-sm space-y-1">
                            <template x-for="warn in result.meta.warnings" :key="warn">
                                <li class="flex items-start">
                                    <span class="mr-2">⚠</span>
                                    <span x-text="warn"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>

                <!-- Check Results -->
                <div class="bg-gray-50 rounded-lg p-4">
                    <h4 class="font-medium text-gray-700 mb-3">Validation Details:</h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Dimensions:</span>
                            <span x-text="`${result?.meta?.details?.dimensions?.width}×${result?.meta?.details?.dimensions?.height}px`"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Aspect Ratio:</span>
                            <span :class="result?.meta?.details?.aspect_ratio?.valid ? 'text-green-600' : 'text-red-600'">
                                <span x-text="result?.meta?.details?.aspect_ratio?.valid ? '✓ ' : '✗ '"></span>
                                <span x-text="result?.meta?.details?.aspect_ratio?.actual"></span>
                                <span class="text-gray-400">(target: 0.7778)</span>
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">File Size:</span>
                            <span :class="result?.meta?.details?.file_size?.valid ? 'text-green-600' : 'text-red-600'">
                                <span x-text="result?.meta?.details?.file_size?.valid ? '✓ ' : '✗ '"></span>
                                <span x-text="result?.meta?.details?.file_size?.formatted"></span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Auto-fix suggestion -->
                <template x-if="!result?.data?.valid && result?.data?.can_autofix">
                    <div class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <p class="text-blue-800 text-sm mb-3">
                            <strong>Good news!</strong> This photo can be automatically fixed to meet the requirements.
                        </p>
                        <a
                            href="{{ route('home') }}"
                            class="inline-block bg-primary text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700"
                        >
                            Auto-Fix This Photo →
                        </a>
                    </div>
                </template>

                <!-- Manual crop suggestion -->
                <template x-if="!result?.data?.valid && !result?.data?.can_autofix && result?.data?.autofix_reason">
                    <div class="mt-6 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                        <p class="text-yellow-800 text-sm" x-text="result?.data?.autofix_reason"></p>
                        <a
                            href="{{ route('tool.photo-editor') }}"
                            class="inline-block mt-3 bg-yellow-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-yellow-700"
                        >
                            Open in Photo Editor →
                        </a>
                    </div>
                </template>
            </div>

            <!-- Footer -->
            <div class="border-t p-4">
                <button x-on:click="reset()" class="text-gray-600 hover:text-primary text-sm">
                    ← Validate another photo
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function ppValidator() {
    return {
        dragOver: false,
        processing: false,
        error: null,
        result: null,

        handleDrop(event) {
            this.dragOver = false;
            const file = event.dataTransfer.files[0];
            if (file) this.validateFile(file);
        },

        handleFileSelect(event) {
            const file = event.target.files[0];
            if (file) this.validateFile(file);
        },

        async validateFile(file) {
            const check = checkFileSize(file);
            if (!check.valid) {
                this.error = check.error;
                return;
            }

            this.processing = true;
            this.error = null;

            try {
                const response = await uploadFile('/validate', file);
                this.result = response;
            } catch (err) {
                this.error = err.errors?.[0] || 'Validation failed';
            } finally {
                this.processing = false;
            }
        },

        reset() {
            this.result = null;
            this.error = null;
        }
    };
}
</script>
@endpush
