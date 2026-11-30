(function () {
  'use strict';

  var allowedUrl = /^https:\/\/directory\.branddad\.social\/go\/[a-z0-9](?:[a-z0-9-]{1,38}[a-z0-9])\/$/;

  function render(container) {
    var url = container.getAttribute('data-qr-url') || '';
    var filename = container.getAttribute('data-qr-filename') || 'branddad-profile-qr.gif';
    var imageSlot = container.querySelector('[data-bds-qr-image]');
    var download = container.querySelector('[data-bds-qr-download]');

    if (!allowedUrl.test(url) || !imageSlot || !download || typeof window.qrcode !== 'function') {
      return;
    }

    try {
      var code = window.qrcode(0, 'M');
      code.addData(url);
      code.make();

      var dataUrl = code.createDataURL(8, 4);
      if (typeof dataUrl !== 'string' || dataUrl.indexOf('data:image/gif;base64,') !== 0) {
        return;
      }

      var image = document.createElement('img');
      image.src = dataUrl;
      image.width = 256;
      image.height = 256;
      image.loading = 'lazy';
      image.decoding = 'async';
      image.alt = 'QR code for this BrandDad profile';
      imageSlot.replaceChildren(image);

      download.href = dataUrl;
      download.download = /^[a-z0-9-]{3,80}\.gif$/.test(filename) ? filename : 'branddad-profile-qr.gif';
      download.hidden = false;
    } catch (error) {
      imageSlot.textContent = 'QR image is temporarily unavailable. The profile link still works.';
    }
  }

  function start() {
    document.querySelectorAll('[data-bds-smart-profile-qr]').forEach(render);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start, { once: true });
  } else {
    start();
  }
}());
