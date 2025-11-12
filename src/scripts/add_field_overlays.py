#!/usr/bin/env python3
"""
Add numbered overlays to PDF page image showing form field positions.
"""
import sys
import json
import fitz  # PyMuPDF
from PIL import Image, ImageDraw, ImageFont

def add_overlays(pdf_path, page_number, output_path, scale=1.5):
    """Add numbered overlays to PDF page and save as PNG."""
    try:
        # Open PDF
        doc = fitz.open(pdf_path)

        if page_number < 1 or page_number > len(doc):
            return {
                'success': False,
                'error': f'Invalid page number: {page_number}'
            }

        # Get page (0-indexed)
        page = doc[page_number - 1]

        # Render page to pixmap
        mat = fitz.Matrix(scale, scale)
        pix = page.get_pixmap(matrix=mat)

        # Convert to PIL Image
        img = Image.frombytes("RGB", [pix.width, pix.height], pix.samples)

        # Create drawing context
        draw = ImageDraw.Draw(img, 'RGBA')

        # Get form fields on this page
        widgets = page.widgets()
        field_count = 0

        for widget in widgets:
            if widget.field_name:
                field_count += 1

                # Get field rectangle
                rect = widget.rect

                # Scale coordinates
                x1 = rect.x0 * scale
                y1 = rect.y0 * scale
                x2 = rect.x1 * scale
                y2 = rect.y1 * scale

                # Draw semi-transparent overlay
                overlay_color = (59, 130, 246, 40)  # Blue with alpha
                draw.rectangle([x1, y1, x2, y2], fill=overlay_color, outline=None)

                # Draw border
                border_color = (59, 130, 246, 255)  # Solid blue
                draw.rectangle([x1, y1, x2, y2], outline=border_color, width=2)

                # Draw numbered badge
                badge_size = 28
                badge_x = x2 - badge_size - 4
                badge_y = y1 + 4

                # Badge background (circle)
                draw.ellipse(
                    [badge_x, badge_y, badge_x + badge_size, badge_y + badge_size],
                    fill=(59, 130, 246, 255),
                    outline=(255, 255, 255, 255),
                    width=2
                )

                # Badge number
                try:
                    # Try to use a reasonable font
                    font = ImageFont.truetype("/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf", 14)
                except:
                    font = ImageFont.load_default()

                text = str(field_count)

                # Get text bounding box for centering
                bbox = draw.textbbox((0, 0), text, font=font)
                text_width = bbox[2] - bbox[0]
                text_height = bbox[3] - bbox[1]

                text_x = badge_x + (badge_size - text_width) / 2
                text_y = badge_y + (badge_size - text_height) / 2 - 2

                draw.text(
                    (text_x, text_y),
                    text,
                    fill=(255, 255, 255, 255),
                    font=font
                )

        # Save image
        img.save(output_path, 'PNG')

        doc.close()

        return {
            'success': True,
            'fields_found': field_count,
            'output_path': output_path
        }

    except Exception as e:
        return {
            'success': False,
            'error': str(e)
        }

if __name__ == '__main__':
    if len(sys.argv) != 4:
        print(json.dumps({
            'success': False,
            'error': 'Usage: add_field_overlays.py <pdf_path> <page_number> <output_path>'
        }))
        sys.exit(1)

    pdf_path = sys.argv[1]
    page_number = int(sys.argv[2])
    output_path = sys.argv[3]

    result = add_overlays(pdf_path, page_number, output_path)
    print(json.dumps(result, ensure_ascii=False))
