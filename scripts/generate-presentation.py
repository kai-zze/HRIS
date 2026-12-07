import os
from pptx import Presentation
from pptx.util import Inches, Pt
from pptx.dml.color import RGBColor
from pptx.enum.text import PP_ALIGN
from pptx.enum.shapes import MSO_SHAPE

def build_presentation(output_path="KM100_HRIS_Presentation.pptx"):
    prs = Presentation()
    # 16:9 Widescreen aspect ratio
    prs.slide_width = Inches(13.333)
    prs.slide_height = Inches(7.5)

    # Color Palette - Clean, Human, Crisp (No AI gradient slop)
    COLOR_BG = RGBColor(255, 255, 255)
    COLOR_DARK = RGBColor(24, 24, 27)       # Zinc 900
    COLOR_BODY = RGBColor(75, 85, 99)       # Gray 600
    COLOR_MUTED = RGBColor(148, 163, 184)   # Slate 400
    COLOR_CARD_BG = RGBColor(248, 250, 252) # Slate 50
    COLOR_BORDER = RGBColor(226, 232, 240)  # Slate 200
    COLOR_ACCENT = RGBColor(225, 29, 72)    # Clean Crimson Accent

    blank_layout = prs.slide_layouts[6]

    def add_header(slide, title, category="KM100 HRIS"):
        # Category Tracker
        cat_box = slide.shapes.add_textbox(Inches(0.8), Inches(0.55), Inches(11.5), Inches(0.4))
        tf_cat = cat_box.text_frame
        tf_cat.word_wrap = True
        p_cat = tf_cat.paragraphs[0]
        p_cat.text = category.upper()
        p_cat.font.size = Pt(10)
        p_cat.font.bold = True
        p_cat.font.color.rgb = COLOR_ACCENT

        # Title
        title_box = slide.shapes.add_textbox(Inches(0.8), Inches(0.85), Inches(11.5), Inches(0.8))
        tf = title_box.text_frame
        tf.word_wrap = True
        p = tf.paragraphs[0]
        p.text = title
        p.font.size = Pt(24)
        p.font.bold = True
        p.font.color.rgb = COLOR_DARK

        # Subtle divider
        divider = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0.8), Inches(1.75), Inches(11.733), Inches(0.015))
        divider.fill.solid()
        divider.fill.fore_color.rgb = COLOR_BORDER
        divider.line.fill.background()

    def add_card(slide, left, top, width, height, title, items, tag=""):
        # Background Box
        shape = slide.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, left, top, width, height)
        shape.fill.solid()
        shape.fill.fore_color.rgb = COLOR_CARD_BG
        shape.line.color.rgb = COLOR_BORDER
        shape.line.width = Pt(1.2)

        # Content Box
        pad = Inches(0.25)
        tb = slide.shapes.add_textbox(left + pad, top + pad, width - (pad * 2), height - (pad * 2))
        tf = tb.text_frame
        tf.word_wrap = True

        p_idx = 0
        if tag:
            p_tag = tf.paragraphs[0] if p_idx == 0 else tf.add_paragraph()
            p_tag.text = tag.upper()
            p_tag.font.size = Pt(9)
            p_tag.font.bold = True
            p_tag.font.color.rgb = COLOR_ACCENT
            p_tag.space_after = Pt(4)
            p_idx += 1

        p_title = tf.paragraphs[0] if p_idx == 0 else tf.add_paragraph()
        p_title.text = title
        p_title.font.size = Pt(15)
        p_title.font.bold = True
        p_title.font.color.rgb = COLOR_DARK
        p_title.space_after = Pt(12)

        for item in items:
            p = tf.add_paragraph()
            p.text = f"•  {item}"
            p.font.size = Pt(11)
            p.font.color.rgb = COLOR_BODY
            p.space_after = Pt(8)

    # -------------------------------------------------------------
    # SLIDE 1: Title Slide (Minimalist, Corporate, Clean)
    # -------------------------------------------------------------
    s1 = prs.slides.add_slide(blank_layout)

    # Clean accent bar at top
    top_bar = s1.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0), Inches(0), Inches(13.333), Inches(0.12))
    top_bar.fill.solid()
    top_bar.fill.fore_color.rgb = COLOR_ACCENT
    top_bar.line.fill.background()

    t_box = s1.shapes.add_textbox(Inches(1.2), Inches(2.2), Inches(11.0), Inches(3.0))
    tf1 = t_box.text_frame
    tf1.word_wrap = True

    p_tag = tf1.paragraphs[0]
    p_tag.text = "KM100 GROUP  |  SYSTEM ARCHITECTURE & OVERVIEW"
    p_tag.font.size = Pt(11)
    p_tag.font.bold = True
    p_tag.font.color.rgb = COLOR_ACCENT
    p_tag.space_after = Pt(14)

    p_main = tf1.add_paragraph()
    p_main.text = "Human Resource Information System"
    p_main.font.size = Pt(36)
    p_main.font.bold = True
    p_main.font.color.rgb = COLOR_DARK
    p_main.space_after = Pt(12)

    p_sub = tf1.add_paragraph()
    p_sub.text = "Multi-Entity Core HR, Live Timekeeping & Automated Statutory Payroll"
    p_sub.font.size = Pt(16)
    p_sub.font.color.rgb = COLOR_BODY
    p_sub.space_after = Pt(28)

    p_foot = tf1.add_paragraph()
    p_foot.text = "Operating Entities: STC  •  Knoah Mari  •  Red Goose  •  PETC"
    p_foot.font.size = Pt(11.5)
    p_foot.font.color.rgb = COLOR_MUTED

    # -------------------------------------------------------------
    # SLIDE 2: Executive Problem & Solution
    # -------------------------------------------------------------
    s2 = prs.slides.add_slide(blank_layout)
    add_header(s2, "Executive Overview: Purpose & Objectives")

    card_w = Inches(3.65)
    card_h = Inches(4.8)
    y_pos = Inches(2.1)

    add_card(s2, Inches(0.8), y_pos, card_w, card_h, "Fragmented Operations", [
        "Multiple companies managed through separate manual files.",
        "Disconnected timekeeping sheets lead to manual re-encoding.",
        "High risk of calculation errors in overtime and night diff.",
        "Delayed payroll release due to back-and-forth paper approvals."
    ], tag="The Problem")

    add_card(s2, Inches(4.85), y_pos, card_w, card_h, "Centralized Digital HRIS", [
        "Single system supporting all 4 group subsidiaries.",
        "Automated passkey security gate for company HR accounts.",
        "Employee self-service portal for real-time leave & OT filing.",
        "Direct approval pipeline eliminating paper forms entirely."
    ], tag="The Solution")

    add_card(s2, Inches(8.9), y_pos, card_w, card_h, "Core System Value", [
        "100% Elimination of duplicate attendance encoding.",
        "Updated Philippine statutory deduction tables (SSS, PhilHealth).",
        "Single-click semi-monthly payroll & payslip generation.",
        "Complete audit trail compliant with RA 10173 (Data Privacy)."
    ], tag="The Outcome")

    # -------------------------------------------------------------
    # SLIDE 3: System User Flowchart (Embed Full Draw.io Graphic)
    # -------------------------------------------------------------
    s3 = prs.slides.add_slide(blank_layout)
    add_header(s3, "End-to-End System Workflow (Draw.io Flowchart)")

    # Insert flowchart image centered
    flowchart_path = "km100_hris_user_flow.png"
    if os.path.exists(flowchart_path):
        img_left = Inches(0.8)
        img_top = Inches(1.95)
        img_width = Inches(11.733)
        img_height = Inches(5.0)
        s3.shapes.add_picture(flowchart_path, img_left, img_top, width=img_width, height=img_height)

    # -------------------------------------------------------------
    # SLIDE 4: Dual Workspace Breakdown (Portals)
    # -------------------------------------------------------------
    s4 = prs.slides.add_slide(blank_layout)
    add_header(s4, "Role-Based Portals: Employee vs. HR Admin")

    p_w = Inches(5.65)
    p_h = Inches(4.8)

    add_card(s4, Inches(0.8), Inches(2.1), p_w, p_h, "Employee Self-Service Portal", [
        "Daily Time Record (DTR): Timestamped Clock-In and Clock-Out logs.",
        "Leave Filing: Submit Vacation or Sick Leave with remaining balance tracking.",
        "Overtime Requests: Digital OT applications with justification.",
        "Digital Payslips: Download itemized breakdown (Gross, Deductions, Net).",
        "13th-Month Tracker: View accrued mandatory year-end bonus.",
        "Company Bulletins: Real-time company announcements and memos."
    ], tag="Access: /portal")

    add_card(s4, Inches(6.88), Inches(2.1), p_w, p_h, "HR Administration & Operations Panel", [
        "Core HR 201 Masterfile: Employee profiles, positions, and departments.",
        "Approval Engine: 1-click review and approve/reject for leaves and OT.",
        "Shift & Holiday Scheduling: Configure work hours and official holidays.",
        "Performance Index: Multi-factor evaluation and company leaderboard.",
        "Multi-Entity Switcher: Super Admin live toggle between 4 subsidiaries.",
        "Audit Trail: Detailed logging of record edits and payroll runs."
    ], tag="Access: /admin")

    # -------------------------------------------------------------
    # SLIDE 5: Philippine Payroll & Statutory Engine
    # -------------------------------------------------------------
    s5 = prs.slides.add_slide(blank_layout)
    add_header(s5, "Payroll Engine & Statutory Compliance")

    c_w = Inches(2.7)
    c_h = Inches(4.8)
    gap = Inches(0.3)

    add_card(s5, Inches(0.8), Inches(2.1), c_w, c_h, "SSS Contributions", [
        "Standard brackets updated to current statutory schedule.",
        "Exact split between Employer (ER) and Employee (EE) share.",
        "Includes WISP & EC compensation computation."
    ], tag="Government Bracket")

    add_card(s5, Inches(0.8 + (c_w + gap) * 1), Inches(2.1), c_w, c_h, "PhilHealth & Pag-IBIG", [
        "PhilHealth premium calculation based on exact monthly base.",
        "Mandatory Pag-IBIG HDMF contributions deducted accurately.",
        "Fully auditable per pay period."
    ], tag="Health & Housing")

    add_card(s5, Inches(0.8 + (c_w + gap) * 2), Inches(2.1), c_w, c_h, "BIR Withholding Tax", [
        "TRAIN law graduated tax table support.",
        "Accrues non-taxable 13th month pay up to the ₱90,000 legal cap.",
        "Generates BIR-ready deduction records."
    ], tag="Tax Compliance")

    add_card(s5, Inches(0.8 + (c_w + gap) * 3), Inches(2.1), c_w, c_h, "Automated Output", [
        "Semi-monthly net pay calculation with zero manual encoding.",
        "Downloadable PDF payslips for all active staff.",
        "Automated bank payroll disbursement export."
    ], tag="Final Payout")

    # -------------------------------------------------------------
    # SLIDE 6: Summary & Conclusion
    # -------------------------------------------------------------
    s6 = prs.slides.add_slide(blank_layout)
    add_header(s6, "Summary & Key Takeaways", category="Conclusion")

    box_sum = s6.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(0.8), Inches(2.1), Inches(11.733), Inches(4.8))
    box_sum.fill.solid()
    box_sum.fill.fore_color.rgb = COLOR_CARD_BG
    box_sum.line.color.rgb = COLOR_BORDER
    box_sum.line.width = Pt(1.2)

    tb6 = s6.shapes.add_textbox(Inches(1.2), Inches(2.4), Inches(11.0), Inches(4.2))
    tf6 = tb6.text_frame
    tf6.word_wrap = True

    bullets = [
        ("Unified Group Ecosystem", "One central system supporting 4 distinct business entities with strict data isolation."),
        ("Zero Manual Re-Entry", "Attendance, approved leaves, and overtime automatically calculate straight into payroll."),
        ("Complete Statutory Compliance", "Pre-configured for current Philippine labor laws, SSS brackets, PhilHealth, Pag-IBIG, and BIR."),
        ("Modern & Intuitive UX", "Clean, high-performance web interface built on modern Laravel and Filament.")
    ]

    for i, (head, desc) in enumerate(bullets):
        p_h = tf6.paragraphs[0] if i == 0 else tf6.add_paragraph()
        p_h.text = f"{i+1}.  {head}"
        p_h.font.size = Pt(14)
        p_h.font.bold = True
        p_h.font.color.rgb = COLOR_DARK
        p_h.space_after = Pt(2)

        p_d = tf6.add_paragraph()
        p_d.text = f"     {desc}"
        p_d.font.size = Pt(11)
        p_d.font.color.rgb = COLOR_BODY
        p_d.space_after = Pt(14)

    # Save presentation
    prs.save(output_path)
    print(f"Simple, human-designed presentation generated: {output_path}")

if __name__ == "__main__":
    build_presentation("KM100_HRIS_Presentation.pptx")
