import os
import matplotlib.pyplot as plt
import matplotlib.patches as patches
from matplotlib.patches import FancyBboxPatch, Polygon
from pptx import Presentation
from pptx.util import Inches, Pt
from pptx.dml.color import RGBColor
from pptx.enum.shapes import MSO_SHAPE
from pptx.enum.text import PP_ALIGN


def generate_user_flowchart(output_path: str) -> None:
    # 16:9 Widescreen Canvas (2400 x 1350 px at 150 DPI)
    fig = plt.figure(figsize=(16.0, 9.0), dpi=150)
    ax = fig.add_axes([0, 0, 1, 1])

    fig.patch.set_facecolor("#FFFFFF")
    ax.set_facecolor("#FFFFFF")
    ax.set_xlim(0, 100)
    ax.set_ylim(0, 100)
    ax.axis("off")

    # -------------------------------------------------------------
    # HEADER
    # -------------------------------------------------------------
    ax.add_patch(patches.Rectangle((0, 99.1), 100, 0.9, facecolor="#1E293B", edgecolor="none"))
    ax.text(
        50,
        96.2,
        "KM100 HRIS – System User Flowchart",
        fontsize=18,
        fontweight="bold",
        color="#0F172A",
        ha="center",
        va="center",
        family="sans-serif",
    )
    ax.text(
        50,
        93.8,
        "KM100 Group Human Resource Information System  |  STC  -  Knoah Mari  -  Red Goose  -  PETC",
        fontsize=9.5,
        color="#475569",
        ha="center",
        va="center",
        family="sans-serif",
    )

    # -------------------------------------------------------------
    # SHAPE HELPERS
    # -------------------------------------------------------------
    def draw_oval(cx, cy, w, h, text, bg="#EFF6FF", border="#1D4ED8", text_color="#0F172A", fs=8.8):
        box = FancyBboxPatch(
            (cx - w / 2, cy - h / 2),
            w,
            h,
            boxstyle=f"round,pad=0.05,rounding_size={h / 2}",
            facecolor=bg,
            edgecolor=border,
            linewidth=1.5,
            zorder=4,
        )
        ax.add_patch(box)
        ax.text(cx, cy, text, fontsize=fs, fontweight="bold", color=text_color, ha="center", va="center", zorder=5)

    def draw_rect(cx, cy, w, h, text, bg="#FFFFFF", border="#475569", text_color="#0F172A", fs=8.0, bold=False):
        box = FancyBboxPatch(
            (cx - w / 2, cy - h / 2),
            w,
            h,
            boxstyle="round,pad=0.05,rounding_size=0.35",
            facecolor=bg,
            edgecolor=border,
            linewidth=1.25,
            zorder=4,
        )
        ax.add_patch(box)
        ax.text(
            cx,
            cy,
            text,
            fontsize=fs,
            fontweight="bold" if bold else "medium",
            color=text_color,
            ha="center",
            va="center",
            zorder=5,
        )

    def draw_diamond(cx, cy, w, h, text, bg="#FEF3C7", border="#D97706", fs=7.8):
        pts = [
            [cx, cy + h / 2],
            [cx + w / 2, cy],
            [cx, cy - h / 2],
            [cx - w / 2, cy],
        ]
        poly = Polygon(pts, closed=True, facecolor=bg, edgecolor=border, linewidth=1.4, zorder=4)
        ax.add_patch(poly)
        ax.text(cx, cy, text, fontsize=fs, fontweight="bold", color="#0F172A", ha="center", va="center", zorder=5)

    def draw_arrow(points, color="#475569", lw=1.3, label="", label_pos=None):
        xs = [p[0] for p in points]
        ys = [p[1] for p in points]
        ax.plot(xs, ys, color=color, lw=lw, zorder=3)
        ax.add_patch(
            patches.FancyArrowPatch(
                points[-2],
                points[-1],
                arrowstyle="-|>",
                mutation_scale=11,
                linewidth=lw,
                color=color,
                zorder=4,
            )
        )
        if label and label_pos:
            ax.text(
                label_pos[0],
                label_pos[1],
                label,
                fontsize=7.2,
                fontweight="bold",
                color=color,
                ha="center",
                va="center",
                bbox=dict(boxstyle="round,pad=0.18", fc="#FFFFFF", ec=color, lw=0.7),
                zorder=6,
            )

    # -------------------------------------------------------------
    # 1. MAIN LOGIN PROCESS (Top Center: y = 74 .. 90)
    # -------------------------------------------------------------
    # Login steps aligned horizontally at y = 87.2
    login_y = 87.2
    draw_oval(7.0, login_y, 7.5, 4.0, "Start", bg="#E0F2FE", border="#0284C7")
    draw_rect(19.5, login_y, 12.0, 4.2, "Open KM100 HRIS", bg="#F8FAFC", border="#475569", bold=True)
    draw_rect(35.0, login_y, 11.5, 4.2, "Login Page", bg="#F8FAFC", border="#475569", bold=True)
    draw_rect(52.5, login_y, 16.0, 4.2, "Enter Username\nand Password", bg="#F8FAFC", border="#475569", bold=True)
    draw_diamond(72.5, login_y, 14.5, 6.8, "Are the Login\nCredentials Valid?", bg="#FEF3C7", border="#D97706", fs=7.5)

    # Invalid Credentials -> Display Login Error -> Return to Login Page
    draw_rect(90.5, login_y, 13.0, 4.2, "Display Login Error", bg="#FEE2E2", border="#DC2626", text_color="#991B1B", bold=True)
    draw_arrow([[10.75, login_y], [13.5, login_y]])
    draw_arrow([[25.5, login_y], [29.25, login_y]])
    draw_arrow([[40.75, login_y], [44.5, login_y]])
    draw_arrow([[60.5, login_y], [65.25, login_y]])
    draw_arrow([[79.75, login_y], [84.0, login_y]], color="#DC2626", label="NO", label_pos=(81.8, login_y + 1.8))
    # Return loop cleanly above the row (at y = 91.1) back to Login Page
    draw_arrow([[90.5, 89.3], [90.5, 91.1], [35.0, 91.1], [35.0, 89.3]], color="#DC2626")

    # YES -> Identify User Role (Centered below Login Process at x = 50, y = 76.5)
    role_diamond_y = 77.0
    draw_diamond(50.0, role_diamond_y, 16.0, 6.8, "Identify\nUser Role", bg="#FEF3C7", border="#D97706", fs=8.3)
    draw_arrow([[72.5, 83.8], [72.5, 81.8], [50.0, 81.8], [50.0, 80.4]], color="#16A34A", label="YES", label_pos=(61.5, 81.8))

    # -------------------------------------------------------------
    # FOUR USER-ROLE BRANCHES (Side-by-Side Sections: y = 13.5 .. 70.0)
    # -------------------------------------------------------------
    roles = [
        {
            "name": "Super Admin",
            "x_min": 2.5,
            "x_max": 24.5,
            "border": "#1E3A8A",
            "header_bg": "#1E3A8A",
            "section_bg": "#F8FAFC",
            "card_bg": "#FFFFFF",
        },
        {
            "name": "HR Admin",
            "x_min": 26.5,
            "x_max": 48.5,
            "border": "#9F1239",
            "header_bg": "#9F1239",
            "section_bg": "#FFF8F9",
            "card_bg": "#FFFFFF",
        },
        {
            "name": "Manager",
            "x_min": 50.5,
            "x_max": 75.5,
            "border": "#6D28D9",
            "header_bg": "#6D28D9",
            "section_bg": "#FAF8FF",
            "card_bg": "#FFFFFF",
        },
        {
            "name": "Employee",
            "x_min": 77.5,
            "x_max": 97.5,
            "border": "#0F766E",
            "header_bg": "#0F766E",
            "section_bg": "#F4FBF9",
            "card_bg": "#FFFFFF",
        },
    ]

    sec_top = 69.2
    sec_bottom = 13.5
    sec_h = sec_top - sec_bottom

    # Distribution bus from Identify User Role (50, 73.6) -> horizontal bar y=71.5 -> each column header
    ax.plot([50.0, 50.0], [73.6, 71.5], color="#475569", lw=1.4, zorder=3)
    col_centers = [(r["x_min"] + r["x_max"]) / 2 for r in roles]
    ax.plot([col_centers[0], col_centers[-1]], [71.5, 71.5], color="#475569", lw=1.4, zorder=3)

    for r in roles:
        x0, x1 = r["x_min"], r["x_max"]
        w = x1 - x0
        cx = (x0 + x1) / 2
        # Container
        sec = FancyBboxPatch(
            (x0, sec_bottom),
            w,
            sec_h,
            boxstyle="round,pad=0.05,rounding_size=0.6",
            facecolor=r["section_bg"],
            edgecolor=r["border"],
            linewidth=1.3,
            zorder=1,
        )
        ax.add_patch(sec)
        # Role Header
        hdr = FancyBboxPatch(
            (x0, sec_top - 3.6),
            w,
            3.6,
            boxstyle="round,pad=0.05,rounding_size=0.5",
            facecolor=r["header_bg"],
            edgecolor="none",
            zorder=2,
        )
        ax.add_patch(hdr)
        ax.text(cx, sec_top - 1.8, r["name"], fontsize=9.5, fontweight="bold", color="#FFFFFF", ha="center", va="center", zorder=3)
        # Arrow from distribution bus into role section
        draw_arrow([[cx, 71.5], [cx, sec_top]], color=r["border"], lw=1.4)

    # --- 2. SUPER ADMIN FLOW (Column 1) ---
    sa_cx = (roles[0]["x_min"] + roles[0]["x_max"]) / 2
    sa_w = 18.8
    sa_steps = [
        "Super Admin Dashboard",
        "Manage All Company Entities",
        "Manage Users and\nAccess Permissions",
        "Monitor HR Operations\nAcross Entities",
        "View Reports and Audit Logs",
    ]
    sa_ys = [60.8, 51.4, 41.5, 31.5, 21.5]
    for i, (label, cy) in enumerate(zip(sa_steps, sa_ys)):
        draw_rect(sa_cx, cy, sa_w, 5.4, label, bg="#FFFFFF", border="#1E3A8A", fs=8.0, bold=(i == 0))
        if i > 0:
            draw_arrow([[sa_cx, sa_ys[i - 1] - 2.7], [sa_cx, cy + 2.7]], color="#1E3A8A")
    # Connect last Super Admin box to bottom collector bus (y = 11.2)
    ax.plot([sa_cx, sa_cx], [sa_ys[-1] - 2.7, 11.2], color="#1E3A8A", lw=1.3, zorder=3)

    # --- 3. HR ADMIN FLOW (Column 2) ---
    hr_cx = (roles[1]["x_min"] + roles[1]["x_max"]) / 2
    hr_w = 19.2
    hr_steps = [
        "HR Admin Dashboard",
        "Manage Employee Records",
        "Manage Attendance and\nDaily Time Records",
        "Manage Leave and\nOvertime Requests",
        "Process Payroll and\nCompensation",
        "Manage Recruitment\nand Training",
        "Manage Performance and\nDisciplinary Records",
        "Generate HR Reports",
    ]
    hr_ys = [62.2, 56.0, 49.6, 43.2, 36.8, 30.4, 24.0, 17.6]
    for i, (label, cy) in enumerate(zip(hr_steps, hr_ys)):
        draw_rect(hr_cx, cy, hr_w, 4.4, label, bg="#FFFFFF", border="#9F1239", fs=7.5, bold=(i == 0))
        if i > 0:
            draw_arrow([[hr_cx, hr_ys[i - 1] - 2.2], [hr_cx, cy + 2.2]], color="#9F1239")
    ax.plot([hr_cx, hr_cx], [hr_ys[-1] - 2.2, 11.2], color="#9F1239", lw=1.3, zorder=3)

    # --- 4. MANAGER FLOW (Column 3) ---
    mg_cx = (roles[2]["x_min"] + roles[2]["x_max"]) / 2
    mg_w = 21.0
    draw_rect(mg_cx, 62.0, mg_w, 4.3, "Manager Dashboard", bg="#FFFFFF", border="#6D28D9", fs=8.0, bold=True)
    draw_rect(mg_cx, 55.6, mg_w, 4.3, "View Team Records", bg="#FFFFFF", border="#6D28D9", fs=7.8)
    draw_rect(mg_cx, 49.2, mg_w, 4.3, "Review Leave Requests", bg="#FFFFFF", border="#6D28D9", fs=7.8)
    draw_rect(mg_cx, 42.8, mg_w, 4.3, "Review Overtime Requests", bg="#FFFFFF", border="#6D28D9", fs=7.8)

    draw_arrow([[mg_cx, 59.85], [mg_cx, 57.75]], color="#6D28D9")
    draw_arrow([[mg_cx, 53.45], [mg_cx, 51.35]], color="#6D28D9")
    draw_arrow([[mg_cx, 47.05], [mg_cx, 44.95]], color="#6D28D9")

    # Decision Diamond: Approve Request?
    mg_dec_y = 35.0
    draw_diamond(mg_cx, mg_dec_y, 12.5, 6.2, "Approve\nRequest?", bg="#FEF3C7", border="#D97706", fs=7.6)
    draw_arrow([[mg_cx, 40.65], [mg_cx, 38.1]], color="#6D28D9")

    # YES & NO branches side by side at y = 25.4
    yes_cx = mg_cx - 6.0
    no_cx = mg_cx + 6.5
    draw_rect(yes_cx, 25.6, 11.4, 5.2, "Approve and Forward\nfor HR Processing", bg="#ECFDF5", border="#16A34A", text_color="#065F46", fs=7.0, bold=True)
    draw_rect(no_cx, 25.6, 9.6, 5.2, "Reject\nRequest", bg="#FEF2F2", border="#DC2626", text_color="#991B1B", fs=7.3, bold=True)

    draw_arrow([[mg_cx - 6.25, mg_dec_y], [yes_cx, mg_dec_y], [yes_cx, 28.2]], color="#16A34A", label="YES", label_pos=(yes_cx + 1.5, 31.8))
    draw_arrow([[mg_cx + 6.25, mg_dec_y], [no_cx, mg_dec_y], [no_cx, 28.2]], color="#DC2626", label="NO", label_pos=(no_cx - 1.5, 31.8))

    # Merge to Submit Employee Performance Evaluations
    draw_rect(mg_cx, 17.6, mg_w, 4.6, "Submit Employee\nPerformance Evaluations", bg="#FFFFFF", border="#6D28D9", fs=7.7)
    draw_arrow([[yes_cx, 23.0], [yes_cx, 21.3], [mg_cx - 2.0, 21.3], [mg_cx - 2.0, 19.9]], color="#16A34A")
    draw_arrow([[no_cx, 23.0], [no_cx, 21.3], [mg_cx + 2.0, 21.3], [mg_cx + 2.0, 19.9]], color="#DC2626")

    ax.plot([mg_cx, mg_cx], [15.3, 11.2], color="#6D28D9", lw=1.3, zorder=3)

    # --- 5. EMPLOYEE FLOW (Column 4) ---
    em_cx = (roles[3]["x_min"] + roles[3]["x_max"]) / 2
    em_w = 17.4
    em_steps = [
        "Employee Portal",
        "View and Update\nPersonal Profile",
        "View Daily Time Records",
        "Submit Leave Requests",
        "Submit Overtime Requests",
        "View Payslips",
        "View Company\nAnnouncements",
    ]
    em_ys = [61.8, 54.4, 47.0, 39.6, 32.2, 24.8, 17.6]
    for i, (label, cy) in enumerate(zip(em_steps, em_ys)):
        draw_rect(em_cx, cy, em_w, 4.7, label, bg="#FFFFFF", border="#0F766E", fs=7.7, bold=(i == 0))
        if i > 0:
            draw_arrow([[em_cx, em_ys[i - 1] - 2.35], [em_cx, cy + 2.35]], color="#0F766E")
    ax.plot([em_cx, em_cx], [em_ys[-1] - 2.35, 11.2], color="#0F766E", lw=1.3, zorder=3)

    # -------------------------------------------------------------
    # 6. ENDING PROCESS (Bottom Center: y = 2 .. 11.2)
    # -------------------------------------------------------------
    # Collector bus connecting all 4 branches at y = 11.2
    ax.plot([sa_cx, em_cx], [11.2, 11.2], color="#475569", lw=1.4, zorder=3)
    draw_arrow([[50.0, 11.2], [50.0, 8.8]], color="#475569", lw=1.5)

    draw_rect(50.0, 6.7, 13.0, 4.0, "Logout", bg="#F8FAFC", border="#475569", bold=True, fs=8.8)
    draw_oval(65.0, 6.7, 9.0, 4.0, "End", bg="#E0F2FE", border="#0284C7", fs=8.8)
    draw_arrow([[56.5, 6.7], [60.5, 6.7]], color="#475569", lw=1.5)

    # Footer
    ax.text(2.5, 2.2, "KM100 Group Human Resource Information System (HRIS)", fontsize=8.0, color="#64748B", va="center")
    ax.text(97.5, 2.2, "Executive System Architecture Presentation", fontsize=8.0, color="#94A3B8", ha="right", va="center")

    plt.savefig(output_path, dpi=150, facecolor="#FFFFFF", edgecolor="none")
    plt.close()
    print(f"Flowchart saved: {output_path}")


