@extends('layouts.app')

@section('title', 'Nepal Form Photo Editor - Crop, Rotate, Flip')
@section('description', 'Edit your photo for Nepal forms. Crop to passport size, rotate, flip, or convert to black and white. Simple, fast, and privacy-focused.')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="text-center mb-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-4">
            Form Photo Editor
        </h1>
        <p class="text-gray-600">
            Make simple edits to your photo: crop, rotate, flip, or convert to black & white.
        </p>
    </div>

    <!-- Editor Tool -->
    <div x-data="photoEditor()">
        <!-- Upload Zone -->
        <div
            x-show="!hasImage && !processing"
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
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
            <p class="text-lg font-medium text-gray-700 mb-2">Drop your photo here to edit</p>
            <p class="text-sm text-gray-500">JPEG, PNG, WebP (max 20MB)</p>
        </div>

        <!-- Editor Interface -->
        <div x-show="hasImage" class="bg-white rounded-xl shadow-sm border overflow-hidden">
            <!-- Preview Area -->
            <div class="bg-gray-800 p-4 flex justify-center items-center min-h-[300px]">
                <img :src="currentPreview" class="max-h-80 rounded">
            </div>

            <!-- Edit Tools -->
            <div class="p-6 border-b">
                <h3 class="font-medium text-gray-900 mb-4">Edit Tools</h3>

                <!-- Quick Actions -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
                    <!-- Rotate Left -->
                    <button
                        x-on:click="applyEdit('rotate', { degrees: -90 })"
                        :disabled="processing"
                        class="flex flex-col items-center p-4 border rounded-lg hover:bg-gray-50 disabled:opacity-50"
                    >
                        <svg class="w-6 h-6 mb-2 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span class="text-sm text-gray-700">Rotate Left</span>
                    </button>

                    <!-- Rotate Right -->
                    <button
                        x-on:click="applyEdit('rotate', { degrees: 90 })"
                        :disabled="processing"
                        class="flex flex-col items-center p-4 border rounded-lg hover:bg-gray-50 disabled:opacity-50"
                    >
                        <svg class="w-6 h-6 mb-2 text-gray-600 transform scale-x-[-1]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span class="text-sm text-gray-700">Rotate Right</span>
                    </button>

                    <!-- Flip Horizontal -->
                    <button
                        x-on:click="applyEdit('flip', { direction: 'horizontal' })"
                        :disabled="processing"
                        class="flex flex-col items-center p-4 border rounded-lg hover:bg-gray-50 disabled:opacity-50"
                    >
                        <svg class="w-6 h-6 mb-2 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                        <span class="text-sm text-gray-700">Flip H</span>
                    </button>

                    <!-- Flip Vertical -->
                    <button
                        x-on:click="applyEdit('flip', { direction: 'vertical' })"
                        :disabled="processing"
                        class="flex flex-col items-center p-4 border rounded-lg hover:bg-gray-50 disabled:opacity-50"
                    >
                        <svg class="w-6 h-6 mb-2 text-gray-600 transform rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                        <span class="text-sm text-gray-700">Flip V</span>
                    </button>
                </div>

                <!-- B&W -->
                <div class="mb-6">
                    <button
                        x-on:click="applyEdit('blackandwhite', {})"
                        :disabled="processing"
                        class="w-full flex items-center justify-center p-4 border rounded-lg hover:bg-gray-50 disabled:opacity-50"
                    >
                        <svg class="w-6 h-6 mr-2 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <span class="text-gray-700">Convert to Black & White</span>
                    </button>
                </div>

                <!-- Crop Section -->
                <div class="border-t pt-4">
                    <h4 class="font-medium text-gray-700 mb-3">Manual Crop</h4>
                    <div class="grid grid-cols-4 gap-2 mb-3">
                        <div>
                            <label class="text-xs text-gray-500">X</label>
                            <input type="number" x-model.number="cropParams.x" min="0" class="w-full border rounded px-2 py-1 text-sm">
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">Y</label>
                            <input type="number" x-model.number="cropParams.y" min="0" class="w-full border rounded px-2 py-1 text-sm">
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">Width</label>
                            <input type="number" x-model.number="cropParams.width" min="1" class="w-full border rounded px-2 py-1 text-sm">
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">Height</label>
                            <input type="number" x-model.number="cropParams.height" min="1" class="w-full border rounded px-2 py-1 text-sm">
                        </div>
                    </div>
                    <button
                        x-on:click="applyEdit('crop', cropParams)"
                        :disabled="processing || !cropParams.width || !cropParams.height"
                        class="w-full bg-gray-100 text-gray-700 px-4 py-2 rounded-lg font-medium hover:bg-gray-200 transition disabled:opacity-50"
                    >
                        Apply Crop
                    </button>
                </div>
            </div>

            <!-- Status & Download -->
            <div class="p-6 bg-gray-50">
                <!-- Processing indicator -->
                <div x-show="processing" class="text-center py-4">
                    <div class="animate-spin w-8 h-8 border-4 border-primary border-t-transparent rounded-full mx-auto mb-2"></div>
                    <p class="text-sm text-gray-600">Applying edit...</p>
                </div>

                <!-- Error -->
                <div x-show="error" class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
                    <p class="text-red-700 text-sm" x-text="error"></p>
                </div>

                <!-- File Info -->
                <div x-show="!processing" class="flex items-center justify-between mb-4">
                    <div class="text-sm text-gray-600">
                        <template x-if="token">
                            <span>
                                Size: <strong x-text="currentSize"></strong> |
                                Expires in: <strong x-text="formatTime(remainingSeconds)"></strong>
                            </span>
                        </template>
                        <template x-if="!token">
                            <span>Upload a photo to start editing</span>
                        </template>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex gap-3">
                    <a
                        :href="token ? `/api/v1/file/${token}?download=1` : '#'"
                        class="flex-1 bg-green-600 text-white px-4 py-3 rounded-lg font-medium hover:bg-green-700 transition text-center"
                        :class="{ 'opacity-50 pointer-events-none': !token || remainingSeconds <= 0 }"
                    >
                        Download
                    </a>
                    <button
                        x-on:click="deleteAndReset()"
                        class="bg-red-50 text-red-600 border border-red-200 px-4 py-3 rounded-lg font-medium hover:bg-red-100 transition"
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
function photoEditor() {
    return {
        dragOver: false,
        hasImage: false,
        selectedFile: null,
        token: null,
        currentPreview: null,
        currentSize: null,
        processing: false,
        error: null,
        remainingSeconds: 0,
        countdownInterval: null,
        cropParams: { x: 0, y: 0, width: 0, height: 0 },

        handleDrop(event) {
            this.dragOver = false;
            const file = event.dataTransfer.files[0];
            if (file) this.uploadNewFile(file);
        },

        handleFileSelect(event) {
            const file = event.target.files[0];
            if (file) this.uploadNewFile(file);
        },

        async uploadNewFile(file) {
            const check = checkFileSize(file);
            if (!check.valid) {
                this.error = check.error;
                return;
            }

            this.selectedFile = file;
            this.processing = true;
            this.error = null;

            try {
                // Use reduce endpoint with continue_editing to get a token for editing session
                const response = await uploadFile('/reduce', file, {
                    continue_editing: '1'
                });

                this.token = response.data.token;
                this.currentPreview = `/api/v1/file/${this.token}?t=${Date.now()}`;
                this.currentSize = response.meta?.final_size_formatted;
                this.hasImage = true;

                this.startCountdown(response.meta?.expires_in_seconds || 600);
            } catch (err) {
                this.error = err.errors?.[0] || 'Failed to upload image';
            } finally {
                this.processing = false;
            }
        },

        async applyEdit(operation, params) {
            if (!this.token) return;

            this.processing = true;
            this.error = null;

            try {
                const formData = new FormData();
                formData.append('token', this.token);
                formData.append('operation', operation);
                formData.append('continue_editing', '1');

                for (const [key, value] of Object.entries(params)) {
                    formData.append(key, value);
                }

                const response = await fetch('/api/v1/edit', {
                    method: 'POST',
                    body: formData,
                    headers: { 'Accept': 'application/json' }
                });

                const data = await response.json();

                if (!response.ok) {
                    throw data;
                }

                // Update to new token
                this.token = data.data.token;
                this.currentPreview = `/api/v1/file/${this.token}?t=${Date.now()}`;
                this.currentSize = data.meta?.file_size_formatted;

                // Reset countdown
                this.resetCountdown(data.meta?.expires_in_seconds || 600);
            } catch (err) {
                this.error = err.errors?.[0] || 'Edit failed';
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

        resetCountdown(seconds) {
            if (this.countdownInterval) clearInterval(this.countdownInterval);
            this.startCountdown(seconds);
        },

        async deleteAndReset() {
            if (this.token) {
                try {
                    await deleteFile(this.token);
                } catch (err) {
                    // Ignore
                }
            }

            if (this.countdownInterval) clearInterval(this.countdownInterval);
            this.hasImage = false;
            this.selectedFile = null;
            this.token = null;
            this.currentPreview = null;
            this.currentSize = null;
            this.error = null;
            this.remainingSeconds = 0;
        },

        formatTime
    };
}
</script>
@endpush
