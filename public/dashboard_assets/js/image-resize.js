// Shrinks large photos in the browser before upload, so phone photos stay under the server's upload limit.
window.shrinkImage = async function (file, maxSide = 2000, skipUnder = 1024 * 1024) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type) || file.size <= skipUnder) return file;
    try {
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise(done => canvas.toBlob(done, 'image/jpeg', 0.85));
        if (!blob || blob.size >= file.size) return file;
        return new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
    } catch (e) {
        return file;
    }
};

// Any <input type="file" data-shrink-image> is shrunk as soon as a photo is chosen.
document.addEventListener('change', async function (e) {
    const input = e.target;
    if (!input.matches || !input.matches('input[type="file"][data-shrink-image]') || input.dataset.shrinking) return;
    const file = input.files && input.files[0];
    if (!file) return;
    const button = input.form && input.form.querySelector('[type="submit"]');
    if (button) button.disabled = true;
    const small = await window.shrinkImage(file);
    if (small !== file && input.files[0] === file) {
        const files = new DataTransfer();
        files.items.add(small);
        input.files = files.files;
    }
    if (button) button.disabled = false;
});
