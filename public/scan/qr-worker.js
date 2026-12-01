/* QR decoding off the main thread for browsers without BarcodeDetector (iOS Safari). */
importScripts('vendor/jsQR.js');

self.onmessage = (event) => {
  const { data, width, height } = event.data;
  const result = self.jsQR(new Uint8ClampedArray(data), width, height, { inversionAttempts: 'dontInvert' });
  self.postMessage(result ? result.data : null);
};
