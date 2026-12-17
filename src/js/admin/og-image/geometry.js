/**
 * Size rules and crop maths for the default link preview image. Pure functions,
 * kept apart from the media frame so they can be unit tested.
 */

export const MIN_WIDTH = 1200;
export const MIN_HEIGHT = 630;

/**
 * Whether an image is at least the minimum size.
 *
 * @param {number} width     Image width.
 * @param {number} height    Image height.
 * @param {number} minWidth  Minimum width.
 * @param {number} minHeight Minimum height.
 * @return {boolean} True when big enough.
 */
export function isLargeEnough(
	width,
	height,
	minWidth = MIN_WIDTH,
	minHeight = MIN_HEIGHT
) {
	return Number( width ) >= minWidth && Number( height ) >= minHeight;
}

/**
 * Whether an image is exactly the target size, so it needs no crop.
 *
 * @param {number} width     Image width.
 * @param {number} height    Image height.
 * @param {number} minWidth  Target width.
 * @param {number} minHeight Target height.
 * @return {boolean} True when it already has the target size.
 */
export function isExactSize(
	width,
	height,
	minWidth = MIN_WIDTH,
	minHeight = MIN_HEIGHT
) {
	return Number( width ) === minWidth && Number( height ) === minHeight;
}

/**
 * The largest area with the target ratio in the middle of an image.
 *
 * @param {number} width     Image width.
 * @param {number} height    Image height.
 * @param {number} minWidth  Target width.
 * @param {number} minHeight Target height.
 * @return {{x1: number, y1: number, x2: number, y2: number, width: number, height: number}} Crop area in image pixels.
 */
export function centerCrop(
	width,
	height,
	minWidth = MIN_WIDTH,
	minHeight = MIN_HEIGHT
) {
	let cropWidth = width;
	let cropHeight = Math.round( ( width * minHeight ) / minWidth );

	if ( cropHeight > height ) {
		cropHeight = height;
		cropWidth = Math.round( ( height * minWidth ) / minHeight );
	}

	const x1 = Math.floor( ( width - cropWidth ) / 2 );
	const y1 = Math.floor( ( height - cropHeight ) / 2 );

	return {
		x1,
		y1,
		x2: x1 + cropWidth,
		y2: y1 + cropHeight,
		width: cropWidth,
		height: cropHeight,
	};
}

/**
 * Options for imgAreaSelect: a centred selection with the target ratio that
 * cannot be made smaller than the target size.
 *
 * @param {number} width     Image width.
 * @param {number} height    Image height.
 * @param {number} minWidth  Target width.
 * @param {number} minHeight Target height.
 * @return {Object} imgAreaSelect options.
 */
export function cropSelectOptions(
	width,
	height,
	minWidth = MIN_WIDTH,
	minHeight = MIN_HEIGHT
) {
	const crop = centerCrop( width, height, minWidth, minHeight );

	return {
		handles: true,
		keys: true,
		instance: true,
		persistent: true,
		imageWidth: width,
		imageHeight: height,
		minWidth,
		minHeight,
		aspectRatio: `${ minWidth }:${ minHeight }`,
		x1: crop.x1,
		y1: crop.y1,
		x2: crop.x2,
		y2: crop.y2,
	};
}

/**
 * Crop details for the crop-image Ajax action: the selection, scaled to the target size.
 *
 * @param {{x1: number, y1: number, width: number, height: number}} selection Selection in image pixels.
 * @param {number}                                                  minWidth  Target width.
 * @param {number}                                                  minHeight Target height.
 * @return {{x1: number, y1: number, width: number, height: number, dst_width: number, dst_height: number}} Crop details.
 */
export function cropDetails(
	selection,
	minWidth = MIN_WIDTH,
	minHeight = MIN_HEIGHT
) {
	return {
		x1: Math.round( selection.x1 ),
		y1: Math.round( selection.y1 ),
		width: Math.round( selection.width ),
		height: Math.round( selection.height ),
		dst_width: minWidth,
		dst_height: minHeight,
	};
}
