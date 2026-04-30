(() => {
  const startBtn = document.getElementById('start-scan');
  const input = document.getElementById('barcode-input');
  const preview = document.getElementById('scanner-preview');

  if (!startBtn || !input || !preview || !window.ZXing) {
    return;
  }

  let reader;

  startBtn.addEventListener('click', async () => {
    try {
      reader = new ZXing.BrowserMultiFormatReader();
      preview.innerHTML = '<video id="zxing-video" style="width:100%;max-width:420px;"></video>';
      const video = document.getElementById('zxing-video');

      const devices = await reader.listVideoInputDevices();
      const deviceId = devices.length ? devices[0].deviceId : undefined;

      await reader.decodeFromVideoDevice(deviceId, video, (result, err) => {
        if (result) {
          input.value = result.getText();
          reader.reset();
          preview.innerHTML = '<p class="alert success">Code detecte: ' + input.value + '</p>';
        }
      });
    } catch (e) {
      preview.innerHTML = '<p class="alert error">Impossible d acceder a la camera.</p>';
    }
  });
})();
