import matplotlib.pyplot as plt
import matplotlib.patches as patches
from matplotlib.patches import FancyBboxPatch

def create_flowchart(output_path="km100_hris_user_flow.png"):
    # 16:9 Widescreen aspect ratio for PowerPoint slides (3200 x 1800 px at 200 DPI)
    fig_width = 16.0
    fig_height = 9.0
    dpi = 200

    fig, ax = plt.subplots(figsize=(fig_width, fig_height), dpi=dpi)
    fig.patch.set_facecolor('#F8FAFC')
    ax.set_facecolor('#F8FAFC')
    ax.set_xlim(0, 100)
    ax.set_ylim(0, 100)
    ax.axis('off')

    # ---------------------------------------------------------
    # 1. HEADER SECTION
    # ---------------------------------------------------------
    # Top brand bar
    ax.add_patch(patches.Rectangle((0, 99.2), 100, 0.8, facecolor='#E22C2A', edgecolor='none'))

    # Title & Subtitle
    ax.text(4, 95.0, "KM100 GROUP — HUMAN RESOURCE INFORMATION SYSTEM", 
            fontsize=20, fontweight='bold', color='#0F172A', family='sans-serif')
    ax.text(4, 92.2, "Comprehensive Multi-Entity User Flow & System Lifecycle Architecture", 
            fontsize=12, fontweight='medium', color='#64748B', family='sans-serif')

    # Top right badge
    badge_box = FancyBboxPatch((70.5, 92.0), 25.5, 4.0, boxstyle="round,pad=0.2,rounding_size=0.6",
                               facecolor='#FFFFFF', edgecolor='#CBD5E1', linewidth=1.2)
    ax.add_patch(badge_box)
    ax.text(83.25, 94.0, "STC  •  KNOAH MARI  •  RED GOOSE  •  PETC", 
            fontsize=8.5, fontweight='bold', color='#C11C1A', ha='center', va='center')

    # Helper function for card boxes
    def draw_card(x, y, w, h, title, subtitle="", bg='#FFFFFF', border='#CBD5E1', title_color='#0F172A', rad=0.8):
        box = FancyBboxPatch((x, y), w, h, boxstyle=f"round,pad=0.2,rounding_size={rad}",
                             facecolor=bg, edgecolor=border, linewidth=1.4, zorder=2)
        ax.add_patch(box)
        if subtitle:
            ax.text(x + w/2, y + h*0.62, title, fontsize=10.5, fontweight='bold', 
                    color=title_color, ha='center', va='center', zorder=3)
            ax.text(x + w/2, y + h*0.30, subtitle, fontsize=8.5, fontweight='normal', 
                    color='#64748B', ha='center', va='center', zorder=3)
        else:
            ax.text(x + w/2, y + h*0.50, title, fontsize=10.5, fontweight='bold', 
                    color=title_color, ha='center', va='center', zorder=3)

    def draw_feature_box(x, y, w, h, title, items, tag, tag_color='#E22C2A', bg='#FFFFFF'):
        box = FancyBboxPatch((x, y), w, h, boxstyle="round,pad=0.2,rounding_size=0.8",
                             facecolor=bg, edgecolor='#CBD5E1', linewidth=1.2, zorder=2)
        ax.add_patch(box)
        
        # Tag header
        ax.text(x + 1.0, y + h - 2.2, tag.upper(), fontsize=7.5, fontweight='bold', color=tag_color, zorder=3)
        ax.text(x + 1.0, y + h - 4.2, title, fontsize=11, fontweight='bold', color='#0F172A', zorder=3)
        
        # Separator line
        ax.plot([x + 1.0, x + w - 1.0], [y + h - 5.5, y + h - 5.5], color='#E2E8F0', lw=1.0, zorder=3)

        # Bullets
        cur_y = y + h - 7.5
        for item in items:
            ax.text(x + 1.2, cur_y, f"• {item}", fontsize=8.5, color='#334155', zorder=3)
            cur_y -= 2.2

    # Draw Stage Headers
    stage_y = 86.5
    stages = [
        (4, 21, "1. ACCESS & ONBOARDING", "#E22C2A"),
        (27.5, 17, "2. ROLE & ROUTING GATE", "#2563EB"),
        (47, 28, "3. OPERATIONAL WORKFLOWS", "#059669"),
        (77.5, 18.5, "4. SETTLEMENT & COMPLIANCE", "#7C3AED")
    ]
    for sx, sw, stitle, scolor in stages:
        sbox = FancyBboxPatch((sx, stage_y), sw, 3.0, boxstyle="round,pad=0.1,rounding_size=0.4",
                              facecolor=scolor, edgecolor='none', zorder=2)
        ax.add_patch(sbox)
        ax.text(sx + sw/2, stage_y + 1.5, stitle, fontsize=9.5, fontweight='bold', color='#FFFFFF', ha='center', va='center', zorder=3)

    # ---------------------------------------------------------
    # STAGE 1: ACCESS & ONBOARDING (Left Column)
    # ---------------------------------------------------------
    # Landing / Entry
    draw_card(4.5, 76.0, 20.0, 6.5, "User Visits System", "Route: /admin/login or /portal", bg='#FFFFFF', border='#94A3B8')

    # Path A: Register
    draw_card(4.5, 62.5, 20.0, 8.5, "New Registration", "Select Company + Company Passkey\nName, Email & Password", bg='#FEF2F2', border='#FCA5A5', title_color='#991B1B')

    # Path B: Sign In
    draw_card(4.5, 48.0, 20.0, 8.5, "Direct Sign In", "Enter Email & Password\nRemember Me Option", bg='#F0FDF4', border='#86EFAC', title_color='#166534')

    # Passkey Verification Note
    note_box = FancyBboxPatch((4.5, 34.0), 20.0, 9.5, boxstyle="round,pad=0.2,rounding_size=0.6",
                              facecolor='#F8FAFC', edgecolor='#E2E8F0', linewidth=1.0, zorder=2)
    ax.add_patch(note_box)
    ax.text(14.5, 40.5, "SECURITY PASSKEY GATE", fontsize=8.5, fontweight='bold', color='#C11C1A', ha='center')
    ax.text(14.5, 36.8, "Guards HR Admin signup by\nverifying company secret key\nbefore account creation.", 
            fontsize=8, color='#475569', ha='center', va='center')

    # ---------------------------------------------------------
    # STAGE 2: ROLE & ROUTING GATE (Center-Left Column)
    # ---------------------------------------------------------
    # Auth Gatekeeper
    draw_card(27.5, 62.0, 17.0, 12.0, "Role Verification", "Identity & Guard Check\nSession Token Created\nEntity Scope Tagged", bg='#EFF6FF', border='#93C5FD', title_color='#1E40AF')

    # Super Admin Entity Switcher
    draw_card(27.5, 42.0, 17.0, 11.5, "Multi-Entity Switcher", "Super Admin Global Access\nSwitch between STC, Knoah,\nRed Goose & PETC live", bg='#FAF5FF', border='#D8B4FE', title_color='#6B21A8')

    # ---------------------------------------------------------
    # STAGE 3: OPERATIONAL WORKFLOWS (Portals Swimlanes)
    # ---------------------------------------------------------
    # Top Lane: Employee Portal
    draw_feature_box(47.0, 52.0, 28.0, 31.0, "Employee Self-Service Portal", [
        "Daily Time Record (DTR): Clock In/Out & logs",
        "Leave Management: File VL/SL with balances",
        "Overtime Requests: Submit OT hours & reasons",
        "My Payslips: View breakdown & 13th-month bonus",
        "Company Announcements & Employee Profile"
    ], tag="Portal Endpoint: /portal", tag_color='#0284C7', bg='#F0F9FF')

    # Bottom Lane: Admin & Operations Panel
    draw_feature_box(47.0, 15.0, 28.0, 33.0, "Admin & Operations Panel", [
        "Core HR: 201 Files, Departments & Positions",
        "Request Approvals: Approve/Reject Leave & Overtime",
        "Time & Attendance: Shift schedules & DTR audit",
        "Payroll Engine: Semi-monthly run calculations",
        "Statutory Contributions: SSS, PhilHealth, Pag-IBIG",
        "Disciplinary Records & Performance Evaluations"
    ], tag="Admin Endpoint: /admin", tag_color='#DC2626', bg='#FFF5F5')

    # ---------------------------------------------------------
    # STAGE 4: AUTOMATED SETTLEMENT & COMPLIANCE (Right Column)
    # ---------------------------------------------------------
    draw_card(77.5, 68.0, 18.5, 14.5, "Automated Sync Loop", "Approved Leaves & OT\nautomatically sync into\nactive DTR and Payroll.", bg='#FFFFFF', border='#A855F7', title_color='#6B21A8')

    draw_card(77.5, 46.0, 18.5, 16.0, "Payroll & Reports", "Semi-Monthly Net Pay\nItemized Payslip Generation\n13th Month Accrual\nAudit Logs & RA 10173", bg='#FFFFFF', border='#059669', title_color='#065F46')

    draw_card(77.5, 23.0, 18.5, 17.0, "Bank & Statutory Exports", "Phil. Statutory Brackets:\n• SSS Contribution Table\n• PhilHealth & Pag-IBIG\n• BIR Withholding Tax\n• Excel / PDF Export Files", bg='#FFFFFF', border='#2563EB', title_color='#1E40AF')

    # ---------------------------------------------------------
    # CONNECTING ARROWS & PATHS
    # ---------------------------------------------------------
    def draw_arrow(x1, y1, x2, y2, color='#64748B', style="->", rad=0.0, lw=1.5, label="", label_pos=(0,0)):
        connectionstyle = f"arc3,rad={rad}" if rad != 0.0 else "arc3,rad=0"
        arrow = patches.FancyArrowPatch(
            (x1, y1), (x2, y2),
            connectionstyle=connectionstyle,
            arrowstyle=style,
            mutation_scale=14,
            linewidth=lw,
            color=color,
            zorder=4
        )
        ax.add_patch(arrow)
        if label:
            lx, ly = label_pos
            ax.text(lx, ly, label, fontsize=8, fontweight='bold', color=color, 
                    bbox=dict(boxstyle="round,pad=0.2", fc="#FFFFFF", ec=color, lw=0.8), zorder=5)

    # From Landing to Register / Sign In
    draw_arrow(14.5, 76.0, 14.5, 71.0, color='#DC2626', label="New Staff", label_pos=(14.5, 73.5))
    draw_arrow(14.5, 62.5, 14.5, 56.5, color='#16A34A', label="Account Ready", label_pos=(14.5, 59.5))

    # From Sign In to Role Verification
    draw_arrow(24.5, 52.25, 27.5, 68.0, color='#2563EB', rad=-0.2)

    # From Role Verification to Portals
    draw_arrow(44.5, 71.0, 47.0, 71.0, color='#0284C7', lw=2.0, label="Employee", label_pos=(45.75, 73.0))
    draw_arrow(44.5, 65.0, 47.0, 35.0, color='#DC2626', lw=2.0, rad=-0.15, label="HR Admin / Manager", label_pos=(44.0, 48.0))

    # Entity Switcher to Admin Panel
    draw_arrow(36.0, 42.0, 47.0, 22.0, color='#7C3AED', rad=-0.2, label="Switch Subsidiary", label_pos=(37.0, 29.0))

    # Portal Approval Loop to Admin
    draw_arrow(58.0, 52.0, 58.0, 48.0, color='#D97706', lw=2.0, label="Requests Route for Approval", label_pos=(58.0, 50.0))

    # From Admin & Portal to Stage 4
    draw_arrow(75.0, 68.0, 77.5, 75.0, color='#A855F7', rad=-0.1)
    draw_arrow(75.0, 32.0, 77.5, 54.0, color='#059669', rad=-0.15)
    draw_arrow(75.0, 20.0, 77.5, 30.0, color='#2563EB', rad=-0.1)

    # Bottom status bar / footer
    ax.add_patch(patches.Rectangle((0, 0), 100, 4.5, facecolor='#0F172A', edgecolor='none'))
    ax.text(4, 2.25, "KM100 HRIS  •  Enterprise Architecture Presentation", fontsize=9, color='#F8FAFC', fontweight='bold', va='center')
    ax.text(96, 2.25, "CONFIDENTIAL  |  KM100 GROUP 2026", fontsize=9, color='#94A3B8', ha='right', va='center')

    plt.tight_layout()
    plt.savefig(output_path, dpi=dpi, facecolor=fig.get_facecolor(), edgecolor='none', bbox_inches='tight')
    plt.close()
    print(f"Flowchart successfully generated at: {output_path}")

if __name__ == "__main__":
    create_flowchart("km100_hris_user_flow.png")
