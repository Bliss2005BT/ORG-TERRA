document.addEventListener('DOMContentLoaded', () => {
  const MAX_LISTING_IMAGE_UPLOADS = 5;
  const MAX_DOCUMENT_SIZE = 5 * 1024 * 1024;
  const ALLOWED_DOCUMENT_MIME = ['application/pdf'];
  const ALLOWED_DOCUMENT_EXT = ['pdf'];
  const documentErrorBanner = document.getElementById('document-error-banner');

  if (documentErrorBanner) {
    documentErrorBanner.hidden = true;
    documentErrorBanner.textContent = '';
  }

  const formatBytes = (size) => `${(size / (1024 * 1024)).toFixed(2)} MB`;
  const createFileList = (files) => {
    const dataTransfer = new DataTransfer();
    files.forEach((file) => dataTransfer.items.add(file));
    return dataTransfer.files;
  };

  const showDocumentError = (message) => {
    if (!documentErrorBanner) {
      return;
    }
    documentErrorBanner.textContent = message;
    documentErrorBanner.hidden = false;
  };

  const clearDocumentError = () => {
    if (!documentErrorBanner) {
      return;
    }
    documentErrorBanner.textContent = '';
    documentErrorBanner.hidden = true;
  };

  const renderDocumentMeta = (input) => {
    const meta = document.querySelector(`[data-document-meta="${input.id}"]`);
    if (!meta) {
      return;
    }

    meta.innerHTML = '';
    const file = input.files && input.files[0] ? input.files[0] : null;
    if (!file) {
      return;
    }

    const card = document.createElement('div');
    card.className = 'document-meta-card';

    const name = document.createElement('span');
    name.className = 'document-meta-name';
    name.textContent = file.name;

    const size = document.createElement('span');
    size.className = 'document-meta-size';
    size.textContent = formatBytes(file.size);

    const removeButton = document.createElement('button');
    removeButton.type = 'button';
    removeButton.className = 'document-remove-btn';
    removeButton.textContent = 'Remove';
    removeButton.addEventListener('click', () => {
      input.value = '';
      meta.innerHTML = '';
      clearDocumentError();
    });

    card.appendChild(name);
    card.appendChild(size);
    card.appendChild(removeButton);
    meta.appendChild(card);
  };

  const validateDocumentInput = (input) => {
    clearDocumentError();
    const file = input.files && input.files[0] ? input.files[0] : null;
    if (!file) {
      renderDocumentMeta(input);
      return true;
    }

    const extension = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';
    if (file.size > MAX_DOCUMENT_SIZE) {
      showDocumentError('File size must be less than 5MB');
      input.value = '';
      renderDocumentMeta(input);
      return false;
    }

    if (!ALLOWED_DOCUMENT_MIME.includes(file.type) || !ALLOWED_DOCUMENT_EXT.includes(extension)) {
      showDocumentError('Only PDF files are allowed');
      input.value = '';
      renderDocumentMeta(input);
      return false;
    }

    renderDocumentMeta(input);
    return true;
  };

  document.querySelectorAll('[data-user-menu]').forEach((menu) => {
    const toggle = menu.querySelector('[data-user-menu-toggle]');
    if (!toggle) {
      return;
    }

    toggle.addEventListener('click', (event) => {
      event.stopPropagation();

      document.querySelectorAll('[data-user-menu].is-open').forEach((openMenu) => {
        if (openMenu !== menu) {
          openMenu.classList.remove('is-open');
          const openToggle = openMenu.querySelector('[data-user-menu-toggle]');
          if (openToggle) {
            openToggle.setAttribute('aria-expanded', 'false');
          }
        }
      });

      const isOpen = menu.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  });

  document.addEventListener('click', (event) => {
    document.querySelectorAll('[data-user-menu].is-open').forEach((menu) => {
      if (menu.contains(event.target)) {
        return;
      }

      menu.classList.remove('is-open');
      const toggle = menu.querySelector('[data-user-menu-toggle]');
      if (toggle) {
        toggle.setAttribute('aria-expanded', 'false');
      }
    });
  });

  const activePropertyImage = document.getElementById('active-property-image');
  const galleryThumbs = Array.from(document.querySelectorAll('[data-gallery-thumb]'));
  const prevButton = document.getElementById('gallery-prev');
  const nextButton = document.getElementById('gallery-next');
  let currentImageIndex = 0;

  const isValidImageSrc = (src) => {
    return typeof src === 'string' && src.trim() !== '' && !src.includes('undefined') && !src.includes('null');
  };

  const syncGallery = () => {
    if (!activePropertyImage || !galleryThumbs.length) {
      return;
    }

    const current = galleryThumbs[currentImageIndex];
    const thumbImage = current ? current.querySelector('img') : null;
    const fullImage = current
      ? (current.dataset.fullImage || (thumbImage ? thumbImage.getAttribute('src') : '') || '')
      : '';
    if (!isValidImageSrc(fullImage)) {
      console.error('Invalid image source:', fullImage);
      return;
    }

    activePropertyImage.src = fullImage;
    galleryThumbs.forEach((thumb, index) => {
      thumb.classList.toggle('is-active', index === currentImageIndex);
    });

  };

  const moveGallery = (step) => {
    if (!galleryThumbs.length) {
      return;
    }

    currentImageIndex = (currentImageIndex + step + galleryThumbs.length) % galleryThumbs.length;
    syncGallery();
  };

  if (activePropertyImage && galleryThumbs.length) {
    if (galleryThumbs.length <= 1) {
      if (prevButton) {
        prevButton.hidden = true;
      }
      if (nextButton) {
        nextButton.hidden = true;
      }
    }

    galleryThumbs.forEach((thumb, index) => {
      thumb.addEventListener('click', (event) => {
        event.preventDefault();
        currentImageIndex = index;
        syncGallery();
      });
    });

    if (prevButton) {
      prevButton.addEventListener('click', (event) => {
        event.preventDefault();
        moveGallery(-1);
      });
    }

    if (nextButton) {
      nextButton.addEventListener('click', (event) => {
        event.preventDefault();
        moveGallery(1);
      });
    }

    syncGallery();
  }

  document.querySelectorAll('.property-video-player[data-auto-aspect]').forEach((video) => {
    video.addEventListener('loadedmetadata', () => {
      const frame = video.closest('.property-video-frame');
      if (!frame) {
        return;
      }

      const isPortrait = video.videoWidth > 0 && video.videoHeight > 0 && video.videoHeight > video.videoWidth;
      frame.classList.toggle('is-portrait', isPortrait);
      frame.classList.toggle('is-landscape', !isPortrait);
    });
  });

  const imageInput = document.getElementById('images');
  const previewGrid = document.getElementById('image-preview-grid');
  const videoInput = document.getElementById('video');
  const videoPreviewGrid = document.getElementById('video-preview-grid');
  let currentVideoObjectUrl = '';
  let imagePreviewRenderToken = 0;

  const renderImagePreviews = () => {
    if (!imageInput || !previewGrid) {
      return;
    }

    const renderToken = ++imagePreviewRenderToken;
    const files = Array.from(imageInput.files || []);
    previewGrid.innerHTML = '';

    if (!files.length) {
      previewGrid.innerHTML = '<div class="preview-item preview-placeholder">Image preview appears here</div>';
      return;
    }

    files.forEach((file, index) => {
      const extension = file.name.split('.').pop().toLowerCase();
      if (!['jpg', 'jpeg', 'png'].includes(extension)) {
        return;
      }

      const reader = new FileReader();
      reader.onload = (event) => {
        if (renderToken !== imagePreviewRenderToken) {
          return;
        }

        const wrapper = document.createElement('div');
        wrapper.className = 'preview-item media-preview-item';

        const image = document.createElement('img');
        image.src = event.target.result;
        image.alt = `Preview ${index + 1}`;

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'preview-remove-btn';
        removeButton.setAttribute('aria-label', `Remove image ${index + 1}`);
        removeButton.textContent = 'Remove';
        removeButton.addEventListener('click', () => {
          const nextFiles = Array.from(imageInput.files || []);
          nextFiles.splice(index, 1);
          imageInput.files = createFileList(nextFiles);
          imageInput.dispatchEvent(new Event('change'));
        });

        wrapper.appendChild(image);
        wrapper.appendChild(removeButton);
        previewGrid.appendChild(wrapper);
      };
      reader.readAsDataURL(file);
    });
  };

  const renderVideoPreview = () => {
    if (!videoInput || !videoPreviewGrid) {
      return;
    }

    const file = videoInput.files && videoInput.files[0] ? videoInput.files[0] : null;
    videoPreviewGrid.innerHTML = '';
    if (currentVideoObjectUrl) {
      URL.revokeObjectURL(currentVideoObjectUrl);
      currentVideoObjectUrl = '';
    }

    if (!file) {
      videoPreviewGrid.innerHTML = '<div class="preview-item preview-placeholder">Video preview appears here</div>';
      return;
    }

    const wrapper = document.createElement('div');
    wrapper.className = 'preview-item media-preview-item';

    const video = document.createElement('video');
    video.controls = true;
    currentVideoObjectUrl = URL.createObjectURL(file);
    video.src = currentVideoObjectUrl;
    video.preload = 'metadata';
    video.addEventListener('loadedmetadata', () => {
      if (currentVideoObjectUrl) {
        URL.revokeObjectURL(currentVideoObjectUrl);
        currentVideoObjectUrl = '';
      }
    }, { once: true });

    const removeButton = document.createElement('button');
    removeButton.type = 'button';
    removeButton.className = 'preview-remove-btn';
    removeButton.textContent = 'Remove';
    removeButton.setAttribute('aria-label', 'Remove selected video');
    removeButton.addEventListener('click', () => {
      videoInput.value = '';
      renderVideoPreview();
    });

    wrapper.appendChild(video);
    wrapper.appendChild(removeButton);
    videoPreviewGrid.appendChild(wrapper);
  };

  if (imageInput && previewGrid) {
    imageInput.addEventListener('change', () => {
      if (imageInput.files.length > MAX_LISTING_IMAGE_UPLOADS) {
        imageInput.setCustomValidity(`You can upload up to ${MAX_LISTING_IMAGE_UPLOADS} images per listing.`);
        imageInput.reportValidity();
        previewGrid.innerHTML = `<div class="preview-item preview-placeholder">You can upload up to ${MAX_LISTING_IMAGE_UPLOADS} images per listing.</div>`;
        return;
      } else {
        imageInput.setCustomValidity('');
      }

      renderImagePreviews();
    });
  }

  if (videoInput && videoPreviewGrid) {
    videoInput.addEventListener('change', renderVideoPreview);
    renderVideoPreview();
  }

  const documentInputs = document.querySelectorAll('[data-document-input]');
  const form = document.querySelector('.listing-form');
  const submitButton = document.getElementById('publish-listing-btn');
  const progressWrap = document.getElementById('document-upload-progress');
  const progressBar = document.getElementById('document-upload-progress-bar');

  documentInputs.forEach((input) => {
    input.addEventListener('change', () => {
      validateDocumentInput(input);
    });
  });

  if (form) {
    form.addEventListener('submit', (event) => {
      clearDocumentError();
      let isValid = true;
      let selectedDocumentFile = null;

      documentInputs.forEach((input) => {
        if (!selectedDocumentFile && input.files && input.files[0]) {
          selectedDocumentFile = input.files[0];
        }

        if (!validateDocumentInput(input)) {
          isValid = false;
        }
      });

      if (!isValid) {
        event.preventDefault();
        return;
      }

      if (submitButton) {
        submitButton.disabled = true;
        submitButton.textContent = 'Uploading...';
      }

      if (selectedDocumentFile && progressWrap && progressBar) {
        progressWrap.hidden = false;
        let progressValue = 0;
        progressBar.style.width = '0%';
        const timer = window.setInterval(() => {
          progressValue = Math.min(progressValue + 8, 92);
          progressBar.style.width = `${progressValue}%`;
          if (progressValue >= 92) {
            window.clearInterval(timer);
          }
        }, 120);
      }
    });
  }
});
