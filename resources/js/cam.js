document.addEventListener("DOMContentLoaded", () => {
    const camera = document.getElementById("camera");
    const startBtn = document.getElementById("start-camera");
    const captureBtn = document.getElementById("capture");
    const canvas = document.getElementById("snapshot");
    const latInput = document.getElementById("lat");
    const longInput = document.getElementById("long");
  
    let stream = null;
  
    async function startCamera() {
      try {
        stream = await navigator.mediaDevices.getUserMedia({
          video: { facingMode: { ideal: "environment" } }, // <<< kamera belakang
          audio: false
        });
        camera.srcObject = stream;
        camera.style.display = "block";
        startBtn.classList.add("hidden");
        captureBtn.classList.remove("hidden");
      } catch (err) {
        console.error("Kamera gagal:", err);
        alert("Gagal nyalain kamera.");
      }
    }
  
    function stopCamera() {
      if (stream) {
        stream.getTracks().forEach(track => track.stop());
        stream = null;
      }
      camera.srcObject = null;
      camera.style.display = "none";
      startBtn.classList.remove("hidden");
      captureBtn.classList.add("hidden");
    }
  
    function capturePhoto() {
      if (!stream) return;
  
      const context = canvas.getContext("2d");
      canvas.width = camera.videoWidth;
      canvas.height = camera.videoHeight;
      context.drawImage(camera, 0, 0, canvas.width, canvas.height);
  
      // Ambil GPS
      if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
          (pos) => {
            latInput.value = pos.coords.latitude;
            longInput.value = pos.coords.longitude;
          },
          (err) => {
            console.error("Lokasi gagal:", err);
          }
        );
      }
  
      // Otomatis stop kamera setelah 1 detik
      setTimeout(stopCamera, 1000);
    }
  
    startBtn.addEventListener("click", startCamera);
    captureBtn.addEventListener("click", capturePhoto);
  });
  