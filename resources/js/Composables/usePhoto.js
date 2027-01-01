const MAX_SIDE = 1440;

/**
 * Redraws a photo as a JPEG of a few hundred kB. That keeps uploads under the server's limits
 * and drops the metadata, such as the place where it was taken. Throws when it isn't a readable image.
 */
export const shrinkPhoto = async (file) => {
    const url = URL.createObjectURL(file);
    try {
        const image = new Image();
        image.src = url;
        await image.decode();

        const scale = Math.min(1, MAX_SIDE / Math.max(image.naturalWidth, image.naturalHeight));
        const canvas = document.createElement("canvas");
        canvas.width = Math.round(image.naturalWidth * scale);
        canvas.height = Math.round(image.naturalHeight * scale);
        canvas.getContext("2d").drawImage(image, 0, 0, canvas.width, canvas.height);

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, "image/jpeg", 0.82));
        if (!blob) throw new Error("Could not convert the photo");
        return blob;
    } finally {
        URL.revokeObjectURL(url);
    }
};
