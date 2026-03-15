#!/usr/bin/env python3
"""
WFH Request PDF Generator
ใช้ reportlab overlay บน template PDF
รับข้อมูล JSON จาก stdin
"""
import sys
import json
import io
import os

SCRIPT_DIR  = os.path.dirname(os.path.abspath(__file__))
TEMPLATE    = os.path.join(SCRIPT_DIR, 'example.pdf')
FONT_DIR    = os.path.join(SCRIPT_DIR, 'fonts')
OUTPUT_DIR  = os.path.join(SCRIPT_DIR, 'generated')

MONTHS_TH = ['','มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน',
             'กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม']

def thai_date(s):
    """'2025-03-13' → '13 มีนาคม พ.ศ. 2568'"""
    if not s:
        return ''
    try:
        parts = str(s)[:10].split('-')
        y, m, d = int(parts[0]), int(parts[1]), int(parts[2])
        return f"{d} {MONTHS_TH[m]} พ.ศ. {y+543}"
    except Exception:
        return str(s)

def generate(data):
    from reportlab.pdfgen import canvas as rl_canvas
    from reportlab.pdfbase import pdfmetrics
    from reportlab.pdfbase.ttfonts import TTFont
    from pypdf import PdfReader, PdfWriter

    # Register Thai fonts
    pdfmetrics.registerFont(TTFont('Sara',     os.path.join(FONT_DIR, 'Sarabun-Regular.ttf')))
    pdfmetrics.registerFont(TTFont('Sara-Bold',os.path.join(FONT_DIR, 'Sarabun-Bold.ttf')))

    W, H = 595.3, 841.9   # A4 dimensions from template

    packet = io.BytesIO()
    c = rl_canvas.Canvas(packet, pagesize=(W, H))

    # ---- helpers ----------------------------------------------------------------

    def y(top):
        """pdfplumber top → reportlab y (baseline ≈ top + font_descent)"""
        return H - top

    def put(x, top, text, font='Sara', size=10, white_w=0, white_h=13):
        """Draw text; optionally cover underlying dots with white rect first."""
        if not text:
            return
        text = str(text)
        if white_w > 0:
            c.setFillColorRGB(1, 1, 1)
            c.rect(x, y(top) - white_h + 2, white_w, white_h, fill=1, stroke=0)
        c.setFillColorRGB(0, 0, 0)
        c.setFont(font, size)
        c.drawString(x, y(top) - size + 2, text)

    def checked_box(bx, top, size=9):
        """Draw a filled black rectangle inside the ❑ checkbox."""
        bx0 = bx + 1
        by0 = y(top) - size
        c.setFillColorRGB(0, 0, 0)
        c.rect(bx0, by0, 9, 9, fill=1, stroke=0)

    def filled_circle(cx, top, radius=5):
        """Draw a filled circle inside the ○ option circle."""
        c.setFillColorRGB(0, 0, 0)
        c.circle(cx, y(top) - 5, radius, fill=1, stroke=0)

    # ---- เขียนที่ / วันที่ ---------------------------------------------------
    put(362, 84.4, data.get('written_at',''),  size=9, white_w=170)
    put(320, 102.5, thai_date(data.get('written_date','')), size=9, white_w=215)

    # ---- ข้าพเจ้า / ตำแหน่ง --------------------------------------------------
    put(178, 159.0, data.get('requester_name',''),     size=10, white_w=155)
    put(374, 159.0, data.get('requester_position',''), size=10, white_w=155)

    # ---- สังกัด ---------------------------------------------------------------
    put(98,  177.1, data.get('department',''), size=10, white_w=230)

    # ---- เนื่องจาก (เหตุผล) : วาด filled-circle บน ○ ที่ถูกเลือก -----------
    reason = (data.get('reason') or '').strip()
    reason_map = {
        'วิกฤตฝุ่นละออง PM2.5 สูงเกินมาตรฐาน': 234.3,
        'ภัยพิบัติทางธรรมชาติ':                  255.7,
        'การแพร่ระบาดของโรค COVID-19':            273.8,
        'มีพฤติการณ์ที่จำเป็นและเห็นสมควร':       295.2,
    }
    if reason in reason_map:
        # ขยับเครื่องหมายไปทางขวาขึ้น (จาก 120 → 128)
        filled_circle(128, reason_map[reason], radius=4)

    # custom reason text (มีพฤติการณ์)
    if reason == 'มีพฤติการณ์ที่จำเป็นและเห็นสมควร':
        put(323, 292.2, data.get('custom_reason',''), size=8, white_w=205)

    # ---- ตั้งแต่วันที่ / ถึงวันที่ / วัน / วันทำการ -------------------------
    put(118, 346.4, thai_date(data.get('from_date','')),  size=9,  white_w=113)
    put(265, 346.4, thai_date(data.get('to_date','')),    size=9,  white_w=110)
    put(420, 346.4, str(data.get('days_count','')),       size=10, white_w=22)
    put(463, 346.4, str(data.get('working_days','')),     size=10, white_w=18)

    # ---- ข้อมูลการติดต่อ -----------------------------------------------------
    put(256, 393.9, data.get('phone',''),     size=10, white_w=210)
    put(178, 411.9, data.get('line_id',''),   size=10, white_w=108)
    put(258, 430.0, data.get('other_app',''), size=10, white_w=210)

    # ---- ลายเซ็นผู้ยื่น ------------------------------------------------------
    rname = data.get('requester_name','')
    rpos  = data.get('requester_position','')
    put(340, 520.5, rname, size=9, white_w=120)
    put(365, 538.5, rpos,  size=9, white_w=105)

    # ---- Logic based on requester_role ----------------------------------------
    requester_role = data.get('requester_role', 'staff')

    # ---- LEFT SECTION (ความเห็นผู้บังคับบัญชา) -------------------------------
    if requester_role == 'staff':
        # หัวหน้ากลุ่มงาน data (same as before)
        if data.get('head_approved'):
            checked_box(27.9, 636.9)   # ☑ เห็นควรอนุญาต
            if data.get('head_note'):
                put(44.5, 658.0, data['head_note'], size=8, white_w=175)
            put(90,  718.3, data.get('head_name',''),     size=9, white_w=120)
            put(119, 738.6, data.get('head_position',''), size=9, white_w=92)
            put(110, 758.9, thai_date(data.get('head_approved_at','')), size=9, white_w=120)

    elif requester_role == 'head':
        # รองนายแพทย์ data in left section
        deputy_result = data.get('deputy_result')
        if deputy_result is not None:
            if deputy_result == 1:
                checked_box(27.9, 636.9)   # ☑ เห็นควรอนุญาต
            else:
                checked_box(27.9, 657.0)   # ☑ ไม่เห็นควรอนุญาต
                if data.get('deputy_note'):
                    put(44.5, 658.0, data.get('deputy_note',''), size=8, white_w=175)
            put(90,  718.3, data.get('deputy_name',''),     size=9, white_w=120)
            put(119, 738.6, data.get('deputy_position',''), size=9, white_w=92)
            put(110, 758.9, thai_date(data.get('deputy_approved_at','')), size=9, white_w=120)

    elif requester_role == 'deputy':
        # Left section blank for deputy-submitted requests
        pass

    # ---- RIGHT SECTION (ความเห็นผู้บังคับบัญชาเหนือชั้น) --------------------
    if requester_role == 'staff':
        # รองนายแพทย์ data (same as before)
        deputy_result = data.get('deputy_result')
        if deputy_result is not None:
            if deputy_result == 1:
                checked_box(325.8, 633.4)   # ☑ อนุญาต
            else:
                checked_box(325.8, 654.5)   # ☑ ไม่อนุญาต
                put(428, 655.2, data.get('deputy_note',''), size=8, white_w=103)
            put(395, 716.2, data.get('deputy_name',''),     size=9, white_w=115)
            put(400, 736.4, data.get('deputy_position',''), size=9, white_w=108)
            put(393, 756.6, thai_date(data.get('deputy_approved_at','')), size=9, white_w=115)

    elif requester_role in ('head', 'deputy'):
        # นายแพทย์ฯ data in right section
        doctor_result = data.get('doctor_result')
        if doctor_result is not None:
            if doctor_result == 1:
                checked_box(325.8, 633.4)   # ☑ อนุญาต
            else:
                checked_box(325.8, 654.5)   # ☑ ไม่อนุญาต
                put(428, 655.2, data.get('doctor_note',''), size=8, white_w=103)
            put(395, 716.2, data.get('doctor_name',''),     size=9, white_w=115)
            put(400, 736.4, data.get('doctor_position',''), size=9, white_w=108)
            put(393, 756.6, thai_date(data.get('doctor_approved_at','')), size=9, white_w=115)

    c.save()

    # ---- Merge overlay onto template -----------------------------------------
    packet.seek(0)
    overlay  = PdfReader(packet)
    template = PdfReader(TEMPLATE)
    writer   = PdfWriter()

    page = template.pages[0]
    page.merge_page(overlay.pages[0])
    writer.add_page(page)

    os.makedirs(OUTPUT_DIR, exist_ok=True)
    req_id   = data.get('id', 'unknown')
    out_path = os.path.join(OUTPUT_DIR, f'request_{req_id}.pdf')

    with open(out_path, 'wb') as f:
        writer.write(f)

    return out_path


if __name__ == '__main__':
    raw  = sys.stdin.read()
    data = json.loads(raw)
    path = generate(data)
    print(path)