def generate_executive_presentation(flowchart_path: str, pptx_path: str) -> None:
    prs = Presentation()
    prs.slide_width = Inches(13.333)
    prs.slide_height = Inches(7.5)

    C_NAVY = RGBColor(15, 23, 42)       # Slate 900
    C_SLATE = RGBColor(71, 85, 105)     # Slate 600
    C_MUTED = RGBColor(148, 163, 184)   # Slate 400
    C_CARD = RGBColor(248, 250, 252)    # Slate 50
    C_BORDER = RGBColor(226, 232, 240)  # Slate 200
    C_ACCENT = RGBColor(30, 58, 138)    # Corporate Blue

    blank = prs.slide_layouts[6]

    def add_slide_header(slide, kicker: str, title: str):
        bar = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0), Inches(0), Inches(13.333), Inches(0.08))
        bar.fill.solid()
        bar.fill.fore_color.rgb = C_NAVY
        bar.line.fill.background()

        tb = slide.shapes.add_textbox(Inches(0.75), Inches(0.38), Inches(11.8), Inches(1.0))
        tf = tb.text_frame
        tf.word_wrap = True
        p1 = tf.paragraphs[0]
        p1.text = kicker.upper()
        p1.font.size = Pt(9.5)
        p1.font.bold = True
        p1.font.color.rgb = C_ACCENT
        p1.space_after = Pt(3)

        p2 = tf.add_paragraph()
        p2.text = title
        p2.font.size = Pt(22)
        p2.font.bold = True
        p2.font.color.rgb = C_NAVY

        line = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0.75), Inches(1.42), Inches(11.833), Inches(0.015))
        line.fill.solid()
        line.fill.fore_color.rgb = C_BORDER
        line.line.fill.background()

    def add_card(slide, left, top, w, h, tag, title, bullets, accent_rgb=C_ACCENT):
        card = slide.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, left, top, w, h)
        card.fill.solid()
        card.fill.fore_color.rgb = C_CARD
        card.line.color.rgb = C_BORDER
        card.line.width = Pt(1.1)

        # Top color stripe on card
        stripe = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, left, top, w, Inches(0.06))
        stripe.fill.solid()
        stripe.fill.fore_color.rgb = accent_rgb
        stripe.line.fill.background()

        tb = slide.shapes.add_textbox(left + Inches(0.22), top + Inches(0.20), w - Inches(0.44), h - Inches(0.32))
        tf = tb.text_frame
        tf.word_wrap = True

        p0 = tf.paragraphs[0]
        p0.text = tag.upper()
        p0.font.size = Pt(8.5)
        p0.font.bold = True
        p0.font.color.rgb = accent_rgb
        p0.space_after = Pt(4)

        p1 = tf.add_paragraph()
        p1.text = title
        p1.font.size = Pt(14)
        p1.font.bold = True
        p1.font.color.rgb = C_NAVY
        p1.space_after = Pt(10)

        for b in bullets:
            p = tf.add_paragraph()
            p.text = f"-  {b}"
            p.font.size = Pt(10.5)
            p.font.color.rgb = C_SLATE
            p.space_after = Pt(6)

    # -------------------------------------------------------------
    # SLIDE 1: TITLE SLIDE (With 4 Company Logos)
    # -------------------------------------------------------------
    s1 = prs.slides.add_slide(blank)
    top_bar = s1.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0), Inches(0), Inches(13.333), Inches(0.14))
    top_bar.fill.solid()
    top_bar.fill.fore_color.rgb = C_NAVY
    top_bar.line.fill.background()

    tb1 = s1.shapes.add_textbox(Inches(1.1), Inches(1.75), Inches(11.1), Inches(2.8))
    tf1 = tb1.text_frame
    tf1.word_wrap = True

    p_k = tf1.paragraphs[0]
    p_k.text = "KM100 GROUP"
    p_k.font.size = Pt(12)
    p_k.font.bold = True
    p_k.font.color.rgb = C_ACCENT
    p_k.space_after = Pt(12)

    p_t = tf1.add_paragraph()
    p_t.text = "Human Resource Information System"
    p_t.font.size = Pt(36)
    p_t.font.bold = True
    p_t.font.color.rgb = C_NAVY
    p_t.space_after = Pt(12)

    p_s = tf1.add_paragraph()
    p_s.text = "One simple system to manage employees, attendance, approvals, and payroll across all 4 businesses."
    p_s.font.size = Pt(16)
    p_s.font.color.rgb = C_SLATE

    # 4 Company Logos along the bottom of Slide 1
    logo_paths = [
        r"C:\Projects\HRIS\public\images\entities\km100-stc.png",
        r"C:\Projects\HRIS\public\images\entities\knoah-mari.png",
        r"C:\Projects\HRIS\public\images\entities\red-goose.png",
        r"C:\Projects\HRIS\public\images\entities\km100-petc.png",
    ]
    logo_x = 1.15
    for lp in logo_paths:
        if os.path.exists(lp):
            s1.shapes.add_picture(lp, Inches(logo_x), Inches(5.35), height=Inches(0.95))
        logo_x += 2.85

    # -------------------------------------------------------------
    # SLIDE 2: WHAT THIS SYSTEM DOES (Simple, 3 Big Wins)
    # -------------------------------------------------------------
    s2 = prs.slides.add_slide(blank)
    add_slide_header(s2, "Overview", "What the System Does for Your Businesses")

    cw = Inches(3.72)
    ch = Inches(4.85)
    cy = Inches(1.85)

    add_card(s2, Inches(0.75), cy, cw, ch, "1. All 4 Companies", "One Login, Full Control", [
        "View all 4 businesses together or switch to any single company anytime.",
        "Each company's HR only sees its own employees and payroll."
    ], RGBColor(30, 58, 138))

    add_card(s2, Inches(4.80), cy, cw, ch, "2. Less Manual Work", "Faster Approvals & Payroll", [
        "Employees file leave and overtime online instead of paper forms.",
        "Approved requests flow straight into payroll with no re-typing."
    ], RGBColor(15, 118, 110))

    add_card(s2, Inches(8.85), cy, cw, ch, "3. Compliance Ready", "Built for PH Rules", [
        "Automatically computes SSS, PhilHealth, Pag-IBIG, and BIR taxes.",
        "Download clean Excel and PDF reports in one click."
    ], RGBColor(159, 18, 57))

    # -------------------------------------------------------------
    # SLIDE 3: SYSTEM USER FLOWCHART (FULL SLIDE 16:9)
    # -------------------------------------------------------------
    s3 = prs.slides.add_slide(blank)
    add_slide_header(s3, "How It Works", "KM100 HRIS – System User Flowchart")
    s3.shapes.add_picture(flowchart_path, Inches(0.55), Inches(1.55), width=Inches(12.233), height=Inches(5.72))

    # -------------------------------------------------------------
    # SLIDE 4: WHO USES IT (Simple 4-Role Summary)
    # -------------------------------------------------------------
    s4 = prs.slides.add_slide(blank)
    add_slide_header(s4, "Users", "Who Uses the System & What They See")

    rw = Inches(2.75)
    rh = Inches(4.85)
    rgap = Inches(0.27)

    add_card(s4, Inches(0.75), cy, rw, rh, "Company Owner", "Super Admin", [
        "Sees all 4 businesses.",
        "Switches companies live.",
        "Manages companies, passkeys & audit logs."
    ], RGBColor(30, 58, 138))

    add_card(s4, Inches(0.75) + (rw + rgap) * 1, cy, rw, rh, "Company HR", "HR Admin", [
        "Manages employee records.",
        "Runs payroll & deductions.",
        "Generates Excel/PDF reports for their company."
    ], RGBColor(159, 18, 57))

    add_card(s4, Inches(0.75) + (rw + rgap) * 2, cy, rw, rh, "Department Lead", "Manager", [
        "Views team records.",
        "Approves or rejects leave & overtime.",
        "Submits performance evaluations."
    ], RGBColor(109, 40, 217))

    add_card(s4, Inches(0.75) + (rw + rgap) * 3, cy, rw, rh, "Staff", "Employee", [
        "Views personal profile & DTR.",
        "Submits leave & overtime.",
        "Views payslips & company announcements."
    ], RGBColor(15, 118, 110))

    prs.save(pptx_path)
    print(f"Presentation saved: {pptx_path}")


if __name__ == "__main__":
    flowchart_out = r"C:\Projects\HRIS\km100_hris_user_flow.png"
    pptx_out = r"C:\Projects\HRIS\KM100_HRIS_Owner_Presentation.pptx"
    generate_user_flowchart(flowchart_out)
    generate_executive_presentation(flowchart_out, pptx_out)
