/**
 * YouTube Click-to-Load — Privacy-first video embedding
 *
 * No iframes or YouTube requests are made on page load.
 * The iframe is created only after the user clicks the play button.
 */

document.addEventListener('DOMContentLoaded', function () {
    const containers = document.querySelectorAll('[data-click-to-load]');

    containers.forEach(function (container) {
        const playButton = container.querySelector('[data-play-button]');
        const youtubeId = container.getAttribute('data-youtube-id');
        const privacyEmbedUrl = container.getAttribute('data-youtube-privacy-url');

        if (!playButton || !youtubeId || !privacyEmbedUrl) {
            return;
        }

        playButton.addEventListener('click', function () {
            // Create the iframe only on user interaction
            const iframe = document.createElement('iframe');

            iframe.src = privacyEmbedUrl;
            iframe.title = 'Video YouTube: ' + (container.getAttribute('data-youtube-id') || '');
            iframe.allow = 'accelerometer; gyroscope; encrypted-media';
            iframe.allowFullscreen = true;
            iframe.loading = 'lazy';
            iframe.style.position = 'absolute';
            iframe.style.top = '0';
            iframe.style.left = '0';
            iframe.style.width = '100%';
            iframe.style.height = '100%';
            iframe.style.border = '0';

            // Remove placeholder content
            const placeholder = container.firstElementChild;
            if (placeholder) {
                placeholder.remove();
            }

            container.appendChild(iframe);
        });
    });
});