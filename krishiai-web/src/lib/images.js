export const MAX_UPLOAD_BYTES = 5 * 1024 * 1024
export const MAX_CHAT_UPLOAD_BYTES = 10 * 1024 * 1024

/**
 * Compress an image to a small WebP so rural 3G connections stay usable.
 *
 * The compression library is loaded on demand because it is only needed
 * after a farmer picks a photo.
 */
export const compressImage = async (file) => {
  const { default: imageCompression } = await import('browser-image-compression')

  const compressed = await imageCompression(file, {
    maxSizeMB: 0.2,
    maxWidthOrHeight: 1024,
    useWebWorker: true,
    fileType: 'image/webp',
    initialQuality: 0.82,
  })

  const baseName = file.name.replace(/\.[^.]+$/, '') || 'photo'

  return new File([compressed], `${baseName}.webp`, {
    type: 'image/webp',
    lastModified: Date.now(),
  })
}
