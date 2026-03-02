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
        // Trigger file input for upload
        if (e.target.classList.contains("capture-btn")) {
            const type = e.target.getAttribute("data-type");
            const input = e.target.parentElement.querySelector("input.upload-input[data-type='" + type + "']");
            if (input) input.click();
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