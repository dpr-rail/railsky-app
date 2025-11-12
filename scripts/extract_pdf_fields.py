#!/usr/bin/env python3
"""
Extract form fields from PDF with page numbers and coordinates.
Returns JSON with field information.
"""
import sys
import json
import fitz  # PyMuPDF

def extract_fields(pdf_path):
    """Extract all form fields with their page numbers and coordinates."""
    try:
        doc = fitz.open(pdf_path)
        fields_by_page = {}
        all_fields = []
        total_pages = len(doc)

        for page_num in range(total_pages):
            page = doc[page_num]
            page_number = page_num + 1  # 1-based page numbering

            # Get all widgets (form fields) on this page
            widgets = page.widgets()

            if widgets:
                fields_on_page = []

                for widget in widgets:
                    if widget.field_name:
                        field_info = {
                            'name': widget.field_name,
                            'page': page_number,
                            'type': widget.field_type_string,
                            'rect': {
                                'x': widget.rect.x0,
                                'y': widget.rect.y0,
                                'width': widget.rect.width,
                                'height': widget.rect.height
                            }
                        }

                        fields_on_page.append(field_info['name'])
                        all_fields.append(field_info)

                if fields_on_page:
                    fields_by_page[str(page_number)] = fields_on_page

        doc.close()

        # Return structured data
        return {
            'success': True,
            'total_pages': total_pages,
            'fields_by_page': fields_by_page,
            'all_fields': all_fields,
            'total_fields': len(all_fields)
        }

    except Exception as e:
        return {
            'success': False,
            'error': str(e)
        }

if __name__ == '__main__':
    if len(sys.argv) != 2:
        print(json.dumps({
            'success': False,
            'error': 'Usage: extract_pdf_fields.py <pdf_path>'
        }))
        sys.exit(1)

    pdf_path = sys.argv[1]
    result = extract_fields(pdf_path)
    print(json.dumps(result, ensure_ascii=False, indent=2))
