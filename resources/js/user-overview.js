document.addEventListener("DOMContentLoaded", function () {

    let batchCount = 1;
    const wrapper = document.getElementById("batchScrollWrapper");
    const addBtn = document.getElementById("addBatchBtn");

    if (!wrapper || !addBtn) return;

    addBtn.addEventListener("click", function () {
        batchCount++;

        const batchItem = document.createElement("div");
        batchItem.classList.add("batch-item");


        batchItem.innerHTML = `
            <div class="batch-card">
                <div class="batch-card-header">
                    <span class="batch-title">Batch ${batchCount}</span>
                    <button type="button" class="remove-btn">Remove</button>
                </div>
                <div class="batch-images">
                    <label>
                        <button type="button" class="capture-btn" data-type="front">Capture Front</button>
                        <input type="file" class="upload-input" data-type="front" style="display:none" accept="image/*" />
                    </label>
                    <label>
                        <button type="button" class="capture-btn" data-type="back">Capture Back</button>
                        <input type="file" class="upload-input" data-type="back" style="display:none" accept="image/*" />
                    </label>
                    <div class="image-frame front-frame">
                        <span>Front Image</span>
                    </div>
                    <div class="image-frame back-frame">
                        <span>Back Image</span>
                    </div>
                </div>
                <div class="batch-status-title">Status</div>
                <div class="batch-details">
                    <div><span>Appearance:</span><strong class="appearance">--</strong></div>
                    <div><span>Fully Dried:</span><strong class="fully-dried">--</strong></div>
                    <div><span>Color:</span><strong class="color">--</strong></div>
                    <div><span>Partially Dried:</span><strong class="partially-dried">--</strong></div>
                    <div><span>Texture:</span><strong class="texture">--</strong></div>
                    <div><span>Not Dried:</span><strong class="not-dried">--</strong></div>
                    <div class="full-row">
                        <span>Description:</span>
                        <strong class="description">--</strong>
                    </div>
                </div>
            </div>
        `;

        wrapper.appendChild(batchItem);
        wrapper.scrollLeft = wrapper.scrollWidth; // auto scroll to newest
    });


    wrapper.addEventListener("click", function (e) {
        // Remove batch
        if (e.target.classList.contains("remove-btn")) {
            e.target.closest(".batch-item").remove();
            return;
        }
        // Show option menu for upload/camera
        if (e.target.classList.contains("capture-btn")) {
            const type = e.target.getAttribute("data-type");
            const input = e.target.parentElement.querySelector("input.upload-input[data-type='" + type + "']");
            // Create option menu
            let menu = document.getElementById('capture-option-menu');
            if (menu) menu.remove();
            menu = document.createElement('div');
            menu.id = 'capture-option-menu';
            menu.style.position = 'absolute';
            menu.style.zIndex = 1000;
            menu.style.background = '#fff';
            menu.style.border = '1px solid #ccc';
            menu.style.padding = '8px 0';
            menu.style.boxShadow = '0 2px 8px rgba(0,0,0,0.15)';
            menu.innerHTML = `
                <button type="button" class="option-upload" style="display:block;width:100%;border:none;background:none;padding:8px 16px;text-align:left;">Upload from Device</button>
                <button type="button" class="option-camera" style="display:block;width:100%;border:none;background:none;padding:8px 16px;text-align:left;">Use Camera</button>
            `;
            document.body.appendChild(menu);
            // Position menu near button
            const rect = e.target.getBoundingClientRect();
            menu.style.left = (rect.left + window.scrollX) + 'px';
            menu.style.top = (rect.bottom + window.scrollY) + 'px';
            // Remove menu on click elsewhere
            setTimeout(() => {
                document.addEventListener('click', function handler(ev) {
                    if (!menu.contains(ev.target)) {
                        menu.remove();
                        document.removeEventListener('click', handler);
                    }
                });
            }, 10);
            // Option: Upload
            menu.querySelector('.option-upload').onclick = function() {
                menu.remove();
                if (input) input.click();
            };
            // Option: Camera
            menu.querySelector('.option-camera').onclick = function() {
                menu.remove();
                showCameraModal(type, e.target.closest('.batch-card'));
            };
        }

    // Camera modal logic
    function showCameraModal(type, batchCard) {
        let modal = document.getElementById('camera-modal');
        if (modal) modal.remove();
        modal = document.createElement('div');
        modal.id = 'camera-modal';
        modal.style.position = 'fixed';
        modal.style.left = 0;
        modal.style.top = 0;
        modal.style.width = '100vw';
        modal.style.height = '100vh';
        modal.style.background = 'rgba(0,0,0,0.5)';
        modal.style.display = 'flex';
        modal.style.alignItems = 'center';
        modal.style.justifyContent = 'center';
        modal.innerHTML = `
            <div style="background:#fff;padding:24px;border-radius:8px;position:relative;min-width:320px;">
                <video id="camera-video" autoplay playsinline width="320" height="240" style="background:#222;"></video>
                <br>
                <button id="camera-capture-btn">Capture</button>
                <button id="camera-cancel-btn" style="margin-left:8px;">Cancel</button>
            </div>
        `;
        document.body.appendChild(modal);
        // Camera logic
        const video = modal.querySelector('#camera-video');
        let stream = null;
        navigator.mediaDevices.getUserMedia({ video: true }).then(s => {
            stream = s;
            video.srcObject = stream;
        });
        // Capture
        modal.querySelector('#camera-capture-btn').onclick = function() {
            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            canvas.toBlob(async function(blob) {
                // Show preview
                const frame = batchCard.querySelector(type === "front" ? ".front-frame" : ".back-frame");
                if (frame) {
                    frame.innerHTML = `<img src="${URL.createObjectURL(blob)}" style="max-width:100px;max-height:100px;" />`;
                }
                // Upload to ML API
                const formData = new FormData();
                formData.append('image', blob, 'capture.jpg');
                let result = null;
                try {
                    const res = await fetch('http://localhost:5000/api/upload-analyze', {
                        method: 'POST',
                        body: formData
                    });
                    result = await res.json();
                } catch (err) {
                    result = { success: false, error: 'Upload failed' };
                }
                // Update status
                if (result && result.success !== false) {
                    batchCard.querySelector('.appearance').textContent = result.appearance || '--';
                    batchCard.querySelector('.fully-dried').textContent = result.drying_status === 'fully_dried' ? 'Yes' : 'No';
                    batchCard.querySelector('.color').textContent = result.color_status || '--';
                    batchCard.querySelector('.partially-dried').textContent = result.drying_status === 'partially_dried' ? 'Yes' : 'No';
                    batchCard.querySelector('.texture').textContent = result.texture_status || '--';
                    batchCard.querySelector('.not-dried').textContent = result.drying_status === 'not_dried' ? 'Yes' : 'No';
                    batchCard.querySelector('.description').textContent = result.description || '--';
                } else {
                    batchCard.querySelector('.description').textContent = result.error || 'Analysis failed';
                }
                // Cleanup
                if (stream) stream.getTracks().forEach(t => t.stop());
                modal.remove();
            }, 'image/jpeg');
        };
        // Cancel
        modal.querySelector('#camera-cancel-btn').onclick = function() {
            if (stream) stream.getTracks().forEach(t => t.stop());
            modal.remove();
        };
    }
    });

    // Handle file upload and analysis
    wrapper.addEventListener("change", async function (e) {
        if (e.target.classList.contains("upload-input")) {
            const file = e.target.files[0];
            if (!file) return;
            const batchCard = e.target.closest(".batch-card");
            const type = e.target.getAttribute("data-type");
            // Show preview
            const frame = batchCard.querySelector(type === "front" ? ".front-frame" : ".back-frame");
            if (frame) {
                frame.innerHTML = `<img src="${URL.createObjectURL(file)}" style="max-width:100px;max-height:100px;" />`;
            }
            // Upload to ML API
            const formData = new FormData();
            formData.append('image', file);
            let result = null;
            try {
                const res = await fetch('http://localhost:5000/api/upload-analyze', {
                    method: 'POST',
                    body: formData
                });
                result = await res.json();
            } catch (err) {
                result = { success: false, error: 'Upload failed' };
            }
            // Update status
            if (result && result.success !== false) {
                batchCard.querySelector('.appearance').textContent = result.appearance || '--';
                batchCard.querySelector('.fully-dried').textContent = result.drying_status === 'fully_dried' ? 'Yes' : 'No';
                batchCard.querySelector('.color').textContent = result.color_status || '--';
                batchCard.querySelector('.partially-dried').textContent = result.drying_status === 'partially_dried' ? 'Yes' : 'No';
                batchCard.querySelector('.texture').textContent = result.texture_status || '--';
                batchCard.querySelector('.not-dried').textContent = result.drying_status === 'not_dried' ? 'Yes' : 'No';
                batchCard.querySelector('.description').textContent = result.description || '--';
            } else {
                batchCard.querySelector('.description').textContent = result.error || 'Analysis failed';
            }
        }
    });

});