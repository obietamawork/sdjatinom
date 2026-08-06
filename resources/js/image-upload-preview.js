/**
 * SD Negeri 1 Jatinom — Image Upload Preview
 *
 * Provides client-side image preview before form submission.
 * Uses URL.createObjectURL() and cleans up object URLs to prevent memory leaks.
 * Supports multiple instances per page.
 * Does not upload files before form submission.
 * No external requests are made.
 * Errors do not block normal form submission.
 */

(function () {
    'use strict';

    function init() {
        var fileInputs = document.querySelectorAll('input[type="file"][accept*="image"]');

        fileInputs.forEach(function (input) {
            setupInput(input);
        });
    }

    function setupInput(input) {
        var fieldId = input.id;
        var mbGroup = input.closest('.mb-3');
        if (!mbGroup) return;

        var previewRegion = mbGroup.querySelector('[aria-label="Pratinjau gambar"]');
        if (!previewRegion) return;

        var newPreviewDiv = previewRegion.querySelector('.new-preview');
        if (!newPreviewDiv) return;

        var previewImg = newPreviewDiv.querySelector('.preview-image');
        var clearBtn = newPreviewDiv.querySelector('[aria-label="Hapus pilihan gambar"]');
        if (!previewImg || !clearBtn) return;

        var currentObjectUrl = null;

        function revokeObjectUrl() {
            if (currentObjectUrl) {
                URL.revokeObjectURL(currentObjectUrl);
                currentObjectUrl = null;
            }
        }

        input.addEventListener('change', function () {
            revokeObjectUrl();

            var file = input.files ? input.files[0] : null;

            if (file) {
                // Validate file type on client side only
                var validTypes = ['image/jpeg', 'image/png', 'image/webp'];
                if (validTypes.indexOf(file.type) === -1) {
                    newPreviewDiv.classList.add('d-none');
                    clearBtn.classList.add('d-none');
                    return;
                }

                try {
                    currentObjectUrl = URL.createObjectURL(file);
                    previewImg.src = currentObjectUrl;
                    newPreviewDiv.classList.remove('d-none');
                    clearBtn.classList.remove('d-none');
                } catch (e) {
                    // Silently fail — form submission still works
                    newPreviewDiv.classList.add('d-none');
                    clearBtn.classList.add('d-none');
                }
            } else {
                newPreviewDiv.classList.add('d-none');
                clearBtn.classList.add('d-none');
                previewImg.src = '';
            }
        });

        clearBtn.addEventListener('click', function (e) {
            e.preventDefault();
            revokeObjectUrl();
            input.value = '';
            previewImg.src = '';
            newPreviewDiv.classList.add('d-none');
            clearBtn.classList.add('d-none');
        });
    }

    // Initialize when the DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();