@extends('layouts.app')

@section('title', 'Reduce Photo Size to Under 2MB - Nepal Form Photo Tool')
@section('description', 'Compress your photo to under 2MB for Nepal government form uploads. Automatic quality optimization with before/after comparison.')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="text-center mb-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-4">
            Reduce Photo Size to Under 2MB
        </h1>
        <p class="text-gray-600">
            Compress your photo to meet Nepal government form upload limits.
            Automatic optimization keeps quality as high as possible.
        </p>
    </div>

    <!-- Info Box -->
    <div class="bg-green-50 border border-green-200 rounded-xl p-6 mb-8">
        <h2 class="font-semibold text-green-900 mb-3">How It Works</h2>
        <ul class="text-sm text-green-800 space-y-1">
            <li>✓ Upload any photo up to 20MB</li>
            <li>✓ Automatic quality optimization</li>
            <li>✓ Target: Under 2MB output</li>
            <li>✓ See before/after file sizes</li>
            <li>✓ Fails clearly if quality would drop too low</li>
        </ul>
    </div>

    <!-- Reducer Tool -->
    <div x-data="sizeReducer()">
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
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
            </svg>
            <p class="text-lg font-medium text-gray-700 mb-2">Drop your photo here to reduce size</p>
            <p class="text-sm text-gray-500">or click to browse (max 20MB)</p>
        </div>

        <!-- Options before processing -->
        <div x-show="selectedFile && !processing && !result" class="bg-white rounded-xl shadow-sm border p-6 mt-4">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center">
                    <img :src="previewUrl" class="w-16 h-16 object-cover rounded-lg mr-4">
                    <div>
                        <p class="font-medium text-gray-900" x-text="selectedFile?.name"></p>
                        <p class="text-sm text-gray-500">
                            Original: <span class="font-medium text-red-600" x-text="formatBytes(selectedFile?.size)"></span>
                        </p>
                    </div>
                </div>
                <button x-on:click="clearFile()" class="text-gray-400 hover:text-red-500">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <label class="flex items-center mb-4">
                <input type="checkbox" x-model="continueEditing" class="rounded text-primary mr-2">
                <span class="text-sm text-gray-700">Keep file for 10 minutes (for further edits)</span>
            </label>

            <button
                x-on:click="reducePhoto()"
                class="w-full bg-green-600 text-white px-4 py-3 rounded-lg font-medium hover:bg-green-700 transition"
            >
                Reduce to Under 2MB
            </button>
        </div>

        <!-- Processing -->
        <div x-show="processing" class="bg-white rounded-xl shadow-sm border p-12 text-center">
            <div class="animate-spin w-12 h-12 border-4 border-green-600 border-t-transparent rounded-full mx-auto mb-4"></div>
            <p class="text-gray-600">Optimizing your photo...</p>
        </div>

        <!-- Error -->
        <div x-show="error" class="bg-red-50 border border-red-200 rounded-xl p-6">
            <p class="text-red-700" x-text="error"></p>
            <button x-on:click="reset()" class="mt-4 text-sm text-red-600 hover:underline">Try again</button>
        </div>

        <!-- Result -->
        <div x-show="result" class="bg-white rounded-xl shadow-sm border overflow-hidden">
            <!-- Preview -->
            <div class="bg-gray-100 p-4 flex justify-center">
                <img :src="result?.previewUrl" class="max-h-64 rounded shadow">
            </div>

            <!-- Size Comparison -->
            <div class="p-6">
                <div class="grid grid-cols-2 gap-4 mb-6">
                    <div class="bg-red-50 rounded-lg p-4 text-center">
                        <p class="text-sm text-red-600">Original</p>
                        <p class="text-2xl font-bold text-red-700" x-text="result?.meta?.original_size_formatted"></p>
                    </div>
                    <div class="bg-green-50 rounded-lg p-4 text-center">
                        <p class="text-sm text-green-600">Reduced</p>
                        <p class="text-2xl font-bold text-green-700" x-text="result?.meta?.final_size_formatted"></p>
                    </div>
                </div>

                <!-- Reduction Stats -->
                <template x-if="result?.data?.reduction_applied">
                    <div class="bg-gray-50 rounded-lg p-4 mb-6">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Reduction:</span>
                            <span class="text-green-600 font-medium" x-text="`${result?.meta?.reduction_percentage}%`"></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Final Quality:</span>
                            <span x-text="`${result?.meta?.final_quality}%`"></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Format:</span>
                            <span x-text="result?.meta?.output_format?.toUpperCase()"></span>
                        </div>
                    </div>
                </template>

                <template x-if="!result?.data?.reduction_applied">
                    <div class="bg-blue-50 rounded-lg p-4 mb-6 text-center">
                        <p class="text-blue-800 text-sm">
                            ✓ Your photo was already under 2MB!
                        </p>
                    </div>
                </template>

                <!-- Countdown -->
                <div class="mb-4 p-3 rounded-lg" :class="remainingSeconds <= 30 ? 'bg-red-50' : 'bg-blue-50'">
                    <div class="flex items-center justify-between">
                        <span class="text-sm" :class="remainingSeconds <= 30 ? 'text-red-600' : 'text-blue-600'">
                            <template x-if="remainingSeconds > 0">
                                <span>File expires in <strong x-text="formatTime(remainingSeconds)"></strong></span>
                            </template>
                            <template x-if="remainingSeconds <= 0">
                                <span class="text-red-600">File has expired</span>
                            </template>
                        </span>
                    </div>
                </div>

                <!-- Actions -->
                <div class="grid grid-cols-2 gap-3">
                    <a
                        :href="`/api/v1/file/${result?.data?.token}?download=1`"
                        class="bg-green-600 text-white px-4 py-3 rounded-lg font-medium hover:bg-green-700 transition text-center"
                        :class="{ 'opacity-50 pointer-events-none': remainingSeconds <= 0 }"
                    >
                        Download
                    </a>
                    <button
                        x-on:click="deleteAndReset()"
                        class="bg-gray-100 text-gray-700 border px-4 py-3 rounded-lg font-medium hover:bg-gray-200 transition"
                    >
                        Start Over
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function sizeReducer() {
    return {
        dragOver: false,
        selectedFile: null,
        previewUrl: null,
        processing: false,
        error: null,
        result: null,
        continueEditing: false,
        remainingSeconds: 0,
        countdownInterval: null,

        handleDrop(event) {
            this.dragOver = false;
            const file = event.dataTransfer.files[0];
            if (file) this.selectFile(file);
        },

        handleFileSelect(event) {
            const file = event.target.files[0];
            if (file) this.selectFile(file);
        },

        selectFile(file) {
            const check = checkFileSize(file);
            if (!check.valid) {
                this.error = check.error;
                return;
            }

            this.selectedFile = file;
            this.previewUrl = URL.createObjectURL(file);
            this.error = null;
        },

        clearFile() {
            if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
            this.selectedFile = null;
            this.previewUrl = null;
        },

        async reducePhoto() {
            this.processing = true;
            this.error = null;

            try {
                const response = await uploadFile('/reduce', this.selectedFile, {
                    continue_editing: this.continueEditing ? '1' : '0'
                });

                this.result = {
                    ...response,
                    previewUrl: `/api/v1/file/${response.data.token}`
                };

                this.startCountdown(response.meta?.expires_in_seconds || 30);
            } catch (err) {
                this.error = err.errors?.[0] || 'Reduction failed';
            } finally {
                this.processing = false;
            }
        },

        startCountdown(seconds) {
            this.remainingSeconds = seconds;
            this.countdownInterval = setInterval(() => {
                if (this.remainingSeconds > 0) {
                    this.remainingSeconds--;
                } else {
                    clearInterval(this.countdownInterval);
                }
            }, 1000);
        },

        async deleteAndReset() {
            if (this.result?.data?.token) {
                try {
                    await deleteFile(this.result.data.token);
                } catch (err) {
                    // Ignore
                }
            }
            this.reset();
        },

        reset() {
            if (this.countdownInterval) clearInterval(this.countdownInterval);
            this.clearFile();
            this.result = null;
            this.error = null;
            this.remainingSeconds = 0;
        },

        formatBytes,
        formatTime
    };
}
</script>
@endpush
