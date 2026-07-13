@php
    $id = $getId();
    $statePath = $getStatePath();
    $isRequired = $isRequired();
    $isDisabled = $isDisabled();
    $acceptedFileTypes = $getAcceptedFileTypes() ? implode(',', (array) $getAcceptedFileTypes()) : '';
    $maxSize = $getMaxSize();
    $directory = $getDirectory();
@endphp

<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div
        x-data="passportPhotoCropComponent({
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }},
            acceptedFileTypes: '{{ $acceptedFileTypes }}',
            maxSize: {{ $maxSize }},
            directory: '{{ $directory }}',
            isRequired: {{ $isRequired ? 'true' : 'false' }},
            isDisabled: {{ $isDisabled ? 'true' : 'false' }}
        })"
        @keydown.window="handleKeyboardPaste($event)"
        class="passport-photo-crop-component"
    >
        <!-- Upload Section (no photo) -->
        <div x-show="!state && !cropperModal && !pdfPageSelector && !pdfIncompatibleWarning" class="mb-4 space-y-3">
            <!-- File Upload Button -->
            <label class="cursor-pointer block w-full">
                <div class="px-8 py-6 bg-blue-600 text-white border-2 border-blue-700 rounded-lg shadow-lg hover:bg-blue-700 hover:shadow-xl active:transform active:scale-98 focus-within:ring-4 focus-within:ring-blue-300 transition-all duration-200 text-center font-bold"
                     style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); border: 2px solid #1e40af;">
                    <div class="text-lg mb-2">{{ __('railsky.components.passport_photo.upload_button_heading') }}</div>
                    <div class="text-sm font-normal opacity-90">{{ __('railsky.components.passport_photo.upload_button_sub', ['size' => number_format($maxSize / 1024, 0)]) }}</div>
                </div>
                <input
                    type="file"
                    x-ref="fileInput"
                    @change="handleFileUpload"
                    :accept="acceptedFileTypes"
                    :disabled="isDisabled"
                    class="hidden"
                />
            </label>

            <!-- Paste from Clipboard Button -->
            <button
                type="button"
                @click="pasteFromClipboard"
                class="cursor-pointer block w-full px-8 py-6 bg-green-600 text-white border-2 border-green-700 rounded-lg shadow-lg hover:bg-green-700 hover:shadow-xl active:transform active:scale-98 focus:ring-4 focus:ring-green-300 transition-all duration-200 text-center font-bold"
                style="background: linear-gradient(135deg, #059669 0%, #047857 100%); border: 2px solid #065f46;"
                :disabled="isDisabled"
            >
                <div class="text-lg mb-2">{{ __('railsky.components.passport_photo.paste_button_heading') }}</div>
                <div class="text-sm font-normal opacity-90">{{ __('railsky.components.passport_photo.paste_button_sub') }}</div>
            </button>

            <!-- Instructions -->
            <div class="text-center text-xs text-gray-500 bg-blue-50 border border-blue-200 rounded-lg p-3">
                <p><strong>{{ __('railsky.components.passport_photo.tip_label') }}</strong> {{ __('railsky.components.passport_photo.tip_text') }}</p>
            </div>
        </div>

        <!-- Current Photo Display -->
        <div x-show="state && !cropperModal && !pdfPageSelector && !pdfIncompatibleWarning" class="mb-4">
            <div class="flex items-center space-x-3 p-3 border border-gray-300 rounded-md bg-white">
                <div class="flex-shrink-0">
                    <img :src="getPhotoUrl(state)" class="w-16 h-20 object-cover border border-gray-200 rounded" alt="{{ __('railsky.components.passport_photo.photo_title') }}">
                </div>
                <div class="flex-grow">
                    <p class="text-sm font-medium text-gray-900">{{ __('railsky.components.passport_photo.photo_title') }}</p>
                    <p class="text-xs text-gray-500">{{ __('railsky.components.passport_photo.photo_ready') }}</p>
                </div>
                <div class="flex-shrink-0 flex flex-col space-y-2">
                    <button
                        type="button"
                        @click="editPhoto"
                        class="px-6 py-3 text-sm font-bold bg-blue-600 text-white border-2 border-blue-700 rounded-lg shadow-lg hover:bg-blue-700 hover:shadow-xl active:transform active:scale-95 focus:outline-none focus:ring-4 focus:ring-blue-300 transition-all duration-200 cursor-pointer"
                        :disabled="isDisabled"
                        style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); border: 2px solid #1e40af;"
                    >
                        {{ __('railsky.components.passport_photo.edit_button') }}
                    </button>
                    <button
                        type="button"
                        @click="removePhoto"
                        class="px-6 py-3 text-sm font-bold bg-red-600 text-white border-2 border-red-700 rounded-lg shadow-lg hover:bg-red-700 hover:shadow-xl active:transform active:scale-95 focus:outline-none focus:ring-4 focus:ring-red-300 transition-all duration-200 cursor-pointer"
                        :disabled="isDisabled"
                        style="background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%); border: 2px solid #b91c1c;"
                    >
                        {{ __('railsky.components.passport_photo.remove_button') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- PDF Incompatible Warning -->
        <div x-show="pdfIncompatibleWarning && !cropperModal && !pdfPageSelector" class="mb-6">
            <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3 flex-1">
                        <h3 class="text-sm font-medium text-red-800">
                            {{ __('railsky.components.passport_photo.pdf_incompatible_title') }}
                        </h3>
                        <div class="mt-2 text-sm text-red-700">
                            <p>{{ __('railsky.components.passport_photo.pdf_incompatible_intro') }}</p>
                            <ul class="mt-1 list-disc pl-5">
                                <li>{{ __('railsky.components.passport_photo.pdf_incompatible_reason_password') }}</li>
                                <li>{{ __('railsky.components.passport_photo.pdf_incompatible_reason_encryption') }}</li>
                                <li>{{ __('railsky.components.passport_photo.pdf_incompatible_reason_version') }}</li>
                            </ul>
                        </div>
                        <div class="mt-4">
                            <h4 class="text-sm font-medium text-red-800 mb-2">{{ __('railsky.components.passport_photo.solutions_heading') }}</h4>
                            <div class="text-sm text-red-700 space-y-1">
                                <p>• <strong>{{ __('railsky.components.passport_photo.solution_screenshot') }}</strong> {{ __('railsky.components.passport_photo.solution_screenshot_text') }}</p>
                                <p>• <strong>{{ __('railsky.components.passport_photo.solution_convert') }}</strong> {{ __('railsky.components.passport_photo.solution_convert_text') }}</p>
                                <p>• <strong>{{ __('railsky.components.passport_photo.solution_direct') }}</strong> {{ __('railsky.components.passport_photo.solution_direct_text') }}</p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <button
                                type="button"
                                @click="pdfIncompatibleWarning = false; $refs.fileInput.value = ''"
                                class="px-6 py-3 text-sm font-bold bg-blue-600 text-white border-2 border-blue-700 rounded-lg shadow-lg hover:bg-blue-700 hover:shadow-xl active:transform active:scale-95 focus:outline-none focus:ring-4 focus:ring-blue-300 transition-all duration-200 cursor-pointer"
                                style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); border: 2px solid #1e40af;"
                            >
                                {{ __('railsky.components.passport_photo.choose_other_file') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- PDF Page Selector Modal -->
        <div
            x-show="pdfPageSelector"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 overflow-y-auto"
            style="display: none;"
        >
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>

                <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
                    <div class="mb-4">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">
                            {{ __('railsky.components.passport_photo.select_pdf_page_heading') }}
                        </h3>
                        <p class="mt-2 text-sm text-gray-500" x-text="{{ Js::from(__('railsky.components.passport_photo.select_pdf_page_description', ['pages' => '__PAGES__'])) }}.replace('__PAGES__', pdfNumPages)">
                        </p>
                        <div class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-md">
                            <p class="text-xs text-blue-800">
                                {{ __('railsky.components.passport_photo.select_pdf_page_tip') }}
                            </p>
                        </div>
                    </div>

                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('railsky.components.passport_photo.page_label') }}</label>
                        <select
                            x-model.number="selectedPdfPage"
                            class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                        >
                            <template x-for="page in Array.from({length: pdfNumPages}, (_, i) => i + 1)" :key="page">
                                <option :value="page" x-text="{{ Js::from(__('railsky.components.passport_photo.page_option')) }}.replace(':page', page)"></option>
                            </template>
                        </select>
                    </div>

                    <div class="flex justify-end space-x-4">
                        <button
                            type="button"
                            @click="cleanupPdf(); $refs.fileInput.value = ''"
                            class="px-6 py-3 text-sm font-bold bg-gray-200 text-gray-800 border-2 border-gray-400 rounded-lg shadow-lg hover:bg-gray-300 hover:shadow-xl active:transform active:scale-95 focus:outline-none focus:ring-4 focus:ring-gray-300 transition-all duration-200 cursor-pointer"
                            style="background: linear-gradient(135deg, #f3f4f6 0%, #d1d5db 100%); border: 2px solid #9ca3af;"
                        >
                            {{ __('railsky.components.passport_photo.cancel_button') }}
                        </button>
                        <button
                            type="button"
                            @click="loadPdfPage(selectedPdfPage)"
                            class="px-6 py-3 text-sm font-bold bg-blue-600 text-white border-2 border-blue-700 rounded-lg shadow-lg hover:bg-blue-700 hover:shadow-xl active:transform active:scale-95 focus:outline-none focus:ring-4 focus:ring-blue-300 transition-all duration-200 cursor-pointer"
                            style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); border: 2px solid #1e40af;"
                        >
                            {{ __('railsky.components.passport_photo.load_page_button') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cropper Modal -->
        <div
            x-show="cropperModal"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 overflow-y-auto"
            style="display: none;"
        >
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>

                <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full sm:p-6">
                    <div class="mb-4">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">
                            {{ __('railsky.components.passport_photo.crop_heading') }}
                        </h3>
                        <p class="mt-2 text-sm text-gray-500">
                            {{ __('railsky.components.passport_photo.crop_description') }}
                        </p>
                    </div>

                    <div class="mb-4">
                        <div class="max-h-96 overflow-hidden">
                            <img x-ref="cropperImage" class="max-w-full" style="display: none;">
                        </div>
                    </div>

                    <div class="flex justify-end space-x-4">
                        <button
                            type="button"
                            @click="cancelCrop"
                            class="px-6 py-3 text-sm font-bold bg-gray-200 text-gray-800 border-2 border-gray-400 rounded-lg shadow-lg hover:bg-gray-300 hover:shadow-xl active:transform active:scale-95 focus:outline-none focus:ring-4 focus:ring-gray-300 transition-all duration-200 cursor-pointer"
                            style="background: linear-gradient(135deg, #f3f4f6 0%, #d1d5db 100%); border: 2px solid #9ca3af;"
                        >
                            {{ __('railsky.components.passport_photo.cancel_button') }}
                        </button>
                        <button
                            type="button"
                            @click="saveCrop"
                            class="px-6 py-3 text-sm font-bold bg-green-600 text-white border-2 border-green-700 rounded-lg shadow-lg hover:bg-green-700 hover:shadow-xl active:transform active:scale-95 focus:outline-none focus:ring-4 focus:ring-green-300 transition-all duration-200 cursor-pointer"
                            style="background: linear-gradient(135deg, #059669 0%, #047857 100%); border: 2px solid #065f46;"
                        >
                            {{ __('railsky.components.passport_photo.save_crop_button') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function passportPhotoCropComponent(config) {
            return {
                state: config.state,
                acceptedFileTypes: config.acceptedFileTypes,
                maxSize: config.maxSize,
                directory: config.directory,
                isRequired: config.isRequired,
                isDisabled: config.isDisabled,
                cropperModal: false,
                cropper: null,
                originalFile: null,
                pdfPageSelector: false,
                pdfDocument: null,
                pdfNumPages: 0,
                selectedPdfPage: 1,
                pdfIncompatibleWarning: false,

                handleFileUpload(event) {
                    const file = event.target.files[0];
                    if (!file) return;

                    // Validate file size
                    if (file.size > this.maxSize * 1024) {
                        alert({{ Js::from(__('railsky.components.passport_photo.errors.file_too_large', ['size' => '__SIZE__'])) }}.replace('__SIZE__', this.maxSize / 1024));
                        return;
                    }

                    // Validate file type
                    const allowedTypes = this.acceptedFileTypes.split(',');
                    if (!allowedTypes.includes(file.type)) {
                        alert({{ Js::from(__('railsky.components.passport_photo.errors.unsupported_file_type')) }});
                        return;
                    }

                    this.originalFile = file;

                    if (file.type === 'application/pdf') {
                        this.handlePdfFile(file);
                    } else {
                        this.showCropModal(file);
                    }
                },

                async handlePdfFile(file) {
                    try {
                        console.log('Loading PDF file:', file.name, 'Size:', file.size);
                        const arrayBuffer = await file.arrayBuffer();
                        console.log('ArrayBuffer created, size:', arrayBuffer.byteLength);

                        // Clean up previous PDF if exists
                        if (this.pdfDocument) {
                            this.pdfDocument.destroy();
                            this.pdfDocument = null;
                        }

                        const loadingTask = pdfjsLib.getDocument({
                            data: arrayBuffer,
                            useSystemFonts: true,
                            verbosity: pdfjsLib.VerbosityLevel.WARNINGS,
                            disableAutoFetch: true,
                            disableStream: true,
                            disableRange: true,
                            cMapPacked: false,
                            standardFontDataUrl: null
                        });

                        const pdf = await loadingTask.promise;
                        console.log('PDF loaded successfully, pages:', pdf.numPages);

                        if (pdf.numPages === 0) {
                            throw new Error({{ Js::from(__('railsky.components.passport_photo.errors.pdf_no_pages')) }});
                        }

                        this.pdfDocument = pdf;
                        this.showPdfPageSelector(pdf.numPages);

                    } catch (error) {
                        console.error('PDF loading error:', error);
                        alert({{ Js::from(__('railsky.components.passport_photo.errors.pdf_load_failed', ['message' => ''])) }} + error.message);
                        this.$refs.fileInput.value = '';
                        this.pdfDocument = null;
                    }
                },

                showPdfPageSelector(numPages) {
                    this.pdfPageSelector = true;
                    this.pdfNumPages = numPages;
                    this.selectedPdfPage = 1;
                },

                async loadPdfPage(pageNumber) {
                    try {
                        const pageNum = parseInt(pageNumber, 10);
                        console.log('Loading PDF page:', pageNum, 'of', this.pdfNumPages);

                        if (pageNum < 1 || pageNum > this.pdfNumPages) {
                            throw new Error({{ Js::from(__('railsky.components.passport_photo.errors.invalid_page_number', ['page' => ''])) }} + pageNum);
                        }

                        if (!this.pdfDocument) {
                            throw new Error({{ Js::from(__('railsky.components.passport_photo.errors.pdf_not_available')) }});
                        }

                        let page;
                        try {
                            page = await this.pdfDocument.getPage(pageNum);
                            console.log('Page loaded successfully');
                        } catch (pageError) {
                            console.error('Error loading page:', pageError);

                            // Check if it's the known "private field" error
                            if (pageError.message && pageError.message.includes('private field')) {
                                throw new Error('PDF_INCOMPATIBLE');
                            }

                            // Try alternative approach with timeout for other errors
                            await new Promise(resolve => setTimeout(resolve, 100));
                            page = await this.pdfDocument.getPage(pageNum);
                        }

                        const scale = 1.2; // Further reduced scale
                        let viewport;
                        try {
                            viewport = page.getViewport({scale: scale});
                        } catch (viewportError) {
                            // Fallback without scale parameter
                            viewport = page.getViewport({scale: 1.0});
                        }
                        console.log('Viewport:', viewport.width, 'x', viewport.height);

                        const canvas = document.createElement('canvas');
                        const context = canvas.getContext('2d');

                        // Limit canvas size to prevent memory issues
                        const maxSize = 2048;
                        const actualScale = Math.min(scale, maxSize / Math.max(viewport.width, viewport.height));

                        if (actualScale !== scale) {
                            viewport = page.getViewport({scale: actualScale});
                        }

                        canvas.height = viewport.height;
                        canvas.width = viewport.width;

                        const renderContext = {
                            canvasContext: context,
                            viewport: viewport,
                            enableWebGL: false // Disable WebGL to avoid compatibility issues
                        };

                        let renderTask;
                        try {
                            renderTask = page.render(renderContext);
                            await renderTask.promise;
                            console.log('Page rendered successfully');
                        } catch (renderError) {
                            console.error('Render error:', renderError);
                            // Cancel render task if it exists
                            if (renderTask && renderTask.cancel) {
                                renderTask.cancel();
                            }
                            throw new Error({{ Js::from(__('railsky.components.passport_photo.errors.render_failed')) }});
                        }

                        // Convert canvas to blob and treat as image
                        canvas.toBlob((blob) => {
                            if (!blob) {
                                throw new Error({{ Js::from(__('railsky.components.passport_photo.errors.image_creation_failed')) }});
                            }
                            console.log('Canvas converted to blob, size:', blob.size);
                            const imageFile = new File([blob], `pdf-page-${pageNum}.png`, { type: 'image/png' });
                            this.pdfPageSelector = false;
                            this.showCropModal(imageFile);
                        }, 'image/png', 0.8);

                    } catch (error) {
                        console.error('Detailed PDF error:', error);
                        let errorMessage = error.message;

                        if (error.message === 'PDF_INCOMPATIBLE' || error.message.includes('private field')) {
                            this.showPdfIncompatibleMessage();
                            return;
                        }

                        alert({{ Js::from(__('railsky.components.passport_photo.errors.pdf_page_load_failed', ['message' => ''])) }} + errorMessage);
                        this.pdfPageSelector = false;
                        this.$refs.fileInput.value = '';
                    }
                },

                showCropModal(file) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.$refs.cropperImage.src = e.target.result;
                        this.$refs.cropperImage.style.display = 'block';
                        this.cropperModal = true;

                        this.$nextTick(() => {
                            this.initCropper();
                        });
                    };
                    reader.readAsDataURL(file);
                },

                initCropper() {
                    if (this.cropper) {
                        this.cropper.destroy();
                    }

                    // Initialize Cropper.js with fixed aspect ratio (4:5 = 20mm:25mm)
                    this.cropper = new Cropper(this.$refs.cropperImage, {
                        aspectRatio: 4/5, // 20mm:25mm ratio
                        viewMode: 2,
                        autoCropArea: 0.6,
                        responsive: true,
                        cropBoxResizable: true, // Allow resizing but maintain aspect ratio
                        dragMode: 'move',
                        guides: true,
                        highlight: true,
                        background: true,
                        modal: true,
                        movable: true,
                        rotatable: false,
                        scalable: true,
                        zoomable: true,
                        zoomOnTouch: true,
                        zoomOnWheel: true,
                        minCropBoxWidth: 50,
                        minCropBoxHeight: 62.5, // 50 * 1.25 to maintain 4:5 ratio
                        ready: function() {
                            // Cropper automatically sets up the initial crop box with correct aspect ratio
                        }.bind(this)
                    });
                },

                async saveCrop() {
                    if (!this.cropper) return;

                    // Get cropped canvas
                    const canvas = this.cropper.getCroppedCanvas({
                        width: 200, // 20mm at 10px/mm
                        height: 250, // 25mm at 10px/mm
                        imageSmoothingEnabled: true,
                        imageSmoothingQuality: 'high'
                    });

                    // Convert to blob
                    canvas.toBlob(async (blob) => {
                        const formData = new FormData();
                        formData.append('photo', blob, 'passport-photo.jpg');
                        formData.append('directory', this.directory);

                        try {
                            const response = await fetch('/admin/upload-cropped-photo', {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                },
                                body: formData
                            });

                            const result = await response.json();

                            if (result.success) {
                                this.state = result.filename;
                                this.closeCropModal();
                            } else {
                                alert({{ Js::from(__('railsky.components.passport_photo.errors.save_failed', ['message' => ''])) }} + result.message);
                            }
                        } catch (error) {
                            alert({{ Js::from(__('railsky.components.passport_photo.errors.save_failed_generic')) }});
                            console.error(error);
                        }
                    }, 'image/jpeg', 0.9);
                },

                cancelCrop() {
                    this.closeCropModal();
                    this.$refs.fileInput.value = '';
                },

                closeCropModal() {
                    if (this.cropper) {
                        this.cropper.destroy();
                        this.cropper = null;
                    }
                    this.cropperModal = false;
                    this.originalFile = null;
                },

                cleanupPdf() {
                    if (this.pdfDocument) {
                        try {
                            this.pdfDocument.destroy();
                        } catch (e) {
                            console.warn('Error destroying PDF:', e);
                        }
                        this.pdfDocument = null;
                    }
                    this.pdfPageSelector = false;
                    this.pdfNumPages = 0;
                    this.selectedPdfPage = 1;
                },

                editPhoto() {
                    if (this.state) {
                        // Load existing photo for re-cropping
                        fetch(`/storage/${this.state}`)
                            .then(response => response.blob())
                            .then(blob => {
                                const file = new File([blob], 'existing-photo.jpg', { type: 'image/jpeg' });
                                this.showCropModal(file);
                            });
                    }
                },

                getPhotoUrl(filename) {
                    return filename ? `/storage/${filename}` : '';
                },

                showPdfIncompatibleMessage() {
                    this.pdfPageSelector = false;
                    this.pdfIncompatibleWarning = true;
                    this.cleanupPdf();
                },

                async removePhoto() {
                    if (!confirm({{ Js::from(__('railsky.components.passport_photo.errors.remove_confirm')) }})) {
                        return;
                    }

                    try {
                        // Send request to remove photo from database
                        const response = await fetch('/admin/remove-passport-photo', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify({
                                employee_id: this.getEmployeeId()
                            })
                        });

                        const result = await response.json();

                        if (result.success) {
                            // Clear form state
                            this.state = null;
                            this.$refs.fileInput.value = '';

                            // Trigger Livewire to update the component
                            this.$wire.call('$refresh');
                        } else {
                            alert({{ Js::from(__('railsky.components.passport_photo.errors.remove_failed', ['message' => ''])) }} + (result.message || {{ Js::from(__('railsky.components.passport_photo.errors.remove_failed_unknown')) }}));
                        }
                    } catch (error) {
                        console.error('Error removing photo:', error);
                        alert({{ Js::from(__('railsky.components.passport_photo.errors.remove_failed', ['message' => ''])) }} + error.message);
                    }
                },

                getEmployeeId() {
                    // Try to get employee ID from URL or form data
                    const url = window.location.href;
                    const matches = url.match(/\/employees\/(\d+)/);
                    return matches ? matches[1] : null;
                },

                async pasteFromClipboard() {
                    try {
                        if (!navigator.clipboard || !navigator.clipboard.read) {
                            alert({{ Js::from(__('railsky.components.passport_photo.errors.clipboard_unsupported')) }});
                            return;
                        }

                        const clipboardItems = await navigator.clipboard.read();

                        for (const clipboardItem of clipboardItems) {
                            for (const type of clipboardItem.types) {
                                if (type.startsWith('image/')) {
                                    const blob = await clipboardItem.getType(type);

                                    // Convert blob to file
                                    const file = new File([blob], 'clipboard-image.png', { type: blob.type });

                                    // Process like a regular file upload
                                    this.originalFile = file;
                                    this.showCropModal(file);
                                    return;
                                }
                            }
                        }

                        alert({{ Js::from(__('railsky.components.passport_photo.errors.clipboard_empty')) }});

                    } catch (error) {
                        console.error('Clipboard error:', error);

                        if (error.name === 'NotAllowedError') {
                            alert({{ Js::from(__('railsky.components.passport_photo.errors.clipboard_denied')) }});
                        } else {
                            alert({{ Js::from(__('railsky.components.passport_photo.errors.clipboard_read_failed', ['message' => ''])) }} + error.message);
                        }
                    }
                },

                // Add keyboard shortcut for paste
                handleKeyboardPaste(event) {
                    if ((event.ctrlKey || event.metaKey) && event.key === 'v' &&
                        !this.state && !this.cropperModal && !this.pdfPageSelector && !this.pdfIncompatibleWarning) {
                        event.preventDefault();
                        this.pasteFromClipboard();
                    }
                }
            }
        }
    </script>

    @once
        @push('styles')
            <link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css" rel="stylesheet">
        @endpush

        @push('scripts')
            <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
            <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
            <script>
                // Configure PDF.js worker
                pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
            </script>
        @endpush
    @endonce
</x-dynamic-component>